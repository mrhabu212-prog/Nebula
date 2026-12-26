<?php
// =============================================
//     * Coded By - DARK LMNx9 (Limon Hossain)
//     * GitHub - https://github.com/LMNx9-JOHNY
//     * WhatsApp - https://wa.me/19707808868
//     * Telegram - https://t.me/x_LMNx9
//     * Website - https://lmnx9.shop
// =============================================
// * Join Telegram Group : t.me/+Q06RbESuEsE2MDFl
// =============================================
declare(strict_types=1);

const DEV = 'DARK LMNx9';
const TG  = '@x_LMNx9';
const TGX = 'https://t.me/x_LMNx9';
const WEBX = 'https://lmnx9.shop';
const WPX = 'https://wa.me/19707808868';
const GITX = 'https://github.com/LMNx9-JOHNY';
const CHX = 'http://t.me/+Q06RbESuEsE2MDFl';

const BASE_URL   = 'https://duckduckgo.com';
const ORIGIN     = 'https://duck.ai';
const UA         = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36';
const COOKIES    = '5=1; dcm=3; dcs=1';
const MAX_PROMPT = 16000;

const MODELS = [
    'gpt-5.6-luna'         => ['none', ['none', 'low']],
    'gpt-5.6-terra'        => ['none', ['none', 'low']],
    'gpt-5.6-sol'          => ['none', ['none', 'low']],
    'gpt-6-luna'           => ['low',  ['low']],
    'gpt-5.4-mini'         => ['none', ['none', 'low']],
    'gpt-5.4-nano'         => ['none', ['none', 'low']],
    'gpt-5-mini'           => ['minimal', ['minimal', 'low']],
    'claude-sonnet-4-6'    => ['none', ['none', 'low']],
    'claude-haiku-4-5'     => ['none', ['none', 'low']],
    'claude-opus-4-8'      => ['none', ['none', 'low']],
    'mistral-small-2603'   => ['',     []],
    'tinfoil/gpt-oss-120b' => ['low',  ['low']],
    'tinfoil/gemma4-31b'   => ['low',  ['low']],
];

/* ------------------------------------------------------------------ lmnXoutput */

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

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$apiKey = getenv('DUCKAI_API_KEY') ?: '';
if ($apiKey !== '') {
    $sent = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['HTTP_X_API_KEY'] ?? '');
    if (!hash_equals('Bearer ' . $apiKey, $sent) && !hash_equals($apiKey, $sent)) {
        fail('invalid api key', 401, 'auth_error');
    }
}

/* ----------------------------------------------------------------- lmnXrouting */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$dir  = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');

if ($dir !== '' && str_starts_with($path, $dir)) {
    $path = substr($path, strlen($dir));
}
if (str_ends_with($path, '.php')) {
    $path = substr($path, 0, -4);
}
$path = '/' . trim($path, '/');

$scriptBase = '/' . basename($_SERVER['SCRIPT_NAME'] ?? '', '.php');
if ($path === $scriptBase) {
    $path = '/';
}

if (isset($_GET['route'])) {
    $path = '/' . trim((string) $_GET['route'], '/');
}

if (isset($_GET['route'])) {
    $path = '/' . trim((string) $_GET['route'], '/');
}

/* ------------------------------------------------------------------ lmnXhealth */

if ($path === '/health') {
    $node = '';
    foreach (['proc_open', 'shell_exec', 'exec'] as $fn) {
        if (function_exists($fn)) { $node = $fn; break; }
    }
    $version = '';
    if ($node !== '' && $node !== 'proc_open') {
        $version = trim((string) @shell_exec('node -v 2>&1'));
    }
    pretty([
        'status'     => 'ok',
        'php'        => PHP_VERSION,
        'transport'  => $node !== '' ? $node : 'none',
        'node'       => $version !== '' ? $version : 'unknown',
        'remote'     => getenv('DUCKAI_SOLVER_URL') ?: 'unset',
        'curl'       => function_exists('curl_init'),
    ]);
}

/* ------------------------------------------------------------------ lmnXsolver */

