# Natal 2026 — CECAPE

Página de mensagem natalina personalizada para os professores e funcionários do
CECAPE, no tema **Expresso da Gratidão** (azul-noite e dourado).
Cada pessoa recebe por e-mail um link pessoal (`…/natal2026/?t=TOKEN`) que abre
a página com o **vídeo dela**, a **passagem** com o nome dela e as **imagens que
estão na pasta dela**, cada coisa com seu botão de download.
O envio é feito pelo n8n.

Stack: PHP 8.2 + MySQL (HostGator/cPanel), HTML/CSS/JS sem framework.

## Fases do projeto

| Fase | Conteúdo | Situação |
|---|---|---|
| 1 | Banco de dados e estrutura base | entregue |
| 2 | Página natalina (player, galeria, download .zip, logos CECAPE/SEEDUC) | entregue (logos provisórias) |
| 3 | API para o n8n + modelo do e-mail + tela de controle de envio | entregue |
| 4 | Workflow do n8n (JSON importável) | entregue (não testado em um n8n real) |

## Estrutura

```
natal2026/
├── index.php          página personalizada (…/?t=TOKEN)
├── lembranca.php      passagem personalizada com o nome da pessoa (imagem)
├── download.php       .zip com todas as imagens da pessoa
├── admin/organizar.php organiza as pastas de mídia e cadastra as pessoas
├── admin/envios.php   controle de envio dos e-mails
├── api/n8n.php        API usada pelo n8n
├── n8n/               fluxo do n8n para importar (acesso web bloqueado)
├── midia/             uma pasta por pessoa (criada pelo organizador)
├── assets/            css, js, logos (assets/img) e fontes da passagem (assets/fonts)
├── app/               config, banco, relação de pessoas e telas (acesso web bloqueado)
├── email/             modelo do e-mail enviado pelo n8n
├── previa/            capturas de tela de como fica o projeto
├── sql/               schema.sql, exemplo-dados.sql (acesso web bloqueado)
├── logs/              php-error.log               (acesso web bloqueado)
├── .env.example
└── .htaccess
```

## Logos

`assets/img/logo-cecape.png` é a logo oficial. Para incluir a da SEEDUC, envie
`assets/img/logo-seeduc.png`: ela aparece sozinha ao lado da do CECAPE.
Como a logo tem letras verdes, ela sempre fica sobre uma placa clara.

## Passagem

É montada automaticamente para cada pessoa, com o nome ("Profª. Aline") e a
logo do CECAPE, na primeira vez que a página é aberta, e fica guardada em
`midia/<pasta>/lembrancas/`. Se o nome mudar, é refeita sozinha.

- **Não usa foto da pessoa**: a ilustração (árvore de Natal) é igual para todos,
  então não há risco de aparecer a imagem de uma pessoa no nome de outra.
- Para trocar a ilustração por uma foto única (ex.: a cena do trem, sem
  ninguém), envie `assets/img/fundo-passagem.jpg`: vale para todas as passagens.
- Textos e cores ficam em `app/Keepsakes.php`; ao alterar, aumente `VERSION`
  no início do arquivo para refazer todas as passagens.
- Precisa das extensões GD e FreeType do PHP (padrão na HostGator).

Botões da página: **Baixar minha passagem**, **Baixar o vídeo** e
**Baixar todas as imagens (.zip)**.

## Organizar as pastas das pessoas

As pastas com o nome de cada pessoa ("Aline", "Carlão - ok"…) podem estar em
qualquer lugar dentro da pasta do projeto (`assets/`, `midia/` ou outra). Elas
precisam estar **no servidor**: compacte no computador, envie o .zip pelo
Gerenciador de Arquivos e extraia (por exemplo em `midia/`). O organizador leva tudo para
`midia/<pasta-padronizada>/` (sem acento nem espaço) com nomes fixos:

```
midia/aline/
├── video.mp4
├── imagem-01.png … imagem-NN.png   as imagens da pasta, na ordem do nome original
├── thumbs/                         miniaturas (geradas automaticamente)
└── lembrancas/                     passagem (gerada automaticamente)
```

