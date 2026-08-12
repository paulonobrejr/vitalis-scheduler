# Vitalis Scheduler

Módulo de agendamento de consultas para uma healthtech fictícia — API em
PHP/Laravel e interface em Vue 3, construído como desafio técnico de processo
seletivo. Cadastra pacientes e profissionais, agenda consultas e movimenta cada
consulta pelo seu ciclo de vida (Agendada → Confirmada → Em Atendimento →
Realizada, com desvios para Cancelada, Não Compareceu e Remarcada), respeitando
regras de negócio de conflito de agenda, antecedência de cancelamento e
rastreabilidade de remarcação.

![Demonstração: login, agendamento, confirmação, cancelamento e visão restrita do profissional](docs/demo.gif)

> O nome "Vitalis" é fictício, criado apenas para este exercício — ver seção 11 do
> enunciado do desafio.

## Sumário

- [Como rodar](#como-rodar)
- [Contas de demonstração](#contas-de-demonstração)
- [Arquitetura](#arquitetura)
- [Características arquiteturais priorizadas](#características-arquiteturais-priorizadas)
- [Regras de negócio e onde encontrá-las](#regras-de-negócio-e-onde-encontrá-las)
- [Obstáculos discutidos](#obstáculos-discutidos)
- [Testes](#testes)
- [Funcionalidades](#funcionalidades)
- [Demonstração](#demonstração)

## Como rodar

### Opção 1 — Docker (recomendada)

Pré-requisitos: Docker Desktop.

```bash
git clone <url-do-repositorio> healthtech
cd healthtech
cp backend/.env.example backend/.env
docker compose up -d --build
```

Isso sobe 7 serviços: `app` (PHP-FPM), `nginx` (porta 8000), `pgsql` (Postgres,
porta externa **5433** para não colidir com uma instalação local na 5432),
`redis`, `queue` (worker de fila), `mailpit` (captura de e-mails, UI em
`http://localhost:8025`) e `frontend` (Vite dev server, porta 5173).

O container `app` roda migrations e o seed de demonstração automaticamente na
primeira subida (o seed é idempotente — reiniciar o container não duplica dados).

- API: http://localhost:8000/api
- Frontend: http://localhost:5173
- Caixa de e-mail de teste (Mailpit): http://localhost:8025

Para rodar os testes automatizados (ver [Testes](#testes)):

```bash
docker compose exec app php artisan test
```

### Opção 2 — Ambiente nativo (sem Docker)

Pré-requisitos: PHP 8.2+, Composer, Node 20+, PostgreSQL local.

```bash
cd backend
cp .env.example .env
# edite DB_HOST, REDIS_HOST e MAIL_HOST no .env para 127.0.0.1
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve

# em outro terminal, para processar as notificações em fila:
php artisan queue:work

# em outro terminal:
cd frontend
npm install
npm run dev
```

## Contas de demonstração

| Papel | E-mail | Senha |
|---|---|---|
| Recepção (acesso total) | `recepcao@vitalis.example` | `password` |
| Profissional (acesso restrito à própria agenda) | `profissional@vitalis.example` | `password` |

Logado como recepção, o botão "Cadastros" na barra superior leva a `/cadastros`,
onde é possível cadastrar novos pacientes e profissionais pela interface (antes só
possível via API/seed).

## Arquitetura

```
healthtech/
├── backend/        Laravel 13 (PHP 8.4) — API REST
│   ├── app/Domain/         regras de negócio (Actions, Enums, exceptions de domínio)
│   ├── app/Http/           controllers, form requests, resources (camada HTTP)
│   ├── app/Models/         Eloquent models
│   ├── app/Observers/      trilha de auditoria automática
│   ├── app/Policies/       autorização (quem pode ver/mover o quê)
│   └── tests/              Pest — Feature, Unit e Concurrency
├── frontend/       Vue 3 + Composition API + TypeScript + Pinia + Vite
├── docs/adr/       Architecture Decision Records
└── docker-compose.yml
```

O domínio de agendamento vive em `app/Domain/Appointment`: um enum
(`AppointmentStatus`) concentra as transições válidas, e cada transição é uma
`Action` dedicada (`ConfirmAppointmentAction`, `CancelAppointmentAction`, etc) que
carrega a consulta com lock, valida a transição, aplica as regras daquele passo
específico e dispara notificação. Ver [ADR 0001](docs/adr/0001-maquina-de-estados-da-consulta.md).

## Características arquiteturais priorizadas

Dado o domínio (dado de saúde, regra de conflito sob concorrência, trilha de
auditoria obrigatória), as três características priorizadas foram:

1. **Confiabilidade** — o conflito de agenda é resolvido com defesa em profundidade
   (lock pessimista + exclusion constraint no banco, sensível à sobreposição real de
   horários), comprovado por um teste que dispara dois processos reais confirmando o
   mesmo horário simultaneamente ([ADR 0002](docs/adr/0002-concorrencia-no-conflito-de-agenda.md),
   [ADR 0005](docs/adr/0005-exclusion-constraint-sobreposicao-de-horarios.md)).
   Notificações rodam em fila com retry, e nunca são disparadas antes do commit da
   transação.
2. **Segurança** — autenticação real (Sanctum), autorização por papel (Policies),
   minimização de dados sensíveis na API (CPF mascarado para quem não precisa vê-lo
   por completo) ([ADR 0004](docs/adr/0004-autenticacao-e-minimizacao-de-dados-lgpd.md))
   e criptografia do CPF em repouso no banco, com índice cego para manter unicidade e
   busca ([ADR 0006](docs/adr/0006-criptografia-de-cpf-em-repouso.md)).
3. **Manutenibilidade** — regras de negócio isoladas em Actions de domínio,
   independentes de framework HTTP; a dependência de notificação fica atrás de uma
   interface, trocável sem tocar nas regras de agendamento
   ([ADR 0003](docs/adr/0003-isolamento-da-notificacao.md)); histórico de status
   gravado automaticamente por um Observer, não manualmente em cada endpoint.

Performance e escalabilidade foram conscientemente tratadas como secundárias no
código (o volume esperado é baixo) mas são discutidas em
["Obstáculos discutidos"](#obstáculos-discutidos) abaixo, já que o desafio pede
essa reflexão.

## Regras de negócio e onde encontrá-las

| Regra | Onde está implementada |
|---|---|
| Conflito de agenda sob concorrência, incluindo sobreposição parcial de horários | `ConfirmAppointmentAction` + exclusion constraint na migration de `appointments` — [ADR 0002](docs/adr/0002-concorrencia-no-conflito-de-agenda.md) e [ADR 0005](docs/adr/0005-exclusion-constraint-sobreposicao-de-horarios.md) |
| Janela de disponibilidade do profissional | `Practitioner::hasAvailabilityFor()`, usado em `ScheduleAppointmentAction` e `RescheduleAppointmentAction` |
| Cancelamento com antecedência (limite: **24h**, ver justificativa abaixo) | `Appointment::isLateCancellation()` |
| Reagendamento preserva histórico | `RescheduleAppointmentAction` cria uma nova consulta com `rescheduled_from_id` apontando para a original, que vira `Rescheduled` (estado final) em vez de ser sobrescrita |
| Dado sensível / minimização e criptografia em repouso | `PatientResource`, `AppointmentPolicy`, `PatientPolicy`, cast `encrypted` + `cpf_hash` em `Patient` — [ADR 0004](docs/adr/0004-autenticacao-e-minimizacao-de-dados-lgpd.md) e [ADR 0006](docs/adr/0006-criptografia-de-cpf-em-repouso.md) |
| Estados terminais são finais | `AppointmentStatus::transitionsTo()` retorna array vazio para os 4 estados finais |

**Por que 24 horas de antecedência?** É um prazo comum em clínicas para conseguir
realocar o horário vago para outro paciente da lista de espera. O valor é
configurável via `APPOINTMENT_CANCELLATION_NOTICE_HOURS` (`config/appointments.php`)
sem exigir alteração de código.

## Obstáculos discutidos

- **Usuário com baixa familiaridade técnica**: erros de regra de negócio (transição
  inválida, conflito de horário, fora da janela de atendimento) viram exceções de
  domínio com mensagem em português, sem jargão (`InvalidTransitionException`,
  `ScheduleConflictException`, `OutsideAvailabilityException`), exibidas como toast
  no frontend.
- **Usabilidade — "Cancelada" vs. "Não Compareceu"**: cada status tem cor, ícone e
  rótulo próprios (não depende só de cor, para acessibilidade). "Cancelada" mostra
  quem cancelou e o motivo; "Não Compareceu" usa um ícone de alerta distinto. Ver
  `useStatusPresentation.ts` no frontend.
- **Indisponibilidade do serviço de notificação**: discutido e resolvido via fila —
  ver [ADR 0003](docs/adr/0003-isolamento-da-notificacao.md).
- **Duas requisições concorrentes confirmando o mesmo horário**: discutido e
  resolvido — ver [ADR 0002](docs/adr/0002-concorrencia-no-conflito-de-agenda.md).
- **Volume 50x maior de consultas por dia**: parcialmente endereçado — (1) o `queue`
  worker já roda isolado do processo web, então filas de notificação escalam
  horizontalmente adicionando mais workers; (2) `AppointmentController::index` agora
  pagina de verdade (ver tabela de regras de negócio acima), com um teto de `per_page`
  para evitar abuso; falta ainda somar índices adicionais por `scheduled_at`/`status`
  além dos dois já usados no conflito de agenda; (3) leituras de agenda (que são muito
  mais frequentes que escritas de transição de status) se beneficiariam de cache de
  curto prazo por profissional/dia, invalidado nas Actions de transição — não
  implementado.

## Testes

Pest, cobrindo o mínimo exigido (transições de status e conflito de agenda) e além:

```bash
docker compose exec app php artisan test
```

- `tests/Feature/AppointmentTransitionTest.php` — cada transição válida e inválida
  do ciclo de vida, cancelamento com/sem antecedência, remarcação.
- `tests/Feature/AppointmentScheduleConflictTest.php` — confirmar uma consulta que
  sobrepõe parcialmente outra já confirmada (horários diferentes, mesma janela) gera
  conflito; consultas consecutivas sem sobreposição confirmam normalmente.
- `tests/Concurrency/AppointmentConcurrencyTest.php` — dois processos PHP reais
  confirmando o mesmo horário simultaneamente; roda numa suíte à parte porque usa
  `DatabaseTruncation` em vez de `RefreshDatabase` (necessário para que os dados
  fiquem visíveis aos processos filho — ver comentário no arquivo).
- `tests/Feature/PatientDataExposureTest.php` — minimização de CPF por papel,
  bloqueio de cadastro por quem não é recepção, rejeição de requisição não
  autenticada, CPF armazenado cifrado no banco (não em texto simples) e unicidade
  garantida mesmo com ciphertext não-determinístico.
- `tests/Feature/AppointmentAuthorizationTest.php` — profissional só vê e move a
  própria agenda.
- `tests/Feature/AppointmentNotificationTest.php` — a notificação certa é
  enfileirada nas transições relevantes.
- `tests/Feature/AppointmentPaginationTest.php` — listagem de consultas paginada por
  padrão, teto de `per_page`, filtro de múltiplos status separados por vírgula.

## Funcionalidades

- **Ciclo de vida completo da consulta** — Agendada → Confirmada → Em Atendimento →
  Realizada, com desvios para Cancelada, Não Compareceu e Remarcada, e histórico de
  transições gravado automaticamente por um Observer.
- **Prevenção de conflito de agenda sob concorrência real**, incluindo sobreposição
  parcial entre consultas de durações diferentes, arbitrada por uma exclusion
  constraint no banco — ver [ADR 0002](docs/adr/0002-concorrencia-no-conflito-de-agenda.md)
  e [ADR 0005](docs/adr/0005-exclusion-constraint-sobreposicao-de-horarios.md).
- **Cadastro de pacientes e profissionais pela interface** (`/cadastros`), com
  disponibilidade semanal configurável por profissional.
- **Autenticação e autorização por papel** (recepção / profissional), com o
  profissional restrito à própria agenda.
- **Minimização de dados sensíveis na API e criptografia do CPF em repouso**, com
  índice cego para manter unicidade e busca — ver
  [ADR 0004](docs/adr/0004-autenticacao-e-minimizacao-de-dados-lgpd.md) e
  [ADR 0006](docs/adr/0006-criptografia-de-cpf-em-repouso.md).
- **Notificações assíncronas em fila, com retry**, nunca disparadas antes do commit
  da transação — ver [ADR 0003](docs/adr/0003-isolamento-da-notificacao.md).
- **Listagem de consultas paginada**, com filtros por status, profissional e data.
- **Cobertura de testes automatizados** (Pest), incluindo um teste de concorrência
  com processos PHP reais.

## Demonstração

GIF de demonstração: [`docs/demo.gif`](docs/demo.gif) (também embutido no topo
deste README) — cobre login, agendamento, confirmação, cancelamento com motivo,
diferenciação visual no histórico ("Cancelada" vs. "Não Compareceu" vs.
"Remarcada") e a visão restrita do profissional (só a própria agenda). Roteiro
detalhado, caso quiser regravar com mais cenários, em
[`docs/DEMO_SCRIPT.md`](docs/DEMO_SCRIPT.md).

Deploy: guia completo em [`docs/DEPLOY.md`](docs/DEPLOY.md) (Railway + Vercel).
