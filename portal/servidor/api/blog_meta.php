<?php
/**
 * blog_meta.php
 * GET → retorna temas, categorias e anos disponíveis
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/db_connect_blog.php';

try {
    // Temas
    $temas = $db_blog->query("
        SELECT t.id, t.descricao,
               COUNT(tp.post_id) AS total
        FROM tema t
        LEFT JOIN (SELECT tp.* FROM tema_post tp JOIN post_visivel v ON v.id = tp.post_id AND v.category_id != 13 AND v.id NOT IN (3, 29)) tp ON tp.tema_id = t.id
        GROUP BY t.id
        ORDER BY t.descricao
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Categorias
    $cats = $db_blog->query("
        SELECT id, name, description, image
        FROM category
        WHERE show_menu = 'Y'
        ORDER BY position
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Anos
    $anos = $db_blog->query("
        SELECT YEAR(post_date) AS ano,
               COUNT(*) AS total
        FROM post_visivel
        WHERE post_date IS NOT NULL AND id NOT IN (3, 29) AND category_id != 13
        GROUP BY ano
        ORDER BY ano DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'temas'      => $temas,
        'categorias' => $cats,
        'anos'       => $anos,
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
