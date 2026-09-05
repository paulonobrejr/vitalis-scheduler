# ADR 0001 — Máquina de estados da consulta

## Status
Aceito

## Contexto

O ciclo de vida da consulta (Agendada → Confirmada → Em Atendimento → Realizada, com
desvios possíveis para Cancelada, Não Compareceu e Remarcada) precisa impedir
transições inválidas, permitir que cada transição aplique regras próprias (motivo de
cancelamento, criação de consulta ao remarcar, etc.) e manter um histórico de auditoria
sem depender de disciplina manual em cada endpoint.

## Decisão

Três peças, sem dependência externa (`spatie/laravel-model-states` foi considerado e
descartado por adicionar uma camada de abstração desproporcional ao tamanho do
projeto):

1. **`AppointmentStatus`** (enum PHP nativo, backed por string): única fonte de verdade
   sobre transições válidas, via `AppointmentStatus::transitionsTo()`.
2. **Uma Action por transição** (`ConfirmAppointmentAction`, `CancelAppointmentAction`,
   etc, em `app/Domain/Appointment/Actions`): carrega a consulta com lock, valida a
   transição contra o enum (via `TransitionAction`), aplica as regras específicas e
   salva.
3. **`AppointmentObserver`**: grava a entrada no histórico de auditoria comparando o
   status original com o novo, nos eventos `created`/`updated` do Eloquent — nenhuma
   Action precisa se lembrar de gravar o histórico manualmente.

## Consequências

**Positivas**
- Cada Action é uma unidade pequena e testável isoladamente (ver
  `tests/Feature/AppointmentTransitionTest.php`).
- Adicionar uma transição significa tocar em `transitionsTo()` e criar uma nova Action;
  histórico e notificação já funcionam por composição.
- Transição inválida vira `InvalidTransitionException` com mensagem em português, sem
  jargão técnico.

**Trade-offs**
- Sem hooks declarativos de entrada/saída de estado (`onEnter`/`onExit`) — se o número
  de efeitos colaterais por transição crescer muito, a solução própria pode pedir mais
  estrutura.
- Transições vivem em código, não numa tabela de configuração — mudar o fluxo exige
  deploy.