function solverSource(): string
{
    static $cached = null;
    if ($cached !== null) return $cached;

    $file = sys_get_temp_dir() . '/duckai_solver_' . substr(md5(SOLVER_JS), 0, 10) . '.js';
    if (!is_file($file) || filesize($file) < 1000) {
        file_put_contents($file, SOLVER_JS, LOCK_EX);
    }
    return $cached = $file;
}

function solveChallenge(string $js): array
{
    $remote = getenv('DUCKAI_SOLVER_URL') ?: '';

    $raw = '';

    if (function_exists('proc_open')) {
        $proc = @proc_open(
            ['node', solverSource(), UA],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        if (is_resource($proc)) {
            fwrite($pipes[0], $js);
            fclose($pipes[0]);
            $raw = (string) stream_get_contents($pipes[1]);
            stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proc);
        }
    }

    if (trim($raw) === '' && function_exists('shell_exec')) {
        $tmp = tempnam(sys_get_temp_dir(), 'duckai_');
        file_put_contents($tmp, $js);
        $raw = (string) @shell_exec('node ' . escapeshellarg(solverSource()) . ' ' . escapeshellarg(UA) . ' < ' . escapeshellarg($tmp) . ' 2>/dev/null');
        @unlink($tmp);
    }

    if (trim($raw) === '' && function_exists('exec')) {
        $tmp = tempnam(sys_get_temp_dir(), 'duckai_');
        file_put_contents($tmp, $js);
        $lines = [];
        @exec('node ' . escapeshellarg(solverSource()) . ' ' . escapeshellarg(UA) . ' < ' . escapeshellarg($tmp) . ' 2>/dev/null', $lines);
        @unlink($tmp);
        $raw = implode('', $lines);
    }

    if (trim($raw) === '' && $remote !== '') {
        $ch = curl_init($remote);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode(['challenge' => $js]),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
        ]);
        $resp = curl_exec($ch);
        curl_close($ch);
        if (is_string($resp)) {
            $decoded = json_decode($resp, true);
            if (is_array($decoded) && isset($decoded['proof'])) return ['proof' => (string) $decoded['proof']];
            $raw = $resp;
        }
    }

    if (trim($raw) === '') {
        fail('no solver transport: enable proc_open/shell_exec/exec or set DUCKAI_SOLVER_URL', 502, 'solver_error');
    }

    $result = json_decode($raw, true);
    if (!is_array($result)) fail('solver returned non-JSON: ' . substr($raw, 0, 200), 502, 'solver_error');
    if (isset($result['__error'])) fail('challenge: ' . substr((string) $result['__error'], 0, 200), 502, 'solver_error');

    return $result;
}

/* ------------------------------------------------------------------- lmnXhttp */

function upstream(string $method, string $path, array $headers = [], ?string $body = null, ?string $jar = null): array
{
    $ch = curl_init(BASE_URL . $path);
    $got = [];

    $h = array_merge([
        'User-Agent: ' . UA,
        'Accept-Language: en-US,en;q=0.9',
        'Sec-Ch-Ua: "Not)A;Brand";v="8", "Chromium";v="138", "Brave";v="138"',
        'Sec-Ch-Ua-Mobile: ?0',
        'Sec-Ch-Ua-Platform: "Windows"',
        'Sec-Fetch-Dest: empty',
        'Sec-Fetch-Mode: cors',
        'Sec-Fetch-Site: same-origin',
        'Cookie: ' . COOKIES,
    ], $headers);

    $opts = [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 90,
        CURLOPT_ENCODING       => '',
        CURLOPT_HTTPHEADER     => $h,
        CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$got) {
            if (str_contains($line, ':')) {
                [$k, $v] = explode(':', $line, 2);
                $got[strtolower(trim($k))] = trim($v);
            }
            return strlen($line);
        },
    ];
    if ($jar !== null) {
        $opts[CURLOPT_COOKIEJAR]  = $jar;
        $opts[CURLOPT_COOKIEFILE] = $jar;
    }
    if ($body !== null) $opts[CURLOPT_POSTFIELDS] = $body;

    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    if ($resp === false) {
        $err = curl_error($ch);
        curl_close($ch);
        fail('curl: ' . $err, 502, 'upstream_error');
    }
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    return [$status, (string) $resp, $got];
}

