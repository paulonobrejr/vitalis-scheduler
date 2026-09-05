# ADR 0006 — CPF encryption at rest

## Status
Accepted — replaces the decision described in [ADR 0004](0004-authentication-and-data-minimization-lgpd.md) not to encrypt the CPF at rest, resolving the trade-off documented there.

## Context

ADR 0004 minimized CPF exposure **in the API** (masked for anyone who isn't reception),
but left the value in plain text in the database (`patients.cpf`, `string(11)`). That
ADR already recorded why this hadn't been resolved: Eloquent's `encrypted` cast uses a
random IV on every `save()`, so the same CPF produces different ciphertexts on each
write — which breaks both the `unique` constraint and any equality lookup by CPF.

Direct database access (a dump, an exposed backup, improper operational access) exposed
any patient's CPF in plain text, regardless of who was authenticated against the API.

## Decision

1. **`cpf` now uses Eloquent's `encrypted` cast** (`app/Models/Patient.php`). Reading/
   writing the attribute stays transparent for the rest of the code (`$patient->cpf`
   always returns the decrypted plain text) — only the value persisted in
   `patients.cpf` in the database is ciphertext.
2. **New `cpf_hash` column** (deterministic HMAC-SHA256) acts as a **blind index**:
   given the same CPF, it always produces the same hash, enabling lookup and the
   `unique` constraint that the encrypted value can no longer sustain. It's
   automatically recalculated in a `static::saving()` hook on the model whenever `cpf`
   is dirty — no other code needs to worry about keeping it in sync.
3. **Dedicated HMAC key** (`config('patients.cpf_hash_key')`, env `CPF_HASH_KEY`),
   separate from the `APP_KEY` used to encrypt the value itself — two distinct
   cryptographic purposes shouldn't share the same key. Falls back to `APP_KEY` if
   `CPF_HASH_KEY` isn't set, to avoid imposing extra configuration in development/demo
   environments.
4. **`StorePatientRequest`** replaces the `unique:patients,cpf` rule (which compared
   against the ciphertext and would never find a duplicate) with a validation that
   queries `cpf_hash`.
5. **Backfill migration**
   (`2026_08_11_000002_encrypt_cpf_and_add_hash_to_patients_table.php`) widens the `cpf`
   column to `TEXT` (ciphertext is larger than 11 characters), populates `cpf_hash` and
   encrypts any pre-existing CPF, reading/writing via `DB::table()` instead of Eloquent
   — hydrating via `Patient::find()` at that specific point would try to decrypt a value
   that's still plain text in the migration.

## Alternatives considered

- **One-way hash (plain SHA-256) with no reversible encryption**: would solve
  uniqueness, but reception legitimately needs to see the full CPF (it's required data
  for verifying the patient's identity) — a hash isn't reversible, so the plain text
  would need to live somewhere else, not solving the original problem.
- **Column-level encryption at the Postgres level (`pgcrypto`)**: moves the
  responsibility to the database, but the key would end up living in SQL/database
  configuration instead of the single place already managed by the application
  (`APP_KEY`/`.env`), fragmenting where the system's cryptographic secrets live.
- **Reuse `APP_KEY` for the blind index's HMAC too**: simpler (a single env var), but
  mixes two cryptographic purposes in the same key. A dedicated key, with a fallback to
  `APP_KEY`, accepts the same operational cost in dev while allowing independent
  rotation/isolation in production.

## Consequences

**Positive**
- Direct database access (a dump, a backup, improper access to a replica) no longer
  exposes CPFs in plain text.
- API minimization (ADR 0004) keeps working unchanged — the cast transparently
  decrypts before `PatientResource` decides whether to mask it.
- CPF uniqueness is still guaranteed at the database level (`unique` constraint on
  `cpf_hash`), not just in the application.

**Trade-offs**
- `cpf_hash` is, by definition, a deterministic value derived from the CPF — anyone
  with database access who knows someone's CPF can confirm whether that person is a
  patient (correlation), even without being able to read the CPF back from the hash.
  Acceptable because the column's explicit purpose is to enable exactly this kind of
  deterministic lookup; the protected value is the CPF itself, not the existence of the
  record.
- Any future search by "partial CPF" (e.g. the last 2 digits, for visual verification)
  would need to be done in memory over the decrypted value, not via a database index —
  not a use case today, but documented for whoever adds that search later.
