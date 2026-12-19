@extends('layouts.saves')

@section('title', 'Consoles vinculados')

@push('styles')
<style>
    .saves-console-list { display:grid; gap:.65rem; }
    .saves-console-card { display:flex; align-items:center; gap:.85rem; padding:.75rem; border:1px solid #e5e9f0; border-radius:10px; background:#fff; }
    .saves-console-art { flex:0 0 112px; width:112px; height:64px; display:grid; place-items:center; }
    .saves-console-art img { max-width:112px; max-height:64px; object-fit:contain; }
    .saves-console-copy { flex:1; min-width:0; display:grid; gap:.17rem; font-size:.82rem; }
    .saves-console-copy strong { font-size:.93rem; }
    .saves-console-copy>span { color:#667085; }
    .saves-console-status { border-radius:999px; padding:.15rem .45rem; background:#f2f4f7; color:#475467; font-size:.7rem; }
    .saves-console-status.is-linked { background:#ecfdf3; color:#067647; }
    .saves-color-dot { display:inline-block; width:11px; height:11px; margin:0 .12rem; vertical-align:-1px; border-radius:50%; background:var(--joy-color); border:1px solid rgba(0,0,0,.15); }
    body[data-theme="dark"] .saves-console-card { background:#19212c; border-color:#303b4b; }
    body[data-theme="dark"] .saves-console-copy>span { color:#aab5c5; }
    @media(max-width:620px) { .saves-console-card { gap:.55rem; padding:.6rem; } .saves-console-art { flex-basis:76px; width:76px; height:56px; } .saves-console-art img { max-width:76px; max-height:56px; } .saves-console-card form .btn { font-size:.7rem; padding:.25rem .4rem; } }
</style>
@endpush

@section('content')
<div class="d-flex align-items-start justify-content-between gap-3 flex-wrap mb-3">
    <div>
        <h1 class="h3 mb-1">Consoles vinculados</h1>
        <p class="text-muted mb-0">Vincule seu Switch pelo código mostrado no NPShopSwitch. Saves enviados pelo console ficam associados à sua conta.</p>
    </div>
    <a class="btn btn-primary" href="{{ route('device.form') }}">Vincular console</a>
</div>

@if(session('success') || session('status'))<div class="alert alert-success" role="status">{{ session('success') ?: session('status') }}</div>@endif
@if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif

<div class="saves-console-list">
    @forelse($consoles as $console)
        @include('partials.saves.console-card', ['console' => $console, 'consoleStatesByDevice' => $consoleStatesByDevice ?? []])
    @empty
        <div class="card"><div class="card-body text-muted">Nenhum console vinculado ainda.</div></div>
    @endforelse
</div>
@endsection
