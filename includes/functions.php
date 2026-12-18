<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/openai.php';
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function user() { return $_SESSION['user'] ?? null; }
function json_out($data, $code = 200) { http_response_code($code); header('Content-Type: application/json'); echo json_encode($data); exit; }
function input() { return json_decode(file_get_contents('php://input'), true) ?: $_POST; }
function api_auth() { if (!user()) json_out(['error' => 'Login zaroori hai'], 401); return user(); }
