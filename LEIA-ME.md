# Natal 2026 — CECAPE

Página de mensagem natalina personalizada para os professores e funcionários do
CECAPE, no tema **Expresso da Gratidão** (azul-noite e dourado).
Cada pessoa recebe por e-mail um link pessoal (`…/natal2026/?t=TOKEN`) que abre
a página com o **vídeo dela**, o **cartão de Natal** e a **passagem** com o nome
e o avatar dela, cada um com seu botão de download, além do álbum de imagens.
O envio é feito pelo n8n.

Stack: PHP 8.2 + MySQL (HostGator/cPanel), HTML/CSS/JS sem framework.

## Fases do projeto

| Fase | Conteúdo | Situação |
|---|---|---|
| 1 | Banco de dados e estrutura base | entregue |
| 2 | Página natalina (player, galeria, download .zip, logos CECAPE/SEEDUC) | entregue (logos provisórias) |
| 3 | API para o n8n + modelo do e-mail | pendente |
| 4 | Workflow do n8n (JSON importável) + carga dos funcionários | pendente |

## Estrutura

```
natal2026/
├── index.php          página personalizada (…/?t=TOKEN)
├── lembranca.php      cartão de Natal e passagem personalizados (imagem)
├── download.php       .zip com todas as imagens da pessoa
├── admin/organizar.php organiza as pastas de mídia e cadastra as pessoas
├── midia/             uma pasta por pessoa (criada pelo organizador)
├── assets/            css, js, logos (assets/img) e fontes das lembranças (assets/fonts)
├── app/               config, banco, relação de pessoas e telas (acesso web bloqueado)
├── email/             modelo do e-mail enviado pelo n8n
├── previa/            capturas de tela de como fica o projeto
├── sql/               schema.sql, exemplo-dados.sql (acesso web bloqueado)
├── logs/              php-error.log               (acesso web bloqueado)
├── .env.example
└── .htaccess
```

## Logos

`assets/img/logo-cecape.png` é a logo oficial; `simbolo-cecape.png` é só o "C"
colorido (usado no cartão). Para incluir a da SEEDUC, envie
`assets/img/logo-seeduc.png`: ela aparece sozinha ao lado da do CECAPE.
Como a logo tem letras verdes, ela sempre fica sobre uma placa clara.

## Cartão de Natal e passagem

São montados automaticamente para cada pessoa, com o nome ("Profª. Aline") e o
avatar dela, na primeira vez que a página é aberta, e ficam guardados em
`midia/<pasta>/lembrancas/`. Se o nome ou o avatar mudar, são refeitos sozinhos.

- **Foto usada**: o avatar de Natal (`avatar-natal.*`); na falta dele, o avatar
  profissional ou a primeira cena.
- **Para escolher outra foto**: envie para a pasta da pessoa um arquivo chamado
  `fundo-cartao.jpg` e/ou `fundo-passagem.jpg` (pode ser png ou webp).
- A passagem leva a logo do CECAPE no canhoto.
- Textos e cores ficam em `app/Keepsakes.php`; ao alterar, aumente `VERSION`
  no início do arquivo para refazer todas as imagens.
- Precisa das extensões GD e FreeType do PHP (padrão na HostGator).

Botões da página: **Baixar meu cartão de Natal**, **Baixar minha passagem**,
**Baixar o vídeo** e **Baixar tudo de uma vez (.zip)**.

## Organizar as pastas das pessoas

As pastas com o nome de cada pessoa ("Aline", "Carlão - ok"…) podem estar em
qualquer lugar dentro de `assets/` ou `midia/`. O organizador leva tudo para
`midia/<pasta-padronizada>/` (sem acento nem espaço) com nomes fixos:

```
midia/aline/
├── video.mp4
├── avatar-profissional.png     avatar com a roupa do profissional
├── avatar-natal.png            avatar com roupa de Natal
├── cena-01.png … cena-06.png   imagens usadas no vídeo
├── thumbs/                     miniaturas (geradas automaticamente)
└── lembrancas/                 cartão e passagem (gerados automaticamente)
```

1. No `.env`, defina `ADMIN_KEY` (uma senha longa).
2. Abra `…/natal2026/admin/organizar.php`, digite a senha e clique em
   **1. Simular**. Nada é alterado: a tela mostra, pessoa por pessoa, cada
   arquivo encontrado e como ele vai ficar, com avisos (⚠️) do que faltou.