function feVersion(?string $jar): string
{
    [$status, $html] = upstream('GET', '/', [
        'Accept: text/html',
        'Cookie: ' . COOKIES,
    ], null, $jar);
    if ($status !== 200) fail("bootstrap HTTP $status", 502, 'upstream_error');

    $tag = preg_match('/data-version-tag="([^"]*)"/', $html, $m) ? $m[1] : 'dev';
    $sha = preg_match('/data-version-sha="([^"]*)"/', $html, $m2) ? $m2[1] : 'hash';
    return "$tag-$sha";
}

function buildProof(string $challengeB64): string
{
    $js = base64_decode(str_pad($challengeB64, (int) (ceil(strlen($challengeB64) / 4) * 4), '='), true);
    if ($js === false) fail('challenge not base64', 502, 'solver_error');

    $solved = solveChallenge($js);
    if (isset($solved['proof'])) return $solved['proof'];

    $proof = $solved;
    $proof['client_hashes'] = array_map(
        static fn ($v) => base64_encode(hash('sha256', (string) $v, true)),
        $solved['client_hashes'] ?? []
    );
    $meta = is_array($solved['meta'] ?? null) ? $solved['meta'] : [];
    $meta['origin']   = ORIGIN;
    $meta['stack']    = "Error\nat l (https://duck.ai/dist/duckai-dist/entry.duckai.js:2:2129171)";
    $meta['duration'] = (string) random_int(8, 20);
    $proof['meta']    = $meta;

    return base64_encode(json_encode($proof, JSON_UNESCAPED_SLASHES));
}

function signals(): string
{
    return base64_encode(json_encode([
        'start'  => (int) round(microtime(true) * 1000),
        'events' => [['name' => 'startNewChat', 'delta' => 72]],
        'end'    => 4151,
    ], JSON_UNESCAPED_SLASHES));
}

/* ------------------------------------------------------------------ lmnXroutes */

if ($path === '/v1/models') {
    $data = [];
    try {
        $jar = tempnam(sys_get_temp_dir(), 'duckai_jar_');
        $version = feVersion($jar);
        [$status, $body] = upstream('GET', '/duckchat/v1/models', [
            'Accept: application/json',
            'x-fe-version: ' . $version,
        ], null, $jar);
        @unlink($jar);

        $json = $status === 200 ? json_decode($body, true) : null;
        foreach (($json['models'] ?? $json ?? []) as $m) {
            $id = is_array($m) ? ($m['id'] ?? null) : (is_string($m) ? $m : null);
            if ($id) $data[] = ['id' => $id, 'object' => 'model', 'created' => time(), 'owned_by' => 'duckduckgo'];
        }
    } catch (Throwable) {
        // dark@lmnx9
    }
    if (!$data) {
        foreach (array_keys(MODELS) as $id) {
            $data[] = ['id' => $id, 'object' => 'model', 'created' => time(), 'owned_by' => 'duckduckgo'];
        }
    }
    pretty(['object' => 'list', 'data' => $data]);
}

$isChat = $path === '/v1/chat/completions'
    || ($path === '/' && (isset($_GET['q']) || isset($_GET['messages'])));

if (!$isChat) {
    if ($path !== '/') fail("no route for $path", 404, 'not_found');

    $usage = "---------------------------------------------------------\n"
        . "* DARK CLI — OpenAI-compatible (duck.ai)\n"
        . "---------------------------------------------------------\n"
        . '* API Developer: ' . DEV . "\n"
        . '* Dev WhatsApp: ' . WPX . "\n"
        . '* Dev Telegram: ' . TGX . "\n"
        . '* Dev Website: ' . WEBX . "\n"
        . '* Dev GitHub: ' . GITX . "\n"
        . '* Join Group: ' . CHX . "\n"
        . "---------------------------------------------------------\n"
        . "* GET  ?q=hello&model=gpt-5.6-luna\n"
        . "* POST /v1/chat/completions\n"
        . "---------------------------------------------------------\n";
    header('Content-Type: text/plain; charset=utf-8');
    echo $usage;
    exit;
}

