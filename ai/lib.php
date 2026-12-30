<?php
/**
 * Pimaipi Resepi — enjin penjana resepi AI.
 *
 * Menyokong API natif Google Gemini (generateContent) dan mana-mana API
 * serasi OpenAI Chat Completions (OpenAI, OpenRouter, Groq, DeepSeek,
 * Together, Mistral, xAI, Cerebras, Perplexity, Moonshot, Qwen, dll.).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once APP_ROOT . '/includes/functions.php';

/* =========================================================
   Konfigurasi
   ========================================================= */

function ai_config(): array
{
    return [
        'enabled'        => setting('ai_enabled', '0') === '1',
        'provider'       => setting('ai_provider', 'openai'),
        'base_url'       => rtrim(setting('ai_base_url', 'https://api.openai.com/v1'), '/'),
        'model'          => setting('ai_model', 'gpt-4.1-mini'),
        'api_key'        => trim(setting('ai_api_key', '')),
        'image_provider' => setting('ai_image_provider', 'none'),
        'image_model'    => setting('ai_image_model', 'gpt-image-1'),
        'auto_publish'   => setting('ai_auto_publish', '1') === '1',
        'focus'          => trim(setting('ai_focus', '')),
        'post_key'       => setting('ai_post_key', ''),
    ];
}

/* =========================================================
   HTTP
   ========================================================= */

function ai_http(string $method, string $url, ?array $payload, array $headers = [], int $timeout = 90): array
{
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_USERAGENT      => 'PimaipiResepi/1.0 (+https://pimaipi.my)',
    ];
    if ($payload !== null) {
        $opts[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $opts[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
    }
    curl_setopt_array($ch, $opts);

    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);

    if ($raw === false) {
        return ['ok' => false, 'status' => 0, 'data' => null, 'raw' => '', 'error' => $err !== '' ? $err : 'Sambungan gagal.'];
    }

    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
        $data = null;
    }

    $ok = $status >= 200 && $status < 300;
    $error = '';
    if (!$ok) {
        $error = is_array($data) ? (string) ($data['error']['message'] ?? $data['message'] ?? $data['error'] ?? '') : '';
        if ($error === '') {
            $error = 'HTTP ' . $status . ' — ' . excerpt_text((string) $raw, 200);
        }
    }

    return ['ok' => $ok, 'status' => $status, 'data' => $data, 'raw' => (string) $raw, 'error' => $error];
}

function ai_auth_headers(array $cfg): array
{
    if ($cfg['provider'] === 'gemini') {
        return [
            'x-goog-api-key: ' . $cfg['api_key'],
            'Accept: application/json',
        ];
    }

    $headers = [
        'Authorization: Bearer ' . $cfg['api_key'],
        'Accept: application/json',
    ];
    if (stripos($cfg['base_url'], 'openrouter.ai') !== false) {
        $headers[] = 'HTTP-Referer: ' . url();
        $headers[] = 'X-Title: ' . setting('site_name', 'Pimaipi Resepi');
    }
    return $headers;
}

function ai_chat_endpoint(array $cfg): string
{
    $base = $cfg['base_url'];
    if ($cfg['provider'] === 'gemini') {
        if (str_contains($base, ':generateContent')) {
            return $base;
        }
        return $base . '/models/' . rawurlencode($cfg['model']) . ':generateContent';
    }
    if (str_ends_with($base, '/chat/completions')) {
        return $base;
    }
    return $base . '/chat/completions';
}

/**
 * Tukar format mesej gaya OpenAI kepada format natif Google Gemini.
 *
 * @param array<int, array{role:string, content:string}> $messages
 */
