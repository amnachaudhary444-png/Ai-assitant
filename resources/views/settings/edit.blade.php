@extends('layouts.app')
@section('title', 'Settings')

@section('content')
<div class="page-head"><h1>Settings</h1></div>

<form method="POST" action="{{ route('settings.update') }}" class="card form">
    @csrf @method('PUT')
    <div class="integration-head">
        <div>
            <h2>Claude integration</h2>
            <p class="muted">Connect your Anthropic account so your assistants can reply with Claude.</p>
        </div>
        @if ($connected)
            <span class="badge green">API key saved</span>
        @else
            <span class="badge">Not connected</span>
        @endif
    </div>

    @if ($errors->any())
        <div class="flash error">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <div class="key-help">
        <div>
            <strong>Need an API key?</strong>
            <ol>
                <li>Sign in or sign up at platform.claude.com.</li>
                <li>Open <em>API keys</em> and click <em>Create key</em>.</li>
                <li>Copy the key (it starts with <code>sk-ant-</code>) and paste it below.</li>
            </ol>
        </div>
        <a href="https://platform.claude.com/settings/keys" target="_blank" rel="noopener" class="btn accent">Get your Anthropic API key ↗</a>
    </div>

    <label>
        <span>Anthropic API key</span>
        <input type="password" name="anthropic_api_key" autocomplete="off" placeholder="{{ $connected ? 'Saved: '.$maskedKey.' (leave blank to keep)' : 'sk-ant-…' }}">
        <small class="muted">
            It's stored encrypted in the database.
            @if ($keyFromEnv) The key in use right now comes from the <code>ANTHROPIC_API_KEY</code> environment variable. @endif
        </small>
    </label>

    <label>
        <span>Default model</span>
        <select name="default_model">
            @foreach (\App\Services\ClaudeService::MODELS as $value => $label)
                <option value="{{ $value }}" @selected(old('default_model', $defaultModel) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <small class="muted">Used by assistants that don't pick their own model.</small>
    </label>

    <div class="actions">
        <button type="submit" name="action" value="save" class="btn primary">Save settings</button>
        <button type="submit" name="action" value="test" class="btn">Test connection</button>
    </div>
</form>

@if ($connected && ! $keyFromEnv)
    <form method="POST" action="{{ route('settings.disconnect') }}" class="danger-zone" onsubmit="return confirm('Remove the saved API key?')">
        @csrf @method('DELETE')
        <button type="submit" class="btn link danger">Disconnect Claude (remove saved key)</button>
    </form>
@endif
@endsection
