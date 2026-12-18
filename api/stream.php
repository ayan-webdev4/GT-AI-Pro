<?php
// Streaming chat endpoint (Server-Sent Events)
require_once __DIR__ . '/../includes/functions.php';
$u = api_auth(); $in = input();
$msg = trim($in['message'] ?? ''); $cid = (int)($in['conversation_id'] ?? 0); $regen = !empty($in['regenerate']);
session_write_close();
if ($msg === '' && !$regen) json_out(['error' => 'Message khali hai'], 400);
if ($cid) {
    $c = db()->prepare('SELECT id FROM conversations WHERE id=? AND user_id=?'); $c->execute([$cid, $u['id']]);
    if (!$c->fetch()) json_out(['error' => 'Chat nahi mili'], 404);
} elseif ($regen) json_out(['error' => 'Pehle koi chat shuru karein'], 400);
else { db()->prepare('INSERT INTO conversations (user_id,title) VALUES (?,?)')->execute([$u['id'], mb_substr($msg, 0, 60)]); $cid = (int)db()->lastInsertId(); }

$attach = null; $file = basename($in['attachment'] ?? '');
if ($file && is_file(UPLOAD_DIR . $file)) {
    $mimes = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'pdf' => 'application/pdf'];
    if ($m = $mimes[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? null) $attach = ['mime' => $m, 'data' => base64_encode(file_get_contents(UPLOAD_DIR . $file))];
}
if ($regen) db()->prepare("DELETE FROM messages WHERE conversation_id=? AND role='assistant' ORDER BY id DESC LIMIT 1")->execute([$cid]);
else db()->prepare('INSERT INTO messages (conversation_id,role,content) VALUES (?,?,?)')->execute([$cid, 'user', $msg]);

$personas = [
  'default' => 'Tum GT-AI ho, ek madadgar AI assistant. User jis zubaan me likhe usi me jawab do. Agar user image banane ko kahe to use batayein ke neeche Generate Image button ya left sidebar me Image Studio par click kare.',
  'short'   => 'Bohat mukhtasar jawab do, zyada se zyada 3-4 lines.',
  'teacher' => 'Ustaad ki tarah step by step, asaan misaalon ke saath samjhao.',
  'coder'   => 'Tum expert programmer ho. Saaf code blocks aur mukhtasar wajah do.',
  'urdu'    => 'Hamesha Roman Urdu me jawab do.',
];
$h = db()->prepare('SELECT role,content FROM (SELECT * FROM messages WHERE conversation_id=? ORDER BY id DESC LIMIT 20) t ORDER BY id');
$h->execute([$cid]);
$history = array_merge([['role' => 'system', 'content' => $personas[$in['persona'] ?? 'default'] ?? $personas['default']]], $h->fetchAll());

header('Content-Type: text/event-stream'); header('Cache-Control: no-cache'); header('X-Accel-Buffering: no');
@ini_set('zlib.output_compression', '0'); while (ob_get_level()) ob_end_clean(); ob_implicit_flush(true);
function ev($a) { echo 'data: ' . json_encode($a) . "\n\n"; @flush(); }
ev(['start' => true, 'conversation_id' => $cid]);
$full = ai_stream($history, $regen ? null : $attach, fn($t) => ev(['t' => $t]));
$bad = strpos($full, '⚠️') === 0;
if (!$bad) db()->prepare('INSERT INTO messages (conversation_id,role,content) VALUES (?,?,?)')->execute([$cid, 'assistant', $full]);
ev(['done' => true, 'conversation_id' => $cid, 'error' => $bad]);
