# ADR 0002 — Concorrência no conflito de agenda

## Status
Aceito — **atualizado pela [ADR 0005](0005-exclusion-constraint-sobreposicao-de-horarios.md)**, que substitui o unique index parcial descrito abaixo por uma exclusion constraint, resolvendo o trade-off de sobreposição parcial listado em "Consequências" nesta ADR. O restante da estratégia (checagem otimista com `lockForUpdate()` + árbitro final no banco) continua válido.

## Contexto

A regra de negócio central deste desafio é: *um profissional não pode ter duas
consultas confirmadas sobrepostas no mesmo horário*, e o sistema precisa continuar
garantindo isso quando duas requisições tentam confirmar o mesmo horário quase ao
mesmo tempo.

Uma decisão de modelagem prévia importa aqui: **múltiplas consultas "Agendada" podem
coexistir no mesmo horário/profissional** (representando pedidos concorrentes ainda não
confirmados — ex: a recepção testando encaixar o paciente em mais de uma opção). O
conflito real só é arbitrado no momento da **confirmação**, que é exatamente o cenário
de concorrência descrito no desafio.

Uma validação ingênua — `SELECT` para checar se já existe uma consulta confirmada
naquele horário e, se não houver, fazer o `UPDATE` — tem uma corrida clássica: duas
requisições podem executar o `SELECT` ao mesmo tempo, ambas verem "nenhum conflito" e
ambas prosseguirem para confirmar, resultando em duas consultas confirmadas para o
mesmo horário.

## Decisão

Adotamos uma estratégia de **duas camadas**, implementada em `ConfirmAppointmentAction`:

1. **Checagem otimista com lock pessimista** (`lockForUpdate()`): dentro de uma
   `DB::transaction`, a consulta a ser confirmada é travada, e uma segunda query
   verifica — também com `lockForUpdate()` — se já existe outra consulta com status
   `confirmed`/`in_progress` para o mesmo profissional e horário. Se existir, a
   segunda transação bloqueia até a primeira commitar, e então enxerga o conflito.
2. **Unique index parcial no Postgres como árbitro final**:
   ```sql
   CREATE UNIQUE INDEX appointments_practitioner_active_slot_unique
   ON appointments (practitioner_id, scheduled_at)
   WHERE status IN ('confirmed', 'in_progress')
   ```
   Isso cobre o caso em que **nenhuma linha confirmada existe ainda** quando as duas
   transações concorrentes leem o estado (ambas as consultas envolvidas ainda estão
   `scheduled`) — não há nada para o `lockForUpdate()` travar, então as duas
   transações passam pela checagem otimista sem ver conflito. A unique constraint do
   banco garante que apenas um dos dois `UPDATE`s finais seja aceito; o outro lança
   `UniqueConstraintViolationException`, capturada e traduzida para
   `ScheduleConflictException` (HTTP 409) com mensagem em português.

Esse segundo caso foi comprovado com um teste de concorrência real
(`tests/Concurrency/AppointmentConcurrencyTest.php`) que dispara **dois processos PHP
separados** (via `Illuminate\Support\Facades\Process`, cada um com sua própria conexão
de banco) tentando confirmar duas consultas diferentes para o mesmo horário ao mesmo
tempo. Um teste dentro de uma única conexão/transação de teste não seria capaz de
reproduzir a corrida de verdade — por isso esse teste roda numa suíte separada
(`Concurrency`), usando `DatabaseTruncation` em vez de `RefreshDatabase`, para que os
dados fiquem visíveis aos processos filhos (que não enxergariam uma transação de teste
não commitada).

## Alternativas consideradas

- **Lock otimista via coluna de versão (`optimistic locking`)**: funciona bem para
  detectar que *um registro específico* mudou entre leitura e escrita, mas não resolve
  o problema de duas linhas *diferentes* (duas consultas "Agendada" distintas)
  competindo pelo mesmo slot.
- **Exclusion constraint do Postgres sobre um `tsrange`** (via extensão `btree_gist`):
  tecnicamente mais correto para o caso de consultas com durações diferentes que se
  sobrepõem parcialmente (não apenas mesmo horário exato). Adotado posteriormente —
  ver [ADR 0005](0005-exclusion-constraint-sobreposicao-de-horarios.md).
- **Fila de confirmação processada sequencialmente (via Job único por profissional)**:
  eliminaria a corrida por serialização, mas trocaria uma resposta HTTP síncrona
  ("confirmado" ou "conflito") por um fluxo assíncrono, piorando a experiência do
  usuário para uma operação que deveria ser instantânea.

## Consequências

**Positivas**
- A garantia de correção não depende só de código de aplicação — mesmo um bug futuro
  na checagem otimista não permitiria duas confirmações conflitantes, porque o banco
  rejeitaria a segunda no nível do índice.
- O teste de concorrência com processos reais dá confiança de que o comportamento sob
  carga concorrente foi de fato observado, não apenas presumido.

**Trade-offs**
- ~~A solução assume slots de duração fixa alinhados a uma grade de horário; duas
  consultas com durações diferentes que se sobrepõem parcialmente, mas com
  `scheduled_at` diferentes, não são pegas pelo unique index.~~ Resolvido pela
  [ADR 0005](0005-exclusion-constraint-sobreposicao-de-horarios.md), que troca o
  unique index por uma exclusion constraint sensível ao intervalo real de cada
  consulta.
- `lockForUpdate()` mantém a transação mais longa sob contenção quando o volume de
  confirmações simultâneas para o mesmo profissional é alto — aceitável no volume
  esperado deste sistema, mas seria um ponto a revisar num cenário de dezenas de
  confirmações por segundo para o mesmo profissional.
