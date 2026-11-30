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

    <label>
        <span>Anthropic API key</span>
        <input type="password" name="anthropic_api_key" autocomplete="off" placeholder="{{ $connected ? 'Saved: '.$maskedKey.' (leave blank to keep)' : 'sk-ant-…' }}">
        <small class="muted">
            Create a key at <a href="https://platform.claude.com/settings/keys" target="_blank" rel="noopener">platform.claude.com</a>.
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