function ai_gemini_payload(array $messages, float $temperature, int $maxTokens): array
{
    $system   = [];
    $contents = [];

    foreach ($messages as $message) {
        $role = (string) ($message['role'] ?? 'user');
        $text = (string) ($message['content'] ?? '');

        if ($role === 'system') {
            $system[] = $text;
            continue;
        }

        $contents[] = [
            'role'  => $role === 'assistant' ? 'model' : 'user',
            'parts' => [['text' => $text]],
        ];
    }

    $payload = [
        'contents'         => $contents,
        'generationConfig' => [
            'temperature'     => $temperature,
            // Model Gemini 3.x menggunakan sebahagian token untuk "thinking".
            // Beri ruang tambahan supaya JSON resepi tidak terpotong.
            'maxOutputTokens' => max($maxTokens, 8192),
        ],
    ];

    if ($system !== []) {
        $payload['systemInstruction'] = ['parts' => [['text' => implode("\n\n", $system)]]];
    }

    return $payload;
}

function ai_chat_gemini(array $cfg, array $messages, float $temperature, int $maxTokens): string
{
    $res = ai_http(
        'POST',
        ai_chat_endpoint($cfg),
        ai_gemini_payload($messages, $temperature, $maxTokens),
        ai_auth_headers($cfg),
        120
    );

    if (!$res['ok']) {
        $msg = trim($res['error']);
        $lower = strtolower($msg);
        if ($res['status'] === 401 || $res['status'] === 403 || str_contains($lower, 'api key')) {
            $msg = 'Kunci API Gemini ditolak. Semak semula kunci dari Google AI Studio.';
        } elseif ($res['status'] === 404) {
            $hint = 'Model Gemini tidak ditemui atau tidak lagi tersedia untuk akaun anda. ';
            $msg  = trim($hint . ($msg !== '' ? $msg : 'Semak nama model di Google AI Studio.'));
        } elseif ($res['status'] === 429) {
            $msg = 'Had kadar Gemini dicapai (429). Cuba sebentar lagi.';
        }
        throw new RuntimeException('API AI: ' . ($msg !== '' ? $msg : 'ralat tidak diketahui'));
    }

    $parts = $res['data']['candidates'][0]['content']['parts'] ?? [];
    $texts = [];
    if (is_array($parts)) {
        foreach ($parts as $part) {
            if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
                $texts[] = $part['text'];
            }
        }
    }

    $content = trim(implode("\n", $texts));
    if ($content === '') {
        $block  = (string) ($res['data']['promptFeedback']['blockReason'] ?? '');
        $finish = (string) ($res['data']['candidates'][0]['finishReason'] ?? '');
        $why    = $block !== '' ? 'Permintaan disekat: ' . $block . '.' : ($finish !== '' ? 'Sebab berhenti: ' . $finish . '.' : 'Jawapan kosong.');
        throw new RuntimeException('Gemini tidak mengembalikan teks. ' . $why . ' Cuba model lain atau pendekkan prompt.');
    }

    return $content;
}

/* =========================================================
   Panggilan model teks
   ========================================================= */

function ai_chat(array $cfg, array $messages, float $temperature = 0.85, int $maxTokens = 3000): string
{
    if ($cfg['provider'] === 'gemini') {
        return ai_chat_gemini($cfg, $messages, $temperature, $maxTokens);
    }

    $payload = [
        'model'       => $cfg['model'],
        'messages'    => $messages,
        'temperature' => $temperature,
        'max_tokens'  => $maxTokens,
    ];

    $res = ai_http('POST', ai_chat_endpoint($cfg), $payload, ai_auth_headers($cfg), 120);
    if (!$res['ok']) {
        $msg = trim($res['error']);
        if ($res['status'] === 401) {
            $msg = 'Kunci API ditolak (401). Semak semula kunci dan pembekal.';
        } elseif ($res['status'] === 404) {
            $msg = 'Endpoint atau model tidak ditemui (404). Semak Base URL dan nama model.';
        } elseif ($res['status'] === 429) {
            $msg = 'Had kadar pembekal dicapai (429). Cuba sebentar lagi.';
        }
        throw new RuntimeException('API AI: ' . ($msg !== '' ? $msg : 'ralat tidak diketahui'));
    }

    $content = $res['data']['choices'][0]['message']['content'] ?? '';
    if (is_array($content)) {
        $parts = [];
        foreach ($content as $part) {
            if (is_string($part)) {
                $parts[] = $part;
            } elseif (is_array($part) && isset($part['text'])) {
                $parts[] = (string) $part['text'];
            }
        }
        $content = implode("\n", $parts);
    }
    if (!is_string($content) || trim($content) === '') {
        throw new RuntimeException('AI mengembalikan jawapan kosong. Cuba model lain.');
    }
    return trim($content);
}

