<?php
require_once __DIR__ . '/../includes/functions.php';
if ((user()['role'] ?? '') !== 'admin') { http_response_code(403); exit('Sirf admin ke liye'); }
function admin_nav() { echo '<p><a href="index.php">Home</a> | <a href="users.php">Users</a> | <a href="analytics.php">Analytics</a> | <a href="settings.php">Settings</a> | <a href="../public/dashboard.php">App</a></p>'; }
