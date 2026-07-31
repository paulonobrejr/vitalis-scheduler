# Guia de deploy (Railway + Vercel)

Deploy não é obrigatório pelo desafio, mas é citado como diferencial. Este guia
assume que você já tem contas gratuitas no [Railway](https://railway.app) e na
[Vercel](https://vercel.com), conectadas à sua conta do GitHub — ambos os passos
abaixo exigem login/autorização que só você pode fazer.

## 1. Backend + Postgres no Railway

1. No painel do Railway, **New Project → Deploy from GitHub repo** e selecione
   `vitalis-scheduler`.
2. Quando o Railway perguntar o **Root Directory** do serviço, defina `backend`
   (o repositório é um monorepo).
3. Em **Settings → Build**, confirme que o **Builder** está como **Nixpacks**
   (não Dockerfile) — o `backend/nixpacks.toml` já define o comando de start
   correto (roda `migrate --force` antes de subir o servidor).
4. Adicione um banco: **New → Database → Add PostgreSQL** dentro do mesmo projeto.
5. No serviço do backend, adicione as variáveis de ambiente (**Variables**):

   ```
   APP_NAME=Vitalis Scheduler
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=                      # gere com: php artisan key:generate --show
   APP_URL=${{RAILWAY_PUBLIC_DOMAIN}}
   DB_CONNECTION=pgsql
   DB_HOST=${{Postgres.PGHOST}}
   DB_PORT=${{Postgres.PGPORT}}
   DB_DATABASE=${{Postgres.PGDATABASE}}
   DB_USERNAME=${{Postgres.PGUSER}}
   DB_PASSWORD=${{Postgres.PGPASSWORD}}
   SESSION_DRIVER=database
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   MAIL_MAILER=log               # ou configure um provedor real (Resend, SES, etc)
   CORS_ALLOWED_ORIGINS=https://<seu-projeto>.vercel.app
   ```

   > Simplificamos para os drivers `database` (sessão/cache/fila) em vez de Redis
   > para não depender de um segundo add-on só para a demo. Se quiser manter
   > paridade total com o ambiente local (Redis), adicione **New → Database →
   > Add Redis** e troque `SESSION_DRIVER`/`CACHE_STORE`/`QUEUE_CONNECTION` para
   > `redis`, apontando `REDIS_HOST`/`REDIS_PORT`/`REDIS_PASSWORD` para as
   > variáveis do plugin Redis do Railway.

6. Rode o seed uma vez, pelo terminal do Railway (**Settings → Deploy → View
   Logs → </> icon** para abrir um shell) ou localmente apontando para o banco
   remoto:

   ```
   php artisan db:seed --force
   ```

7. Se optar por manter filas assíncronas de verdade, crie um **segundo serviço**
   no mesmo projeto Railway, mesmo repositório, mesmo Root Directory, mas com
   **Start Command** customizado: `php artisan queue:work database --sleep=1 --tries=3`.

## 2. Frontend no Vercel

1. **Add New → Project**, importe o repositório `vitalis-scheduler`.
2. Em **Root Directory**, selecione `frontend`.
3. O framework preset "Vite" é detectado automaticamente (`npm run build`,
   saída em `dist/`). O `frontend/vercel.json` já garante o fallback de rotas
   para o Vue Router funcionar em qualquer URL profunda (ex: recarregar a
   página em `/board`).
4. Em **Environment Variables**, adicione:
   ```
   VITE_API_BASE_URL=https://<seu-backend>.up.railway.app/api
   ```
5. Deploy. Depois, volte ao Railway e atualize `CORS_ALLOWED_ORIGINS` com a URL
   final gerada pela Vercel (evita depender de um domínio que só existe depois
   do primeiro deploy).

## 3. Checklist pós-deploy

- [ ] `https://<backend>.up.railway.app/api/auth/login` responde (teste com
      `curl -X POST ... -d '{"email":"recepcao@vitalis.example","password":"password"}'`).
- [ ] O frontend na Vercel consegue logar e listar consultas sem erro de CORS.
- [ ] Atualize os links no `README.md` (seção "Demonstração") com as URLs reais.