/* ------------------------------------------------------------ lmnXrequest shape */

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
    $body = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($body)) fail('invalid JSON body');
    $messages = $body['messages'] ?? null;
    $model    = $body['model'] ?? null;
    $effort   = $body['reasoning_effort'] ?? null;
    $stream   = !empty($body['stream']) && $body['stream'] !== 'false';
} elseif ($method === 'GET') {
    $messages = null;
    if (!empty($_GET['messages'])) {
        $parsed = json_decode((string) $_GET['messages'], true);
        if (is_array($parsed)) $messages = $parsed;
    }
    if (!$messages) {
        $text = $_GET['q'] ?? $_GET['prompt'] ?? $_GET['text'] ?? $_GET['message'] ?? $_GET['query'] ?? null;
        if ($text === null || $text === '') fail('missing query: q=<prompt>');
        $messages = [];
        $system = $_GET['system'] ?? $_GET['instructions'] ?? null;
        if ($system !== null && $system !== '') $messages[] = ['role' => 'system', 'content' => $system];
        $messages[] = ['role' => 'user', 'content' => $text];
    }
    $model  = $_GET['model'] ?? null;
    $effort = $_GET['reasoning_effort'] ?? $_GET['effort'] ?? null;
    $stream = in_array(strtolower((string) ($_GET['stream'] ?? '')), ['1', 'true', 'yes', 'on'], true);
} else {
    fail('GET or POST required', 405, 'method_error');
}

if (!is_array($messages) || !$messages) fail('messages[] is required');
$model = is_string($model) && $model !== '' ? $model : 'gpt-5.6-luna';

[$defaultEffort, $allowedEffort] = MODELS[$model] ?? ['none', ['none', 'low']];
$effortOut = null;
if ($allowedEffort) {
    $effortOut = (is_string($effort) && in_array($effort, $allowedEffort, true)) ? $effort : $defaultEffort;
    if ($effortOut === '') $effortOut = null;
}

/* ---------------------------------------------------------------- lmnXflatten */

$systemLines = [];
$turns = [];
foreach ($messages as $m) {
    $text = is_array($m['content'] ?? null)
        ? implode("\n", array_map(static fn ($p) => is_string($p) ? $p : (string) ($p['text'] ?? ''), $m['content']))
        : (string) ($m['content'] ?? '');
    if (trim($text) === '') continue;
    $role = $m['role'] ?? 'user';
    if ($role === 'system' || $role === 'developer') { $systemLines[] = $text; continue; }
    $turns[] = ($role === 'assistant' ? 'Assistant: ' : 'User: ') . $text;
}

$prompt = '';
if ($systemLines) $prompt .= "System instructions:\n" . implode("\n\n", $systemLines) . "\n\n";
if (count($turns) > 1) $prompt .= "Conversation so far:\n" . implode("\n", array_slice($turns, 0, -1)) . "\n\n";
$prompt .= end($turns) ?: 'Hello';

if (strlen($prompt) > MAX_PROMPT) {
    $half = (int) (MAX_PROMPT / 2);
    $prompt = substr($prompt, 0, $half) . "\n\n[context truncated]\n\n" . substr($prompt, -$half);
}

$id = 'chatcmpl-' . bin2hex(random_bytes(8));

