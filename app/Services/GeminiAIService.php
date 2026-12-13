<?php

namespace App\Services;

use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GeminiAIService
{
    public const API_ENDPOINT = 'https://generativelanguage.googleapis.com/v1/interactions';

    public const AVAILABLE_MODELS = [
        'gemini-4-hydrogen'     => 'Gemini 4 Hydrogen — الأفضل والأكثر توازناً (نص + صوت + صور + PDF)',
        'gemini-3.5-flash-lite' => 'Gemini 3.5 Flash-Lite — الأسرع والأقل استهلاكاً للتوكنز',
        'gemini-3.1-flash-lite' => 'Gemini 3.1 Flash-Lite — خفيف وسريع كبديل احتياطي',
        'gemini-4-argon'        => 'Gemini 4 Argon — تحليل عميق وتقارير طبية وإدارية متقدمة',
    ];

    public const DEFAULT_FALLBACK_CHAIN = [
        'gemini-4-hydrogen',
        'gemini-3.5-flash-lite',
        'gemini-3.1-flash-lite',
    ];

    private array $settings;

    public function __construct()
    {
        $this->settings = SettingController::getSettings();
    }

    public static function decryptKey(?string $stored): string
    {
        if (!$stored) {
            return '';
        }
        $stored = trim($stored);
        if (str_starts_with($stored, 'enc:')) {
            try {
                return trim(Crypt::decryptString(substr($stored, 4)));
            } catch (\Throwable $e) {
                return '';
            }
        }
        return $stored;
    }

    public static function encryptKey(?string $plain): string
    {
        $plain = trim((string) $plain);
        if ($plain === '') {
            return '';
        }
        if (str_starts_with($plain, 'enc:')) {
            return $plain;
        }
        return 'enc:' . Crypt::encryptString($plain);
    }

    public static function maskKey(?string $stored): string
    {
        $plain = self::decryptKey($stored);
        if ($plain === '') {
            return '';
        }
        $len = strlen($plain);
        if ($len <= 8) {
            return str_repeat('•', $len);
        }
        return substr($plain, 0, 5) . str_repeat('•', min(16, $len - 9)) . substr($plain, -4);
    }

    public function getApiKeys(): array
    {
        $keys = [];
        $primary = self::decryptKey($this->settings['ai_api_key'] ?? null);
        if ($primary === '') {
            $primary = trim((string) env('GEMINI_API_KEY', ''));
        }
        if ($primary !== '') {
            $keys[] = ['label' => 'primary', 'key' => $primary];
        }

        $backup = self::decryptKey($this->settings['ai_backup_api_key'] ?? null);
        if ($backup !== '' && $backup !== $primary) {
            $keys[] = ['label' => 'backup', 'key' => $backup];
        }

        return $keys;
    }

    public function isConfigured(): bool
    {
        return !empty($this->settings['ai_enabled']) && count($this->getApiKeys()) > 0;
    }

    public function isFeatureEnabled(string $featureKey): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }
        return !array_key_exists($featureKey, $this->settings) || (bool) $this->settings[$featureKey];
    }

    public function getModelChain(?string $preferredModel = null): array
    {
        $primary = $preferredModel ?: ($this->settings['ai_model'] ?? 'gemini-4-hydrogen');
        if (!array_key_exists($primary, self::AVAILABLE_MODELS)) {
            $primary = 'gemini-4-hydrogen';
        }

        $autoFallback = !array_key_exists('ai_auto_fallback', $this->settings) || (bool) $this->settings['ai_auto_fallback'];
        if (!$autoFallback) {
            return [$primary];
        }

        $customFallback = $this->settings['ai_fallback_model'] ?? 'gemini-3.5-flash-lite';
        $chain = [$primary];
        if ($customFallback && array_key_exists($customFallback, self::AVAILABLE_MODELS)) {
            $chain[] = $customFallback;
        }
        foreach (self::DEFAULT_FALLBACK_CHAIN as $m) {
            $chain[] = $m;
        }

        return array_values(array_unique($chain));
    }

    public static function getUsageStats(): array
    {
        $path = storage_path('app/ai_usage.json');
        $today = date('Y-m-d');
        $default = [
            'date'          => $today,
            'requests'      => 0,
            'tokens'        => 0,
            'fallbacks'     => 0,
            'last_model'    => null,
            'last_used_at'  => null,
            'total_tokens'  => 0,
            'total_reqs'    => 0,
        ];

        if (!File::exists($path)) {
            return $default;
        }

        $data = json_decode(File::get($path), true);
        if (!is_array($data)) {
            return $default;
        }

        if (($data['date'] ?? '') !== $today) {
            $data['date'] = $today;
            $data['requests'] = 0;
            $data['tokens'] = 0;
            $data['fallbacks'] = 0;
        }

        return array_merge($default, $data);
    }

    protected function recordUsage(string $model, int $tokens, bool $didFallback = false): void
    {
        $usage = self::getUsageStats();
        $usage['requests'] = (int) $usage['requests'] + 1;
        $usage['tokens'] = (int) $usage['tokens'] + max(0, $tokens);
        $usage['total_reqs'] = (int) ($usage['total_reqs'] ?? 0) + 1;
        $usage['total_tokens'] = (int) ($usage['total_tokens'] ?? 0) + max(0, $tokens);
        if ($didFallback) {
            $usage['fallbacks'] = (int) $usage['fallbacks'] + 1;
        }
        $usage['last_model'] = $model;
        $usage['last_used_at'] = now()->format('Y-m-d H:i:s');

        try {
            File::put(storage_path('app/ai_usage.json'), json_encode($usage, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } catch (\Throwable $e) {
            // Non-fatal
        }
    }

    /**
     * Check optional admin-defined daily token budget before spending quota.
     */
    protected function enforceDailyBudget(): void
    {
        $limit = (int) ($this->settings['ai_daily_token_limit'] ?? 0);
        if ($limit > 0) {
            $usage = self::getUsageStats();
            if ((int) $usage['tokens'] >= $limit) {
                throw new AiQuotaExceededException(
                    "تم الوصول إلى الحد اليومي المحدد لاستهلاك التوكنز ({$limit} توكن). يمكنك رفع الحد أو تصفيره من شاشة الإعدادات."
                );
            }
        }
    }

    /**
     * Low-level POST to Gemini Interactions API with automatic model & backup-key fallback on 429/quota errors.
     */
    public function createInteraction(array $payload, ?string $preferredModel = null, ?string $overrideApiKey = null): array
    {
        if (!$overrideApiKey) {
            $this->enforceDailyBudget();
        }

        $apiKeys = $overrideApiKey
            ? [['label' => 'custom', 'key' => trim($overrideApiKey)]]
            : $this->getApiKeys();

        if (empty($apiKeys)) {
            throw new RuntimeException('لم يتم إعداد مفتاح Google Gemini API بعد. يرجى إدخال المفتاح وتفعيل الذكاء الاصطناعي من شاشة الإعدادات.');
        }

        $models = $this->getModelChain($preferredModel);
        $primaryModel = $models[0];
        $triedModels = [];
        $lastQuotaMsg = '';
        $lastOtherError = '';

        foreach ($apiKeys as $keyInfo) {
            foreach ($models as $modelIndex => $model) {
                $triedModels[] = $model . ($keyInfo['label'] === 'backup' ? ' (احتياطي)' : '');
                $body = array_merge($payload, [
                    'model' => $model,
                    'store' => false,
                ]);

                try {
                    $response = Http::timeout(65)
                        ->withHeaders([
                            'x-goog-api-key' => $keyInfo['key'],
                            'Content-Type'   => 'application/json',
                        ])
                        ->post(self::API_ENDPOINT, $body);
                } catch (\Throwable $e) {
                    $lastOtherError = 'تعذر الاتصال بخادم Gemini: ' . $e->getMessage();
                    continue;
                }

                if ($response->successful()) {
                    $json = $response->json() ?? [];
                    $tokens = (int) ($json['usage']['total_tokens'] ?? 0);
                    $didFallback = ($model !== $primaryModel) || ($keyInfo['label'] === 'backup');
                    $this->recordUsage($model, $tokens, $didFallback);

                    return [
                        'data'          => $json,
                        'model_used'    => $model,
                        'switched_from' => $didFallback ? $primaryModel : null,
                        'used_backup'   => $keyInfo['label'] === 'backup',
                        'tokens'        => $tokens,
                    ];
                }

                $status = $response->status();
                $errBody = $response->json();
                $errStatus = strtoupper((string) ($errBody['error']['status'] ?? ''));
                $errMessage = (string) ($errBody['error']['message'] ?? $response->body());

                Log::warning('Gemini API call failed', [
                    'model'   => $model,
                    'status'  => $status,
                    'code'    => $errStatus,
                    'message' => mb_substr($errMessage, 0, 300),
                ]);

                // Quota / Rate limit / Capacity exhaustion -> try next fallback model or backup key!
                $isQuotaError = $status === 429
                    || $status === 503
                    || str_contains($errStatus, 'RESOURCE_EXHAUSTED')
                    || str_contains(strtolower($errMessage), 'quota')
                    || str_contains(strtolower($errMessage), 'rate limit')
                    || str_contains(strtolower($errMessage), 'exhausted')
                    || str_contains(strtolower($errMessage), 'overloaded');

                $isModelUnavailable = $status === 404
                    || str_contains(strtolower($errMessage), 'not found')
                    || str_contains(strtolower($errMessage), 'not supported');

                if ($isQuotaError) {
                    $lastQuotaMsg = $errMessage;
                    continue;
                }

                if ($isModelUnavailable) {
                    $lastOtherError = "الموديل ({$model}) غير متاح على هذا المفتاح حالياً.";
                    continue;
                }

                if ($status === 400 || $status === 401 || $status === 403) {
                    if (str_contains(strtolower($errMessage), 'api key')) {
                        // Try backup key if available, else stop immediately
                        $lastOtherError = 'مفتاح Gemini API غير صحيح أو غير مفعّل. يرجى التأكد من المفتاح في شاشة الإعدادات.';
                        break;
                    }
                    throw new RuntimeException('خطأ في طلب الذكاء الاصطناعي: ' . mb_substr($errMessage, 0, 220));
                }

                $lastOtherError = 'حدث خطأ مؤقت من خدمة Gemini (كود ' . $status . ').';
            }
        }

        if ($lastQuotaMsg !== '') {
            $autoFallback = !array_key_exists('ai_auto_fallback', $this->settings) || (bool) $this->settings['ai_auto_fallback'];
            $msg = $autoFallback
                ? 'انتهت حصة التوكنز أو حد الطلبات المتاح حالياً لجميع الموديلات (' . implode(' ← ', array_unique($triedModels)) . '). يرجى الانتظار دقيقة أو إضافة مفتاح Gemini احتياطي من شاشة الإعدادات.'
                : 'انتهت حصة التوكنز للموديل المحدد (' . $primaryModel . '). يمكنك تفعيل «التبديل التلقائي للموديل» أو اختيار موديل أخف من شاشة الإعدادات.';
            throw new AiQuotaExceededException($msg, $triedModels);
        }

        throw new RuntimeException($lastOtherError ?: 'تعذر إتمام الطلب عبر Gemini حالياً. يرجى المحاولة بعد لحظات.');
    }

    /**
     * Extract trailing text output from Interactions API response steps.
     */
    public static function extractOutputText(array $interactionJson): string
    {
        if (!empty($interactionJson['output_text']) && is_string($interactionJson['output_text'])) {
            return trim($interactionJson['output_text']);
        }

        $steps = $interactionJson['steps'] ?? ($interactionJson['outputs'] ?? []);
        $texts = [];
        foreach ($steps as $step) {
            $type = $step['type'] ?? '';
            if ($type === 'model_output' && !empty($step['content']) && is_array($step['content'])) {
                foreach ($step['content'] as $part) {
                    if (($part['type'] ?? '') === 'text' && isset($part['text'])) {
                        $texts[] = $part['text'];
                    }
                }
            } elseif ($type === 'text' && isset($step['text'])) {
                $texts[] = $step['text'];
            }
        }

        return trim(implode("\n", $texts));
    }

    /**
     * Extract function_call steps from an Interactions API response.
     */
    public static function extractFunctionCalls(array $interactionJson): array
    {
        $calls = [];
        foreach (($interactionJson['steps'] ?? []) as $step) {
            if (($step['type'] ?? '') === 'function_call') {
                $calls[] = [
                    'id'        => $step['id'] ?? uniqid('fc_'),
                    'name'      => $step['name'] ?? '',
                    'arguments' => is_array($step['arguments'] ?? null) ? $step['arguments'] : [],
                ];
            }
        }
        return $calls;
    }

    /**
     * Simple text or multimodal generation (with optional JSON schema response_format).
     */
    public function generate(
        array $contentParts,
        string $systemInstruction,
        ?array $jsonSchema = null,
        ?string $preferredModel = null,
        float $temperature = 0.4
    ): array {
        $payload = [
            'system_instruction' => $systemInstruction,
            'input'              => [
                [
                    'type'    => 'user_input',
                    'content' => $contentParts,
                ],
            ],
            'generation_config'  => [
                'temperature' => $temperature,
            ],
        ];

        if ($jsonSchema !== null) {
            $payload['response_format'] = [
                'type'      => 'text',
                'mime_type' => 'application/json',
                'schema'    => $jsonSchema,
            ];
        }

        $res = $this->createInteraction($payload, $preferredModel);
        $text = self::extractOutputText($res['data']);

        return [
            'text'          => $text,
            'model_used'    => $res['model_used'],
            'switched_from' => $res['switched_from'],
            'used_backup'   => $res['used_backup'],
            'tokens'        => $res['tokens'],
        ];
    }

    /**
     * Stateless Multi-turn Function Calling loop against live local DB tools.
     *
     * @param array $historySteps Array of ['role' => 'user'|'model', 'text' => '...']
     * @param array $currentUserParts Content parts for the new user message (text and/or inline audio)
     * @param string $systemInstruction
     * @param array $tools Function declarations
     * @param callable $toolExecutor fn(string $name, array $args): array
     */
    public function chatWithTools(
        array $historySteps,
        array $currentUserParts,
        string $systemInstruction,
        array $tools,
        callable $toolExecutor,
        ?string $preferredModel = null,
        int $maxRounds = 5
    ): array {
        $inputHistory = [];

        // Keep last 8 conversational turns to conserve tokens cleanly
        foreach (array_slice($historySteps, -8) as $turn) {
            $role = $turn['role'] ?? 'user';
            $txt = trim((string) ($turn['text'] ?? ''));
            if ($txt === '') {
                continue;
            }
            if ($role === 'model' || $role === 'assistant') {
                $inputHistory[] = [
                    'type'    => 'model_output',
                    'content' => [['type' => 'text', 'text' => $txt]],
                ];
            } else {
                $inputHistory[] = [
                    'type'    => 'user_input',
                    'content' => [['type' => 'text', 'text' => $txt]],
                ];
            }
        }

        $inputHistory[] = [
            'type'    => 'user_input',
            'content' => $currentUserParts,
        ];

        $totalTokens = 0;
        $finalModel = $preferredModel ?: ($this->settings['ai_model'] ?? 'gemini-4-hydrogen');
        $switchedFrom = null;
        $usedBackup = false;
        $toolsUsed = [];

        for ($round = 0; $round < $maxRounds; $round++) {
            $payload = [
                'system_instruction' => $systemInstruction,
                'input'              => $inputHistory,
                'generation_config'  => [
                    'temperature' => 0.3,
                ],
            ];
            if (!empty($tools)) {
                $payload['tools'] = $tools;
            }

            $res = $this->createInteraction($payload, $finalModel);
            $totalTokens += (int) $res['tokens'];
            $finalModel = $res['model_used'];
            if ($res['switched_from']) {
                $switchedFrom = $res['switched_from'];
            }
            if ($res['used_backup']) {
                $usedBackup = true;
            }

            $steps = $res['data']['steps'] ?? [];
            $functionCalls = self::extractFunctionCalls($res['data']);

            if (empty($functionCalls)) {
                return [
                    'text'          => self::extractOutputText($res['data']),
                    'model_used'    => $finalModel,
                    'switched_from' => $switchedFrom,
                    'used_backup'   => $usedBackup,
                    'tokens'        => $totalTokens,
                    'tools_used'    => array_values(array_unique($toolsUsed)),
                ];
            }

            // Append exact returned model steps (thought + function_call) per Interactions stateless spec
            foreach ($steps as $s) {
                $inputHistory[] = $s;
            }

            // Execute each requested tool against MySQL and append function_result
            foreach ($functionCalls as $fc) {
                $toolsUsed[] = $fc['name'];
                try {
                    $toolResult = $toolExecutor($fc['name'], $fc['arguments']);
                } catch (\Throwable $e) {
                    $toolResult = ['error' => 'تعذر جلب البيانات: ' . $e->getMessage()];
                }

                $inputHistory[] = [
                    'type'    => 'function_result',
                    'name'    => $fc['name'],
                    'call_id' => $fc['id'],
                    'result'  => [
                        [
                            'type' => 'text',
                            'text' => json_encode($toolResult, JSON_UNESCAPED_UNICODE),
                        ],
                    ],
                ];
            }
        }

        return [
            'text'          => 'عذراً، احتاج السؤال خطوات بحث أكثر من المعتاد. يرجى إعادة صياغة السؤال بشكل أكثر تحديداً.',
            'model_used'    => $finalModel,
            'switched_from' => $switchedFrom,
            'used_backup'   => $usedBackup,
            'tokens'        => $totalTokens,
            'tools_used'    => array_values(array_unique($toolsUsed)),
        ];
    }

    /**
     * Quick connection & API key diagnostic test for Settings page.
     */
    public function testConnection(?string $customKey = null, ?string $customModel = null): array
    {
        $start = microtime(true);
        $res = $this->createInteraction([
            'input' => [
                [
                    'type'    => 'user_input',
                    'content' => [['type' => 'text', 'text' => 'رد بكلمة واحدة فقط: متصل']],
                ],
            ],
            'generation_config' => [
                'temperature' => 0.0,
            ],
        ], $customModel, $customKey);

        $ms = (int) round((microtime(true) - $start) * 1000);
        return [
            'ok'            => true,
            'model_used'    => $res['model_used'],
            'switched_from' => $res['switched_from'],
            'latency_ms'    => $ms,
            'tokens'        => $res['tokens'],
            'reply'         => self::extractOutputText($res['data']),
        ];
    }
}
