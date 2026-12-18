<?php
require_once __DIR__ . '/../includes/functions.php';
$name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? ''); $pw = $_POST['password'] ?? '';
if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 6)
    { header('Location: ../public/register.php?err=' . urlencode('Sab fields sahi bharein')); exit; }
$c = db()->prepare('SELECT id FROM users WHERE email = ?'); $c->execute([$email]);
if ($c->fetch()) { header('Location: ../public/register.php?err=' . urlencode('Email pehle se maujood hai')); exit; }
$first = db()->query('SELECT COUNT(*) FROM users')->fetchColumn() == 0;   // pehla user admin banta hai
db()->prepare('INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)')
    ->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT), $first ? 'admin' : 'user']);
header('Location: ../public/login.php');
