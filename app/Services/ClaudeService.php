<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\NotFoundException;
use Anthropic\Core\Exceptions\OverloadedException;
use Anthropic\Core\Exceptions\PermissionDeniedException;
use Anthropic\Core\Exceptions\RateLimitException;
use Anthropic\Beta\Messages\BetaRawContentBlockDeltaEvent;
use Anthropic\Beta\Messages\BetaRawMessageDeltaEvent;
use Anthropic\Beta\Messages\BetaTextDelta;
use App\Models\Assistant;
use App\Models\Setting;
use RuntimeException;
use Throwable;

class ClaudeService
{
    public const MODELS = [
        'claude-opus-5-5' => 'Claude Opus 5.5 (most capable)',
        'claude-sonnet-5-5' => 'Claude Sonnet 5.5 (fast and capable)',
        'claude-haiku-5-5' => 'Claude Haiku 5.5 (fastest, cheapest)',
    ];

    public const DEFAULT_MODEL = 'claude-opus-5-5';

    public static function apiKey(): ?string
    {
        return Setting::get('anthropic_api_key') ?: (env('ANTHROPIC_API_KEY') ?: null);
    }

    public static function defaultModel(): string
    {
        return Setting::get('default_model', self::DEFAULT_MODEL);
    }

    public static function isConfigured(): bool
    {
        return self::apiKey() !== null;
    }

    private function client(?string $apiKey = null): Client
    {
        $key = $apiKey ?? self::apiKey();
        if (! $key) {
            throw new RuntimeException('Claude is not connected. Add your Anthropic API key in Settings.');
        }

        return new Client(apiKey: $key);
    }

    /** Build the system prompt from the assistant's prompt plus its tone. */
    public function systemPrompt(array $config): string
    {
        $tone = Assistant::TONES[$config['tone'] ?? 'friendly'] ?? $config['tone'];
        $prompt = trim((string) ($config['system_prompt'] ?? ''));

        $parts = [];
        if (! empty($config['name'])) {
            $parts[] = "Your name is {$config['name']}.";
        }
        if ($prompt !== '') {
            $parts[] = $prompt;
        }
        $parts[] = "Respond in a ".strtolower($tone)." tone.";

        return implode("\n\n", $parts);
    }

    /**
     * Stream a reply for the given conversation. Calls $onText for each text
     * chunk and returns the stop reason.
     *
     * Note: temperature is not sent. The current Claude API version rejects
     * temperature/top_p/top_k on every model; effort is the supported control.
     *
     * Server-side fallbacks ("default") retry on a substitute model if the
     * chosen model declines a request for policy reasons.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    public function streamReply(array $config, array $messages, callable $onText): ?string
    {
        $stream = $this->client()->beta->messages->createStream(
            model: $config['model'] ?: self::defaultModel(),
            maxTokens: (int) $config['max_tokens'],
            system: $this->systemPrompt($config),
            messages: $messages,
            outputConfig: ['effort' => $config['effort'] ?? 'medium'],
            fallbacks: 'default',
            betas: ['server-side-fallback-2026-07-01'],
        );

        $stopReason = null;
        foreach ($stream as $event) {
            if ($event instanceof BetaRawContentBlockDeltaEvent && $event->delta instanceof BetaTextDelta) {
                $onText($event->delta->text);
            } elseif ($event instanceof BetaRawMessageDeltaEvent) {
                $stopReason = $event->delta->stopReason ?? $stopReason;
            }
        }

        return $stopReason;
    }

    /** Send a tiny request to check that the key and model work. */
    public function testConnection(string $apiKey, string $model): void
    {
        $this->client($apiKey)->messages->create(
            model: $model,
            maxTokens: 16,
            messages: [['role' => 'user', 'content' => 'Reply with OK.']],
            outputConfig: ['effort' => 'low'],
        );
    }

    /** Turn an SDK exception into a short message for the UI. */
    public static function friendlyError(Throwable $e): string
    {
        return match (true) {
            $e instanceof AuthenticationException => 'The Anthropic API key is invalid. Check it in Settings.',
            $e instanceof PermissionDeniedException => 'This API key does not have access to the selected model.',
            $e instanceof NotFoundException => 'The selected model was not found. Choose another model.',
            $e instanceof RateLimitException => 'Rate limit reached. Wait a moment and try again.',
            $e instanceof OverloadedException => 'Claude is overloaded right now. Try again shortly.',
            $e instanceof APIStatusException => 'Claude API error: '.($e->getAPIMessage() ?? 'HTTP '.$e->status),
            $e instanceof APIConnectionException => 'Could not reach the Claude API. Check your network connection.',
            default => $e->getMessage(),
        };
    }
}