3. Estando certo, clique em **2. Organizar de verdade**. Ele move os arquivos,
   atualiza o banco (cria as colunas novas sozinho), cadastra cada pessoa com
   "Prof." / "Profª." e mostra o **link pessoal** de cada uma.
4. Pode rodar de novo sempre que enviar ou corrigir arquivos.

Como os arquivos são reconhecidos:

- **vídeo**: qualquer `.mp4` (também `.mov`, `.m4v`, `.webm`);
- **avatar de Natal**: imagem com `avatar` + `natal` no nome, ou a única com `natal`;
- **avatar profissional**: imagem com `avatar` (sem `natal`), ou com
  `profissional`/`trabalho`/`uniforme`, ou com apenas o nome da pessoa;
- **cenas**: todas as outras imagens, na ordem do nome.

Se um avatar não for reconhecido, renomeie o arquivo (antes ou depois) para
`avatar-profissional.*` / `avatar-natal.*` e rode o organizador outra vez.

Pastas com "não fazer" no nome são ignoradas. A relação de pessoas, com o
tratamento de cada uma, está em `app/roster.php`. Depois de organizado, nomes e
tratamentos são corrigidos no banco (`title`, `display_name`), e o **e-mail** de
cada pessoa deve ser preenchido na coluna `email` (necessário para o envio).

## Trocar de servidor (itthrive → cecapescs.com.br/natal2026)

O banco guarda só caminhos relativos e o endereço do site é detectado
automaticamente, então a mudança é:

1. Copiar a pasta inteira (com `midia/`) para `public_html/natal2026` no CECAPE.
2. Exportar o banco no phpMyAdmin de origem e importar no de destino.
3. Ajustar o `.env`: dados do banco novo e `BASE_URL=https://cecapescs.com.br/natal2026`.

Os tokens vão junto no banco: os links mudam só o domínio.

## Prévia do link (metatags)

A página traz título, descrição e imagem para a prévia no WhatsApp/e-mail
(`assets/img/og-natal-2026.jpg`, 1200×630), além de `favicon` e ícone para
celular. A imagem usa o endereço de `BASE_URL`.

## Testar com dados fictícios

Importe `sql/exemplo-dados.sql` e abra:

- `…/natal2026/?t=11111111111111111111111111111111` — vídeo e 6 imagens
- `…/natal2026/?t=22222222222222222222222222222222` — recado individual, sem vídeo

(Os arquivos de mídia do exemplo não vão no projeto. Antes do envio real, apague
esses registros: `DELETE FROM employees WHERE email LIKE '%@exemplo.com.br';`)

## Banco de dados

- `employees` — 1 linha por pessoa: `full_name`, `title` (Prof./Profª.),
  `display_name`, `category`, `email`, `media_folder`, `video_url`,
  `token` (link pessoal) e o controle de envio (`send_status`: `pendente`,
  `enviado`, `erro`, `descadastrado`; `send_attempts`, `sent_at`, `send_error`),
  além dos contadores de acesso (`view_count`, `download_count`).
- `employee_images` — N imagens por pessoa (`kind`: avatar profissional, avatar
  de Natal ou cena; `image_url`, `thumb_url`, `caption`, `sort_order`).
- `access_logs` — histórico: visualizou, baixou imagens, e-mail enviado/erro.

`video_url` e `image_url` guardam o caminho relativo à pasta `midia`
(ex.: `aline/video.mp4`). O `token` do link pessoal é gerado pelo organizador.

## Como publicar (cPanel)

1. **MySQL Databases**: criar o banco e o usuário, e dar todos os privilégios.
2. **phpMyAdmin** → selecionar o banco → **Importar** → `sql/schema.sql`.
   (Opcional, só para teste: `sql/exemplo-dados.sql`, com dados fictícios.)
3. **Gerenciador de Arquivos**: enviar o .zip do projeto para
   `public_html/natal2026` e extrair.
4. Copiar `.env.example` para `.env` e preencher o banco, `ADMIN_KEY` e
   `N8N_WEBHOOK_TOKEN`.
5. Enviar as pastas das pessoas e rodar o organizador (seção acima).

## LGPD

Guardamos apenas nome e e-mail funcional, para a finalidade única de entregar a
mensagem de Natal. O link é pessoal e não adivinhável (token aleatório de 32
caracteres). Não registramos IP. Para excluir alguém:
`DELETE FROM employees WHERE email = '...'` (imagens e histórico saem junto).
