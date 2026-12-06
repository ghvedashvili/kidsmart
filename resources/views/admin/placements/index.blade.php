@extends('layouts.app')
{{-- ადმინი: დონის დამდგენი ტესტების სია --}}
@section('content')
<style>
    .pa-wrap { display: flex; flex-direction: column; gap: 14px; }
    .pa-filter { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; background: #fff; border: 1.5px solid #ECE9E4; border-radius: 16px; padding: 12px 14px; }
    .pa-filter label { display: flex; flex-direction: column; gap: 4px; font-size: 12px; font-weight: 800; color: #6B625A; margin: 0; }
    .pa-filter input, .pa-filter select { border: 1.5px solid #ECE9E4; border-radius: 10px; padding: 7px 10px; font-family: inherit; font-size: 14px; background: #fff; color: #2B2622; }
    .pa-table { width: 100%; border-collapse: separate; border-spacing: 0 8px; }
    .pa-table th { text-align: left; font-size: 12px; color: #6B625A; font-weight: 800; padding: 0 12px; }
    .pa-table td { background: #fff; padding: 12px; font-size: 14px; vertical-align: middle; border-top: 1.5px solid #ECE9E4; border-bottom: 1.5px solid #ECE9E4; }
    .pa-table td:first-child { border-left: 1.5px solid #ECE9E4; border-radius: 14px 0 0 14px; }
    .pa-table td:last-child { border-right: 1.5px solid #ECE9E4; border-radius: 0 14px 14px 0; }
    .pa-pill { display: inline-flex; align-items: center; gap: 4px; border-radius: 99px; padding: 3px 10px; font-size: 12px; font-weight: 800; background: #F2EFEB; color: #4F473F; white-space: nowrap; }
    .pa-pill.org { background: #FFF3EA; color: #C24A0A; }
    .pa-pill.grn { background: #DFF5E3; color: #14612F; }
    .pa-pill.yel { background: #FFF1C2; color: #6B4A00; }
    .pa-muted { font-size: 12px; color: #6B625A; }
    @media (max-width: 760px) { .pa-table thead { display: none; } .pa-table, .pa-table tbody, .pa-table tr, .pa-table td { display: block; width: 100%; } .pa-table tr { margin-bottom: 10px; } .pa-table td { border-radius: 0 !important; border-left: 1.5px solid #ECE9E4; border-right: 1.5px solid #ECE9E4; } .pa-table td:first-child { border-radius: 14px 14px 0 0 !important; } .pa-table td:last-child { border-radius: 0 0 14px 14px !important; } }
</style>
<div class="pa-wrap">
    <div>
        <h1 class="ks-h1" style="margin:0;">🧭 დონის დამდგენი ტესტები</h1>
        <p class="ks-muted" style="margin:4px 0 0;font-size:14px;">ვინ, როდის და რა შედეგით დაწერა. შედეგი = ყველაზე მაღალი ჩაბარებული წოდება.</p>
    </div>

    <form method="GET" class="pa-filter">
        <label>ბავშვი (სახელი ან კოდი)<input type="search" name="q" value="{{ $q }}" placeholder="ძებნა…"></label>
        <label>სტატუსი
            <select name="status">
                <option value="done" @selected($status === 'done')>დასრულებული</option>
                <option value="open" @selected($status === 'open')>დაწყებული (დაუსრულებელი)</option>
                <option value="all" @selected($status === 'all')>ყველა</option>
            </select>
        </label>
        <button type="submit" class="ks-btn ks-btn-primary ks-btn-sm">ძებნა</button>
    </form>

    @if($list->isEmpty())
    <div class="ks-card ks-muted">ჯერ არცერთი დონის დამდგენი ტესტი არ არის.</div>
    @else
    <table class="pa-table">
        <thead><tr><th>ბავშვი</th><th>დაიწყო</th><th>შედეგი</th><th>სწორი</th><th>თარიღი</th><th></th></tr></thead>
        <tbody>
        @foreach($list as $p)
        @php
            $log = $p->state['log'] ?? [];
            $ok = collect($log)->where('ok', true)->count();
            $rk = $p->resultGrade?->rank((int) $p->result_level);
            $n = (int) ($counts[$p->child_id] ?? 0);
        @endphp
        <tr>
            <td>
                <b>{{ $p->child?->name ?? '—' }}</b>
                @if($n > 1)<span class="pa-pill yel" title="დასრულებული დამდგენი ტესტების რაოდენობა">🔁 {{ $n }}-ჯერ</span>@endif
                <div class="pa-muted">მშობელი: {{ $p->child?->parents->pluck('name')->implode(', ') ?: '—' }}</div>
            </td>
            <td><span class="pa-pill">{{ $p->startGrade?->name ?? '—' }}</span></td>
            <td>
                @if($p->completed_at)
                <span class="pa-pill grn">{{ $p->resultGrade?->name }} · დონე {{ $p->result_level }}</span>
                @if($rk)<div class="pa-muted" style="margin-top:4px;">{{ $rk['label'] }}</div>@endif
                @else
                <span class="pa-pill org">მიმდინარე · {{ $p->answered }}/{{ \App\Services\PlacementService::TOTAL }}</span>
                @endif
            </td>
            <td>{{ $p->completed_at ? $ok . '/' . count($log) : '—' }}</td>
            <td class="pa-muted">{{ ($p->completed_at ?? $p->created_at)->format('d.m.Y H:i') }}</td>
            <td style="text-align:right;"><a href="{{ route('admin.placements.show', $p) }}" class="ks-btn ks-btn-ghost ks-btn-sm">დეტალები →</a></td>
        </tr>
        @endforeach
        </tbody>
    </table>
    {{ $list->links('admin.pagination') }}
    @endif
</div>
@endsection
