<?php
require_once __DIR__ . '/../includes/functions.php';
$s = db()->prepare('SELECT * FROM users WHERE email = ?'); $s->execute([trim($_POST['email'] ?? '')]);
$u = $s->fetch();
if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
    header('Location: ../public/dashboard.php');
} else header('Location: ../public/login.php?err=' . urlencode('Email ya password ghalat hai'));
