<?php

use App\Models\Patient;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Criptografa o CPF em repouso e introduz cpf_hash como indice cego para
 * lookup/unicidade. Ver docs/adr/0006-criptografia-de-cpf-em-repouso.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('cpf_hash', 64)->nullable()->after('cpf');
        });

        // Ciphertext e sensivelmente maior que os 11 caracteres do CPF em
        // texto simples - a coluna precisa alargar antes do backfill.
        DB::statement('ALTER TABLE patients ALTER COLUMN cpf TYPE TEXT');

        // patients_cpf_unique e uma table constraint (nao um indice solto) -
        // o Postgres exige DROP CONSTRAINT, DROP INDEX falha com "dependent
        // objects still exist".
        Schema::table('patients', function (Blueprint $table) {
            $table->dropUnique('patients_cpf_unique');
        });

        // Le e grava via DB::table (bypassa o Eloquent de proposito): o
        // model Patient ja declara o cast `encrypted` em cpf, entao
        // hidratar via Patient::find() aqui tentaria decriptar um valor
        // que ainda esta em texto simples nesta linha de codigo.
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
