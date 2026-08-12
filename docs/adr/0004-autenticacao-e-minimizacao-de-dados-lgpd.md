# ADR 0004 — Autenticação e minimização de dados (LGPD)

## Status
Aceito — **atualizado pela [ADR 0006](0006-criptografia-de-cpf-em-repouso.md)**, que resolve o trade-off "CPF criptografado em repouso" listado abaixo em "Alternativas consideradas": o CPF agora é armazenado cifrado (cast `encrypted`), com um índice cego (`cpf_hash`) para sustentar unicidade e lookup. O restante desta ADR (Sanctum com tokens Bearer, papéis, minimização na API) continua válido.

## Contexto

Dados de pacientes envolvem informação de saúde e dado pessoal (CPF, telefone,
e-mail, data de nascimento), classificados como dado pessoal sensível pela LGPD
(art. 5º, II) por se relacionarem, ainda que indiretamente, à saúde do titular. O
desafio pede controle de acesso e minimização de dados expostos pela API, não apenas
uma discussão teórica.

Era necessário decidir: (a) se valeria a pena implementar autenticação de verdade
dado que o desafio não exige isso explicitamente, e (b) como diferenciar o que cada
tipo de usuário pode ver.

## Decisão

**Autenticação real via Laravel Sanctum, com tokens de API (Bearer), não sessão
cookie-based.** A escolha por tokens em vez do modo "SPA" do Sanctum (cookies +
CSRF) foi deliberada: o frontend Vue e a API Laravel podem acabar hospedados em
domínios diferentes (ex: Vercel + Railway), e tokens Bearer não sofrem com as
restrições de cookies same-site entre origens distintas, evitando uma categoria
inteira de problemas de CORS/cookie no deploy.

**Dois papéis (`UserRole`): `reception` e `practitioner`.**
- `reception` administra o cadastro (pacientes, profissionais) e enxerga/movimenta
  qualquer consulta — é quem opera a agenda da clínica como um todo.
- `practitioner` só enxerga e movimenta as **próprias** consultas
  (`AppointmentPolicy` filtra por `practitioner_id`), e recebe o CPF do paciente
  **mascarado** (`***.***.***-XX`, mostrando só os dígitos verificadores) em vez do
  valor completo.

A minimização acontece na camada de apresentação: `PatientResource::toArray()`
decide, a partir de `$request->user()->isReception()`, se retorna o CPF completo ou
mascarado. Isso significa que a minimização é aplicada **uniformemente em qualquer
endpoint que serialize um paciente**, não repetida manualmente em cada controller.

Autorização de escrita usa Laravel Policies (`AppointmentPolicy`, `PatientPolicy`):
cadastrar pacientes e profissionais é uma operação exclusiva de `reception`;
movimentar uma consulta exige ser `reception` ou ser o profissional dono dela.

## Alternativas consideradas

- **Sem autenticação, com o controle de acesso apenas discutido no README**: mais
  rápido de entregar, mas deixaria a regra de "minimização de dados expostos pela
  API" sem nenhuma sustentação real — qualquer requisição veria tudo.
- **Sanctum em modo SPA (cookie + `EnsureFrontendRequestsAreStateful`)**: mais
  "integrado" ao ecossistema Laravel quando front e back estão no mesmo domínio raiz,
  mas exige configurar `stateful domains` e lidar com CSRF; some domain, mesma app,
  menos fricção em dev, mas mais fragilidade se o domínio de deploy mudar. Tokens
  Bearer são mais portáveis para o cenário de dois domínios de deploy separados.
- ~~**CPF criptografado em repouso no banco** (cast `encrypted` do Eloquent): protege
  contra acesso direto ao banco, mas o encrypter do Laravel usa IV aleatório a cada
  chamada — o mesmo CPF gera ciphertexts diferentes a cada `save()`, quebrando o
  `unique` constraint e buscas por CPF. Resolver isso exigiria um hash determinístico
  auxiliar só para lookup.~~ Adotado posteriormente — ver
  [ADR 0006](0006-criptografia-de-cpf-em-repouso.md), que resolve o problema do hash
  determinístico com a coluna `cpf_hash`.
- **Ocultar o paciente inteiro do profissional** (não apenas mascarar o CPF): mais
  restritivo, mas inviabilizaria a própria tela de agenda do profissional, que precisa
  mostrar nome e telefone do paciente para conduzir o atendimento.

## Consequências

**Positivas**
- A regra de LGPD é verificável por teste automatizado
  (`tests/Feature/PatientDataExposureTest.php`), não apenas descrita em prosa.
- Minimização centralizada no Resource significa que novos endpoints que retornem
  dados de paciente herdam a proteção automaticamente, sem esforço extra.
- Tokens Bearer simplificam o caminho para deploy em domínios separados (ver ADR
  sobre deploy, se aplicável, e seção de deploy no README).

**Trade-offs**
- Tokens Sanctum, ao contrário de JWTs, exigem uma consulta ao banco a cada requisição
  autenticada para validar o token — um custo de performance aceitável no volume deste
  sistema, mas que pesaria mais em um cenário de tráfego muito maior (mitigável com
  cache do lookup de token, não implementado aqui).
- Não há revogação em massa de tokens por dispositivo/sessão (ex: "sair de todos os
  aparelhos") — cada token é revogado individualmente via logout.
- O papel `practitioner` não tem um vínculo de "só vejo pacientes com quem tenho
  consulta" a nível de política de leitura de `Patient` diretamente (a `PatientPolicy`
  permite `view` para qualquer autenticado) — a restrição real acontece na listagem de
  consultas. Um endpoint que listasse pacientes de forma independente das consultas
  precisaria de uma regra adicional; documentado como limitação conhecida.
