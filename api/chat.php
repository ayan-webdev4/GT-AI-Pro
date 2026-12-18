<?php
require_once __DIR__ . '/../includes/functions.php';
$u = api_auth();
$uid = (int)$u['id'];
session_write_close();

$in = input();
$msg = trim($in['message'] ?? '');
$cid = (int)($in['conversation_id'] ?? 0);
$mode = trim($in['mode'] ?? 'default');
if ($msg === '') json_out(['error' => 'Message khali hai'], 400);

if (!$cid) {
    db()->prepare('INSERT INTO conversations (user_id,title) VALUES (?,?)')->execute([$uid, mb_substr($msg, 0, 60)]);
    $cid = (int)db()->lastInsertId();
} else {
    $c = db()->prepare('SELECT id FROM conversations WHERE id=? AND user_id=?');
    $c->execute([$cid, $uid]);
    if (!$c->fetch()) json_out(['error' => 'Conversation nahi mili'], 404);
}

$attach = null;
$file = basename($in['attachment'] ?? '');
if ($file && is_file(UPLOAD_DIR . $file)) {
    $mimes = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'pdf' => 'application/pdf'];
    $m = $mimes[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? null;
    if ($m) $attach = ['mime' => $m, 'data' => base64_encode(file_get_contents(UPLOAD_DIR . $file))];
}

db()->prepare('INSERT INTO messages (conversation_id,role,content) VALUES (?,?,?)')->execute([$cid, 'user', $msg]);

@ini_set('zlib.output_compression', '0');
@ini_set('implicit_flush', '1');
while (ob_get_level() > 0) @ob_end_flush();
header('Content-Type: text/event-stream; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Accel-Buffering: no');

function sse_send(array $data): void {
    echo "data: " . json_encode($data) . "\n\n";
    @flush();
}

sse_send(['conversation_id' => $cid]);

// Detect smart intent if no file attachment
$today = date('Y-m-d');
$intent = $attach ? ['action' => 'chat'] : ai_detect_intent($msg, $today);
$act = $intent['action'] ?? 'chat';

// 1. AUTO IMAGE GENERATION
if ($act === 'image') {
    $prompt = trim($intent['prompt'] ?? $msg);
    sse_send(['status' => '🎨 Tasveer ban rahi hai...']);
    $img = ai_image($prompt);
    if (!empty($img['url'])) {
        $caption = "✨ Yeh rahi aap ki tasveer (**" . $prompt . "**):";
        sse_send(['chunk' => $caption, 'image' => $img['url'], 'prompt' => $prompt]);
        db()->prepare('INSERT INTO messages (conversation_id,role,content) VALUES (?,?,?)')->execute([$cid, 'assistant', $caption . "\n[Generated Image: $prompt]"]);
    } else {
        $err = "⚠️ " . ($img['error'] ?? 'Image generate nahi ho saki.');
        sse_send(['chunk' => $err]);
        db()->prepare('INSERT INTO messages (conversation_id,role,content) VALUES (?,?,?)')->execute([$cid, 'assistant', $err]);
    }
    sse_send(['done' => true]);
    exit;
}

// 2. AUTO TASK ADDITION
if ($act === 'add_task') {
    $title = trim($intent['title'] ?? $msg);
    $due = trim($intent['due_time'] ?? '');
    db()->prepare('INSERT INTO tasks (user_id,title,due_time) VALUES (?,?,?)')->execute([$uid, $title, $due]);
    $reply = "✅ **Task Add Ho Gaya!**\n- **Task:** $title" . ($due ? "\n- **Time:** $due" : "") . "\n\nRight panel mein *Today's Tasks* update kar diya gaya hai.";
    sse_send(['chunk' => $reply, 'refresh' => true]);
    db()->prepare('INSERT INTO messages (conversation_id,role,content) VALUES (?,?,?)')->execute([$cid, 'assistant', $reply]);
    sse_send(['done' => true]);
    exit;
}

// 3. AUTO NOTE SAVING
if ($act === 'add_note') {
    $title = trim($intent['title'] ?? mb_substr($msg, 0, 40));
    $body = trim($intent['body'] ?? $msg);
    db()->prepare('INSERT INTO notes (user_id,title,body) VALUES (?,?,?)')->execute([$uid, $title, $body]);
    $reply = "📝 **Note Save Ho Gaya!**\n- **Title:** $title\n- **Note:** $body\n\nAap isay sidebar ke **Notes** tab mein bhi dekh sakte hain.";
    sse_send(['chunk' => $reply, 'refresh' => true]);
    db()->prepare('INSERT INTO messages (conversation_id,role,content) VALUES (?,?,?)')->execute([$cid, 'assistant', $reply]);
    sse_send(['done' => true]);
    exit;
}