/* ------------------------------------------------------------------ lmnXstream */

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
    $chunkBase = ['id' => $id, 'object' => 'chat.completion.chunk', 'created' => time(), 'model' => $model, 'developer' => DEV, 'telegram' => TG];

    try {
        $jar = tempnam(sys_get_temp_dir(), 'duckai_jar_');
        $version = feVersion($jar);
        [$status, $body, $headers] = upstream('GET', '/duckchat/v1/status', [
            'Accept: text/event-stream',
            'x-vqd-accept: 1',
            'Cache-Control: no-store',
            'x-fe-version: ' . $version,
            'Referer: ' . BASE_URL . '/',
        ], null, $jar);

        $raw = $headers['x-vqd-hash-1'] ?? '';
        if ($raw === '') throw new RuntimeException("no challenge (HTTP $status)");
        $proof = buildProof($raw);

        $payload = json_encode([
            'model'                      => $model,
            'messages'                   => [['role' => 'user', 'content' => [['type' => 'text', 'text' => $prompt]]]],
            'canUseTools'                => false,
            'reasoningEffort'            => $effortOut,
            'canUseApproxLocation'       => null,
            'canDelegateImageGeneration' => null,
            'canShowGreeting'            => false,
        ], JSON_UNESCAPED_SLASHES);

        $ch = curl_init(BASE_URL . '/duckchat/v1/chat');
        $code = 0;
        $buf = '';
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'User-Agent: ' . UA,
                'Content-Type: application/json',
                'Accept: text/event-stream',
                'Origin: ' . ORIGIN,
                'Referer: ' . BASE_URL . '/',
                'x-fe-version: ' . $version,
                'x-fe-signals: ' . signals(),
                'X-Vqd-Hash-1: ' . $proof,
            ],
            CURLOPT_COOKIEJAR      => $jar,
            CURLOPT_COOKIEFILE     => $jar,
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_ENCODING       => '',
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$code) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) $code = (int) $m[1];
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION  => function ($ch, $chunk) use (&$code, &$buf, $emit, $chunkBase) {
                if ($code !== 200) return strlen($chunk);
                $buf .= $chunk;
                while (($pos = strpos($buf, "\n")) !== false) {
                    $line = rtrim(substr($buf, 0, $pos), "\r");
                    $buf = substr($buf, $pos + 1);
                    if (!str_starts_with($line, 'data: ')) continue;
                    $ev = json_decode(substr($line, 6), true);
                    if (!is_array($ev)) continue;
                    $msg = $ev['message'] ?? null;
                    if (is_string($msg) && $msg !== '') {
                        $emit($chunkBase + ['choices' => [['index' => 0, 'delta' => ['content' => $msg], 'finish_reason' => null]]]);
                    }
                }
                return strlen($chunk);
            },
        ]);
        curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        @unlink($jar);

        if ($code !== 200) throw new RuntimeException($code ? "upstream HTTP $code" : 'curl: ' . $err);

        $emit($chunkBase + ['choices' => [['index' => 0, 'delta' => [], 'finish_reason' => 'stop']]]);
    } catch (Throwable $e) {
        $emit(['error' => ['message' => $e->getMessage(), 'type' => 'upstream_error'], 'developer' => DEV, 'telegram' => TG]);
    }

    echo "data: [DONE]\n\n";
    exit;
}

/* -------------------------------------------------------------- lmnXnon-stream */

$answer = null;
$lastError = 'unknown';

for ($attempt = 0; $attempt < 4; $attempt++) {
    try {
        $jar = tempnam(sys_get_temp_dir(), 'duckai_jar_');
        $version = feVersion($jar);

        [$status, , $headers] = upstream('GET', '/duckchat/v1/status', [
            'Accept: text/event-stream',
            'x-vqd-accept: 1',
            'Cache-Control: no-store',
            'x-fe-version: ' . $version,
            'Referer: ' . BASE_URL . '/',
        ], null, $jar);

        $raw = $headers['x-vqd-hash-1'] ?? '';
        if ($raw === '') throw new RuntimeException("no challenge (HTTP $status)");
        $proof = buildProof($raw);

        $payload = json_encode([
            'model'                      => $model,
            'messages'                   => [['role' => 'user', 'content' => [['type' => 'text', 'text' => $prompt]]]],
            'canUseTools'                => false,
            'reasoningEffort'            => $effortOut,
            'canUseApproxLocation'       => null,
            'canDelegateImageGeneration' => null,
            'canShowGreeting'            => false,
        ], JSON_UNESCAPED_SLASHES);

        [$code, $body] = upstream('POST', '/duckchat/v1/chat', [
            'Content-Type: application/json',
            'Accept: text/event-stream',
            'Origin: ' . ORIGIN,
            'Referer: ' . BASE_URL . '/',
            'x-fe-version: ' . $version,
            'x-fe-signals: ' . signals(),
            'X-Vqd-Hash-1: ' . $proof,
        ], $payload, $jar);
        @unlink($jar);

        if ($code !== 200) {
            $lastError = "HTTP $code: " . substr($body, 0, 160);
            if ($code === 418 || $code === 429) { sleep(2 + $attempt * 2); continue; }
            break;
        }

        $answer = '';
        foreach (preg_split('/\r?\n/', $body) as $line) {
            if (!str_starts_with($line, 'data: ')) continue;
            $ev = json_decode(substr($line, 6), true);
            if (is_array($ev) && is_string($ev['message'] ?? null)) $answer .= $ev['message'];
        }
        break;
    } catch (Throwable $e) {
        $lastError = $e->getMessage();
        sleep(2 + $attempt * 2);
    }
}

