# Roteiro para o GIF/vídeo de demonstração (~90 segundos)

Cada passo abaixo foi validado manualmente contra a aplicação rodando via
`docker compose up`. Grave com qualquer ferramenta simples (Xbox Game Bar —
`Win+G` — ScreenToGif, ou similar), navegador em `http://localhost:5173`.

1. **Tela de login** — mostre as duas contas de demonstração listadas.
2. Entre como **recepção** (`recepcao@vitalis.example` / `password`).
3. **Kanban carrega** com as colunas Agendada / Confirmada / Em Atendimento,
   cada card com paciente, profissional e badge de status colorida.
4. Clique em **"+ Agendar consulta"**, selecione um paciente, um profissional e
   um horário futuro dentro do expediente (seg-sex, 08h-18h) → **Agendar**.
   O novo card aparece na coluna Agendada.
5. No card recém-criado, clique **"Confirmada"** → o card se move para a
   coluna Confirmada instantaneamente.
6. Em outro card (Confirmada), clique **"Cancelada"** → preencha o motivo,
   escolha "Paciente" ou "Clínica" → confirme.
7. Vá para a aba **"Histórico"** → mostre a consulta cancelada (com motivo e
   badge "✕ Cancelada") ao lado de uma "⚠ Não Compareceu" — destaque que os
   ícones e cores são diferentes, não só a cor.
8. Clique **"Sair"**, entre como **profissional**
   (`profissional@vitalis.example` / `password`) → mostre que o kanban agora
   só lista a agenda **daquele** profissional (bem menos cards que a visão da
   recepção).
9. (Opcional, mostra o isolamento da notificação) Abra
   `http://localhost:8025` (Mailpit) em outra aba e mostre o e-mail de
   confirmação/cancelamento que chegou de fato, processado pela fila.

Depois de gravar, salve como `docs/demo.gif` (ou link para um vídeo curto) e
atualize a seção "Demonstração" do `README.md` com o link final.
