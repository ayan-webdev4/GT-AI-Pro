<?php
require_once __DIR__ . '/../includes/functions.php';
header('Location: ' . (user() ? 'dashboard.php' : 'login.php'));
