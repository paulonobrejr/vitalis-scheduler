# ADR 0006 — Criptografia de CPF em repouso

## Status
Aceito — substitui a decisão descrita na [ADR 0004](0004-autenticacao-e-minimizacao-de-dados-lgpd.md) de não criptografar o CPF em repouso, resolvendo o trade-off ali documentado.

## Contexto

A ADR 0004 minimizou a exposição do CPF **na API** (mascarado para quem não é recepção), mas deixou o valor em texto simples no banco (`patients.cpf`, `string(11)`). A própria ADR já registrava por que isso não tinha sido resolvido: o cast `encrypted` do Eloquent usa um IV aleatório a cada `save()`, então o mesmo CPF gera ciphertexts diferentes em cada gravação — o que quebra tanto o `unique` constraint quanto qualquer busca por igualdade de CPF.

Um acesso direto ao banco (dump, backup exposto, acesso indevido de operação) expunha o CPF de qualquer paciente em texto simples, independentemente de quem estivesse autenticado na API.

## Decisão

1. **`cpf` passa a usar o cast `encrypted`** do Eloquent (`app/Models/Patient.php`). A leitura/escrita do atributo continua transparente para o resto do código (`$patient->cpf` sempre retorna o texto simples decriptado) — só o valor persistido em `patients.cpf` no banco é ciphertext.
2. **Nova coluna `cpf_hash`** (HMAC-SHA256, determinístico) funciona como **índice cego**: dado o mesmo CPF, sempre produz o mesmo hash, permitindo lookup e a constraint `unique` que o valor cifrado não pode mais sustentar. É recalculada automaticamente num hook `static::saving()` no model sempre que `cpf` está "dirty" — nenhum outro código precisa se preocupar em mantê-la sincronizada.
3. **Chave do HMAC dedicada** (`config('patients.cpf_hash_key')`, env `CPF_HASH_KEY`), separada da `APP_KEY` usada pela criptografia do valor em si — duas finalidades criptográficas distintas não devem compartilhar a mesma chave. Cai para `APP_KEY` se `CPF_HASH_KEY` não estiver definida, para não impor configuração extra em ambientes de desenvolvimento/demonstração.
4. **`StorePatientRequest`** troca a regra `unique:patients,cpf` (que comparava contra o ciphertext e nunca encontraria duplicata) por uma validação que consulta `cpf_hash`.
5. **Migration de backfill** (`2026_08_11_000002_encrypt_cpf_and_add_hash_to_patients_table.php`) alarga a coluna `cpf` para `TEXT` (ciphertext é maior que 11 caracteres), popula `cpf_hash` e cifra qualquer CPF pré-existente, lendo/gravando via `DB::table()` em vez do Eloquent — hidratar via `Patient::find()` nesse ponto específico tentaria decriptar um valor que na migration ainda está em texto simples.

## Alternativas consideradas

- **Hash unidirecional (SHA-256 puro) sem criptografia reversível**: resolveria unicidade, mas a recepção legitimamente precisa ver o CPF completo (é dado necessário para conferência de identidade do paciente) — um hash não é reversível, então precisaria manter o texto simples em algum outro lugar, não resolvendo o problema original.
- **Criptografia em nível de coluna do próprio Postgres (`pgcrypto`)**: move a responsabilidade para o banco, mas a chave acabaria vivendo em SQL/configuração do banco em vez de num único lugar já gerenciado pela aplicação (`APP_KEY`/`.env`), fragmentando onde os segredos criptográficos do sistema vivem.
- **Reaproveitar `APP_KEY` também para o HMAC do índice cego**: mais simples (uma env var só), mas mistura duas finalidades criptográficas na mesma chave. Uma chave dedicada, com fallback para `APP_KEY`, aceita o mesmo custo operacional em dev enquanto permite rotação/isolamento independente em produção.

## Consequências

**Positivas**
- Um acesso direto ao banco (dump, backup, acesso indevido a uma réplica) já não expõe CPFs em texto simples.
- A minimização na API (ADR 0004) continua funcionando sem alteração — o cast decripta de forma transparente antes do `PatientResource` decidir mascarar ou não.
- A unicidade de CPF continua garantida no banco (constraint `unique` em `cpf_hash`), não só na aplicação.

**Trade-offs**
- `cpf_hash` é, por definição, um valor determinístico derivado do CPF — quem tiver acesso ao banco e souber o CPF de alguém pode confirmar se essa pessoa é paciente (correlação), mesmo sem conseguir ler o CPF de volta a partir do hash. Aceitável porque o propósito explícito da coluna é permitir exatamente esse tipo de lookup determinístico; o valor protegido é o CPF em si, não a existência do cadastro.
- Qualquer busca futura por "CPF parcial" (ex: os 2 últimos dígitos, para conferência visual) precisaria ser feita em memória sobre o valor decriptado, não via índice do banco — não é um caso de uso hoje, mas documentado para quem for adicionar essa busca depois.
