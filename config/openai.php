<?php
// GT-AI Pro Engine: Gemini 3.5 / 2.5 + Real-Time Streaming + Smart Auto-Agent Tools (Tasks, Notes, Calendar, Auto-Image, Live Google Search)
function ai_provider(): string {
    return env('GEMINI_API_KEY') ? 'gemini' : 'none';
}

const NO_KEY = "⚠️ Gemini API key nahi mili. GT-AI/.env file khol kar GEMINI_API_KEY= ke aage apni key paste karein.";

function build_gemini_payload(array $messages, ?array $attach = null, bool $search = false): array {
    $sys = '';
    $contents = [];
    foreach ($messages as $m) {
        if ($m['role'] === 'system') {
            $sys .= $m['content'] . "\n";
            continue;
        }
        $contents[] = [
            'role' => $m['role'] === 'assistant' ? 'model' : 'user',
            'parts' => [['text' => $m['content']]]
        ];
    }

    if ($attach && $contents) {
        $contents[count($contents) - 1]['parts'][] = [
            'inlineData' => [
                'mimeType' => $attach['mime'],
                'data' => $attach['data']
            ]
        ];
    }

    $payload = ['contents' => $contents];
    if ($sys) {
        $payload['systemInstruction'] = ['parts' => [['text' => $sys]]];
    }
    if ($search) {
        $payload['tools'] = [['google_search' => new stdClass]];
    }
    return $payload;
}

function http_json(string $url, array $headers, array $payload, int $timeout = 25): array {
    $ch = curl_init($url);
    $verify = env('CURL_VERIFY', '0') === '1';
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        CURLOPT_SSL_VERIFYPEER => $verify,
        CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
        CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $headers),
        CURLOPT_POSTFIELDS => json_encode($payload)
    ]);
    $r = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($r === false) {
        return ['_error' => 'Network error: ' . $err];
    }
    return json_decode($r, true) ?: ['_error' => 'Ghalat jawab: ' . mb_substr($r, 0, 200)];
}

function gemini_models_list(): array {
    return array_values(array_unique(array_filter([
        env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'gemini-3.5-flash-lite',
        'gemini-3.5-flash',
        'gemini-3.0-flash',
        'gemini-2.5-flash-lite'
    ])));
}

function gemini_err(array $r): ?string {
    if (isset($r['_error'])) return $r['_error'];
    if (isset($r['error'])) {
        return 'Gemini error: ' . ($r['error']['message'] ?? 'Unknown error');
    }
    return null;
}

// Fast Smart Intent Router (Detects Image Generation, Live Web Search, or Tasks/Notes/Calendar Actions)
function ai_detect_intent(string $msg, string $today): array {
    if (ai_provider() === 'none') return ['action' => 'chat'];

    // Quick regex fast-path for obvious image requests
    if (preg_match('/\b(generate|create|draw|make|banao|bana\s*do|tasveer|pic|picture|photo|image|wallpaper|logo|sketch|paint)\b/i', $msg) &&
        preg_match('/\b(image|pic|picture|photo|tasveer|drawing|logo|wallpaper|art|parrot|cat|dog|car|boy|girl|scene|illustration|bana|draw|generate)\b/i', $msg) &&
        !preg_match('/\b(explain|kya\s+hai|code|html|css|php|sql|summarize)\b/i', $msg)) {
        // Still let Gemini refine the prompt cleanly in 0.4s
    }

    $sys = <<<SYS
Today's date is $today. Classify the user's message into ONE JSON action. Return ONLY valid JSON, no markdown.
Actions:
1. {"action":"image","prompt":"detailed English image prompt"} -> when user asks to generate, draw, create, make, or show a new image/picture/tasveer/logo/art.
2. {"action":"search","query":"clean search query"} -> when user asks for current/live info, today's weather, latest news, live scores, crypto/gold/dollar rates, or recent 2026 events.
3. {"action":"add_task","title":"task title","due_time":"time or empty"} -> when user wants to add a task, todo, or reminder.
4. {"action":"add_note","title":"short title","body":"note content"} -> when user wants to save/write a note or memo.
5. {"action":"add_event","title":"event title","event_date":"YYYY-MM-DD","event_time":"time or empty"} -> when user wants to schedule a meeting/event on a date (resolve 'today'/'aaj' to $today, 'tomorrow'/'kal' to next day).
6. {"action":"list_data"} -> when user asks what tasks, notes, or calendar events they currently have.
7. {"action":"chat"} -> for all normal questions, coding, writing, translation, explanations, greetings, or attached file questions.
SYS;

    $payload = [
        'contents' => [['role' => 'user', 'parts' => [['text' => $msg]]]],
        'systemInstruction' => ['parts' => [['text' => $sys]]],
        'generationConfig' => ['temperature' => 0.1, 'maxOutputTokens' => 180]
    ];

    $model = env('GEMINI_MODEL', 'gemini-3.5-flash-lite');
    $r = http_json(
        "https://generativelanguage.googleapis.com/v1beta/models/$model:generateContent",
        ['x-goog-api-key: ' . env('GEMINI_API_KEY')],
        $payload,
        10
    );

    if (!isset($r['_error']) && !isset($r['error'])) {
        $raw = trim($r['candidates'][0]['content']['parts'][0]['text'] ?? '');
        $raw = preg_replace('/^```json\s*|```$/m', '', $raw);
        $parsed = json_decode(trim($raw), true);
        if (is_array($parsed) && !empty($parsed['action'])) {
            return $parsed;
        }
    }
    return ['action' => 'chat'];
}

