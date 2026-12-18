<?php require_once '_guard.php'; $title='Admin - Users'; ?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>GT-AI Admin</title>
<link rel="stylesheet" href="../public/assets/css/style.css"></head>
<body style="padding:30px"><h2>Users</h2><?php admin_nav(); ?>
<div class="card" style="padding:20px"><table cellpadding="8"><tr><th>ID</th><th>Naam</th><th>Email</th><th>Role</th></tr><?php foreach (db()->query("SELECT * FROM users ORDER BY id DESC") as $r): ?><tr><td><?= $r["id"] ?></td><td><?= e($r["name"]) ?></td><td><?= e($r["email"]) ?></td><td><?= e($r["role"]) ?></td></tr><?php endforeach; ?></table></div></body></html>
