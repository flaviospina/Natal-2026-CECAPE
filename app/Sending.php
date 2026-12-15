<?php
// app/Sending.php — controle de envio dos e-mails (usado pela API do n8n e pela tela admin/envios.php)
//
// Estados (coluna employees.send_status):
//   pendente      ainda não enviado
//   enviando      entregue ao n8n para envio; NUNCA é entregue de novo sozinho
//   enviado       n8n confirmou o envio
//   erro          n8n avisou que falhou
//   descadastrado não enviar
//
// A regra que evita e-mail repetido: a pessoa sai de "pendente" no instante em
// que é entregue ao n8n. Se o fluxo parar no meio, ela fica em "enviando" e só
// volta à fila se alguém mandar, na tela admin/envios.php.
declare(strict_types=1);

final class Sending
{
    public const STATUSES = ['pendente', 'enviando', 'enviado', 'erro', 'descadastrado'];

    public function __construct(private PDO $pdo)
    {
        $this->ensureSchema();
    }

    /** Acrescenta o estado "enviando" em bancos criados antes desta versão. */
    private function ensureSchema(): void
    {
        $type = (string) $this->pdo->query(
            "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND COLUMN_NAME = 'send_status'"
        )->fetchColumn();
        if ($type !== '' && !str_contains($type, "'enviando'")) {
            $this->pdo->exec(
                "ALTER TABLE employees MODIFY send_status
                 ENUM('pendente','enviando','enviado','erro','descadastrado') NOT NULL DEFAULT 'pendente'"
            );
        }
    }

    /**
     * Reserva até $limit pessoas pendentes (passam para "enviando") e devolve
     * cada uma com o e-mail já montado.
     */
    public function claim(int $limit): array
    {
        $limit = max(1, min(100, $limit));
        $this->pdo->beginTransaction();
        try {
            $rows = $this->pdo->query(
                "SELECT * FROM employees
                  WHERE active = 1 AND send_status = 'pendente' AND email IS NOT NULL AND email <> ''
                  ORDER BY id LIMIT {$limit} FOR UPDATE"
            )->fetchAll();

            $reserve = $this->pdo->prepare(
                "UPDATE employees
                    SET send_status = 'enviando', send_attempts = send_attempts + 1, send_error = NULL,
                        token = COALESCE(token, :token)
                  WHERE id = :id"
            );
            foreach ($rows as &$row) {
                $newToken = bin2hex(random_bytes(16));
                $reserve->execute(['id' => $row['id'], 'token' => $newToken]);
                $row['token'] = $row['token'] ?: $newToken;
            }
            unset($row);
            $this->pdo->commit();
        } catch (Throwable $ex) {
            $this->pdo->rollBack();
            throw $ex;
        }

        $template = $this->template();
        return array_map(function (array $row) use ($template): array {
            $name = greeting_name($row);
            $link = BASE_URL . '/?t=' . $row['token'];
            return [
                'id'      => (int) $row['id'],
                'nome'    => $name,
                'email'   => trim((string) $row['email']),
                'link'    => $link,
                'assunto' => "{$name}, sua passagem para o Expresso da Gratidão chegou!",
                'html'    => strtr($template, [
                    '{{NOME}}'     => e($name),
                    '{{LINK}}'     => e($link),
                    '{{BASE_URL}}' => e(BASE_URL),
                ]),
            ];
        }, $rows);
    }

    private function template(): string
    {
        $html = (string) file_get_contents(APP_ROOT . '/email/modelo-email.html');
        return ltrim((string) preg_replace('/^\s*<!--.*?-->/s', '', $html));   // tira o comentário de instruções
    }

    /** n8n confirma o resultado de uma pessoa. Só vale para quem está em "enviando". */
    public function finish(int $id, bool $ok, string $error = ''): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE employees
                SET send_status = :status, sent_at = IF(:ok = 1, NOW(), sent_at), send_error = :error
              WHERE id = :id AND send_status IN ('enviando', 'erro')"
        );
        $stmt->execute([
            'status' => $ok ? 'enviado' : 'erro', 'ok' => $ok ? 1 : 0,
            'error'  => $ok ? null : mb_substr($error !== '' ? $error : 'Falha no envio', 0, 500), 'id' => $id,
        ]);
        if ($stmt->rowCount() > 0) {
            log_event($id, $ok ? 'email_enviado' : 'email_erro', $ok ? null : mb_substr($error, 0, 255));
            return true;
        }
        return false;
    }

    /** Ajuste manual (tela de controle): define o estado de várias pessoas. */
    public function setStatus(array $ids, string $status): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === [] || !in_array($status, self::STATUSES, true)) return 0;
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare(
            "UPDATE employees
                SET send_status = ?, send_error = NULL,
                    sent_at = CASE WHEN ? = 'enviado' THEN COALESCE(sent_at, NOW()) WHEN ? = 'pendente' THEN NULL ELSE sent_at END
              WHERE id IN ({$marks})"
        );
        $stmt->execute(array_merge([$status, $status, $status], $ids));
        return $stmt->rowCount();
    }

    /** Marca como enviados os e-mails encontrados num texto colado. Devolve [marcados, não encontrados]. */
    public function markSentByEmails(string $text): array
    {
        preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $m);
        $emails = array_values(array_unique(array_map('mb_strtolower', $m[0])));
        $find = $this->pdo->prepare('SELECT id FROM employees WHERE LOWER(email) = :email');
        $ids = $missing = [];
        foreach ($emails as $email) {
            $find->execute(['email' => $email]);
            $id = $find->fetchColumn();
            $id !== false ? $ids[] = (int) $id : $missing[] = $email;
        }
        $this->setStatus($ids, 'enviado');
        return [count($ids), $missing];
    }

    public function summary(): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        // Quem está sem e-mail é contado à parte ("sem_email"), não como pendente.
        $sql = "SELECT send_status, COUNT(*) AS n FROM employees
                 WHERE active = 1 AND NOT (send_status = 'pendente' AND (email IS NULL OR email = ''))
                 GROUP BY send_status";
        foreach ($this->pdo->query($sql) as $row) {
            $counts[$row['send_status']] = (int) $row['n'];
        }
        $counts['sem_email'] = (int) $this->pdo->query(
            "SELECT COUNT(*) FROM employees WHERE active = 1 AND (email IS NULL OR email = '')"
        )->fetchColumn();
        return $counts;
    }

    public function people(): array
    {
        return $this->pdo->query(
            'SELECT id, full_name, title, display_name, email, token, send_status, send_attempts, sent_at, send_error, view_count
               FROM employees WHERE active = 1 ORDER BY full_name'
        )->fetchAll();
    }
}
