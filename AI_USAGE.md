# Transparência no uso de IA

## Ferramentas utilizadas

- **Claude Code** (Anthropic, modelo Claude Sonnet 5), usado como par de
  desenvolvimento durante todo o desafio: planejamento de arquitetura, geração de
  código (backend, frontend, testes, configuração de Docker) e redação inicial da
  documentação (README, ADRs).

## Como o desafio foi conduzido

Antes de escrever qualquer código, houve uma etapa deliberada de planejamento
conversacional com a IA: leitura do PDF do desafio, discussão de quais pontos
costumam separar uma entrega "correta" de uma entrega "diferenciada" (concorrência de
verdade no conflito de agenda, LGPD implementada e não só citada, isolamento da
notificação, testes de concorrência com processos reais), e só depois disso a
definição da estrutura de pastas, modelo de dados e ordem de execução foi
formalizada em um plano revisado antes da implementação.

## Prompts mais relevantes para as decisões arquiteturais

1. **Prompt inicial de enquadramento**: pedido para ler o desafio e "elaborar a
   solução a nível de estrutura e decisão" antes de codificar, motivado pela
   experiência anterior do candidato de ter perdido uma vaga para outro candidato
   que entregou algo com diferencial real. Esse prompt moldou a decisão de perseguir
   ativamente pontos de diferenciação (autenticação real com papéis, Redis para
   fila/cache, deploy real) em vez de apenas satisfazer os requisitos mínimos.
2. **Rodada de perguntas estruturadas sobre a máquina de estados**: "implementação
   própria (Enum + Actions) ou pacote `spatie/laravel-model-states`?" — a IA
   apresentou o trade-off (biblioteca madura vs. transparência para explicar em 30
   minutos de entrevista ao vivo) e o candidato optou pela implementação própria.
   Essa escolha está documentada e justificada no
   [ADR 0001](docs/adr/0001-maquina-de-estados-da-consulta.md).
3. **Pergunta sobre concorrência**: ao pedir para "pensar em como garantir isso
   mesmo sob concorrência" (texto do próprio desafio), a IA propôs a estratégia de
   duas camadas (lock pessimista + unique index parcial no Postgres) e, criticamente,
   identificou que testar isso de verdade exigiria processos separados, não apenas
   um teste dentro de uma transação — o que levou à suíte `tests/Concurrency` isolada
   com `DatabaseTruncation`. Essa é a decisão técnica mais sofisticada do projeto e
   está detalhada no [ADR 0002](docs/adr/0002-concorrencia-no-conflito-de-agenda.md).

## O que foi gerado por IA e mantido como estava

- Estrutura de migrations, models, factories e o `docker-compose.yml` completo
  (incluindo a correção de um bug real de rede Docker durante o desenvolvimento —
  um container que subiu antes de a rede estar pronta e ficou com a interface de
  rede vazia, resolvido com `--force-recreate`).
- O texto integral dos 4 ADRs e deste `AI_USAGE.md` foi redigido pela IA a partir do
  código efetivamente escrito — não são descrições genéricas, mas explicações do que
  foi implementado, revisadas pelo candidato antes da entrega.
- Componentes Vue (Kanban, diálogos de cancelamento/remarcação/agendamento) foram
  gerados pela IA e mantidos como estavam. A primeira versão do kanban evitava
  drag-and-drop livre para não sugerir visualmente transições que a API
  rejeitaria; numa passada posterior de redesenho visual, o drag-and-drop foi
  reintroduzido (via `vuedraggable`), mas preservando a mesma garantia: o drop
  só é aceito se o status de destino estiver em `available_transitions`
  (calculado pela API), e dispara exatamente a mesma chamada de transição que
  os botões de ação já disparavam — a UI ainda não decide sozinha o que é uma
  transição válida.

## Raciocínio de arquitetura: autoral vs. sugestão de IA validada

**Decisões que vieram do candidato** (a IA apresentou opções, o candidato escolheu):
nível de ambição do projeto (perseguir diferenciais vs. entregar o mínimo sólido),
estrutura de monorepo, uso de Docker como ambiente principal, autenticação real com
papéis em vez de deixar apenas discutida, e Redis para fila/cache em vez do driver
`database`.

**Interpretações de regra de negócio que a IA propôs e que o candidato revisou e
validou antes de aceitar**: a leitura de que a regra "duas consultas confirmadas não
podem se sobrepor" implica que múltiplas consultas **"Agendada"** podem coexistir no
mesmo horário até a confirmação (o conflito só é arbitrado nesse momento) — essa
interpretação não estava explícita no PDF do desafio da mesma forma, foi uma dedução
a partir do texto ("duas requisições tentando *confirmar* o mesmo horário") que muda
o desenho do índice único no banco. Vale ser o primeiro ponto a re-explicar e
defender na entrevista técnica, por ser a decisão de modelagem menos óbvia do
projeto.

O restante das decisões de baixo nível (nomes de classes, organização de pastas
dentro de `app/Domain`, formato exato das mensagens de erro) foi gerado pela IA
dentro dos limites arquiteturais já definidos, e revisado por leitura antes de cada
etapa ser considerada concluída.