function ai_test_connection(array $cfg): string
{
    if ($cfg['api_key'] === '') {
        throw new RuntimeException('Kunci API belum ditetapkan.');
    }
    $reply = ai_chat($cfg, [
        ['role' => 'system', 'content' => 'Anda pembantu ringkas. Balas hanya dengan perkataan "ok".'],
        ['role' => 'user', 'content' => 'Balas: ok'],
    ], 0.1, 1024);
    return excerpt_text($reply, 120);
}

/* =========================================================
   Idea & prompt
   ========================================================= */

function ai_idea_pool(): array
{
    return [
        ['Nasi Kerabu Kelantan', 'Nasi'],
        ['Nasi Dagang Terengganu', 'Nasi'],
        ['Nasi Tomato Berempah', 'Nasi'],
        ['Nasi Minyak', 'Nasi'],
        ['Nasi Ulam', 'Nasi'],
        ['Nasi Briyani Ayam', 'Nasi'],
        ['Nasi Lemak Pandan', 'Nasi'],
        ['Nasi Goreng Kampung', 'Nasi'],
        ['Nasi Impit Kuah Kacang', 'Nasi'],
        ['Lontong Johor', 'Nasi'],
        ['Ayam Masak Merah', 'Lauk'],
        ['Ayam Percik Kelantan', 'Lauk'],
        ['Rendang Daging Tok', 'Lauk'],
        ['Daging Salai Masak Lemak', 'Lauk'],
        ['Sambal Tumis Ikan Bilis', 'Lauk'],
        ['Ikan Keli Masak Lemak Cili Api', 'Lauk'],
        ['Udang Sambal Petai', 'Lauk'],
        ['Ketam Masak Lemak', 'Lauk'],
        ['Sotong Sumbat', 'Lauk'],
        ['Telur Itik Masak Lemak', 'Lauk'],
        ['Puyuh Goreng Berempah', 'Lauk'],
        ['Tempe Goreng Sambal', 'Lauk'],
        ['Terung Asam Masak Lemak', 'Lauk'],
        ['Pucuk Ubi Masak Lemak', 'Lauk'],
        ['Laksa Johor', 'Mee & Laksa'],
        ['Laksa Sarawak', 'Mee & Laksa'],
        ['Laksa Utara', 'Mee & Laksa'],
        ['Mee Kari Melayu', 'Mee & Laksa'],
        ['Mee Rebus', 'Mee & Laksa'],
        ['Mee Soto', 'Mee & Laksa'],
        ['Bihun Sup Ayam', 'Mee & Laksa'],
        ['Char Kway Teow', 'Mee & Laksa'],
        ['Sup Tulang Merah', 'Sup & Soto'],
        ['Sup Ayam Berempah', 'Sup & Soto'],
        ['Sup Ekor Lembu', 'Sup & Soto'],
        ['Soto Ayam', 'Sup & Soto'],
        ['Soto Daging', 'Sup & Soto'],
        ['Sup Bunjut', 'Sup & Soto'],
        ['Kuih Seri Muka', 'Kuih'],
        ['Kuih Lapis', 'Kuih'],
        ['Kuih Koci', 'Kuih'],
        ['Kuih Bakar', 'Kuih'],
        ['Pulut Panggang', 'Kuih'],
        ['Onde-Onde', 'Kuih'],
        ['Kuih Cara Manis', 'Kuih'],
        ['Apam Balik', 'Kuih'],
        ['Bubur Kacang Hijau', 'Kuih'],
        ['Pengat Pisang', 'Kuih'],
        ['Teh Tarik', 'Minuman'],
        ['Kopi O Kaw', 'Minuman'],
        ['Milo Dinosaur', 'Minuman'],
        ['Sirap Bandung', 'Minuman'],
        ['Air Mata Kucing', 'Minuman'],
        ['Cendol Melaka', 'Minuman'],
        ['Ais Kacang', 'Minuman'],
        ['Barli Limau', 'Minuman'],
    ];
}

