<?php

namespace App\Http\Controllers;

use App\Models\Assistant;
use App\Services\ClaudeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class ChatController extends Controller
{
    /**
     * Stream the assistant's reply as plain text. The browser keeps the
     * conversation and sends the full history each turn.
     */
    public function __invoke(Request $request, Assistant $assistant, ClaudeService $claude)
    {
        $data = $request->validate([
            'messages' => ['required', 'array', 'min:1', 'max:200'],
            'messages.*.role' => ['required', Rule::in(['user', 'assistant'])],
            'messages.*.content' => ['required', 'string', 'max:50000'],
            // Unsaved edits from the form, so Test reflects what is on screen.
            'config' => ['nullable', 'array'],
        ]);

        $config = array_merge($assistant->config(), array_intersect_key(
            $data['config'] ?? [],
            array_flip(['name', 'system_prompt', 'tone', 'max_tokens', 'effort', 'model'])
        ));
        $config['max_tokens'] = max(16, min(64000, (int) $config['max_tokens']));
        if (! array_key_exists($config['effort'], Assistant::EFFORTS)) {
            $config['effort'] = 'medium';
        }
        if (! empty($config['model']) && ! array_key_exists($config['model'], ClaudeService::MODELS)) {
            $config['model'] = null;
        }

        return response()->stream(function () use ($claude, $config, $data) {
            $emitted = false;
            // Notices go on their own paragraph only if a reply was already streamed.
            $notice = function (string $text) use (&$emitted) {
                echo ($emitted ? "\n\n" : '')."[{$text}]";
            };
            try {
                $stop = $claude->streamReply($config, $data['messages'], function (string $text) use (&$emitted) {
                    $emitted = true;
                    echo $text;
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                });

                if ($stop === 'max_tokens') {
                    $notice('Reply cut off: it reached the token limit. Raise the token limit in the assistant settings.');
                } elseif ($stop === 'refusal') {
                    $notice('Claude declined to answer this request.');
                }
            } catch (Throwable $e) {
                report($e);
                $notice('Error: '.ClaudeService::friendlyError($e));
            }
        }, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
