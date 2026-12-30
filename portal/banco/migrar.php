<?php
/**
 * Mudanças no banco do Blog para o editor da Biblioteca.
 *   php migrar.php BANCO PASTA_MIDIA URL_MIDIA            ensaia, sem gravar
 *   php migrar.php BANCO PASTA_MIDIA URL_MIDIA gravar     grava (guarda antes.json e feed-antes.json aqui)
 *   php migrar.php BANCO PASTA_MIDIA URL_MIDIA desfazer   volta ao estado anterior
 * Rodar como root do servidor (acesso ao MySQL por socket).
 */
[, $banco, $pasta, $url] = $argv + [null, null, null, null];
$acao = $argv[4] ?? 'ensaiar';
if (!$url || !preg_match('/^\w+$/', $banco)) exit("Faltam argumentos.\n");
$db = new PDO("mysql:unix_socket=/var/run/mysqld/mysqld.sock;dbname=$banco;charset=utf8mb4", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$guarda = __DIR__ . "/guardado-$banco";
$tem = function (string $sql) use ($db) { return (bool) $db->query($sql)->fetchColumn(); };
$coluna = fn ($c) => $tem("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='$banco' AND table_name='post' AND column_name='$c'");
$indice = fn ($t, $i) => $tem("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema='$banco' AND table_name='$t' AND index_name='$i'");

if ($acao === 'desfazer') {
    $antes = json_decode(file_get_contents("$guarda/antes.json"), true);
    $troca = $db->prepare('UPDATE post SET content=? WHERE id=? AND MD5(content)=?');
    $n = 0;
    foreach ($antes as $id => $a) { $troca->execute([$a['antes'], $id, $a['md5_depois']]); $n += $troca->rowCount(); }
    echo "Textos devolvidos: $n de " . count($antes) . " (os editados depois ficam como estão)\n";
    $volta = $db->prepare('INSERT IGNORE INTO FeedRSS (id,title,link,description,pubDate,image) VALUES (?,?,?,?,?,?)');
    foreach (json_decode(file_get_contents("$guarda/feed-antes.json"), true) as $f) $volta->execute(array_values($f));
    $db->exec('DROP VIEW IF EXISTS post_visivel');
    if ($indice('tema_post', 'tema_unico')) $db->exec('ALTER TABLE tema_post DROP INDEX tema_unico');
    $db->exec("RENAME TABLE post_bookstack TO post_bookstack_desfeito_" . date('YmdHis'));
    $db->exec('ALTER TABLE post DROP INDEX visivel, DROP COLUMN situacao, DROP COLUMN atualizado_em');
    exit("Desfeito.\n");
}
$gravar = $acao === 'gravar';
$fazer = function (string $oque, string $sql) use ($db, $gravar) { echo ($gravar ? '[feito]  ' : '[ensaio] ') . $oque . "\n"; if ($gravar) $db->exec($sql); };

if ($gravar) {
    if (is_file("$guarda/antes.json")) exit("Já existe $guarda; confira antes de gravar de novo.\n");
    mkdir($guarda, 0700);
    file_put_contents("$guarda/feed-antes.json", json_encode($db->query('SELECT id,title,link,description,pubDate,image FROM FeedRSS ORDER BY id')->fetchAll(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
}

// 1. Imagens embutidas viram arquivos (antes da coluna atualizado_em, para não marcar os artigos como alterados)
$tipos = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
$antes = []; $imagens = 0; $ganho = 0; $falhas = [];
ini_set('pcre.backtrack_limit', '100000000');
foreach ($db->query("SELECT id, content FROM post WHERE content LIKE '%data:image%'") as $p) {
    $novo = preg_replace_callback('~(\bsrc\s*=\s*)(["\'])\s*data:image/[\w.+-]+;base64,([^"\']+)\2~i', function ($m) use ($p, $pasta, $url, $tipos, $gravar, &$imagens, &$falhas) {
        $dados = base64_decode(preg_replace('/\s+|%0A/i', '', $m[3]), true);
        $info = $dados ? @getimagesizefromstring($dados) : false;
        if (!$info || !isset($tipos[$info[2]])) { $falhas[] = $p['id']; return $m[0]; }
        $rel = "app/images/posts/{$p['id']}/texto_" . substr(sha1($dados), 0, 12) . '.' . $tipos[$info[2]];
        if ($gravar) { @mkdir(dirname("$pasta/$rel"), 0775, true); if (file_put_contents("$pasta/$rel", $dados) !== strlen($dados)) throw new RuntimeException("Não gravou $rel"); }
        $imagens++;
        return $m[1] . $m[2] . "$url/$rel" . $m[2];
    }, $p['content']);
    if ($novo === null) throw new RuntimeException('Falha no artigo ' . $p['id']);
    if ($novo !== $p['content']) { $antes[$p['id']] = ['antes' => $p['content'], 'md5_depois' => md5($novo), 'depois' => $novo]; $ganho += strlen($p['content']) - strlen($novo); }
}
echo ($gravar ? '[feito]  ' : '[ensaio] ') . "$imagens imagens embutidas de " . count($antes) . ' artigos viram arquivos; o texto diminui ' . round($ganho / 1024) . " KB\n";
if ($falhas) echo '         Mantidas embutidas (formato não reconhecido): artigos ' . implode(', ', array_unique($falhas)) . "\n";
if ($gravar) {
    file_put_contents("$guarda/antes.json", json_encode(array_map(fn ($a) => ['antes' => $a['antes'], 'md5_depois' => $a['md5_depois']], $antes), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    $db->beginTransaction();
    $troca = $db->prepare('UPDATE post SET content=? WHERE id=? AND MD5(content)=MD5(?)');
    foreach ($antes as $id => $a) { $troca->execute([$a['depois'], $id, $a['antes']]); if ($troca->rowCount() !== 1) throw new RuntimeException("Artigo $id mudou durante a gravação"); }
    $db->commit();
}

// 2. Situação e data da última alteração
if (!$coluna('situacao')) $fazer('post: situação (publicado, agendado, oculto) e data da última alteração',
    "ALTER TABLE post ADD situacao ENUM('publicado','agendado','oculto') NOT NULL DEFAULT 'publicado',
     ADD atualizado_em TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP, ADD INDEX visivel (situacao, post_date)");
// O post_date é gravado na hora de Brasília; o servidor está em UTC.
$fazer('post_visivel: só o que o público pode ver', "CREATE OR REPLACE SQL SECURITY INVOKER VIEW post_visivel AS
    SELECT * FROM post WHERE situacao='publicado' OR (situacao='agendado' AND post_date <= UTC_TIMESTAMP() - INTERVAL 3 HOUR)");

// 3. Ligação com a página da Biblioteca
$fazer('post_bookstack: ligação do artigo com a página', "CREATE TABLE IF NOT EXISTS post_bookstack (
    post_id INT NOT NULL PRIMARY KEY, page_id BIGINT UNSIGNED NOT NULL, marca CHAR(40) NOT NULL COMMENT 'sha1 do artigo no último envio',
    revisao INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'revisão da página no último envio', enviado_em DATETIME NOT NULL, enviado_por VARCHAR(191) NOT NULL,
    UNIQUE KEY pagina_unica (page_id), CONSTRAINT fk_post_bookstack_post FOREIGN KEY (post_id) REFERENCES post (id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// 4. Temas sem repetição
if ($tem('SELECT COUNT(*) FROM (SELECT 1 FROM tema_post GROUP BY post_id, tema_id HAVING COUNT(*)>1) x')) exit("Há temas repetidos; resolver antes.\n");
if (!$indice('tema_post', 'tema_unico')) $fazer('tema_post: o mesmo tema não entra duas vezes', 'ALTER TABLE tema_post ADD UNIQUE KEY tema_unico (post_id, tema_id)');

// 5. RSS: fica a linha mais nova de cada artigo
$sobra = $db->query('SELECT COUNT(*) - COUNT(DISTINCT link) FROM FeedRSS')->fetchColumn();
$fazer("FeedRSS: $sobra linhas repetidas saem", 'DELETE f FROM FeedRSS f JOIN FeedRSS n ON n.link=f.link AND n.id>f.id');
