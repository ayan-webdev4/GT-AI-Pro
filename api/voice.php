<?php
require_once __DIR__ . '/../includes/functions.php';
api_auth();
$f = $_FILES['audio'] ?? null;
if (!$f || $f['error']) json_out(['error' => 'Audio nahi mili'], 400);
$mime = explode(';', $f['type'] ?: 'audio/webm')[0];
$t = ai_transcribe($f['tmp_name'], $mime);
json_out($t ? ['text' => $t] : ['error' => 'Awaaz text me nahi badli. Chrome me mic use karein.']);
