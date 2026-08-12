# Vitalis Scheduler — Frontend

Interface em Vue 3 (Composition API, TypeScript, Pinia, Vite) para o
kanban de consultas. Para visão geral do projeto e instruções de execução via
Docker, veja o [README raiz](../README.md).

## Executando isoladamente (sem Docker)

Pré-requisitos: Node 20+, backend rodando (ver [backend/README.md](../backend/README.md)).

```bash
npm install
npm run dev
```

Configure `VITE_API_BASE_URL` em um `.env` local caso a API não esteja em
`http://localhost:8000/api` (ver `docker-compose.yml` na raiz).

## Comandos úteis

```bash
npm run dev      # servidor de desenvolvimento (Vite)
npm run build    # type-check (vue-tsc) + build de produção
npm run test     # testes unitários (Vitest)
```

## Estrutura relevante

```
src/components/    componentes de UI (diálogos, cards, badges)
src/composables/   lógica reutilizável (ex.: apresentação de status)
src/stores/        estado global (Pinia): auth, appointments, directory
src/services/      cliente HTTP (Axios) e integração com a API
src/router/        rotas e guard de autenticação
```

Regras de negócio, decisões de acessibilidade e detalhes de cada tela estão
documentados no [README raiz](../README.md).
