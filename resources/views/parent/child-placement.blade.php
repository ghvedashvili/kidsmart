@extends('layouts.app')
{{-- დონის დამდგენი ტესტის დეტალები მშობლისთვის: რა კითხვები მიიღო, რა უპასუხა, რომელ წოდებაზე --}}
@section('content')
@php
    $__st  = $placement->state ?? [];
    $__log = $__st['log'] ?? [];
    $__rk  = $placement->resultGrade?->rank((int) $placement->result_level);
    $__ok  = collect($__log)->where('ok', true)->count();
@endphp
<div class="ks-cp">
    <div class="ks-cp-hero dark">
        <span class="ks-cp-hero-ic" aria-hidden="true">🧭</span>
        <span class="ks-cp-eyebrow" style="color:#FFC49A;">{{ $child->name }} · {{ $placement->completed_at->format('d.m.Y · H:i') }}</span>
        <h1 class="ks-cp-title">დონის დამდგენი ტესტი</h1>
    </div>

    <div class="ks-cp-stats">
        <div class="ks-cp-stat"><b style="font-size:20px;">{{ $__rk ? $__rk['label'] : '—' }}</b><span>წოდება</span></div>
        <div class="ks-cp-stat"><b style="font-size:18px;">{{ $placement->resultGrade?->name ?? '—' }}</b><span>დონე {{ $placement->result_level }}</span></div>
        <div class="ks-cp-stat"><b>{{ $__ok }}/{{ count($__log) }}</b><span>სწორი</span></div>
    </div>

    <p class="ks-cp-row-s" style="margin:0;line-height:1.6;">
        ტესტი დაიწყო {{ $placement->startGrade?->name ?? '—' }}-ის პირველი დონიდან. ყოველ წოდებაზე 2 სწორი პასუხი ნიშნავს, რომ წოდება ჩაბარდა და შემდეგ უფრო რთული კითხვა მოდის;
        2 არასწორი — უფრო მარტივი. შედეგი = ყველაზე მაღალი ჩაბარებული წოდება. ბავშვს სწორი/არასწორი არ უჩანდა.
    </p>

    <div class="ks-cp-list">
    @forelse($__log as $__i => $__a)
    <div style="display:flex;flex-direction:column;gap:6px;padding:14px 16px;background:{{ $__a['ok'] ? '#F1FAF3' : '#FFF5F4' }};border-radius:18px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <b style="font-size:13px;">{{ $__i + 1 }}.</b>
            @if(!empty($__a['rank']))<span class="ks-cp-chip" style="font-size:11px;">{{ \App\Models\Grade::rankByNumber((int) $__a['rank'])['label'] ?? $__a['rank'] }}</span>@endif
            <span style="margin-left:auto;font-weight:900;color:{{ $__a['ok'] ? '#1E8A4C' : '#C2372B' }};">{{ $__a['ok'] ? '✓ სწორი' : '✕ არასწორი' }}</span>
        </div>
        @if(!empty($__a['q']))<div style="font-weight:700;line-height:1.55;white-space:pre-line;">{{ $__a['q'] }}</div>@endif
        <div style="font-size:13px;color:#6B625A;font-weight:700;">
            პასუხი: <b style="color:#2B2622;">{{ $__a['given'] !== '' ? $__a['given'] : '—' }}</b>
            @if(!$__a['ok'] && isset($__a['ans'])) · სწორი: <b style="color:#1E8A4C;">{{ $__a['ans'] }}</b>@endif
        </div>
    </div>
    @empty
    <div class="ks-cp-row-s">დეტალები არ არის შენახული.</div>
    @endforelse
    </div>

    <a href="{{ route('child.stats', $child) }}" class="ks-btn ks-btn-ghost" style="align-self:flex-start;">← ტესტების ისტორია</a>
</div>
@endsection
