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
final class DuckAIException extends RuntimeException
{
    public function __construct(string $message, public ?int $status = null)
    {
        parent::__construct($message);
    }
}

final class DuckAI
{
    public const BASE   = 'https://duckduckgo.com';
    public const ORIGIN = 'https://duck.ai';
    public const UA     = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36';
    public const COOKIES = '5=1; dcm=3; dcs=1';
    public const MAX_PROMPT = 16000;

    public const MODELS = [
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

    private string $nodeBin;
    private string $solver;
    private string $jar;
    private string $feVersion = '';

    public function __construct()
    {
        $this->nodeBin = getenv('DUCKAI_NODE') ?: 'node';
        $this->solver  = dirname(__DIR__) . '/bin/solver.js';
        $this->jar     = sys_get_temp_dir() . '/duckai_' . bin2hex(random_bytes(6)) . '.jar';
        touch($this->jar);
    }

    public function __destruct()
    {
        if (is_file($this->jar)) @unlink($this->jar);
    }

    private static function headers(array $extra = []): array
    {
        return array_merge([
            'User-Agent: ' . self::UA,
            'Accept-Language: en-US,en;q=0.9',
            'Sec-Ch-Ua: "Not)A;Brand";v="8", "Chromium";v="138", "Brave";v="138"',
            'Sec-Ch-Ua-Mobile: ?0',
            'Sec-Ch-Ua-Platform: "Windows"',
            'Sec-Fetch-Dest: empty',
            'Sec-Fetch-Mode: cors',
            'Sec-Fetch-Site: same-origin',
            'Sec-Gpc: 1',
            'Cookie: ' . self::COOKIES,
        ], $extra);
    }

    private function request(string $method, string $path, array $headers = [], ?string $body = null): array
    {
        $ch = curl_init(self::BASE . $path);
        $got = [];

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 90,
            CURLOPT_ENCODING       => '',
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_COOKIEJAR      => $this->jar,
            CURLOPT_COOKIEFILE     => $this->jar,
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$got) {
                if (str_contains($line, ':')) {
                    [$k, $v] = explode(':', $line, 2);
                    $got[strtolower(trim($k))] = trim($v);
                }
                return strlen($line);
            },
        ]);

        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);

        $resp = curl_exec($ch);
        if ($resp === false) throw new DuckAIException('curl: ' . curl_error($ch));
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        return [$status, (string) $resp, $got];
    }

    public function bootstrap(): void
    {
        [$status, $html] = $this->request('GET', '/', ['Accept: text/html']);
        if ($status !== 200) throw new DuckAIException("bootstrap HTTP $status", $status);

        $tag = preg_match('/data-version-tag="([^"]*)"/', $html, $m) ? $m[1] : 'dev';
        $sha = preg_match('/data-version-sha="([^"]*)"/', $html, $m2) ? $m2[1] : 'hash';
        $this->feVersion = "$tag-$sha";
    }

    private function fetchChallenge(): string
    {
        [$status, $body, $headers] = $this->request('GET', '/duckchat/v1/status', self::headers([
            'Accept: text/event-stream',
            'x-vqd-accept: 1',
            'Cache-Control: no-store',
            'x-fe-version: ' . $this->feVersion,
            'Referer: ' . self::BASE . '/',
        ]));

        $raw = $headers['x-vqd-hash-1'] ?? '';
        if ($raw === '') throw new DuckAIException("no challenge (HTTP $status)", $status);

        $decoded = base64_decode(str_pad($raw, (int) (ceil(strlen($raw) / 4) * 4), '='), true);
        if ($decoded === false) throw new DuckAIException('challenge is not base64');
        return $decoded;
    }

    private function solve(string $js): array
    {
        if (!function_exists('proc_open')) {
            throw new DuckAIException('proc_open is disabled on this host');
        }
        if (!is_file($this->solver)) {
            throw new DuckAIException('solver.js missing at ' . $this->solver);
        }

        $proc = proc_open(
            [$this->nodeBin, $this->solver, self::UA],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        if (!is_resource($proc)) throw new DuckAIException('cannot start node');

        fwrite($pipes[0], $js);
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($proc);

        if ($code !== 0 || trim((string) $out) === '') {
            throw new DuckAIException('solver failed: ' . substr(trim((string) $err), 0, 300));
        }

        $result = json_decode((string) $out, true);
        if (!is_array($result)) throw new DuckAIException('solver returned non-JSON');
        if (isset($result['__error'])) throw new DuckAIException('challenge: ' . substr((string) $result['__error'], 0, 300));

        return $result;
    }

    private function buildProof(array $solved): string
    {
        $proof = $solved;
        $proof['client_hashes'] = array_map(
            static fn ($v) => base64_encode(hash('sha256', (string) $v, true)),
            $solved['client_hashes']
        );

        $meta = is_array($solved['meta'] ?? null) ? $solved['meta'] : [];
        $meta['origin']   = self::ORIGIN;
        $meta['stack']    = "Error\nat l (https://duck.ai/dist/duckai-dist/entry.duckai.js:2:2129171)";
        $meta['duration'] = (string) random_int(8, 20);
        $proof['meta']    = $meta;

        return base64_encode(json_encode($proof, JSON_UNESCAPED_SLASHES));
    }

    private function signals(): string
    {
        return base64_encode(json_encode([
            'start'  => (int) round(microtime(true) * 1000),
            'events' => [['name' => 'startNewChat', 'delta' => 72]],
            'end'    => 4151,
        ], JSON_UNESCAPED_SLASHES));
    }

    public function catalog(): array
    {
        try {
            $this->bootstrap();
            [$status, $body] = $this->request('GET', '/duckchat/v1/models', self::headers([
                'Accept: application/json',
                'x-fe-version: ' . $this->feVersion,
                'Referer: ' . self::BASE . '/',
            ]));
            if ($status === 200) {
                $json = json_decode($body, true);
                $out = [];
                foreach (($json['models'] ?? $json) as $m) {
                    if (is_array($m) && isset($m['id'])) $out[] = ['id' => (string) $m['id'], 'name' => (string) ($m['name'] ?? $m['id'])];
                    elseif (is_string($m)) $out[] = ['id' => $m, 'name' => $m];
                }
                if ($out) return $out;
            }
        } catch (Throwable) {
            // dark@lmnx9
        }

        $out = [];
        foreach (array_keys(self::MODELS) as $id) $out[] = ['id' => $id, 'name' => $id];
        return $out;
    }

    private function effort(string $model, ?string $requested): ?string
    {
        [$default, $allowed] = self::MODELS[$model] ?? ['none', ['none', 'low']];
        if (!$allowed) return null;
        if ($requested !== null && in_array($requested, $allowed, true)) return $requested;
        return $default === '' ? null : $default;
    }

    public function stream(
        string $prompt,
        string $model = 'gpt-5.6-luna',
        ?string $effort = null,
        ?callable $onDelta = null,
        int $retries = 4
    ): string {
        if (strlen($prompt) > self::MAX_PROMPT) throw new DuckAIException('prompt exceeds 16k chars', 429);
        $onDelta ??= static function (string $d): void {};

        $last = 'unknown';
        $status = 0;

        for ($attempt = 0; $attempt < $retries; $attempt++) {
            $this->bootstrap();
            $proof = $this->buildProof($this->solve($this->fetchChallenge()));

            $payload = json_encode([
                'model'                      => $model,
                'messages'                   => [['role' => 'user', 'content' => [['type' => 'text', 'text' => $prompt]]]],
                'canUseTools'                => false,
                'reasoningEffort'            => $this->effort($model, $effort),
                'canUseApproxLocation'       => null,
                'canDelegateImageGeneration' => null,
                'canShowGreeting'            => false,
            ], JSON_UNESCAPED_SLASHES);

            [$status, $text] = $this->postStream($payload, self::headers([
                'Content-Type: application/json',
                'Accept: text/event-stream',
                'Origin: ' . self::ORIGIN,
                'Referer: ' . self::BASE . '/',
                'x-fe-version: ' . $this->feVersion,
                'x-fe-signals: ' . $this->signals(),
                'X-Vqd-Hash-1: ' . $proof,
            ]), $onDelta);

            if ($status === 200) return $text;
            $last = "HTTP $status";
            sleep(2 + $attempt * 2);
        }

        throw new DuckAIException("chat failed after $retries attempts ($last)", $status);
    }

    private function postStream(string $body, array $headers, callable $onDelta): array
    {
        $ch = curl_init(self::BASE . '/duckchat/v1/chat');
        $status = 0;
        $buf = '';
        $text = '';
        $raw = '';

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_ENCODING       => '',
            CURLOPT_COOKIEJAR      => $this->jar,
            CURLOPT_COOKIEFILE     => $this->jar,
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$status) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) $status = (int) $m[1];
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION  => function ($ch, $chunk) use (&$status, &$buf, &$text, &$raw, $onDelta) {
                if ($status !== 200) { $raw .= $chunk; return strlen($chunk); }

                $buf .= $chunk;
                while (($pos = strpos($buf, "\n")) !== false) {
                    $line = rtrim(substr($buf, 0, $pos), "\r");
                    $buf  = substr($buf, $pos + 1);
                    if (!str_starts_with($line, 'data: ')) continue;

                    $ev = json_decode(substr($line, 6), true);
                    if (!is_array($ev)) continue;
                    $msg = $ev['message'] ?? null;
                    if (is_string($msg) && $msg !== '') { $text .= $msg; $onDelta($msg); }
                }
                return strlen($chunk);
            },
        ]);

        curl_exec($ch);
        if ($status === 0) throw new DuckAIException('curl: ' . curl_error($ch));
        curl_close($ch);

        return [$status, $status === 200 ? $text : substr($raw !== '' ? $raw : 'no body', 0, 300)];
    }
}
