# ADR 0003 — Isolamento da dependência de notificação

## Status
Aceito

## Contexto

Sempre que uma consulta muda de status, o paciente precisa ser avisado. O domínio de
agendamento não deveria conhecer o canal de entrega (e-mail hoje, SMS ou WhatsApp
amanhã), e uma falha ou lentidão do provedor de e-mail não pode travar a resposta HTTP
nem fazer parte da transação de banco que já persistiu a mudança de status.

## Decisão

1. **Contrato de domínio**: `App\Domain\Notification\Contracts\AppointmentNotifier`
   define `notifyStatusChanged(Appointment $appointment): void`. As Actions dependem só
   dessa interface, injetada via constructor.
2. **Implementação isolada**: `MailAppointmentNotifier` implementa o contrato via
   `Notification` do Laravel. O binding vive só em `AppServiceProvider::register()` —
   trocar o canal significa escrever uma nova classe e trocar uma linha.
3. **Assíncrono via fila (Redis)**: `AppointmentStatusChangedNotification` implementa
   `ShouldQueue`; o envio nunca acontece na thread da requisição HTTP.
4. **Disparo depois do commit**: cada Action chama `notifyStatusChanged(...)` depois
   que `DB::transaction(...)` retorna. Se a transação falhar, a notificação nunca é
   despachada.

Se o SMTP estiver fora do ar, o job fica na fila do Redis e tenta de novo (`tries=3`,
`backoff=30s`) — a confirmação já foi persistida e respondida bem antes disso.

## Consequências

**Positivas**
- Zero acoplamento entre regras de agendamento e mecanismo de envio.
- Falha do canal de notificação é invisível para confirmar/cancelar/remarcar.
- Testável sem side-effects reais: `Notification::fake()` verifica que o job certo foi
  enfileirado (`tests/Feature/AppointmentNotificationTest.php`).

**Trade-offs**
- Uma falha permanente do canal (ex: credenciais SMTP inválidas) só aparece nos logs do
  worker — não há alerta operacional para "notificações falhando silenciosamente".
- Se o Redis cair, notificações não são enfileiradas até ele voltar — aceitável já que
  o Redis também serve cache/sessão, então uma queda dele já afetaria outras partes da
  aplicação.