// 4. AUTO CALENDAR EVENT SCHEDULING
if ($act === 'add_event') {
    $title = trim($intent['title'] ?? $msg);
    $edate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $intent['event_date'] ?? '') ? $intent['event_date'] : $today;
    $etime = trim($intent['event_time'] ?? '');
    db()->prepare('INSERT INTO events (user_id,title,event_date,event_time) VALUES (?,?,?,?)')->execute([$uid, $title, $edate, $etime]);
    $reply = "📅 **Calendar Event Schedule Ho Gaya!**\n- **Event:** $title\n- **Date:** $edate" . ($etime ? "\n- **Time:** $etime" : "") . "\n\nSidebar ke **Calendar** section mein save kar diya gaya hai.";
    sse_send(['chunk' => $reply, 'refresh' => true]);
    db()->prepare('INSERT INTO messages (conversation_id,role,content) VALUES (?,?,?)')->execute([$cid, 'assistant', $reply]);
    sse_send(['done' => true]);
    exit;
}

// 5. LIST USER'S TASKS, NOTES & EVENTS
if ($act === 'list_data') {
    $tasks = db()->prepare('SELECT title, due_time, done FROM tasks WHERE user_id=? ORDER BY done, id DESC LIMIT 10');
    $tasks->execute([$uid]);
    $tList = $tasks->fetchAll();

    $events = db()->prepare('SELECT title, event_date, event_time FROM events WHERE user_id=? AND event_date>=CURDATE() ORDER BY event_date LIMIT 5');
    $events->execute([$uid]);
    $eList = $events->fetchAll();

    $notes = db()->prepare('SELECT title FROM notes WHERE user_id=? ORDER BY id DESC LIMIT 5');
    $notes->execute([$uid]);
    $nList = $notes->fetchAll();

    $reply = "📊 **Aap Ka Current Schedule & Data:**\n\n### ✅ Tasks\n";
    $reply .= $tList ? implode("\n", array_map(fn($x) => ($x['done'] ? "- [x] ~~{$x['title']}~~" : "- [ ] **{$x['title']}**") . ($x['due_time'] ? " ({$x['due_time']})" : ""), $tList)) : "- Koi task nahi hai.";
    $reply .= "\n\n### 📅 Upcoming Events\n";
    $reply .= $eList ? implode("\n", array_map(fn($x) => "- **{$x['event_date']}**: {$x['title']}" . ($x['event_time'] ? " ({$x['event_time']})" : ""), $eList)) : "- Koi upcoming event nahi hai.";
    $reply .= "\n\n### 📝 Recent Notes\n";
    $reply .= $nList ? implode("\n", array_map(fn($x) => "- **{$x['title']}**", $nList)) : "- Koi note save nahi hai.";

    sse_send(['chunk' => $reply]);
    db()->prepare('INSERT INTO messages (conversation_id,role,content) VALUES (?,?,?)')->execute([$cid, 'assistant', $reply]);
    sse_send(['done' => true]);
    exit;
}

// 6. NORMAL CHAT OR LIVE GOOGLE SEARCH STREAMING
$personas = [
    'default' => 'Tum GT-AI Pro ho, ek bohat tez, zaheen aur madadgar AI assistant. User jis zubaan (Roman Urdu, Urdu, English) me likhe usi me jawab do. Jawab ko clean Markdown (headings, bullet points, bold, code blocks) me format karo.',
    'coder'   => 'Tum ek Senior Full-Stack Software Engineer ho. Clean, bug-free, production-ready code likho with clear explanation and code blocks.',
    'teacher' => 'Tum ek friendly aur patient Teacher ho. Har concept ko asaan misalon (examples) aur step-by-step points me samjhao.',
    'business'=> 'Tum ek Business & Marketing Strategist ho. Practical, actionable plans, emails, aur growth ideas do.'
];
$sysPrompt = $personas[$mode] ?? $personas['default'];
$useSearch = ($act === 'search');

if ($useSearch) {
    sse_send(['status' => '🔍 Google par taza maloomat search ho rahi hain...']);
}

$h = db()->prepare('SELECT role,content FROM (SELECT * FROM messages WHERE conversation_id=? ORDER BY id DESC LIMIT 12) t ORDER BY id');
$h->execute([$cid]);
$history = array_merge([['role' => 'system', 'content' => $sysPrompt]], $h->fetchAll());

$reply = ai_chat_stream($history, $attach, function ($chunk) {
    sse_send(['chunk' => $chunk]);
}, $useSearch);

db()->prepare('INSERT INTO messages (conversation_id,role,content) VALUES (?,?,?)')->execute([$cid, 'assistant', $reply]);
sse_send(['done' => true]);
exit;
