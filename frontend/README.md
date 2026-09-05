# Vitalis Scheduler — Frontend

Vue 3 interface (Composition API, TypeScript, Pinia, Vite) for the
appointments kanban. For a project overview and instructions to run via
Docker, see the [root README](../README.md).

## Running standalone (without Docker)

Prerequisites: Node 20+, backend running (see [backend/README.md](../backend/README.md)).

```bash
npm install
npm run dev
```

Set `VITE_API_BASE_URL` in a local `.env` if the API isn't at
`http://localhost:8000/api` (see `docker-compose.yml` at the root).

## Useful commands

```bash
npm run dev      # development server (Vite)
npm run build    # type-check (vue-tsc) + production build
npm run test     # unit tests (Vitest)
```

## Relevant structure

```
src/components/    UI components (dialogs, cards, badges)
src/composables/   reusable logic (e.g. status presentation)
src/stores/        global state (Pinia): auth, appointments, directory
src/services/      HTTP client (Axios) and API integration
src/router/        routes and authentication guard
```

Business rules, accessibility decisions and details of each screen are
documented in the [root README](../README.md).
