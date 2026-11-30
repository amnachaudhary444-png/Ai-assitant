<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\ClaudeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class SettingsController extends Controller
{
    public function edit()
    {
        $key = ClaudeService::apiKey();

        return view('settings.edit', [
            'connected' => $key !== null,
            'maskedKey' => $key ? substr($key, 0, 10).'…'.substr($key, -4) : null,
            'keyFromEnv' => $key !== null && ! Setting::get('anthropic_api_key'),
            'defaultModel' => ClaudeService::defaultModel(),
        ]);
    }

    public function update(Request $request, ClaudeService $claude)
    {
        $data = $request->validate([
            'anthropic_api_key' => ['nullable', 'string', 'max:500'],
            'default_model' => ['required', Rule::in(array_keys(ClaudeService::MODELS))],
        ]);

        $newKey = trim((string) ($data['anthropic_api_key'] ?? ''));
        $keyToTest = $newKey !== '' ? $newKey : ClaudeService::apiKey();

        // "Test connection" checks the key first and saves only if it works.
        if ($request->input('action') === 'test') {
            if (! $keyToTest) {
                return back()->withErrors(['anthropic_api_key' => 'Enter an API key to test.']);
            }
            try {
                $claude->testConnection($keyToTest, $data['default_model']);
            } catch (Throwable $e) {
                return back()->withErrors(['anthropic_api_key' => 'Connection failed: '.ClaudeService::friendlyError($e)])
                    ->withInput($request->except('anthropic_api_key'));
            }
        }

        if ($newKey !== '') {
            Setting::put('anthropic_api_key', $newKey);
        }
        Setting::put('default_model', $data['default_model']);

        $message = $request->input('action') === 'test' ? 'Connection works. Settings saved.' : 'Settings saved.';

        return redirect()->route('settings.edit')->with('status', $message);
    }

    public function disconnect()
    {
        Setting::put('anthropic_api_key', null);

        return redirect()->route('settings.edit')->with('status', 'Claude API key removed.');
    }
}
