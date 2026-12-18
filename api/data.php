<?php
// Tasks, Notes, Calendar, Integrations, Stats, Settings ka ek hi endpoint
require_once __DIR__ . '/../includes/functions.php';
$u = api_auth(); $uid = (int)$u['id']; session_write_close(); $in = input();
$r = $_GET['r'] ?? $in['r'] ?? ''; $a = $in['action'] ?? 'list'; $id = (int)($in['id'] ?? 0);
function q($sql, $p = []) { $s = db()->prepare($sql); $s->execute($p); return $s; }
switch ($r) {
  case 'tasks':
    if ($a === 'add' && trim($in['title'] ?? '')) q('INSERT INTO tasks (user_id,title,due_time) VALUES (?,?,?)', [$uid, trim($in['title']), trim($in['due_time'] ?? '')]);
    if ($a === 'toggle') q('UPDATE tasks SET done=1-done WHERE id=? AND user_id=?', [$id, $uid]);
    if ($a === 'delete') q('DELETE FROM tasks WHERE id=? AND user_id=?', [$id, $uid]);
    json_out(q('SELECT * FROM tasks WHERE user_id=? ORDER BY done, id DESC', [$uid])->fetchAll());
  case 'notes':
    if ($a === 'add' && trim($in['title'] ?? '')) q('INSERT INTO notes (user_id,title,body) VALUES (?,?,?)', [$uid, trim($in['title']), $in['body'] ?? '']);
    if ($a === 'delete') q('DELETE FROM notes WHERE id=? AND user_id=?', [$id, $uid]);
    json_out(q('SELECT * FROM notes WHERE user_id=? ORDER BY id DESC', [$uid])->fetchAll());
  case 'events':
    if ($a === 'add' && trim($in['title'] ?? '') && !empty($in['event_date'])) q('INSERT INTO events (user_id,title,event_date,event_time) VALUES (?,?,?,?)', [$uid, trim($in['title']), $in['event_date'], trim($in['event_time'] ?? '')]);
    if ($a === 'delete') q('DELETE FROM events WHERE id=? AND user_id=?', [$id, $uid]);
    json_out(q('SELECT * FROM events WHERE user_id=? ORDER BY event_date, event_time', [$uid])->fetchAll());
  case 'integrations':
    $n = $in['name'] ?? '';
    if ($a === 'toggle' && $n) {
        $has = q('SELECT 1 FROM user_integrations WHERE user_id=? AND name=?', [$uid, $n])->fetch();
        $has ? q('DELETE FROM user_integrations WHERE user_id=? AND name=?', [$uid, $n]) : q('INSERT INTO user_integrations (user_id,name) VALUES (?,?)', [$uid, $n]);
    }
    json_out(q('SELECT name FROM user_integrations WHERE user_id=?', [$uid])->fetchAll(PDO::FETCH_COLUMN));
  case 'stats':
    $one = fn($sql) => (int)q($sql, [$uid])->fetchColumn();
    json_out([
      'chats' => $one('SELECT COUNT(*) FROM conversations WHERE user_id=?'),
      'messages' => $one('SELECT COUNT(*) FROM messages m JOIN conversations c ON c.id=m.conversation_id WHERE c.user_id=? AND m.role="user"'),
      'tasks_done' => $one('SELECT COUNT(*) FROM tasks WHERE user_id=? AND done=1'),
      'tasks_total' => $one('SELECT COUNT(*) FROM tasks WHERE user_id=?'),
      'notes' => $one('SELECT COUNT(*) FROM notes WHERE user_id=?'),
      'events' => $one('SELECT COUNT(*) FROM events WHERE user_id=? AND event_date>=CURDATE()'),
    ]);
  case 'status':
    json_out(['provider' => 'gemini', 'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'), 'name' => $u['name'], 'email' => $u['email']]);
  case 'clear_chats':
    q('DELETE FROM conversations WHERE user_id=?', [$uid]);
    json_out(['ok' => true]);
}
json_out(['error' => 'Ghalat request'], 400);
