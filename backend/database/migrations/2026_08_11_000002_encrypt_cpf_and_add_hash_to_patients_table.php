<?php

use App\Models\Patient;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Encrypts the CPF at rest and introduces cpf_hash as a blind index for
 * lookup/uniqueness. See docs/adr/0006-cpf-encryption-at-rest.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('cpf_hash', 64)->nullable()->after('cpf');
        });

        // Ciphertext is noticeably larger than the CPF's 11 plain-text
        // characters - the column needs to widen before the backfill.
        DB::statement('ALTER TABLE patients ALTER COLUMN cpf TYPE TEXT');

        // patients_cpf_unique is a table constraint (not a standalone index)
        // - Postgres requires DROP CONSTRAINT, DROP INDEX fails with
        // "dependent objects still exist".
        Schema::table('patients', function (Blueprint $table) {
            $table->dropUnique('patients_cpf_unique');
        });

        // Reads and writes via DB::table (bypasses Eloquent on purpose): the
        // Patient model already declares the `encrypted` cast on cpf, so
        // hydrating via Patient::find() here would try to decrypt a value
        // that's still plain text at this point in the code.
        DB::table('patients')->orderBy('id')->select('id', 'cpf')->chunkById(200, function ($patients) {
            foreach ($patients as $patient) {
                DB::table('patients')->where('id', $patient->id)->update([
                    'cpf' => Crypt::encryptString($patient->cpf),
                    'cpf_hash' => Patient::hashCpf($patient->cpf),
                ]);
            }
        });

        Schema::table('patients', function (Blueprint $table) {
            $table->unique('cpf_hash');
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropUnique(['cpf_hash']);
        });

        DB::table('patients')->orderBy('id')->select('id', 'cpf')->chunkById(200, function ($patients) {
            foreach ($patients as $patient) {
                DB::table('patients')->where('id', $patient->id)->update([
                    'cpf' => Crypt::decryptString($patient->cpf),
                ]);
            }
        });

        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn('cpf_hash');
        });

        DB::statement('ALTER TABLE patients ALTER COLUMN cpf TYPE VARCHAR(11)');
        DB::statement('ALTER TABLE patients ADD CONSTRAINT patients_cpf_unique UNIQUE (cpf)');
    }
};
