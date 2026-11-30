<?php

namespace App\Http\Controllers;

use App\Models\Assistant;
use App\Services\ClaudeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssistantController extends Controller
{
    public function index()
    {
        return view('assistants.index', ['assistants' => Assistant::latest()->get()]);
    }

    public function create()
    {
        return view('assistants.edit', ['assistant' => new Assistant([
            'tone' => 'friendly', 'temperature' => 1.0, 'max_tokens' => 1024, 'effort' => 'medium',
        ])]);
    }

    public function store(Request $request)
    {
        $assistant = Assistant::create($this->validated($request));

        return $this->afterSave($request, $assistant);
    }

    public function edit(Assistant $assistant)
    {
        return view('assistants.edit', ['assistant' => $assistant]);
    }

    public function update(Request $request, Assistant $assistant)
    {
        $assistant->update($this->validated($request));

        return $this->afterSave($request, $assistant);
    }

    public function destroy(Assistant $assistant)
    {
        $assistant->delete();

        return redirect()->route('assistants.index')->with('status', 'Assistant deleted.');
    }

    private function afterSave(Request $request, Assistant $assistant)
    {
        if ($request->input('action') === 'publish') {
            $assistant->publish();
            $message = 'Assistant saved and published.';
        } else {
            $message = 'Assistant saved.';
        }

        return redirect()->route('assistants.edit', $assistant)->with('status', $message);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'system_prompt' => ['nullable', 'string', 'max:20000'],
            'tone' => ['required', Rule::in(array_keys(Assistant::TONES))],
            'temperature' => ['required', 'numeric', 'between:0,1'],
            'max_tokens' => ['required', 'integer', 'between:16,64000'],
            'effort' => ['required', Rule::in(array_keys(Assistant::EFFORTS))],
            'model' => ['nullable', Rule::in(array_keys(ClaudeService::MODELS))],
        ]);
    }
}
