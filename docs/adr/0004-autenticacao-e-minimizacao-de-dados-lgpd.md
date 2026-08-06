# ADR 0004 — Autenticação e minimização de dados (LGPD)

## Status
Aceito

## Contexto

Dados de pacientes envolvem informação de saúde e dado pessoal (CPF, telefone,
e-mail, data de nascimento), classificados como dado pessoal sensível pela LGPD
(art. 5º, II). Era preciso decidir se valia implementar autenticação de verdade e como
diferenciar o que cada tipo de usuário pode ver.

## Decisão

**Autenticação via Laravel Sanctum, com tokens de API (Bearer), não sessão
cookie-based.** Tokens Bearer evitam restrições de cookie same-site quando frontend e
API acabam hospedados em domínios diferentes (ex: Vercel + Railway).

**Dois papéis (`UserRole`): `reception` e `practitioner`.**
- `reception` administra o cadastro e enxerga/movimenta qualquer consulta.
- `practitioner` só enxerga e movimenta as **próprias** consultas
  (`AppointmentPolicy` filtra por `practitioner_id`), e recebe o CPF do paciente
  **mascarado** (`***.***.***-XX`) em vez do valor completo.

A minimização acontece em `PatientResource::toArray()`, que decide a partir de
`$request->user()->isReception()` se retorna o CPF completo ou mascarado — aplicada
uniformemente em qualquer endpoint que serialize um paciente.

Autorização de escrita usa Policies (`AppointmentPolicy`, `PatientPolicy`): cadastrar
pacientes e profissionais é exclusivo de `reception`; movimentar uma consulta exige ser
`reception` ou o profissional dono dela.

## Consequências

**Positivas**
- A regra de LGPD é verificável por teste automatizado
  (`tests/Feature/PatientDataExposureTest.php`), não apenas descrita em prosa.
- Minimização centralizada no Resource: novos endpoints que retornem dados de paciente
  herdam a proteção automaticamente.

**Trade-offs**
- Tokens Sanctum exigem uma consulta ao banco a cada requisição autenticada — custo
  aceitável no volume deste sistema, mitigável com cache do lookup de token se
  necessário.
- Não há revogação em massa de tokens por dispositivo ("sair de todos os aparelhos") —
  cada token é revogado individualmente via logout.
- `PatientPolicy::view` permite qualquer autenticado ver o registro de um paciente; a
  restrição real de "profissional só vê pacientes com quem tem consulta" acontece na
  listagem de consultas, não numa política de leitura direta de `Patient`. Um endpoint
  que listasse pacientes de forma independente precisaria de uma regra adicional —
  documentado como limitação conhecida.
- CPF fica em texto simples no banco (não `encrypted`), pois o encrypter do Laravel usa
  IV aleatório por chamada, o que quebraria o `unique` e buscas por CPF sem um hash
  determinístico auxiliar — fora do escopo deste desafio.
