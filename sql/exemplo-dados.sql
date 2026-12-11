-- sql/exemplo-dados.sql
-- Dados FICTÍCIOS só para testar a página. Não importar em produção
-- (ou apagar depois com: DELETE FROM employees WHERE email LIKE '%@exemplo.com.br';)

INSERT INTO employees (full_name, email, video_url, video_poster_url, custom_message) VALUES
('Maria Aparecida da Silva', 'maria.teste@exemplo.com.br', 'videos/maria-silva.mp4', 'videos/maria-silva.jpg', NULL),
('João Carlos Pereira',      'joao.teste@exemplo.com.br',  'videos/joao-pereira.mp4', NULL, 'João, obrigado por mais um ano de dedicação!');

INSERT INTO employee_images (employee_id, image_url, caption, sort_order)
SELECT id, 'imagens/maria-silva/01.jpg', 'Natal CECAPE 2026', 1 FROM employees WHERE email = 'maria.teste@exemplo.com.br'
UNION ALL
SELECT id, 'imagens/maria-silva/02.jpg', NULL, 2 FROM employees WHERE email = 'maria.teste@exemplo.com.br'
UNION ALL
SELECT id, 'imagens/joao-pereira/01.jpg', NULL, 1 FROM employees WHERE email = 'joao.teste@exemplo.com.br';
