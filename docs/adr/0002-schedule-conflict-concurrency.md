# ADR 0002 — Concorrência no conflito de agenda

## Status
Aceito — **atualizado pela [ADR 0005](0005-exclusion-constraint-sobreposicao-de-horarios.md)**, que substitui o unique index parcial descrito abaixo por uma exclusion constraint, resolvendo o trade-off de sobreposição parcial listado em "Consequências" nesta ADR. O restante da estratégia (checagem otimista com `lockForUpdate()` + árbitro final no banco) continua válido.

## Contexto

Regra central: um profissional não pode ter duas consultas confirmadas sobrepostas no
mesmo horário, mesmo quando duas requisições tentam confirmar o mesmo horário quase ao
mesmo tempo.

Múltiplas consultas "Agendada" podem coexistir no mesmo horário/profissional
(pedidos concorrentes ainda não confirmados); o conflito só é arbitrado no momento da
**confirmação**. Uma checagem ingênua (`SELECT` para ver se já existe conflito, depois
`UPDATE` se não houver) tem uma corrida clássica: duas requisições podem ler "nenhum
conflito" ao mesmo tempo e ambas confirmarem.

## Decisão

Duas camadas em `ConfirmAppointmentAction`:

1. **Lock pessimista** (`lockForUpdate()`): dentro de uma `DB::transaction`, a consulta
   a ser confirmada é travada, e uma segunda query verifica — também com
   `lockForUpdate()` — se já existe outra consulta `confirmed`/`in_progress` para o
   mesmo profissional e horário.
2. **Unique index parcial no Postgres como árbitro final**:
   ```sql
   CREATE UNIQUE INDEX appointments_practitioner_active_slot_unique
   ON appointments (practitioner_id, scheduled_at)
   WHERE status IN ('confirmed', 'in_progress')
   ```
   Cobre o caso em que nenhuma linha confirmada existe ainda quando as duas transações
   concorrentes leem o estado (ambas ainda `scheduled`) — o `lockForUpdate()` não tem o
   que travar, e as duas passam pela checagem sem ver conflito. A unique constraint
   garante que só um dos dois `UPDATE`s finais seja aceito; o outro lança
   `UniqueConstraintViolationException`, traduzida para `ScheduleConflictException`
   (HTTP 409).

Esse segundo caso é coberto por `tests/Concurrency/AppointmentConcurrencyTest.php`, que
dispara dois processos PHP separados (cada um com sua própria conexão de banco)
confirmando o mesmo horário simultaneamente — roda numa suíte separada
(`DatabaseTruncation` em vez de `RefreshDatabase`) para que os dados fiquem visíveis aos
processos filhos.

## Consequências

**Positivas**
- A correção não depende só do código de aplicação — mesmo um bug futuro na checagem
  otimista não permitiria duas confirmações conflitantes, porque o banco rejeitaria a
  segunda no nível do índice.
- Teste de concorrência com processos reais, não apenas presumido.

**Trade-offs**
- ~~A solução assume slots de duração fixa alinhados a uma grade de horário; duas
  consultas com durações diferentes que se sobrepõem parcialmente, mas com
  `scheduled_at` diferentes, não são pegas pelo unique index.~~ Resolvido pela
  [ADR 0005](0005-exclusion-constraint-sobreposicao-de-horarios.md), que troca o
  unique index por uma exclusion constraint sensível ao intervalo real de cada
  consulta.
- `lockForUpdate()` mantém a transação mais longa sob contenção alta — aceitável no
  volume esperado, mas seria um ponto a revisar com muitas confirmações simultâneas
  para o mesmo profissional.