function ai_pick_idea(): ?array
{
    $existing = db()->query('SELECT title FROM recipes')->fetchAll(PDO::FETCH_COLUMN);
    $seen = [];
    foreach ($existing as $title) {
        $seen[mb_strtolower(trim((string) $title))] = true;
    }
    $pool = array_values(array_filter(ai_idea_pool(), fn ($idea) => !isset($seen[mb_strtolower($idea[0])])));
    if ($pool === []) {
        return null;
    }
    return $pool[array_rand($pool)];
}

function ai_recent_titles(int $limit = 40): array
{
    $stmt = db()->query("SELECT title FROM recipes ORDER BY created_at DESC LIMIT " . max(1, $limit));
    return array_map(fn ($t) => (string) $t, $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function ai_build_messages(array $cfg, ?array $idea): array
{
    $system = <<<SYS
Anda ialah editor resepi Melayu profesional untuk laman web Pimaipi Resepi.
Anda menulis dalam Bahasa Melayu baku yang mesra, jelas dan mudah diikuti oleh pembaca di Malaysia.
Setiap resepi mesti realistik, menggunakan bahan yang mudah didapati di pasar atau pasar raya Malaysia,
dan langkah memasak mesti tepat, selamat serta tersusun.
Anda hanya membalas dengan SATU objek JSON yang sah. Tiada teks lain, tiada blok kod, tiada ulasan.
SYS;

    $ideaLine = $idea
        ? 'Hidangan yang perlu ditulis: ' . $idea[0] . ($idea[1] !== '' ? ' (kategori dicadangkan: ' . $idea[1] . ').' : '.')
        : 'Pilih satu hidangan Melayu yang belum ada dalam senarai tajuk sedia ada.';

    $focus = $cfg['focus'] !== '' ? $cfg['focus'] : 'Resepi Melayu klasik dan moden: nasi, lauk, mee, sup, kuih dan minuman.';
    $recent = ai_recent_titles(40);
    $recentText = $recent ? '- ' . implode("\n- ", $recent) : '(tiada)';

    $schema = <<<JSON
{
  "title": "Tajuk resepi yang menarik (maksimum 80 aksara)",
  "category": "Satu daripada: Nasi, Lauk, Mee & Laksa, Sup & Soto, Kuih, Minuman",
  "excerpt": "Ringkasan 1-2 ayat (maksimum 180 aksara)",
  "description": "2-3 perenggan penerangan tentang asal usul, rasa dan bila sesuai dihidang",
  "ingredients": ["150 g bahan A", "2 sudu besar bahan B"],
  "steps": [
    {"title": "Sediakan bahan", "text": "Langkah lengkap dalam 1-3 ayat."},
    {"title": "Masak", "text": "Langkah lengkap."}
  ],
  "prep_minutes": 20,
  "cook_minutes": 35,
  "servings": 4,
  "difficulty": "Mudah",
  "cuisine": "Melayu",
  "tips": ["Tip praktikal 1", "Tip praktikal 2"],
  "tags": ["tag1", "tag2", "tag3"],
  "calories": 420,
  "meta_title": "Tajuk SEO maksimum 60 aksara",
  "meta_description": "Penerangan SEO maksimum 155 aksara",
  "image_prompt": "English prompt for food photography, no text, no watermark"
}
JSON;

    $user = <<<USR
Tulis satu resepi lengkap untuk laman Pimaipi Resepi.

{$ideaLine}

Fokus keseluruhan laman: {$focus}

Tajuk yang SUDAH ADA (jangan ulang, jangan hampir sama):
{$recentText}

Keperluan:
- Gunakan sukatan metrik (g, ml, sudu, cawan) dan saiz hidangan yang munasabah.
- 6 hingga 14 bahan; 5 hingga 10 langkah memasak.
- Langkah mesti lengkap dan boleh diikuti pemula. Sertakan suhu/api jika relevan.
- Tips: 3 hingga 5 tip praktikal.
- Tags: 4 hingga 8 kata kunci pendek Bahasa Melayu (tanpa #).
- calories: anggaran integer kcal bagi setiap hidangan, atau null jika tidak pasti.
- difficulty hanya: Mudah, Sederhana atau Sukar.
- image_prompt dalam Bahasa Inggeris, menerangkan hidangan secara visual, gaya fotografi makanan profesional, natural light, tiada teks/watermark.

Balas HANYA dengan JSON mengikut skema ini:
{$schema}
USR;

    return [
        ['role' => 'system', 'content' => $system],
        ['role' => 'user', 'content' => $user],
    ];
}

/* =========================================================
   Penghurai JSON
   ========================================================= */

function ai_extract_json(string $text): array
{
    $text = trim($text);
    if (str_starts_with($text, "\u{FEFF}")) {
        $text = substr($text, 3);
    }
    if (preg_match('/```(?:json)?\s*(.+?)```/is', $text, $m)) {
        $text = trim($m[1]);
    }
    $start = strpos($text, '{');
    $end = strrpos($text, '}');
    if ($start === false || $end === false || $end <= $start) {
        throw new RuntimeException('AI tidak mengembalikan JSON. Sila cuba lagi.');
    }
    $json = substr($text, $start, $end - $start + 1);

    $data = json_decode($json, true);
    if (!is_array($data)) {
        $json = preg_replace('/,\s*([}\]])/', '$1', $json) ?? $json;
        $data = json_decode($json, true);
    }
    if (!is_array($data)) {
        throw new RuntimeException('JSON daripada AI tidak sah. Sila cuba lagi.');
    }
    return $data;
}

function ai_normalize_recipe(array $data, array $cfg, ?array $idea): array
{
    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '' && $idea) {
        $title = $idea[0];
    }
    if ($title === '') {
        throw new RuntimeException('AI tidak memberikan tajuk resepi.');
    }

    $ingredients = $data['ingredients'] ?? [];
    if (is_string($ingredients)) {
        $ingredients = preg_split('/\r\n|\r|\n/', $ingredients) ?: [];
    }
    $ingredients = array_values(array_filter(array_map(
        fn ($v) => trim(is_array($v) ? (string) ($v['text'] ?? $v['item'] ?? '') : (string) $v),
        (array) $ingredients
    ), fn ($v) => $v !== ''));
    if (count($ingredients) < 3) {
        throw new RuntimeException('AI memberikan senarai bahan yang tidak lengkap.');
    }

    $stepsRaw = $data['steps'] ?? [];
    if (is_string($stepsRaw)) {
        $stepsRaw = preg_split('/\r\n|\r|\n/', $stepsRaw) ?: [];
    }
    $steps = [];
    foreach ((array) $stepsRaw as $step) {
        if (is_array($step)) {
            $text = trim((string) ($step['text'] ?? $step['description'] ?? ''));
            if ($text !== '') {
                $steps[] = ['title' => trim((string) ($step['title'] ?? $step['name'] ?? '')), 'text' => $text];
            }
        } else {
            $text = trim((string) $step);
            if ($text !== '') {
                $steps[] = ['title' => '', 'text' => $text];
            }
        }
    }
    if (count($steps) < 2) {
        throw new RuntimeException('AI memberikan langkah memasak yang tidak mencukupi.');
    }

    $tips = $data['tips'] ?? [];
    if (is_array($tips)) {
        $tips = implode("\n", array_filter(array_map(fn ($v) => trim((string) $v), $tips)));
    }
    $tips = trim((string) $tips);

    $tags = $data['tags'] ?? [];
    if (is_string($tags)) {
        $tags = array_filter(array_map('trim', explode(',', $tags)));
    }
    $tags = array_values(array_filter(array_map(fn ($v) => trim((string) $v), (array) $tags)));

    $difficulty = trim((string) ($data['difficulty'] ?? 'Mudah'));
    if (!in_array($difficulty, ['Mudah', 'Sederhana', 'Sukar'], true)) {
        $difficulty = 'Mudah';
    }

    $category = trim((string) ($data['category'] ?? ''));
    if ($category === '' && $idea && !empty($idea[1])) {
        $category = (string) $idea[1];
    }
    if ($category === '') {
        $category = 'Lain-lain';
    }

    $excerpt = trim((string) ($data['excerpt'] ?? ''));
    if ($excerpt === '') {
        $excerpt = excerpt_text((string) ($data['description'] ?? ''), 180);
    }

    $calories = $data['calories'] ?? null;
    if (!is_numeric($calories)) {
        $calories = null;
    } else {
        $calories = max(0, (int) $calories);
    }

    return [
        'title'            => mb_substr($title, 0, 200),
        'category'         => mb_substr($category, 0, 80),
        'excerpt'          => mb_substr($excerpt, 0, 480),
        'description'      => trim((string) ($data['description'] ?? '')),
        'ingredients'      => $ingredients,
        'steps'            => $steps,
        'prep_minutes'     => max(1, min(240, (int) ($data['prep_minutes'] ?? 15))),
        'cook_minutes'     => max(1, min(360, (int) ($data['cook_minutes'] ?? 30))),
        'servings'         => max(1, min(20, (int) ($data['servings'] ?? 4))),
        'difficulty'       => $difficulty,
        'cuisine'          => trim((string) ($data['cuisine'] ?? 'Melayu')) ?: 'Melayu',
        'tips'             => $tips,
        'tags'             => $tags,
        'calories'         => $calories,
        'meta_title'       => mb_substr(trim((string) ($data['meta_title'] ?? '')), 0, 200),
        'meta_description' => mb_substr(trim((string) ($data['meta_description'] ?? '')), 0, 300),
        'image_prompt'     => trim((string) ($data['image_prompt'] ?? '')),
        'model'            => $cfg['model'],
    ];
}

/* =========================================================
   Gambar
   ========================================================= */

function ai_generate_image(array $cfg, string $prompt): array
{
    if ($cfg['image_provider'] === 'none' || $prompt === '') {
        return ['file' => '', 'credit' => ''];
    }

    if ($cfg['image_provider'] === 'pollinations') {
        $seed = random_int(1, 999999);
        $imgUrl = 'https://image.pollinations.ai/prompt/' . rawurlencode($prompt)
            . '?width=1200&height=800&nologo=true&seed=' . $seed;
        $file = download_image($imgUrl);
        if ($file !== null) {
            return ['file' => $file, 'credit' => 'Imej dijana AI melalui Pollinations'];
        }
        return ['file' => '', 'credit' => ''];
    }

    if ($cfg['image_provider'] === 'openai') {
        $payload = [
            'model'  => $cfg['image_model'] !== '' ? $cfg['image_model'] : 'gpt-image-1',
            'prompt' => $prompt,
            'n'      => 1,
            'size'   => '1024x1024',
        ];
        $res = ai_http('POST', $cfg['base_url'] . '/images/generations', $payload, ai_auth_headers($cfg), 180);
        if (!$res['ok'] || !is_array($res['data'])) {
            return ['file' => '', 'credit' => ''];
        }
        $item = $res['data']['data'][0] ?? null;
        if (!is_array($item)) {
            return ['file' => '', 'credit' => ''];
        }
        if (!empty($item['b64_json'])) {
            $bin = base64_decode((string) $item['b64_json'], true);
            if ($bin === false || $bin === '') {
                return ['file' => '', 'credit' => ''];
            }
            $tmp = tempnam(sys_get_temp_dir(), 'pmpai');
            if ($tmp === false) {
                return ['file' => '', 'credit' => ''];
            }
            file_put_contents($tmp, $bin);
            $file = store_image_file($tmp, '');
            @unlink($tmp);
            if ($file !== null) {
                return ['file' => $file, 'credit' => 'Imej dijana AI (' . $payload['model'] . ')'];
            }
        } elseif (!empty($item['url']) && is_string($item['url'])) {
            $file = download_image($item['url']);
            if ($file !== null) {
                return ['file' => $file, 'credit' => 'Imej dijana AI (' . $payload['model'] . ')'];
            }
        }
    }

    if ($cfg['image_provider'] === 'gemini') {
        $model = $cfg['image_model'] !== '' ? $cfg['image_model'] : 'gemini-3.1-flash-image';
        $base  = $cfg['provider'] === 'gemini' && $cfg['base_url'] !== ''
            ? rtrim($cfg['base_url'], '/')
            : 'https://generativelanguage.googleapis.com/v1beta';
        $auth  = ['provider' => 'gemini', 'api_key' => $cfg['api_key']];
        $b64   = '';

        if (str_starts_with($model, 'imagen')) {
            // Model Imagen guna endpoint :predict.
            $res = ai_http('POST', $base . '/models/' . rawurlencode($model) . ':predict', [
                'instances'  => [['prompt' => $prompt]],
                'parameters' => ['sampleCount' => 1, 'aspectRatio' => '4:3'],
            ], ai_auth_headers($auth), 180);

            if ($res['ok']) {
                $b64 = (string) ($res['data']['predictions'][0]['bytesBase64Encoded'] ?? '');
            }
        } else {
            // Model Gemini image (contoh gemini-2.5-flash-image) guna :generateContent.
            $res = ai_http('POST', $base . '/models/' . rawurlencode($model) . ':generateContent', [
                'contents'         => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => ['responseModalities' => ['IMAGE']],
            ], ai_auth_headers($auth), 180);

            if ($res['ok']) {
                $parts = $res['data']['candidates'][0]['content']['parts'] ?? [];
                foreach ((array) $parts as $part) {
                    if (is_array($part) && !empty($part['inlineData']['data'])) {
                        $b64 = (string) $part['inlineData']['data'];
                        break;
                    }
                }
            }
        }

        if ($b64 !== '') {
            $bin = base64_decode($b64, true);
            if ($bin !== false && $bin !== '') {
                $tmp = tempnam(sys_get_temp_dir(), 'pmpai');
                if ($tmp !== false) {
                    file_put_contents($tmp, $bin);
                    $file = store_image_file($tmp, '');
                    @unlink($tmp);
                    if ($file !== null) {
                        return ['file' => $file, 'credit' => 'Imej dijana AI (' . $model . ')'];
                    }
                }
            }
        }

        return ['file' => '', 'credit' => ''];
    }

    return ['file' => '', 'credit' => ''];
}

/* =========================================================
   Penjana utama
   ========================================================= */

function ai_title_exists(string $title): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM recipes WHERE LOWER(title) = LOWER(?)');
    $stmt->execute([$title]);
    return (int) $stmt->fetchColumn() > 0;
}

function ai_generate_recipe(array $options = []): array
{
    $cfg      = ai_config();
    $type     = in_array(($options['type'] ?? 'auto'), ['auto', 'api', 'test'], true) ? $options['type'] : 'auto';
    $force    = !empty($options['force']);
    $noImage  = !empty($options['no_image']);
    $asDraft  = !empty($options['draft']);

    if (!$force && !$cfg['enabled']) {
        throw new RuntimeException('Automasi AI tidak diaktifkan. Hidupkan di halaman AI & Automasi.');
    }
    if ($cfg['api_key'] === '') {
        throw new RuntimeException('Kunci API AI belum ditetapkan. Masukkan kunci di halaman AI & Automasi.');
    }
    if ($cfg['base_url'] === '' || $cfg['model'] === '') {
        throw new RuntimeException('Base URL atau model AI belum ditetapkan.');
    }

    if (function_exists('set_time_limit')) {
        @set_time_limit(300);
    }

    $keyword = trim((string) ($options['keyword'] ?? ''));

    $lastError = '';
    for ($attempt = 1; $attempt <= 2; $attempt++) {
        if ($keyword !== '') {
            $idea = [$keyword, ''];
        } else {
            $idea = ai_pick_idea();
        }
        $messages = ai_build_messages($cfg, $idea);
        try {
            $raw = ai_chat($cfg, $messages, 0.9, 3200);
            $parsed = ai_extract_json($raw);
            $recipe = ai_normalize_recipe($parsed, $cfg, $idea);
        } catch (Throwable $e) {
            log_ai($type, 'error', $e->getMessage(), null, $cfg['model']);
            throw $e;
        }

        if (ai_title_exists($recipe['title'])) {
            $lastError = 'Tajuk “' . $recipe['title'] . '” sudah wujud dalam pangkalan data.';
            continue;
        }

        $categoryId = ensure_category($recipe['category']);

        $image = ['file' => '', 'credit' => ''];
        if (!$noImage) {
            $imagePrompt = $recipe['image_prompt'] !== ''
                ? $recipe['image_prompt']
                : 'Professional food photography of ' . $recipe['title'] . ', Malaysian cuisine, natural light, rustic wooden table, appetizing, no text, no watermark';
            try {
                $image = ai_generate_image($cfg, $imagePrompt);
            } catch (Throwable $e) {
                error_log('AI image failed: ' . $e->getMessage());
            }
        }

        $status = ($asDraft || !$cfg['auto_publish']) ? 'draft' : 'published';

        $id = save_recipe([
            'title'            => $recipe['title'],
            'category_id'      => $categoryId,
            'excerpt'          => $recipe['excerpt'],
            'description'      => $recipe['description'],
            'image'            => $image['file'],
            'image_credit'     => $image['credit'],
            'prep_minutes'     => $recipe['prep_minutes'],
            'cook_minutes'     => $recipe['cook_minutes'],
            'servings'         => $recipe['servings'],
            'difficulty'       => $recipe['difficulty'],
            'cuisine'          => $recipe['cuisine'],
            'ingredients'      => $recipe['ingredients'],
            'steps'            => $recipe['steps'],
            'tips'             => $recipe['tips'],
            'tags'             => $recipe['tags'],
            'calories'         => $recipe['calories'],
            'is_featured'      => false,
            'status'           => $status,
            'ai_model'         => $recipe['model'],
            'meta_title'       => $recipe['meta_title'],
            'meta_description' => $recipe['meta_description'],
        ], 'ai');

        set_setting('ai_last_run', date('Y-m-d H:i:s'));
        log_ai($type, 'success', 'Resepi dijana: ' . $recipe['title'] . ' (' . $status . ')', $id, $cfg['model']);

        return [
            'ok'        => true,
            'id'        => $id,
            'title'     => $recipe['title'],
            'status'    => $status,
            'slug'      => (string) db()->query('SELECT slug FROM recipes WHERE id = ' . $id)->fetchColumn(),
            'image'     => $image['file'] !== '',
            'message'   => 'Resepi “' . $recipe['title'] . '” berjaya dijana sebagai ' . ($status === 'published' ? 'terbit' : 'draf') . '.',
        ];
    }

    $finalMessage = $lastError !== ''
        ? 'Gagal menjana resepi unik selepas dua cubaan. ' . $lastError
        : 'Penjanaan resepi gagal.';
    log_ai($type, 'error', $finalMessage, null, $cfg['model']);
    throw new RuntimeException($finalMessage);
}
