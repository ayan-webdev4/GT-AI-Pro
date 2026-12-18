<?php
require_once __DIR__ . '/../includes/functions.php';
api_auth(); $p = trim(input()['prompt'] ?? '');
if (!$p) json_out(['error' => 'Pehle box me likhein ke kaisi image chahiye'], 400);
json_out(ai_image($p));
