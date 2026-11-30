@extends('layouts.app')
@section('title', $assistant->exists ? $assistant->name : 'New assistant')

@section('content')
@php
    $models = \App\Services\ClaudeService::MODELS;
    $defaultModel = \App\Services\ClaudeService::defaultModel();
@endphp

<div class="page-head">
    <div>
        <a href="{{ route('assistants.index') }}" class="muted small">← All assistants</a>
        <h1>{{ $assistant->exists ? $assistant->name : 'New assistant' }}</h1>
        @if ($assistant->exists)
            <div class="muted small">
                @if ($assistant->status === 'published')
                    <span class="badge green">Published</span> {{ $assistant->published_at->diffForHumans() }}
                    @if ($assistant->hasUnpublishedChanges())
                        <span class="badge amber">Unpublished changes</span>
                    @endif
                @else
                    <span class="badge">Draft</span>
                @endif
            </div>
        @endif
    </div>
</div>

<form id="assistant-form" method="POST"
      action="{{ $assistant->exists ? route('assistants.update', $assistant) : route('assistants.store') }}"
      class="card form">
    @csrf
    @if ($assistant->exists) @method('PUT') @endif

    @if ($errors->any())
        <div class="flash error">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <label>
        <span>Name</span>
        <input type="text" name="name" value="{{ old('name', $assistant->name) }}" required maxlength="100" placeholder="e.g. Support Assistant">
    </label>

    <label>
        <span>System prompt</span>
        <textarea name="system_prompt" rows="10" maxlength="20000" placeholder="You are a helpful assistant for Acme Inc. Answer questions about our products…">{{ old('system_prompt', $assistant->system_prompt) }}</textarea>
        <small class="muted">Instructions that define who the assistant is and how it should behave.</small>
    </label>

    <div class="grid">
        <label>
            <span>Tone</span>
            <select name="tone">
                @foreach (\App\Models\Assistant::TONES as $value => $label)
                    <option value="{{ $value }}" @selected(old('tone', $assistant->tone) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <label>
            <span>Token limit</span>
            <input type="number" name="max_tokens" min="16" max="64000" step="1" value="{{ old('max_tokens', $assistant->max_tokens) }}" required>
            <small class="muted">Maximum length of each reply (16 to 64,000).</small>
        </label>

        <label>
            <span>Effort</span>
            <select name="effort">
                @foreach (\App\Models\Assistant::EFFORTS as $value => $label)
                    <option value="{{ $value }}" @selected(old('effort', $assistant->effort) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <small class="muted">How much thinking Claude does before replying.</small>
        </label>

        <label>
            <span>Model</span>
            <select name="model">
                <option value="">Default from Settings ({{ $models[$defaultModel] ?? $defaultModel }})</option>
                @foreach ($models as $value => $label)
                    <option value="{{ $value }}" @selected(old('model', $assistant->model) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <label>
        <span>Temperature <output id="temp-value">{{ number_format((float) old('temperature', $assistant->temperature), 2) }}</output></span>
        <input type="range" name="temperature" min="0" max="1" step="0.05" value="{{ old('temperature', $assistant->temperature) }}"
               oninput="document.getElementById('temp-value').value = Number(this.value).toFixed(2)">
        <small class="muted">Saved with the assistant, but not sent to Claude: the current Claude API no longer accepts temperature on any model. Use Effort and the system prompt to shape replies.</small>
    </label>

    <div class="actions">
        <button type="submit" name="action" value="save" class="btn">Save</button>
        <button type="submit" name="action" value="publish" class="btn primary">{{ $assistant->status === 'published' ? 'Save & republish' : 'Publish' }}</button>
        @if ($assistant->exists)
            <button type="button" class="btn accent" id="open-chat">Test</button>
        @else
            <button type="button" class="btn accent" disabled title="Save the assistant first">Test</button>
            <small class="muted">Save first to test.</small>
        @endif
    </div>
</form>

@if ($assistant->exists)
    <form method="POST" action="{{ route('assistants.destroy', $assistant) }}" class="danger-zone"
          onsubmit="return confirm('Delete this assistant?')">
        @csrf @method('DELETE')
        <button type="submit" class="btn link danger">Delete assistant</button>
    </form>

    {{-- Chat widget --}}
    <div id="chat-widget" class="chat hidden" aria-live="polite"
         data-endpoint="{{ route('assistants.chat', $assistant) }}">
        <div class="chat-head">
            <div>
                <strong id="chat-title">{{ $assistant->name }}</strong>
                <div class="small">Test chat · uses the settings on screen</div>
            </div>
            <div>
                <button type="button" class="icon-btn" id="chat-reset" title="New conversation">↺</button>
                <button type="button" class="icon-btn" id="chat-close" title="Close">✕</button>
            </div>
        </div>
        <div class="chat-body" id="chat-body">
            <div class="chat-hint">Say hello to start testing your assistant.</div>
        </div>
        <form class="chat-input" id="chat-form">
            <textarea id="chat-text" rows="1" placeholder="Type a message…" required></textarea>
            <button type="submit" class="btn primary" id="chat-send">Send</button>
        </form>
    </div>
@endif
@endsection

@push('scripts')
    <script src="{{ asset('js/chat.js') }}"></script>
@endpush
