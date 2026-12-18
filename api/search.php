<?php
require_once __DIR__ . '/../includes/functions.php';
api_auth(); $q = trim(input()['query'] ?? '');
if (!$q) json_out(['error' => 'Pehle box me search likhein'], 400);
json_out(['reply' => ai_chat([['role' => 'system', 'content' => 'Taza maloomat ke saath mukhtasar jawab do, points me.'], ['role' => 'user', 'content' => $q]], null, true)]);
