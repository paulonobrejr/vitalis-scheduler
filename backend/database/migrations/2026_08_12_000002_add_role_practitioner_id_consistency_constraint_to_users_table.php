<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * `practitioner_id` e nullable porque nem toda conta de login e um
 * profissional (recepcao nao tem) e nem todo profissional precisa de conta
 * de login. Mas a combinacao role x practitioner_id nao e livre: hoje nada
 * impede um usuario `practitioner` sem practitioner_id (as policies
 * comparariam contra null silenciosamente) ou um `reception` com
 * practitioner_id preenchido. Esta constraint torna essa invariante
 * explicita no schema em vez de depender de convencao na aplicacao.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE users
            ADD CONSTRAINT users_role_practitioner_id_consistency
            CHECK (
                (role = 'practitioner' AND practitioner_id IS NOT NULL)
                OR (role = 'reception' AND practitioner_id IS NULL)
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_practitioner_id_consistency');
    }
};
