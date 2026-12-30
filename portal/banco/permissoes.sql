-- Usuário do banco para o módulo editor-do-blog: só o que ele precisa. Rodar depois do migrar.php.
-- Trocar BANCO e SENHA; a mesma senha vai para o .env da Biblioteca (BLOG_DB_PASSWORD).
CREATE USER 'blog_editor'@'localhost' IDENTIFIED BY 'SENHA';
GRANT SELECT, INSERT, UPDATE ON BANCO.post           TO 'blog_editor'@'localhost';
GRANT SELECT, INSERT, UPDATE ON BANCO.post_bookstack TO 'blog_editor'@'localhost';
GRANT SELECT, INSERT, DELETE ON BANCO.tema_post      TO 'blog_editor'@'localhost';
GRANT SELECT                 ON BANCO.post_visivel   TO 'blog_editor'@'localhost';
GRANT SELECT                 ON BANCO.category       TO 'blog_editor'@'localhost';
GRANT SELECT                 ON BANCO.tema           TO 'blog_editor'@'localhost';
