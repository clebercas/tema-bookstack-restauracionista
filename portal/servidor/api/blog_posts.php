<?php
/**
 * blog_posts.php
 * GET ?limit=9&offset=0&idioma=es&tema=5&ano=2025&busca=texto&categoria=1   (sem idioma: todos)
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/db_connect_blog.php';

$limit     = min((int)($_GET['limit']     ?? 9), 50);
$offset    = (int)($_GET['offset']    ?? 0);
$tema_id   = (int)($_GET['tema']      ?? 0);
$ano       = (int)($_GET['ano']       ?? 0);
$cat_id    = (int)($_GET['categoria'] ?? 0);
$busca     = trim($_GET['busca']      ?? '');
$idioma    = in_array($_GET['idioma'] ?? '', ['pt', 'es'], true) ? $_GET['idioma'] : '';

try {
    $where  = ['p.category_id != 13', 'p.id NOT IN (3, 29)']; // Fora da listagem: categoria Loja e as páginas vazias Home (3) e Loja da Ação (29)
    $params = [];

    if ($idioma) {
        $where[] = 'p.idioma = :idioma';
        $params[':idioma'] = $idioma;
    }
    if ($tema_id) {
        $where[]  = 'p.id IN (SELECT post_id FROM tema_post WHERE tema_id = :tema_id)';
        $params[':tema_id'] = $tema_id;
    }
    if ($ano) {
        $where[]  = 'YEAR(p.post_date) = :ano';
        $params[':ano'] = $ano;
    }
    if ($cat_id) {
        $where[]  = 'p.category_id = :cat_id';
        $params[':cat_id'] = $cat_id;
    }
    if ($busca) {
        $where[]  = '(p.title LIKE :b1 OR p.subtitle LIKE :b2 OR p.content LIKE :b3)';
        $like = '%' . $busca . '%';
        $params[':b1'] = $like;
        $params[':b2'] = $like;
        $params[':b3'] = $like;
    }

    $whereSQL = implode(' AND ', $where);

    // Total
    $stmtCount = $db_blog->prepare("
        SELECT COUNT(*) FROM post_visivel p WHERE {$whereSQL}
    ");
    $stmtCount->execute($params);
    $total = (int)$stmtCount->fetchColumn();

    // Posts
    $stmt = $db_blog->prepare("
        SELECT
            p.id,
            p.title,
            p.subtitle,
            p.post_date,
            p.image,
            p.tags,
            p.category_id,
            p.idioma,
            c.name AS categoria_nome,
            GROUP_CONCAT(IF(p.idioma = 'es', COALESCE(t.descricao_es, t.descricao), t.descricao) ORDER BY t.descricao SEPARATOR ', ') AS temas
        FROM post_visivel p
        LEFT JOIN category c ON c.id = p.category_id
        LEFT JOIN tema_post tp ON tp.post_id = p.id
        LEFT JOIN tema t ON t.id = tp.tema_id
        WHERE {$whereSQL}
        GROUP BY p.id
        ORDER BY p.post_date DESC, p.id DESC
        LIMIT :limit OFFSET :offset
    ");

    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Formata imagem
    foreach ($posts as &$p) {
        if ($p['image']) {
            $p['image_url'] = 'https://blog.acaorestauracionista.com.br/admin-portal-restaura/' . $p['image'];
        } else {
            $p['image_url'] = null;
        }
        // Data legível
        $p['data_br'] = $p['post_date']
            ? date('d/m/Y', strtotime($p['post_date']))
            : null;
        $p['tempo']   = $p['post_date']
            ? tempo_relativo($p['post_date'])
            : null;
    }

    echo json_encode([
        'total'  => $total,
        'offset' => $offset,
        'limit'  => $limit,
        'posts'  => $posts,
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function tempo_relativo(string $data): string {
    $diff = time() - strtotime($data);
    if ($diff < 60)         return 'agora mesmo';
    if ($diff < 3600)       return floor($diff/60) . ' minutos atrás';
    if ($diff < 86400)      return floor($diff/3600) . ' horas atrás';
    if ($diff < 2592000)    return floor($diff/86400) . ' dias atrás';
    if ($diff < 31536000)   return floor($diff/2592000) . ' meses atrás';
    return floor($diff/31536000) . ' anos atrás';
}
