# ADR 0001 — Máquina de estados da consulta

## Status
Aceito

## Contexto

O ciclo de vida da consulta (Agendada → Confirmada → Em Atendimento → Realizada, com
desvios possíveis para Cancelada, Não Compareceu e Remarcada) precisa ser modelado de
forma que:

- transições inválidas sejam impossíveis de acontecer por acidente (ex: mover uma
  consulta "Realizada" de volta para "Agendada");
- cada transição possa aplicar regras próprias (ex: cancelamento precisa registrar
  motivo e iniciador; remarcação precisa criar uma nova consulta vinculada);
- o comportamento seja fácil de testar isoladamente e de explicar a terceiros.

Duas abordagens foram avaliadas: usar um pacote de terceiros especializado em máquinas
de estado para Eloquent (ex: `spatie/laravel-model-states`), ou implementar uma solução
própria e enxuta.

## Decisão

Implementamos a máquina de estados com **três peças**, sem dependência externa:

1. **`AppointmentStatus`** (enum PHP nativo, backed por string): concentra a única
   fonte de verdade sobre quais transições são válidas, via
   `AppointmentStatus::transitionsTo()`. Nenhum outro lugar do código decide isso.
2. **Uma Action por transição** (`ConfirmAppointmentAction`, `CancelAppointmentAction`,
   etc, em `app/Domain/Appointment/Actions`): cada uma carrega a consulta com lock,
   valida a transição contra o enum, aplica as regras específicas daquela transição e
   salva. Nenhuma Action sabe validar transições sozinha — todas delegam para o enum
   via uma classe base (`TransitionAction`).
3. **`AppointmentObserver`**: grava a entrada no histórico de auditoria automaticamente
   comparando o status original com o novo, no evento `created`/`updated` do Eloquent.
   Isso significa que **nenhuma Action precisa se lembrar de gravar o histórico** — é
   estruturalmente impossível mudar o status sem deixar rastro.

## Alternativas consideradas

- **`spatie/laravel-model-states`**: biblioteca madura, usada em produção por muitos
  projetos Laravel. Descartada porque adiciona uma camada de abstração (classes de
  estado, transições como objetos de primeira classe, resolução via config) que exige
  familiaridade prévia para navegar durante os 30 minutos de alinhamento técnico. Uma
  implementação própria de ~30 linhas por Action é mais fácil de abrir e explicar linha
  a linha ao vivo.
- **Enum sozinho, sem Actions**: validar a transição diretamente no controller antes de
  fazer `$appointment->update(['status' => ...])`. Descartado porque cada endpoint
  acabaria duplicando a lógica de lock, validação e efeitos colaterais (notificar,
  registrar motivo de cancelamento, criar consulta de remarcação).
- **Coluna de histórico preenchida manualmente em cada Action**: mais explícito, porém
  frágil — bastaria uma nova Action esquecer a chamada para o histórico ficar
  incompleto. O Observer elimina essa classe inteira de bug.

## Consequências

**Positivas**
- Cada Action é uma unidade pequena e testável isoladamente (ver
  `tests/Feature/AppointmentTransitionTest.php`).
- Adicionar um novo status ou transição significa tocar em um único método
  (`transitionsTo()`) e criar uma nova Action — o resto do sistema (histórico,
  notificação) já funciona por composição.
- Erros de transição inválida viram uma exceção de domínio
  (`InvalidTransitionException`) com mensagem em português, sem jargão técnico,
  atendendo ao obstáculo de usabilidade do desafio.

**Trade-offs**
- Não temos "hooks" declarativos de entrada/saída de estado como algumas bibliotecas
  oferecem (ex: `onEnter`, `onExit`) — se o número de efeitos colaterais por transição
  crescer muito, a solução própria pode começar a pedir mais estrutura.
- A validação de transições vive em código, não em uma tabela de configuração —
  alterar o fluxograma do ciclo de vida exige deploy, não apenas configuração.
