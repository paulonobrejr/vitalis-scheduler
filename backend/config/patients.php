<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Chave do indice cego do CPF
    |--------------------------------------------------------------------------
    |
    | HMAC-SHA256 usado para gerar cpf_hash, o indice deterministico que
    | permite lookup/unicidade de CPF sem armazena-lo em texto simples. O
    | cast `encrypted` do Eloquent usa IV aleatorio a cada save, entao o
    | mesmo CPF gera ciphertexts diferentes - cpf_hash e quem garante
    | unicidade e busca por CPF de forma deterministica.
    |
    | Usa uma chave dedicada, separada da APP_KEY usada para a criptografia
    | do valor em si (nao reaproveitar a mesma chave para dois propositos
    | criptograficos distintos); cai para APP_KEY se CPF_HASH_KEY nao
    | estiver definida, para nao exigir configuracao extra em ambientes de
    | desenvolvimento/demonstracao.
    |
    */

    'cpf_hash_key' => env('CPF_HASH_KEY', env('APP_KEY')),

];