// Non-streaming call (Search, Voice, etc.)
function ai_chat(array $messages, ?array $attach = null, bool $search = false): string {
    if (ai_provider() === 'none') return NO_KEY;
    $payload = build_gemini_payload($messages, $attach, $search);
    $lastErr = 'Gemini error';

    foreach (gemini_models_list() as $model) {
        $r = http_json(
            "https://generativelanguage.googleapis.com/v1beta/models/$model:generateContent",
            ['x-goog-api-key: ' . env('GEMINI_API_KEY')],
            $payload,
            25
        );
        if (!isset($r['_error']) && !isset($r['error'])) {
            $t = '';
            foreach ($r['candidates'][0]['content']['parts'] ?? [] as $part) {
                $t .= $part['text'] ?? '';
            }
            return $t !== '' ? $t : '⚠️ Jawab khali aaya.';
        }
        $lastErr = gemini_err($r);
        if (stripos($lastErr, 'API key not valid') !== false || stripos($lastErr, 'API_KEY_INVALID') !== false) {
            break;
        }
    }
    return '⚠️ ' . $lastErr;
}

// Real-Time Word-by-Word Streaming for Chat (Supports optional Google Search grounding too!)
function ai_chat_stream(array $messages, ?array $attach, callable $onChunk, bool $search = false): string {
    if (ai_provider() === 'none') {
        $onChunk(NO_KEY);
        return NO_KEY;
    }

    $payload = build_gemini_payload($messages, $attach, $search);
    $verify = env('CURL_VERIFY', '0') === '1';
    $lastErr = 'Connection timeout';

    foreach (gemini_models_list() as $model) {
        $maxTries = ($model === env('GEMINI_MODEL', 'gemini-3.5-flash-lite')) ? 2 : 1;

        for ($try = 1; $try <= $maxTries; $try++) {
            $fullText = '';
            $rawBuffer = '';
            $gotAnyChunk = false;

            $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/$model:streamGenerateContent?alt=sse");
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_TIMEOUT => 45,
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_SSL_VERIFYPEER => $verify,
                CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'x-goog-api-key: ' . env('GEMINI_API_KEY')
                ],
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_WRITEFUNCTION => function ($ch, $data) use (&$fullText, &$rawBuffer, &$gotAnyChunk, $onChunk) {
                    $rawBuffer .= $data;
                    while (($pos = strpos($rawBuffer, "\n")) !== false) {
                        $line = trim(substr($rawBuffer, 0, $pos));
                        $rawBuffer = substr($rawBuffer, $pos + 1);
                        if (strpos($line, 'data: ') === 0) {
                            $jsonStr = substr($line, 6);
                            $obj = json_decode($jsonStr, true);
                            if (isset($obj['candidates'][0]['content']['parts'])) {
                                foreach ($obj['candidates'][0]['content']['parts'] as $p) {
                                    if (isset($p['text']) && $p['text'] !== '') {
                                        $gotAnyChunk = true;
                                        $fullText .= $p['text'];
                                        $onChunk($p['text']);
                                    }
                                }
                            }
                        }
                    }
                    return strlen($data);
                }
            ]);

            curl_exec($ch);
            $curlErr = curl_error($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($gotAnyChunk && $fullText !== '') {
                return $fullText;
            }

            $cleanJson = preg_replace('/^data:\s*/m', '', trim($rawBuffer));
            $errObj = json_decode($cleanJson, true);
            $apiMsg = $errObj[0]['error']['message'] ?? ($errObj['error']['message'] ?? '');

            if ($apiMsg !== '') {
                $lastErr = "Gemini error ($model): " . $apiMsg;
            } elseif ($curlErr !== '') {
                $lastErr = 'Network error: ' . $curlErr;
            } else {
                $lastErr = "Error HTTP $httpCode ($model)";
            }

            if (stripos($apiMsg, 'API key not valid') !== false || stripos($apiMsg, 'API_KEY_INVALID') !== false) {
                $errText = '⚠️ ' . $lastErr;
                $onChunk($errText);
                return $errText;
            }

            if (($httpCode === 503 || stripos($apiMsg, 'high demand') !== false) && $try < $maxTries) {
                usleep(800000);
                continue;
            }
            break;
        }
    }

    $errText = '⚠️ ' . $lastErr;
    $onChunk($errText);
    return $errText;
}

