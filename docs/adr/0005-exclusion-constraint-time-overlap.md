# ADR 0005 — Exclusion constraint para sobreposição real de horários

## Status
Aceito — substitui a estratégia de banco descrita na [ADR 0002](0002-concorrencia-no-conflito-de-agenda.md), cujo trade-off ("consultas com durações diferentes que se sobrepõem parcialmente não são pegas pelo unique index") fica resolvido por esta decisão.

## Contexto

A ADR 0002 estabeleceu a defesa em profundidade contra conflito de agenda sob concorrência: checagem otimista com `lockForUpdate()` + unique index parcial no Postgres como árbitro final. Esse unique index, porém, comparava apenas `(practitioner_id, scheduled_at)` — ou seja, só pegava duas consultas confirmadas com o **mesmo instante de início exato**.

Isso deixava passar um caso real: uma consulta de 45 minutos às 10:00 (10:00–10:45) e outra de 30 minutos às 10:20 (10:20–10:50) têm `scheduled_at` diferentes, mas se sobrepõem por 25 minutos. O unique index não via conflito nenhum entre elas.

## Decisão

Trocar o unique index por uma **exclusion constraint do Postgres**, usando a extensão `btree_gist` para poder combinar, num mesmo índice GiST, igualdade sobre `practitioner_id` (tipo inteiro) com sobreposição de intervalo (`&&`) sobre o range de tempo real de cada consulta:

```sql
CREATE EXTENSION IF NOT EXISTS btree_gist;

ALTER TABLE appointments
ADD CONSTRAINT appointments_practitioner_active_slot_excl
EXCLUDE USING gist (
    practitioner_id WITH =,
    tsrange(scheduled_at, scheduled_at + (duration_minutes * interval '1 minute'), '[)') WITH &&
)
WHERE (status IN ('confirmed', 'in_progress'));
```

O range é construído como `[)` (fechado no início, aberto no fim) de propósito: duas consultas consecutivas (10:00–10:30 e 10:30–11:00) não devem ser consideradas sobrepostas.

A checagem otimista em `ConfirmAppointmentAction` (a primeira camada, com `lockForUpdate()`) muda de uma comparação de igualdade (`scheduled_at = ?`) para a mesma lógica de sobreposição de intervalos usada pela constraint: `inicio1 < fim2 AND inicio2 < fim1`. O `catch` em torno do `save()` passa a capturar `\Illuminate\Database\QueryException` (em vez de só `UniqueConstraintViolationException`) e inspeciona o SQLSTATE retornado pelo Postgres — `23P01` (`exclusion_violation`, o código específico para constraints `EXCLUDE`) ou `23505` (`unique_violation`, mantido por segurança caso alguma constraint unique continue existindo em outro lugar) — antes de traduzir para `ScheduleConflictException`. Qualquer outro erro de banco é relançado sem tradução.

## Alternativas consideradas

- **Manter o unique index e mover a checagem de sobreposição só para a aplicação**: perderia a garantia de "o banco é o árbitro final" que a ADR 0002 valoriza — um bug futuro na checagem otimista voltaria a poder gerar duas consultas confirmadas sobrepostas.
- **Coluna gerada armazenando o range (`tsrange` materializado) em vez de expressão inline na constraint**: adicionaria uma coluna redundante (derivável de `scheduled_at` + `duration_minutes`) só para simplificar a leitura do SQL da migration; a expressão inline evita esse dado duplicado ao custo de uma linha de SQL um pouco mais densa.

## Consequências

**Positivas**
- Cobre o caso real de sobreposição parcial entre consultas de durações diferentes, não só o mesmo horário de início.
- Continua sendo uma garantia de banco, não só de aplicação — mesma robustez da estratégia original.
- O teste de concorrência real (`tests/Concurrency/AppointmentConcurrencyTest.php`) continua válido sem alteração, porque duas consultas no mesmo `scheduled_at` exato também se sobrepõem no novo modelo.

**Trade-offs**
- Exige a extensão `btree_gist` habilitada no Postgres (`CREATE EXTENSION IF NOT EXISTS`, incluída na própria migration — a imagem oficial `postgres:16-alpine` usada no `docker-compose.yml` já traz os módulos contrib compilados, então não é necessário nenhum pacote adicional).
- O SQLSTATE de violação de exclusion constraint (`23P01`) é diferente do de unique constraint (`23505`); o código de tratamento de erro em `ConfirmAppointmentAction` precisou passar a inspecionar o SQLSTATE diretamente em vez de depender só do tipo de exceção que o Laravel lança automaticamente (que hoje só mapeia violação de unique constraint).
- **Descoberto ao rodar `tests/Concurrency/AppointmentConcurrencyTest.php` repetidamente contra Postgres real**: uma exclusion constraint via GiST é mais sujeita a deadlock entre duas transações concorrentes do que um unique index simples (a checagem de sobreposição no índice GiST pode fazer as duas transações travarem uma na outra - SQLSTATE `40P01`, "deadlock detected"). O Postgres resolve escolhendo uma das duas como "vítima" e abortando-a. Mitigado passando `3` tentativas para `DB::transaction()` em `ConfirmAppointmentAction` — o detector de erro de concorrência do Laravel (`Illuminate\Database\ConcurrencyErrorDetector`) já reconhece a mensagem "deadlock detected" do Postgres e reexecuta a closure automaticamente; na nova tentativa, a consulta vencedora já está visível como confirmada, e a checagem otimista devolve o conflito pela via normal.
