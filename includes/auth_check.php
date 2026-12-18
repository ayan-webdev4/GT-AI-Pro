<?php
require_once __DIR__ . '/functions.php';
if (!user()) { header('Location: login.php'); exit; }