// Image generation via Gemini (Auto-discovers available image models + Imagen fallback + Pollinations free fallback)
function ai_image(string $prompt): array {
    if (ai_provider() === 'none') return ['error' => NO_KEY];
    $key = env('GEMINI_API_KEY');
    $lastErr = 'Image nahi bani.';

    // 1. Dynamically fetch models supported by THIS user's Gemini API key
    $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models?key=" . urlencode($key));
    $verify = env('CURL_VERIFY', '0') === '1';
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        CURLOPT_SSL_VERIFYPEER => $verify,
        CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
    ]);
    $listRaw = curl_exec($ch);
    curl_close($ch);

    $geminiImgModels = [];
    $imagenModels = [];

    if ($listRaw) {
        $listData = json_decode($listRaw, true);
        foreach ($listData['models'] ?? [] as $mInfo) {
            $name = str_replace('models/', '', $mInfo['name'] ?? '');
            $methods = $mInfo['supportedGenerationMethods'] ?? [];
            if (in_array('generateContent', $methods, true) && (stripos($name, 'image') !== false || stripos($name, 'banana') !== false)) {
                $geminiImgModels[] = $name;
            }
            if (in_array('predict', $methods, true) && stripos($name, 'imagen') !== false) {
                $imagenModels[] = $name;
            }
        }
    }

    // Add known current Gemini image model names as priority
    $geminiImgModels = array_values(array_unique(array_merge(
        array_filter([env('GEMINI_IMAGE_MODEL', '')]),
        $geminiImgModels,
        ['gemini-2.5-flash-image', 'gemini-3-pro-image-preview', 'gemini-2.5-flash-image-preview']
    )));

    // Try Gemini generateContent image models
    foreach ($geminiImgModels as $m) {
        $r = http_json(
            "https://generativelanguage.googleapis.com/v1beta/models/$m:generateContent",
            ['x-goog-api-key: ' . $key],
            [
                'contents' => [['parts' => [['text' => "Generate a high quality image of: " . $prompt]]]],
                'generationConfig' => ['responseModalities' => ['IMAGE']]
            ],
            35
        );
        if ($e = gemini_err($r)) {
            $lastErr = $e;
            continue;
        }
        foreach ($r['candidates'][0]['content']['parts'] ?? [] as $part) {
            $d = $part['inlineData'] ?? $part['inline_data'] ?? null;
            if ($d && !empty($d['data'])) {
                return ['url' => 'data:' . ($d['mimeType'] ?? $d['mime_type'] ?? 'image/png') . ';base64,' . $d['data']];
            }
        }
    }

    // 2. Try Imagen (:predict endpoint) if available on user's key
    $imagenModels = array_values(array_unique(array_merge($imagenModels, ['imagen-3.0-generate-002', 'imagen-3.0-fast-generate-001'])));
    foreach ($imagenModels as $im) {
        $r = http_json(
            "https://generativelanguage.googleapis.com/v1beta/models/$im:predict",
            ['x-goog-api-key: ' . $key],
            [
                'instances' => [['prompt' => $prompt]],
                'parameters' => ['sampleCount' => 1]
            ],
            35
        );
        if (!isset($r['_error']) && !isset($r['error'])) {
            $b64 = $r['predictions'][0]['bytesBase64Encoded'] ?? '';
            $mime = $r['predictions'][0]['mimeType'] ?? 'image/png';
            if ($b64 !== '') {
                return ['url' => "data:$mime;base64,$b64"];
            }
        }
    }

    // 3. Free Instant Fallback (If user's Gemini Free Tier key has 0 image quota, generate via free API so it NEVER fails!)
    $seed = rand(1, 999999);
    $freeUrl = "https://image.pollinations.ai/prompt/" . rawurlencode($prompt) . "?width=768&height=768&nologo=true&seed=$seed";
    $ch2 = curl_init($freeUrl);
    curl_setopt_array($ch2, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        CURLOPT_SSL_VERIFYPEER => $verify,
        CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
        CURLOPT_USERAGENT => 'Mozilla/5.0'
    ]);
    $imgBytes = curl_exec($ch2);
    $httpCode = (int)curl_getinfo($ch2, CURLINFO_HTTP_CODE);
    $ctype = curl_getinfo($ch2, CURLINFO_CONTENT_TYPE) ?: 'image/jpeg';
    curl_close($ch2);

    if ($httpCode === 200 && $imgBytes && strlen($imgBytes) > 2000 && stripos($ctype, 'image/') !== false) {
        return ['url' => "data:$ctype;base64," . base64_encode($imgBytes)];
    }

    return ['error' => $lastErr];
}

// Voice / Audio transcription via Gemini
function ai_transcribe(string $path, string $mime): string {
    if (ai_provider() === 'none') return '';
    $r = http_json(
        "https://generativelanguage.googleapis.com/v1beta/models/" . env('GEMINI_MODEL', 'gemini-3.5-flash-lite') . ":generateContent",
        ['x-goog-api-key: ' . env('GEMINI_API_KEY')],
        [
            'contents' => [[
                'parts' => [
                    ['text' => 'Is audio me jo bola gaya hai bas wahi likh do, aur kuch nahi.'],
                    ['inlineData' => ['mimeType' => $mime, 'data' => base64_encode(file_get_contents($path))]]
                ]
            ]]
        ],
        20
    );
    if (gemini_err($r)) return '';
    return trim($r['candidates'][0]['content']['parts'][0]['text'] ?? '');
}
