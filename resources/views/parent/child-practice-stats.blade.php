@extends('layouts.app')
@section('content')
@php
    $__periods = ['all' => 'სულ', 'today' => 'დღეს', 'week' => 'ამ კვირაში', 'month' => 'ამ თვეში'];
    $__url = fn (array $q = []) => route('child.practice-stats', $child) . '?' . http_build_query(array_filter(array_merge(['p' => $period === 'all' ? null : $period], $q), fn ($v) => $v !== null));
    $__ok  = $totalAnswered - $totalWrong;
    $__pct = $totalAnswered > 0 ? (int) round($__ok / $totalAnswered * 100) : null;
    $__cols = ['#4D9FFF', '#8B6CF6', '#24ABBF', '#34B97F', '#F5A50F', '#FF6FAA', '#FF8A3D', '#139D97', '#7C5CE0', '#FF6B57'];
@endphp
<style>
    .ps-filter { display: flex; gap: 6px; background: #fff; border-radius: 999px; padding: 5px; box-shadow: 0 2px 0 #ECE9E4; align-self: flex-start; flex-wrap: wrap; }
    .ps-filter a { text-decoration: none; color: #6B625A; font-size: 13px; font-weight: 800; padding: 8px 16px; border-radius: 999px; white-space: nowrap; }
    .ps-filter a:hover { color: #2B2622; background: #F7F5F2; }
    .ps-filter a.on { background: #2B2622; color: #fff; }
    .ps-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 14px; }
    .ps-card { position: relative; overflow: hidden; isolation: isolate; text-decoration: none; color: #fff; border-radius: 24px; padding: 16px; min-height: 150px; display: flex; flex-direction: column; gap: 6px;
        box-shadow: 0 5px 0 rgba(0,0,0,.12); transition: transform .15s; }
    .ps-card:hover { color: #fff; transform: translateY(-3px); }
    .ps-card::after { content: ''; position: absolute; right: -40px; bottom: -60px; width: 160px; height: 160px; border-radius: 50%; background: rgba(255,255,255,.18); z-index: -1; }
    .ps-card b { font-size: 17px; font-weight: 900; line-height: 1.25; max-width: 75%; overflow-wrap: anywhere; }
    .ps-card small { font-size: 12.5px; font-weight: 700; opacity: .95; }
    .ps-card .ps-big { position: absolute; right: 14px; top: 12px; font-size: 26px; font-weight: 900; background: rgba(255,255,255,.22); border-radius: 999px; padding: 2px 12px; }
    .ps-bar { margin-top: auto; display: block; height: 8px; border-radius: 4px; background: rgba(255,255,255,.3); overflow: hidden; }
    .ps-bar span { display: block; height: 8px; border-radius: 4px; background: #fff; }
    .ps-card.err { background: linear-gradient(135deg, #E5484D, #FF7A6B); }
    .ps-back { align-self: flex-start; text-decoration: none; font-size: 14px; font-weight: 800; color: #2B2622; background: #fff; border-radius: 999px; padding: 8px 16px; box-shadow: 0 2px 0 #ECE9E4; }
    .ps-log { display: flex; flex-direction: column; gap: 10px; }
    .ps-log-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
    @media (max-width: 520px) { .ps-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; } .ps-card { min-height: 130px; padding: 13px 12px; border-radius: 20px; } .ps-card b { font-size: 14.5px; max-width: 100%; margin-top: 30px; } .ps-card .ps-big { font-size: 20px; left: 12px; right: auto; } .ps-filter a { padding: 7px 11px; font-size: 12px; } }
</style>
<div class="ks-cp">
    <div class="ks-cp-hero blue">
        <span class="ks-cp-hero-ic" aria-hidden="true">🎯</span>
        <span class="ks-cp-eyebrow">{{ $child->childSetting?->grade?->name ?? 'კლასი —' }} · ვარჯიშის შედეგები</span>
        <h1 class="ks-cp-title">{{ $child->name }} · ვარჯიში</h1>
    </div>
    @include('parent.partials.kid-switcher')

    <nav class="ps-filter" aria-label="პერიოდი">
        @foreach($__periods as $__k => $__l)
        <a href="{{ route('child.practice-stats', $child) . (($__qs = http_build_query(array_filter(['p' => $__k === 'all' ? null : $__k, 'show' => $show]))) ? '?' . $__qs : '') }}" class="{{ $period === $__k ? 'on' : '' }}">{{ $__l }}</a>
        @endforeach
    </nav>

    <div class="ks-cp-stats">
        <div class="ks-cp-stat"><b>{{ $totalAnswered }}</b><span>კითხვა</span></div>
        <div class="ks-cp-stat" style="background:#E8F7EE;box-shadow:none;"><b style="color:#1E7A45;">{{ $__ok }}</b><span>სწორი</span></div>
        <div class="ks-cp-stat" style="background:#FDECEA;box-shadow:none;"><b style="color:#B42318;">{{ $totalWrong }}</b><span>შეცდომა</span></div>
        <div class="ks-cp-stat"><b>{{ $__pct !== null ? $__pct . '%' : '—' }}</b><span>სწორი პასუხების %</span></div>
    </div>

    @if($logs === null)
        {{-- ქარდები: შეცდომები + თითო თემა --}}
        @if($totalAnswered === 0)
        <div class="ks-cp-empty">
            <div class="ks-cp-empty-ic">🎯</div>
            <div class="ks-cp-empty-t">ამ პერიოდში არ უვარჯიშია</div>
        </div>
        @else
        <div class="ps-grid">
            <a href="{{ $__url(['show' => 'errors']) }}" class="ps-card err">
                <span class="ps-big">{{ $totalWrong }}</span>
                <b>შეცდომები</b>
                <small>{{ $totalWrong ? 'დააჭირე და ნახე, სად შეცდა' : 'შეცდომა არ აქვს 🎉' }}</small>
            </a>
            @foreach($byTopic as $__t)
            <a href="{{ $__url(['show' => $__t->key]) }}" class="ps-card" style="background: {{ $__cols[$loop->index % count($__cols)] }};">
                <span class="ps-big">{{ $__t->pct }}%</span>
                <b>{{ $__t->name }}</b>
                <small>{{ $__t->n }} კითხვა · ✓ {{ $__t->ok }} სწორი · ✗ {{ $__t->n - $__t->ok }}</small>
                <span class="ps-bar"><span style="width: {{ max(3, $__t->pct) }}%"></span></span>
            </a>
            @endforeach
        </div>
        @endif
    @else
        {{-- გახსნილი ქარდი: ამ თემის ვარჯიშები ან ყველა შეცდომა --}}
        <a href="{{ $__url() }}" class="ps-back">← ყველა თემა</a>
        <h2 class="ks-cp-h2">{{ $title }} · {{ $logs->total() }}</h2>
        @if($logs->isEmpty())
        <div class="ks-cp-empty">
            <div class="ks-cp-empty-ic">{{ $show === 'errors' ? '🎉' : '🎯' }}</div>
            <div class="ks-cp-empty-t">{{ $show === 'errors' ? 'ამ პერიოდში შეცდომა არ არის' : 'ამ პერიოდში ვარჯიში არ არის' }}</div>
        </div>
        @else
        <div class="ks-cp-list">
            @foreach($logs as $log)
            <div class="ks-cp-card ps-log">
                <div class="ps-log-top">
                    <div style="font-size:16px;font-weight:700;white-space:pre-line;">{{ $log->prompt }}</div>
                    <span class="ks-cp-pct {{ $log->is_correct ? 'hi' : 'lo' }}">{{ $log->is_correct ? '✓' : '✗' }}</span>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;">
                    <span class="ks-cp-pct {{ $log->is_correct ? 'hi' : 'lo' }}">✎ პასუხი: {{ $log->given }}</span>
                    @unless($log->is_correct)<span class="ks-cp-pct hi">✓ სწორია: {{ $log->correct }}</span>@endunless
                </div>
                <div class="ks-cp-row-s">{{ $log->topic?->name ?? '—' }} · {{ $log->created_at->format('d.m.Y H:i') }}</div>
            </div>
            @endforeach
        </div>
        <div class="pagination-wrap" style="display:flex;flex-wrap:wrap;gap:6px;">{{ $logs->links('admin.pagination') }}</div>
        @endif
    @endif
</div>
@endsection
