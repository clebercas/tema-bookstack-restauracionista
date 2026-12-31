<?php
/**
 * blog_post.php
 * GET ?id=123 → post completo
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/db_connect_blog.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { http_response_code(400); echo json_encode(['error' => 'ID obrigatório']); exit; }

try {
    $stmt = $db_blog->prepare("
        SELECT
            p.id, p.title, p.subtitle, p.content,
            p.post_date, p.image, p.tags,
            p.category_id, p.idioma, p.traducao_id,
            c.name AS categoria_nome,
            GROUP_CONCAT(IF(p.idioma = 'es', COALESCE(t.descricao_es, t.descricao), t.descricao) ORDER BY t.descricao SEPARATOR ', ') AS temas
        FROM post_visivel p
        LEFT JOIN category c ON c.id = p.category_id
        LEFT JOIN tema_post tp ON tp.post_id = p.id
        LEFT JOIN tema t ON t.id = tp.tema_id
        WHERE p.id = :id
        GROUP BY p.id
    ");
    $stmt->execute([':id' => $id]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$post) { http_response_code(404); echo json_encode(['error' => 'Post não encontrado']); exit; }

    $post['image_url'] = $post['image'] ? 'https://blog.acaorestauracionista.com.br/admin-portal-restaura/' . $post['image'] : null;
    $post['data_br']   = $post['post_date'] ? date('d/m/Y', strtotime($post['post_date'])) : null;

    // O mesmo artigo no outro idioma, se o público puder vê-lo
    $trad = $db_blog->prepare('SELECT id, title, subtitle, image, idioma FROM post_visivel WHERE id = :t AND category_id != 13');
    $trad->execute([':t' => (int)$post['traducao_id']]);
    $post['traducao'] = $trad->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($post['traducao']) { $post['traducao']['image_url'] = $post['traducao']['image'] ? 'https://blog.acaorestauracionista.com.br/admin-portal-restaura/' . $post['traducao']['image'] : null; unset($post['traducao']['image']); }
    unset($post['traducao_id']);

    // Post anterior e próximo, no mesmo idioma
    $prev = $db_blog->prepare("SELECT id, title FROM post_visivel WHERE (post_date, id) < (:data, :id) AND idioma = :l AND id NOT IN (3, 29) AND category_id != 13 ORDER BY post_date DESC, id DESC LIMIT 1");
    $prev->execute([':id' => $id, ':data' => $post['post_date'], ':l' => $post['idioma']]);
    $post['prev'] = $prev->fetch(PDO::FETCH_ASSOC) ?: null;

    $next = $db_blog->prepare("SELECT id, title FROM post_visivel WHERE (post_date, id) > (:data, :id) AND idioma = :l AND id NOT IN (3, 29) AND category_id != 13 ORDER BY post_date ASC, id ASC LIMIT 1");
    $next->execute([':id' => $id, ':data' => $post['post_date'], ':l' => $post['idioma']]);
    $post['next'] = $next->fetch(PDO::FETCH_ASSOC) ?: null;

    echo json_encode($post, JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
