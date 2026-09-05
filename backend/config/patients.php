<?php

return [

    /*
    |--------------------------------------------------------------------------
    | CPF blind index key
    |--------------------------------------------------------------------------
    |
    | HMAC-SHA256 used to generate cpf_hash, the deterministic index that
    | enables CPF lookup/uniqueness without storing it in plain text. Eloquent's
    | `encrypted` cast uses a random IV on every save, so the same CPF
    | produces different ciphertexts - cpf_hash is what guarantees
    | deterministic uniqueness and lookup for the CPF.
    |
    | Uses a dedicated key, separate from the APP_KEY used to encrypt the
    | value itself (don't reuse the same key for two distinct cryptographic
    | purposes); falls back to APP_KEY if CPF_HASH_KEY isn't set, to avoid
    | requiring extra configuration in development/demo environments.
    |
    */

    'cpf_hash_key' => env('CPF_HASH_KEY', env('APP_KEY')),

];
