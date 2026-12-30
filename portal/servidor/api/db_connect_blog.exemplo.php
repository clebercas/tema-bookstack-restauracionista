<?php
// Copiar para api/db_connect_blog.php no servidor e preencher. O arquivo verdadeiro tem senha: nunca vai para o Git.
header('Content-Type: application/json; charset=utf-8');
try {
    $db_blog = new PDO('mysql:host=localhost;dbname=BANCO;charset=utf8mb4', 'USUARIO', 'SENHA', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error_log('Blog: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Banco indisponível']);
    exit;
}
