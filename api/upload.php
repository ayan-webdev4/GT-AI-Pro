<?php
require_once __DIR__ . '/../includes/functions.php';
api_auth();
$f = $_FILES['file'] ?? null;
if (!$f || $f['error']) json_out(['error' => 'Upload fail (file 2MB se choti ho ya php.ini me upload_max_filesize barhayein)'], 400);
$ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['txt', 'md', 'csv', 'png', 'jpg', 'jpeg', 'pdf'])) json_out(['error' => 'File type allowed nahi'], 400);
if ($f['size'] > 5 * 1024 * 1024) json_out(['error' => 'Max 5MB'], 400);
$name = bin2hex(random_bytes(8)) . '.' . $ext;
move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name);
$text = in_array($ext, ['txt', 'md', 'csv']) ? mb_substr(file_get_contents(UPLOAD_DIR . $name), 0, 8000) : '';
json_out(['name' => $f['name'], 'file' => $name, 'text' => $text]);