if ($answer === null || $answer === '') {
    fail('upstream failed: ' . $lastError, 502, 'upstream_error');
}

pretty([
    'id'      => $id,
    'object'  => 'chat.completion',
    'created' => time(),
    'model'   => $model,
    'choices' => [[
        'index'         => 0,
        'message'       => ['role' => 'assistant', 'content' => $answer],
        'finish_reason' => 'stop',
    ]],
    'usage' => ['prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0],
]);

/* ================================================================= LMNx9 solver JS */

define('SOLVER_JS', <<<'JS'
const fs = require('fs');
const UA = process.argv[2] || 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36';
const source = fs.readFileSync(0, 'utf8');
globalThis.__goUserAgent = UA;
globalThis.__goLocation = { href: 'https://duck.ai/', origin: 'https://duck.ai', protocol: 'https:', host: 'duck.ai', hostname: 'duck.ai', port: '', pathname: '/', search: '', hash: '' };
function prelude() {
  'use strict';
  const userAgent = globalThis.__goUserAgent;
  function TextEncoderShim() {}
  TextEncoderShim.prototype.encode = function (value) {
    const encoded = encodeURIComponent(String(value));
    const bytes = [];
    for (let i = 0; i < encoded.length; i++) {
      if (encoded[i] === '%') { bytes.push(parseInt(encoded.slice(i + 1, i + 3), 16)); i += 2; }
      else bytes.push(encoded.charCodeAt(i));
    }
    return new Uint8Array(bytes);
  };
  const nav = { userAgent, platform: 'Win32', language: 'en-US', languages: ['en-US', 'en'], cookieEnabled: true, onLine: true, hardwareConcurrency: 4, maxTouchPoints: 0, vendor: 'Google Inc.', vendorSub: '', productSub: '20030107', appCodeName: 'Mozilla', appName: 'Netscape', appVersion: userAgent, product: 'Gecko', doNotTrack: null, webdriver: false, deviceMemory: 8, mimeTypes: { length: 0, item: () => null, namedItem: () => null }, plugins: { length: 0, item: () => null, namedItem: () => null }, javaEnabled: () => false };
  function NodeList(items) { const v = items || []; for (let i = 0; i < v.length; i++) this[i] = v[i]; this.length = v.length; }
  NodeList.prototype.item = function (i) { return this[i] || null; };
  NodeList.prototype.forEach = function (fn) { for (let i = 0; i < this.length; i++) fn(this[i], i, this); };
  function Element(tagName) {
    const name = String(tagName || '').toUpperCase();
    this.tagName = name; this.nodeType = 1; this.nodeName = name; this.children = []; this.parentNode = null;
    this.ownerDocument = null; this.attributes = {}; this.innerHTML = ''; this.textContent = ''; this.srcdoc = ''; this.src = '';
    this.style = { cssText: '', display: 'inline-block', getPropertyValue(n) { return String(n).toLowerCase() === 'display' ? this.display || 'inline-block' : ''; } };
    this.offsetWidth = 1; this.offsetHeight = 1; this.scrollHeight = 1; this.clientWidth = 1; this.clientHeight = 1;
  }
  Element.prototype.appendChild = function (c) { c.parentNode = this; c.ownerDocument = this.ownerDocument; this.children.push(c); return c; };
  Element.prototype.removeChild = function (c) { const i = this.children.indexOf(c); if (i >= 0) { this.children.splice(i, 1); c.parentNode = null; } return c; };
  const ATTR = new RegExp('^([a-z0-9_-]+)\\[([a-z0-9_-]+)=(["\']?)([^"\'\\]]+)\\3\\]$', 'i');
  function matches(el, sel) { const m = sel.match(ATTR); if (!m) return false; const t = m[1].toLowerCase(); if (t !== '*' && el.tagName && el.tagName.toLowerCase() !== t) return false; return el.getAttribute(m[2]) === m[4]; }
  function collect(el, fn, out) { if (fn(el)) out.push(el); if (el.children) for (let i = 0; i < el.children.length; i++) collect(el.children[i], fn, out); }
  Element.prototype.querySelectorAll = function (sel) {
    sel = String(sel || '').toLowerCase();
    if (sel === '#jsa' && this.ownerDocument && this.ownerDocument.__jsa) return new NodeList([this.ownerDocument.__jsa]);
    if (sel.indexOf('meta[') === 0) { const out = []; if (this.children) for (let i = 0; i < this.children.length; i++) collect(this.children[i], el => matches(el, sel), out); return new NodeList(out); }
    return new NodeList([]);
  };
  Element.prototype.querySelector = function (sel) { const l = this.querySelectorAll(sel); return l.length ? l[0] : null; };
  Element.prototype.getAttribute = function (n) { return this.attributes[String(n)] || null; };
  Element.prototype.setAttribute = function (n, v) { this.attributes[String(n)] = String(v); };
  Element.prototype.getBoundingClientRect = function () { return { width: 1, height: 1, top: 0, right: 1, bottom: 1, left: 0 }; };
  Element.prototype.addEventListener = function () {};
  Element.prototype.removeEventListener = function () {};
  Element.prototype.focus = function () {};
  Element.prototype.blur = function () {};
  Element.prototype.cloneNode = function () { return Object.create(this); };
  function HTMLElement() { Element.apply(this, arguments); }
  HTMLElement.prototype = Object.create(Element.prototype);
  function makeDocument() {
    const docEl = new Element('html'), head = new Element('head'), body = new Element('body');
    const doc = { documentElement: docEl, head, body, cookie: '', title: '', referrer: '', URL: 'https://duck.ai/', domain: 'duck.ai', readyState: 'complete', visibilityState: 'visible', hidden: false, defaultView: null, __jsa: null, location: globalThis.__goLocation,
      createElement(t) { const el = new Element(t); el.ownerDocument = this; return el; },
      createTextNode: () => ({}), createComment: () => ({}), createEvent: () => ({ initEvent() {} }), dispatchEvent: () => true,
      addEventListener() {}, removeEventListener() {}, querySelectorAll: s => docEl.querySelectorAll(s),
      querySelector: s => (s === '#jsa' && this.__jsa ? this.__jsa : docEl.querySelector(s)),
      getElementById: id => (id === 'jsa' && this.__jsa ? this.__jsa : null) };
    docEl.ownerDocument = doc; head.ownerDocument = doc; body.ownerDocument = doc;
    docEl.appendChild(head); docEl.appendChild(body);
    return doc;
  }
  const doc = makeDocument(), contentDoc = makeDocument();
  const csp = contentDoc.createElement('meta');
  csp.setAttribute('http-equiv', 'Content-Security-Policy');
  csp.setAttribute('content', "default-src 'none'; script-src 'unsafe-inline';");
  contentDoc.head.appendChild(csp);
  const frame = doc.createElement('iframe');
  frame.setAttribute('id', 'jsa'); frame.setAttribute('sandbox', 'allow-scripts allow-same-origin');
  frame.style.cssText = 'position: absolute; left: -9999px; top: -9999px;';
  frame.srcdoc = '<!DOCTYPE html><html><head></head><body></body></html>';
  const contentWin = { TextEncoder: TextEncoderShim, navigator: nav, document: contentDoc,
    location: { href: 'about:srcdoc', origin: 'null', protocol: 'about:', hostname: '', pathname: 'srcdoc' },
    btoa: v => globalThis.__goBtoa(v), atob: v => globalThis.__goAtob(v),
    setTimeout: fn => { if (typeof fn === 'function') fn(); return 0; }, clearTimeout() {}, setInterval: () => 0, clearInterval() {},
    addEventListener() {}, removeEventListener() {}, postMessage() {},
    getComputedStyle: el => (el && el.style ? el.style : { getPropertyValue: () => '', cssText: '' }),
    screen: { width: 1920, height: 1080, availWidth: 1920, availHeight: 1040, colorDepth: 24, pixelDepth: 24 },
    crypto: { subtle: { digest: () => Promise.resolve(new ArrayBuffer(32)) } },
    performance: { now: () => Date.now() % 1000 + Math.random() },
    console: { log() {}, warn() {}, error() {}, info() {}, debug() {} } };
  contentWin.self = contentWin; contentWin.window = contentWin; contentWin.top = globalThis; contentWin.parent = globalThis;
  contentDoc.defaultView = contentWin; frame.contentDocument = contentDoc; frame.contentWindow = contentWin;
  doc.body.appendChild(frame); doc.__jsa = frame;
  const def = (o, n, v) => Object.defineProperty(o, n, { value: v, writable: true, configurable: true });
  def(globalThis, 'window', globalThis); def(globalThis, 'self', globalThis); def(globalThis, 'top', globalThis); def(globalThis, 'parent', globalThis);
  def(globalThis, 'document', doc); def(globalThis, 'location', globalThis.__goLocation); def(globalThis, 'navigator', nav);
  def(globalThis, 'TextEncoder', TextEncoderShim); def(globalThis, 'Element', Element); def(globalThis, 'HTMLElement', HTMLElement); def(globalThis, 'NodeList', NodeList);
  def(globalThis, 'btoa', v => globalThis.__goBtoa(v)); def(globalThis, 'atob', v => globalThis.__goAtob(v));
  def(globalThis, 'getComputedStyle', el => (el && el.style ? el.style : { getPropertyValue: () => '', cssText: '' }));
  def(globalThis, 'setTimeout', fn => { if (typeof fn === 'function') fn(); return 0; });
  def(globalThis, 'clearTimeout', () => {}); def(globalThis, 'setInterval', () => 0); def(globalThis, 'clearInterval', () => {});
  def(globalThis, 'performance', { now: () => Date.now() % 1000 + Math.random(), timeOrigin: Date.now() - 1000 });
  def(globalThis, 'crypto', { subtle: { digest: () => Promise.resolve(new ArrayBuffer(32)) }, getRandomValues(a) { for (let i = 0; i < a.length; i++) a[i] = Math.floor(Math.random() * 256); return a; } });
  def(globalThis, 'screen', { width: 1920, height: 1080, availWidth: 1920, availHeight: 1040, colorDepth: 24, pixelDepth: 24 });
  def(globalThis, 'console', { log() {}, warn() {}, error() {}, info() {}, debug() {} });
  def(globalThis, 'requestAnimationFrame', fn => { if (typeof fn === 'function') fn(0); return 0; });
  def(globalThis, 'matchMedia', () => ({ matches: false, addListener() {}, removeListener() {} }));
  def(globalThis, '__DDG_BE_VERSION__', 'dev'); def(globalThis, '__DDG_FE_CHAT_HASH__', 'hash');
}
function goBtoa(s) {
  const b = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/';
  let o = '', i = 0; s = String(s);
  for (; i < s.length; i += 3) {
    const c1 = s.charCodeAt(i), c2 = s.charCodeAt(i + 1), c3 = s.charCodeAt(i + 2);
    const e1 = c1 >> 2, e2 = ((c1 & 3) << 4) | (isNaN(c2) ? 0 : c2 >> 4), e3 = ((c2 & 15) << 2) | (isNaN(c3) ? 0 : c3 >> 6), e4 = c3 & 63;
    o += b.charAt(e1) + b.charAt(e2) + (isNaN(c2) ? '=' : b.charAt(e3)) + (isNaN(c3) ? '=' : b.charAt(e4));
  }
  return o;
}
function goAtob(s) {
  const b = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/=';
  let o = '', i = 0; s = String(s).replace(/=+$/, '');
  for (; i < s.length;) {
    const e1 = b.indexOf(s.charAt(i++)), e2 = b.indexOf(s.charAt(i++)), e3 = b.indexOf(s.charAt(i++)), e4 = b.indexOf(s.charAt(i++));
    o += String.fromCharCode((e1 << 2) | (e2 >> 4));
    if (e3 > 0 && e3 !== 64) o += String.fromCharCode(((e2 & 15) << 4) | (e3 >> 2));
    if (e4 > 0 && e4 !== 64) o += String.fromCharCode(((e3 & 3) << 6) | e4);
  }
  return o;
}
globalThis.__goBtoa = goBtoa;
globalThis.__goAtob = goAtob;
prelude();
(async () => {
  try {
    const result = await new Function('return (' + source + ')')();
    process.stdout.write(JSON.stringify(result));
  } catch (e) {
    process.stdout.write(JSON.stringify({ __error: String((e && e.stack) || e) }));
  }
})();
JS
);
