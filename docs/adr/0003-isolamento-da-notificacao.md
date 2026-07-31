# ADR 0003 — Isolamento da dependência de notificação

## Status
Aceito

## Contexto

Sempre que uma consulta muda de status (confirmada, cancelada ou remarcada), o
paciente precisa ser avisado. O desafio levanta explicitamente a pergunta: *o que
acontece se o serviço de notificação estiver indisponível no momento da confirmação?*

Duas preocupações de design surgem daí:
1. O domínio de agendamento (Actions, regras de transição) não deveria conhecer
   detalhes de **como** a notificação é entregue (e-mail hoje, SMS ou WhatsApp
   amanhã) — só que ela *deve* ser disparada.
2. Uma falha ou lentidão do provedor de e-mail/SMS não pode travar a resposta HTTP de
   uma confirmação, nem, pior, fazer parte da transação de banco que já persistiu a
   mudança de status.

## Decisão

1. **Contrato de domínio**: `App\Domain\Notification\Contracts\AppointmentNotifier`
   define `notifyStatusChanged(Appointment $appointment): void`. As Actions
   (`ConfirmAppointmentAction`, `CancelAppointmentAction`, `RescheduleAppointmentAction`)
   dependem apenas dessa interface, injetada via constructor.
2. **Implementação concreta isolada**: `MailAppointmentNotifier` implementa o
   contrato usando o sistema de `Notification` do Laravel. O binding entre a interface
   e essa implementação vive em um único lugar — `AppServiceProvider::register()`.
   Trocar e-mail por SMS/WhatsApp no futuro significa escrever uma nova classe e
   trocar uma linha nesse binding; nenhuma Action muda.
3. **Assíncrono via fila (Redis)**: `AppointmentStatusChangedNotification` implementa
   `ShouldQueue`. O envio nunca acontece na thread da requisição HTTP.
4. **Disparo depois do commit, nunca dentro da transação**: cada Action chama
   `$this->notifier->notifyStatusChanged(...)` **depois** que `DB::transaction(...)`
   retorna (ou seja, depois do commit bem-sucedido). Se a transação falhar (ex:
   conflito de agenda), a notificação nunca é despachada — não existe o risco de
   avisar o paciente sobre uma mudança de status que na verdade não aconteceu.

Isso responde diretamente à pergunta do desafio: se o Mailpit/SMTP estiver fora do ar,
o job de notificação fica na fila do Redis e o Laravel tenta novamente (`tries=3`,
`backoff=30s`) — a confirmação da consulta já foi persistida e respondida ao usuário
muito antes disso, então a indisponibilidade do canal de notificação nunca é percebida
por quem está confirmando o horário.

## Alternativas consideradas

- **Chamar `Notification::send()` diretamente dentro das Actions, sem interface**: mais
  simples de escrever, mas acopla o domínio de agendamento à API concreta do Laravel
  Notifications e a um canal específico. Um ADR sobre "como isolamos a notificação"
  perderia sentido — não haveria isolamento de fato.
- **Notificação síncrona (sem fila)**: mais simples de depurar, mas viola diretamente a
  pergunta do desafio sobre indisponibilidade do serviço de notificação — uma chamada
  SMTP lenta ou fora do ar bloquearia a resposta de confirmação.
- **Event + Listener do Laravel** (`AppointmentStatusChanged` event, listener
  assíncrono) em vez de chamar o notifier diretamente na Action: arquiteturalmente
  equivalente (o listener também dependeria da interface), mas adiciona uma indireção
  a mais sem benefício claro neste escopo, já que só há um consumidor da mudança de
  status até agora.

## Consequências

**Positivas**
- Zero acoplamento entre regras de negócio de agendamento e o mecanismo de envio.
- Falha do canal de notificação é invisível para a operação principal (confirmar,
  cancelar, remarcar) — resiliência exigida pelo desafio.
- Testável sem side-effects reais: `Notification::fake()` verifica que o job certo foi
  enfileirado, sem depender de um servidor SMTP de verdade
  (`tests/Feature/AppointmentNotificationTest.php`).

**Trade-offs**
- Uma falha permanente do canal (ex: credenciais SMTP inválidas) não é comunicada a
  ninguém além dos logs do worker de fila — não há um mecanismo de alerta operacional
  para "notificações falhando silenciosamente". Ficaria a cargo de observabilidade
  (ex: Laravel Horizon, ou alertas sobre `failed_jobs`) numa evolução futura.
- Se o Redis cair, novas notificações não são enfileiradas até ele voltar (o job
  simplesmente não é despachado com sucesso) — aceitável dado que o Redis também é
  usado para cache/sessão neste sistema, então uma queda dele já afetaria outras
  partes da aplicação.
