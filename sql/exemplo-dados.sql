-- sql/exemplo-dados.sql
-- Dados FICTÍCIOS só para testar a página. Não importar em produção
-- (ou apagar depois com: DELETE FROM employees WHERE email LIKE '%@exemplo.com.br';)
--
-- Links de teste:
--   …/natal2026/?t=11111111111111111111111111111111   (Maria: vídeo + 6 imagens)
--   …/natal2026/?t=22222222222222222222222222222222   (João: recado individual, sem vídeo)

SET NAMES utf8mb4;

INSERT INTO employees (full_name, email, token, video_url, video_poster_url, custom_message) VALUES
('Maria Aparecida da Silva', 'maria.teste@exemplo.com.br', '11111111111111111111111111111111',
 'videos/maria-silva.mp4', 'videos/maria-silva.jpg', NULL),
('João Carlos Pereira', 'joao.teste@exemplo.com.br', '22222222222222222222222222222222',
 NULL, NULL, 'João, obrigado por mais um ano de dedicação!');

INSERT INTO employee_images (employee_id, image_url, caption, sort_order)
SELECT id, 'imagens/maria-silva/01.jpg', 'Cartão de Natal', 1 FROM employees WHERE email = 'maria.teste@exemplo.com.br'
UNION ALL SELECT id, 'imagens/maria-silva/02.jpg', NULL, 2 FROM employees WHERE email = 'maria.teste@exemplo.com.br'
UNION ALL SELECT id, 'imagens/maria-silva/03.jpg', NULL, 3 FROM employees WHERE email = 'maria.teste@exemplo.com.br'
UNION ALL SELECT id, 'imagens/maria-silva/04.jpg', NULL, 4 FROM employees WHERE email = 'maria.teste@exemplo.com.br'
UNION ALL SELECT id, 'imagens/maria-silva/05.jpg', NULL, 5 FROM employees WHERE email = 'maria.teste@exemplo.com.br'
UNION ALL SELECT id, 'imagens/maria-silva/06.jpg', NULL, 6 FROM employees WHERE email = 'maria.teste@exemplo.com.br'
UNION ALL SELECT id, 'imagens/joao-pereira/01.jpg', NULL, 1 FROM employees WHERE email = 'joao.teste@exemplo.com.br';
