<?php require_once '_guard.php'; $title='Admin - Analytics'; ?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>GT-AI Admin</title>
<link rel="stylesheet" href="../public/assets/css/style.css"></head>
<body style="padding:30px"><h2>Analytics</h2><?php admin_nav(); ?>
<div class="card" style="padding:20px"><?php foreach (["users"=>"Users","conversations"=>"Chats","messages"=>"Messages"] as $t=>$l): ?><p><?= $l ?>: <b><?= db()->query("SELECT COUNT(*) FROM $t")->fetchColumn() ?></b></p><?php endforeach; ?></div></body></html>
