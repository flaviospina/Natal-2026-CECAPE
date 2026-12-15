-- sql/schema.sql
-- Natal 2026 CECAPE — mensagens natalinas personalizadas
-- Importar no phpMyAdmin (aba Importar). Idempotente: pode rodar mais de uma vez.

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- Funcionários: 1 linha por pessoa. Guarda o vídeo, o link pessoal (token)
-- e o controle de envio usado pelo n8n.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS employees (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name        VARCHAR(150) NOT NULL,
    title            VARCHAR(10)  NULL,          -- 'Prof.' / 'Profª.' (professores)
    display_name     VARCHAR(80)  NULL,          -- como a pessoa é chamada na página
    category         ENUM('professor','funcionario') NULL,
    -- Opcional no cadastro: quem estiver sem e-mail não entra no envio.
    email            VARCHAR(190) NULL,
    -- Token do link pessoal (…/?t=TOKEN). Deixe NULL ao importar:
    -- o sistema gera automaticamente (32 caracteres aleatórios).
    token            CHAR(32)     NULL,
    -- Pasta da pessoa dentro de midia/ (preenchida pelo admin/organizar.php).
    media_folder     VARCHAR(120) NULL,
    -- Endereço do vídeo da pessoa: URL completa ou caminho relativo a MEDIA_BASE_URL.
    video_url        VARCHAR(500) NULL,
    video_poster_url VARCHAR(500) NULL,          -- capa do player (opcional)
    custom_message   TEXT         NULL,          -- recado individual (opcional)
    active           TINYINT(1)   NOT NULL DEFAULT 1,

    -- Controle de envio (n8n)
    send_status      ENUM('pendente','enviando','enviado','erro','descadastrado') NOT NULL DEFAULT 'pendente',
    send_attempts    TINYINT UNSIGNED NOT NULL DEFAULT 0,
    sent_at          DATETIME     NULL,
    send_error       VARCHAR(500) NULL,

    -- Acompanhamento de acesso
    first_viewed_at  DATETIME     NULL,
    last_viewed_at   DATETIME     NULL,
    view_count       INT UNSIGNED NOT NULL DEFAULT 0,
    download_count   INT UNSIGNED NOT NULL DEFAULT 0,

    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_employees_email (email),
    UNIQUE KEY uq_employees_token (token),
    UNIQUE KEY uq_employees_media_folder (media_folder),
    KEY idx_employees_send (active, send_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Imagens de cada funcionário: N linhas por pessoa.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS employee_images (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id  INT UNSIGNED NOT NULL,
    kind         ENUM('avatar_profissional','avatar_natal','cena') NOT NULL DEFAULT 'cena',
    -- URL completa ou caminho relativo a MEDIA_BASE_URL.
    image_url    VARCHAR(500) NOT NULL,
    thumb_url    VARCHAR(500) NULL,              -- miniatura usada na página
    caption      VARCHAR(150) NULL,
    sort_order   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,

    KEY idx_images_employee (employee_id, sort_order),
    CONSTRAINT fk_images_employee
        FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Histórico de eventos (quem, quando, o quê). Sem IP: não é necessário aqui.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS access_logs (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id  INT UNSIGNED NOT NULL,
    event        ENUM('visualizou','baixou_imagens','email_enviado','email_erro','descadastrou') NOT NULL,
    detail       VARCHAR(255) NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    KEY idx_logs_employee (employee_id, created_at),
    KEY idx_logs_event (event, created_at),
    CONSTRAINT fk_logs_employee
        FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
