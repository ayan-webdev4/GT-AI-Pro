<?php
require_once __DIR__ . '/secrets.php';
require_once __DIR__ . '/database.php';
if (session_status() === PHP_SESSION_NONE) session_start();
define('APP_NAME', 'GT-AI');
define('UPLOAD_DIR', __DIR__ . '/../public/uploads/');
