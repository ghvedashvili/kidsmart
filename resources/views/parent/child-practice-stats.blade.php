@extends('layouts.app')
@section('content')
<div class="ks-cp">
    <div class="ks-cp-hero blue">
        <span class="ks-cp-hero-ic" aria-hidden="true">🎯</span>
        <span class="ks-cp-eyebrow">{{ $child->childSetting?->grade?->name ?? 'კლასი —' }} · სულ და დღევანდელი შედეგები</span>
        <h1 class="ks-cp-title">{{ $child->name }} · ვარჯიში</h1>
    </div>
    @include('parent.partials.kid-switcher')

    @php
        $__ok  = $totalAnswered - $totalWrong;
        $__pct = $totalAnswered > 0 ? (int) round($__ok / $totalAnswered * 100) : null;
    @endphp
    <div class="ks-cp-stats">
        <div class="ks-cp-stat"><b>{{ $totalAnswered }}</b><span>სულ კითხვა</span></div>
        <div class="ks-cp-stat" style="background:#E8F7EE;box-shadow:none;"><b style="color:#1E7A45;">{{ $__ok }}</b><span>სულ სწორი</span></div>
        <div class="ks-cp-stat"><b>{{ $__pct !== null ? $__pct . '%' : '—' }}</b><span>სწორი პასუხების %</span></div>
        <div class="ks-cp-stat"><b>{{ $todayAnswered }}</b><span>დღეს კითხვა</span></div>
        <div class="ks-cp-stat" style="background:#FDECEA;box-shadow:none;"><b style="color:#B42318;">{{ $totalWrong }}</b><span>სულ შეცდომა</span></div>
        <div class="ks-cp-stat" style="background:#FDECEA;box-shadow:none;"><b style="color:#B42318;">{{ $todayWrong }}</b><span>დღეს შეცდომა</span></div>
    </div>

    <h2 class="ks-cp-h2">თემების მიხედვით</h2>
    @if($byTopic->isEmpty())
    <div class="ks-cp-empty">
        <div class="ks-cp-empty-ic">🎯</div>
        <div class="ks-cp-empty-t">ჯერ არ უვარჯიშია</div>
    </div>
    @else
    <div class="ks-cp-list">
        @foreach($byTopic as $__t)
        <div class="ks-cp-card" style="display:flex;align-items:center;gap:12px;padding:14px 18px;">
            <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:6px;">
                <div style="font-size:15px;font-weight:800;">{{ $__t->name }}</div>
                <span style="display:block;height:8px;border-radius:4px;background:#F1EFEB;overflow:hidden;"><span style="display:block;height:8px;border-radius:4px;width:{{ max(3, $__t->pct) }}%;background:{{ $__t->pct >= 80 ? '#34B97F' : ($__t->pct >= 50 ? '#F5A50F' : '#E5484D') }};"></span></span>
                <div class="ks-cp-row-s">ივარჯიშა {{ $__t->n }} კითხვა · სწორი {{ $__t->ok }} · შეცდომა {{ $__t->n - $__t->ok }}</div>
            </div>
            <span class="ks-cp-pct {{ $__t->pct >= 80 ? 'hi' : ($__t->pct >= 50 ? 'mid' : 'lo') }}">{{ $__t->pct }}%</span>
        </div>
        @endforeach
    </div>
    @endif

    <h2 class="ks-cp-h2">შეცდომები · {{ $totalWrong }}</h2>

    @if($wrongAnswers->isEmpty())
    <div class="ks-cp-empty">
        <div class="ks-cp-empty-ic">🎉</div>
        <div class="ks-cp-empty-t">ჯერ არ არის შეცდომები</div>
    </div>
    @else
    <div class="ks-cp-list">
        @foreach($wrongAnswers as $log)
        <div class="ks-cp-card" style="display:flex;flex-direction:column;gap:10px;">
            <div style="font-size:16px;font-weight:700;white-space:pre-line;">{{ $log->prompt }}</div>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                <span class="ks-cp-pct lo">✎ პასუხი: {{ $log->given }}</span>
                <span class="ks-cp-pct hi">✓ სწორია: {{ $log->correct }}</span>
            </div>
            <div class="ks-cp-row-s">{{ $log->topic?->name ?? '—' }} · {{ $log->created_at->format('d.m.Y H:i') }}</div>
        </div>
        @endforeach
    </div>
    <div class="pagination-wrap" style="display:flex;flex-wrap:wrap;gap:6px;">{{ $wrongAnswers->links('admin.pagination') }}</div>
    @endif
</div>
@endsection
