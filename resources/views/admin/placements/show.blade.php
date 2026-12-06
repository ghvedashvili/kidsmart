@extends('layouts.app')
{{-- ადმინი: ერთი დონის დამდგენი ტესტი — კითხვები, პასუხები, კიბე + ბავშვის კლასების ისტორია --}}
@section('content')
@php
    $log = $placement->state['log'] ?? [];
    $ok = collect($log)->where('ok', true)->count();
    $rk = $placement->resultGrade?->rank((int) $placement->result_level);
@endphp
<div style="display:flex;flex-direction:column;gap:14px;max-width:900px;">
    <a href="{{ route('admin.placements.index') }}" class="ks-muted" style="font-weight:800;text-decoration:none;">← დონის დამდგენი ტესტები</a>
    <div class="ks-card" style="display:flex;flex-wrap:wrap;gap:16px;align-items:center;">
        <div style="flex:1 1 240px;">
            <h1 class="ks-h1" style="margin:0;">🧭 {{ $placement->child?->name }}</h1>
            <div class="ks-muted" style="font-size:13px;">მშობელი: {{ $placement->child?->parents->pluck('name')->implode(', ') ?: '—' }} · {{ ($placement->completed_at ?? $placement->created_at)->format('d.m.Y H:i') }}</div>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <span class="ks-chip">დაიწყო: {{ $placement->startGrade?->name ?? '—' }}</span>
            <span class="ks-chip ks-chip-green">შედეგი: {{ $placement->resultGrade?->name ?? 'მიმდინარე' }}{{ $placement->result_level ? ' · დონე ' . $placement->result_level : '' }}</span>
            @if($rk)<span class="ks-chip">{{ $rk['label'] }}</span>@endif
            <span class="ks-chip">სწორი: {{ $ok }}/{{ count($log) }}</span>
        </div>
    </div>

    <div class="ks-card">
        <h2 class="ks-h2" style="margin-top:0;">კითხვები და პასუხები</h2>
        <div style="display:flex;flex-direction:column;gap:8px;">
        @forelse($log as $i => $a)
        <div style="display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border-radius:14px;background:{{ $a['ok'] ? '#F1FAF3' : '#FFF5F4' }};">
            <b style="min-width:22px;">{{ $i + 1 }}.</b>
            <div style="flex:1;min-width:0;">
                <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;font-size:12px;">
                    @if(!empty($a['rank']))<span class="ks-chip">წოდება {{ $a['rank'] }} · {{ \App\Models\Grade::rankByNumber((int) $a['rank'])['label'] ?? '' }}</span>@endif
                    @if(!empty($a['tid']))<a href="{{ route('admin.questions.edit', $a['tid']) }}" target="_blank" rel="noopener" class="ks-chip" style="text-decoration:none;">#{{ $a['tid'] }}</a>@endif
                    <span style="margin-left:auto;font-weight:900;color:{{ $a['ok'] ? '#1E8A4C' : '#C2372B' }};">{{ $a['ok'] ? '✓ სწორი' : '✕ არასწორი' }}</span>
                </div>
                @if(!empty($a['q']))<div style="margin-top:4px;line-height:1.5;white-space:pre-line;">{{ $a['q'] }}</div>@endif
                <div class="ks-muted" style="font-size:13px;margin-top:2px;">პასუხი: <b style="color:#2B2622;">{{ $a['given'] !== '' ? $a['given'] : '—' }}</b>@if(!$a['ok'] && isset($a['ans'])) · სწორი: <b style="color:#1E8A4C;">{{ $a['ans'] }}</b>@endif</div>
            </div>
        </div>
        @empty
        <div class="ks-muted">პასუხები ჯერ არ არის.</div>
        @endforelse
        </div>
    </div>

    <div class="ks-card">
        <h2 class="ks-h2" style="margin-top:0;">კლასების ისტორია</h2>
        <div style="display:flex;flex-direction:column;gap:6px;font-size:14px;">
        @foreach($others as $o)
            <div>🧭 {{ $o->completed_at->format('d.m.Y H:i') }} — <b>დონის დამდგენი ტესტი</b>: {{ $o->resultGrade?->name }} · დონე {{ $o->result_level }}@if($o->id === $placement->id) <span class="ks-chip">ეს ტესტი</span>@endif</div>
        @endforeach
        @foreach($history->filter(fn ($h) => ! $hasReason || $h->reason !== 'placement') as $h)
            <div>🎓 {{ $h->created_at->format('d.m.Y H:i') }} — დატოვა <b>{{ $h->grade?->name }}</b> (საბოლოო დონე {{ $h->difficulty }}, {{ $h->tests_completed }} ტესტი)</div>
        @endforeach
        @if($others->isEmpty() && $history->isEmpty())<div class="ks-muted">ჩანაწერები არ არის.</div>@endif
        </div>
    </div>
</div>
@endsection
