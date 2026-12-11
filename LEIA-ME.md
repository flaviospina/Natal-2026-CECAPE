# Natal 2026 — CECAPE

Página de mensagem natalina personalizada para os funcionários do CECAPE.
Cada pessoa recebe por e-mail um link pessoal (`…/natal2026/?t=TOKEN`) que abre
a página com o **vídeo dela** e o botão para **baixar todas as imagens dela**.
O envio é feito pelo n8n.

Stack: PHP 8.2 + MySQL (HostGator/cPanel), HTML/CSS/JS sem framework.

## Fases do projeto

| Fase | Conteúdo | Situação |
|---|---|---|
| 1 | Banco de dados e estrutura base | entregue |
| 2 | Página natalina (player, galeria, download .zip, logos CECAPE/SEEDUC) | pendente |
| 3 | API para o n8n + modelo do e-mail | pendente |
| 4 | Workflow do n8n (JSON importável) + carga dos funcionários | pendente |

## Estrutura

```
natal2026/
├── index.php          (fase 2) página personalizada
├── assets/            css, js, logos
├── app/               config.php, Database.php   (acesso web bloqueado)
├── sql/               schema.sql, exemplo-dados.sql (acesso web bloqueado)
├── logs/              php-error.log               (acesso web bloqueado)
├── .env.example
└── .htaccess
```

## Banco de dados

- `employees` — 1 linha por funcionário: `full_name`, `email`, `video_url`,
  `token` (link pessoal) e o controle de envio (`send_status`: `pendente`,
  `enviado`, `erro`, `descadastrado`; `send_attempts`, `sent_at`, `send_error`),
  além dos contadores de acesso (`view_count`, `download_count`).
- `employee_images` — N imagens por funcionário (`image_url`, `caption`, `sort_order`).
- `access_logs` — histórico: visualizou, baixou imagens, e-mail enviado/erro.

`video_url` e `image_url` aceitam a URL completa **ou** só o caminho relativo a
`MEDIA_BASE_URL` (ex.: `imagens/maria-silva/01.jpg`). O caminho relativo é o
recomendado: se a pasta mudar de lugar, basta alterar o `.env`.

O `token` fica `NULL` na carga; o sistema gera sozinho (fase 3) antes do envio.

## Como publicar (cPanel)

1. **MySQL Databases**: criar o banco e o usuário, e dar todos os privilégios.
2. **phpMyAdmin** → selecionar o banco → **Importar** → `sql/schema.sql`.
   (Opcional, só para teste: `sql/exemplo-dados.sql`, com dados fictícios.)
3. **Gerenciador de Arquivos**: enviar o .zip do projeto para
   `public_html/natal2026` e extrair.
4. Copiar `.env.example` para `.env` e preencher banco, `BASE_URL`,
   `MEDIA_BASE_URL`, `MEDIA_BASE_PATH` e `N8N_WEBHOOK_TOKEN`.
5. Enviar vídeos e imagens para a pasta de mídia (ex.: `natal2026/midia/`).

## LGPD

Guardamos apenas nome e e-mail funcional, para a finalidade única de entregar a
mensagem de Natal. O link é pessoal e não adivinhável (token aleatório de 32
caracteres). Não registramos IP. Para excluir alguém:
`DELETE FROM employees WHERE email = '...'` (imagens e histórico saem junto).
