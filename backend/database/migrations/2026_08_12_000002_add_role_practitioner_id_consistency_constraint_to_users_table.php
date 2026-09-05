<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * `practitioner_id` is nullable because not every login account is a
 * practitioner (reception doesn't have one) and not every practitioner
 * needs a login account. But the role x practitioner_id combination isn't
 * free: today nothing prevents a `practitioner` user without a
 * practitioner_id (policies would silently compare against null) or a
 * `reception` user with practitioner_id set. This constraint makes that
 * invariant explicit in the schema instead of relying on application
 * convention.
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
