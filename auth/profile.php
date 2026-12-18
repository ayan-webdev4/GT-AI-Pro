<?php
require_once __DIR__ . '/../includes/functions.php';
$u = api_auth();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $n = trim(input()['name'] ?? '');
    if ($n) { db()->prepare('UPDATE users SET name=? WHERE id=?')->execute([$n, $u['id']]); $_SESSION['user']['name'] = $n; }
}
json_out(user());
