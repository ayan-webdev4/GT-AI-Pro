<?php require_once '_guard.php'; $title='Admin - Settings'; ?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>GT-AI Admin</title>
<link rel="stylesheet" href="../public/assets/css/style.css"></head>
<body style="padding:30px"><h2>Settings</h2><?php admin_nav(); ?>
<div class="card" style="padding:20px">
<p>AI Provider: <b>Google Gemini (Ultra-Fast Real-Time Streaming)</b></p>
<p>Model: <b><?= e(env("GEMINI_MODEL","gemini-3.5-flash-lite")) ?></b></p>
<p>Gemini API key: <b><?= env("GEMINI_API_KEY") ? "Set hai (Active)" : "Set nahi hai (.env me GEMINI_API_KEY dalein)" ?></b></p>
<p>Tabdeeli ke liye <code>GT-AI/.env</code> file edit karein.</p>
</div></body></html>
