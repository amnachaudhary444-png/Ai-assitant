<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AI Assistant') · AI Assistant Builder</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="topbar">
    <a href="{{ route('assistants.index') }}" class="brand">AI Assistant Builder</a>
    <nav>
        <a href="{{ route('assistants.index') }}" @class(['active' => request()->routeIs('assistants.*')])>Assistants</a>
        <a href="{{ route('settings.edit') }}" @class(['active' => request()->routeIs('settings.*')])>Settings</a>
    </nav>
</header>

<main class="container">
    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif
    @if (! \App\Services\ClaudeService::isConfigured() && ! request()->routeIs('settings.*'))
        <div class="flash warn">Claude isn't connected yet. <a href="{{ route('settings.edit') }}">Add your Anthropic API key in Settings</a> to test assistants. Don't have one? <a href="https://platform.claude.com/settings/keys" target="_blank" rel="noopener">Get an API key ↗</a></div>
    @endif

    @yield('content')
</main>

@stack('scripts')
</body>
</html>
