@extends('layouts.app')
@section('title', 'Assistants')

@section('content')
<div class="page-head">
    <h1>Assistants</h1>
    <a href="{{ route('assistants.create') }}" class="btn primary">New assistant</a>
</div>

@if ($assistants->isEmpty())
    <div class="card empty">
        <p>No assistants yet.</p>
        <a href="{{ route('assistants.create') }}" class="btn primary">Create your first assistant</a>
    </div>
@else
    <div class="card list">
        @foreach ($assistants as $assistant)
            <a class="row" href="{{ route('assistants.edit', $assistant) }}">
                <div>
                    <strong>{{ $assistant->name }}</strong>
                    <div class="muted">{{ \Illuminate\Support\Str::limit($assistant->system_prompt, 110) ?: 'No system prompt' }}</div>
                </div>
                <div class="row-meta">
                    @if ($assistant->status === 'published')
                        <span class="badge green">Published</span>
                        @if ($assistant->hasUnpublishedChanges())
                            <span class="badge amber">Unpublished changes</span>
                        @endif
                    @else
                        <span class="badge">Draft</span>
                    @endif
                    <span class="muted small">{{ \App\Models\Assistant::TONES[$assistant->tone] ?? $assistant->tone }} · {{ number_format($assistant->max_tokens) }} tokens</span>
                </div>
            </a>
        @endforeach
    </div>
@endif
@endsection
