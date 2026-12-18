<?php
require_once __DIR__ . '/../includes/functions.php';
$u = api_auth(); session_write_close();
if (isset($_GET['id'])) {
    $s = db()->prepare('SELECT m.role,m.content FROM messages m JOIN conversations c ON c.id=m.conversation_id WHERE c.id=? AND c.user_id=? ORDER BY m.id');
    $s->execute([(int)$_GET['id'], $u['id']]);
    json_out($s->fetchAll());
}
$s = db()->prepare('SELECT id,title,created_at FROM conversations WHERE user_id=? ORDER BY id DESC LIMIT 50');
$s->execute([$u['id']]);
json_out($s->fetchAll());
