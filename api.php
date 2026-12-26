<?php
declare(strict_types=1);
// =============================================
//     * Coded By - DARK LMNx9 (Limon Hossain)
//     * GitHub - https://github.com/LMNx9-JOHNY
//     * WhatsApp - https://wa.me/19707808868
//     * Telegram - https://t.me/x_LMNx9
//     * Website - https://lmnx9.shop
// =============================================
// * Join Telegram Group : t.me/+6hZVa9jGrIY4ZDRl
// =============================================
require __DIR__ . '/lib/DuckAI.php';

const DEV = 'DARK LMNx9';
const TG  = '@x_LMNx9';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization, x-api-key');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

function pretty(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $data['developer'] = DEV;
    $data['telegram']  = TG;
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
    exit;
}

function fail(string $message, int $status = 400, string $type = 'invalid_request_error'): never
{
    pretty(['error' => ['message' => $message, 'type' => $type, 'status' => $status]], $status);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') { http_response_code(204); exit; }

$apiKey = getenv('DUCKAI_API_KEY') ?: '';
if ($apiKey !== '') {
    $sent = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['HTTP_X_API_KEY'] ?? '');
    if (!hash_equals('Bearer ' . $apiKey, $sent) && !hash_equals($apiKey, $sent)) {
        fail('invalid api key', 401, 'auth_error');
    }
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$client = new DuckAI();

if ($path === '/health') {
    $node = trim((string) @shell_exec('node -v 2>&1'));
    pretty([
        'status'    => 'ok',
        'php'       => PHP_VERSION,
        'node'      => $node !== '' ? $node : 'not found',
        'proc_open' => function_exists('proc_open'),
        'solver'    => is_file(__DIR__ . '/bin/solver.js'),
    ]);
}

if ($path === '/v1/models') {
    $data = [];
    foreach ($client->catalog() as $m) {
        $data[] = ['id' => $m['id'], 'object' => 'model', 'created' => time(), 'owned_by' => 'duckduckgo', 'name' => $m['name']];
    }
    pretty(['object' => 'list', 'data' => $data]);
}

if ($path !== '/v1/chat/completions') fail("no route for $path", 404, 'not_found');

/* ------------------------------------------------------------- lmnXrequest */

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($body)) fail('invalid JSON body');
    $messages = $body['messages'] ?? null;
    $model    = $body['model'] ?? null;
    $effort   = $body['reasoning_effort'] ?? null;
    $stream   = !empty($body['stream']) && $body['stream'] !== 'false';
} elseif ($method === 'GET') {
    $q = $_GET;
    $messages = null;
    if (!empty($q['messages'])) {
        $parsed = json_decode((string) $q['messages'], true);
        if (is_array($parsed)) $messages = $parsed;
    }
    if (!$messages) {
        $text = $q['q'] ?? $q['prompt'] ?? $q['text'] ?? $q['message'] ?? $q['query'] ?? null;
        if ($text === null || $text === '') fail('missing query: q=<prompt> (or messages=<json>)');
        $messages = [];
        $system = $q['system'] ?? $q['instructions'] ?? null;
        if ($system !== null && $system !== '') $messages[] = ['role' => 'system', 'content' => $system];
        $messages[] = ['role' => 'user', 'content' => $text];
    }
    $model  = $q['model'] ?? null;
    $effort = $q['reasoning_effort'] ?? $q['effort'] ?? null;
    $stream = in_array(strtolower((string) ($q['stream'] ?? '')), ['1', 'true', 'yes', 'on'], true);
} else {
    fail('GET or POST required', 405, 'method_error');
}

if (!is_array($messages) || !$messages) fail('messages[] is required');
$model = is_string($model) && $model !== '' ? $model : 'gpt-5.6-luna';

/* --------------------------------------------------------------- lmnXflatten */

$system = [];
$turns  = [];
foreach ($messages as $m) {
    $text = is_array($m['content'] ?? null)
        ? implode("\n", array_map(static fn ($p) => is_string($p) ? $p : (string) ($p['text'] ?? ''), $m['content']))
        : (string) ($m['content'] ?? '');
    if (trim($text) === '') continue;
    $role = $m['role'] ?? 'user';
    if ($role === 'system' || $role === 'developer') { $system[] = $text; continue; }
    $turns[] = ($role === 'assistant' ? 'Assistant: ' : 'User: ') . $text;
}

$prompt = '';
if ($system) $prompt .= "System instructions:\n" . implode("\n\n", $system) . "\n\n";
if (count($turns) > 1) $prompt .= "Conversation so far:\n" . implode("\n", array_slice($turns, 0, -1)) . "\n\n";
$prompt .= end($turns) ?: 'Hello';

if (strlen($prompt) > DuckAI::MAX_PROMPT) {
    $half = (int) (DuckAI::MAX_PROMPT / 2);
    $prompt = substr($prompt, 0, $half) . "\n\n[context truncated]\n\n" . substr($prompt, -$half);
}

$id = 'chatcmpl-' . bin2hex(random_bytes(8));

/* --------------------------------------------------------------- DARK LMNx9 */

if ($stream) {
    header('Content-Type: text/event-stream; charset=utf-8');
    header('Cache-Control: no-cache');
    header('X-Accel-Buffering: no');
    while (ob_get_level()) ob_end_flush();

    $emit = static function (array $payload) {
        echo 'data: ', json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n\n";
        @ob_flush();
        @flush();
    };
    $base = ['id' => $id, 'object' => 'chat.completion.chunk', 'created' => time(), 'model' => $model, 'developer' => DEV, 'telegram' => TG];

    try {
        $client->stream($prompt, $model, $effort, static function (string $delta) use ($emit, $base) {
            $emit($base + ['choices' => [['index' => 0, 'delta' => ['content' => $delta], 'finish_reason' => null]]]);
        });
        $emit($base + ['choices' => [['index' => 0, 'delta' => [], 'finish_reason' => 'stop']]]);
    } catch (Throwable $e) {
        $emit(['error' => ['message' => $e->getMessage(), 'type' => 'upstream_error'], 'developer' => DEV, 'telegram' => TG]);
    }
    echo "data: [DONE]\n\n";
    exit;
}

try {
    $text = $client->stream($prompt, $model, $effort);
} catch (Throwable $e) {
    fail($e->getMessage(), 502, 'upstream_error');
}

pretty([
    'id'      => $id,
    'object'  => 'chat.completion',
    'created' => time(),
    'model'   => $model,
    'choices' => [[
        'index'         => 0,
        'message'       => ['role' => 'assistant', 'content' => $text],
        'finish_reason' => 'stop',
    ]],
    'usage' => ['prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0],
]);