O organizador **não mistura pastas**: cada pessoa recebe só os arquivos que
estavam na pasta com o nome dela. Confira na simulação se cada pasta tem os
arquivos certos antes de organizar.

1. No `.env`, defina `ADMIN_KEY` (uma senha longa).
2. Abra `…/natal2026/admin/organizar.php`, digite a senha e clique em
   **1. Simular**. Nada é alterado: a tela mostra, pessoa por pessoa, cada
   arquivo encontrado e como ele vai ficar, com avisos (⚠️) do que faltou.
3. Estando certo, clique em **2. Organizar de verdade**. Ele move os arquivos,
   atualiza o banco (cria as colunas novas sozinho), cadastra cada pessoa com
   "Prof." / "Profª." e mostra o **link pessoal** de cada uma.
4. Pode rodar de novo sempre que enviar ou corrigir arquivos.

Como os arquivos são reconhecidos: o **vídeo** é qualquer `.mp4` (também
`.mov`, `.m4v`, `.webm`); **todas as imagens** da pasta (jpg, png, webp) entram
na página, sem distinção entre avatar e cena.

Para tirar uma imagem de alguém, apague o arquivo em `midia/<pasta>/` e rode o
organizador de novo.

Pastas com "não fazer" no nome são ignoradas. A relação de pessoas, com o
tratamento de cada uma, está em `app/roster.php`. Depois de organizado, nomes e
tratamentos são corrigidos no banco (`title`, `display_name`), e o **e-mail** de
cada pessoa deve ser preenchido na coluna `email` (necessário para o envio).

## Envio dos e-mails (n8n) sem repetir ninguém

O controle fica no banco (`employees.send_status`) e quem manda nele é o
servidor, não o n8n:

| Situação | Significado |
|---|---|
| `pendente` | ainda não enviado |
| `enviando` | entregue ao n8n; aguardando confirmação |
| `enviado` | n8n confirmou o envio |
| `erro` | n8n avisou que falhou |
| `descadastrado` | não enviar |

A pessoa sai de `pendente` **no instante em que é entregue ao n8n**. Por isso,
rodar o fluxo duas vezes, mudar o limite ou cancelar no meio nunca reenvia para
quem já foi entregue. Se o fluxo parar no meio, quem ficou sem confirmação
aparece como "Em envio" e só volta à fila se você mandar.

**API** (`api/n8n.php`, cabeçalho `X-Webhook-Token` = `N8N_WEBHOOK_TOKEN` do `.env`):

- `GET  ?acao=pendentes&limite=20` — reserva até 20 pessoas e devolve `id`,
  `nome`, `email`, `link`, `assunto` e `html` (e-mail já montado);
- `POST ?acao=enviado` com `{"id": 12}` — confirma o envio;
- `POST ?acao=erro` com `{"id": 12, "erro": "motivo"}` — registra a falha;
- `GET  ?acao=resumo` — totais por situação.

**Fluxo do n8n**: importe `n8n/workflow-envio-natal.json` (menu ⋯ → Import from
file). Depois, nos três nós HTTP, troque `COLE_AQUI_O_N8N_WEBHOOK_TOKEN` pelo
token do `.env` e confira o endereço do site; no nó "Enviar e-mail", escolha a
sua credencial do Gmail. Cada execução envia até 20; execute de novo até a busca
voltar vazia (ou aumente o `limite`, até 100).

Há também `n8n/workflow-envio-natal-com-pausa.json`: envia **um e-mail por vez**,
marca cada um como enviado logo em seguida e espera 8 segundos antes do
próximo. É o mais indicado para o envio real.

**Tela de controle**: `…/natal2026/admin/envios.php` (senha `ADMIN_KEY`) mostra
a situação de cada pessoa e permite marcar como enviado, devolver para pendente
ou colar uma lista de e-mails que já foram enviados.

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
- `employee_images` — N imagens por pessoa (`image_url`, `thumb_url`,
  `caption`, `sort_order`).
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
