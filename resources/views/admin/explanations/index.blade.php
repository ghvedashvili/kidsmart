@extends('layouts.app')
{{-- ადმინი: კითხვების ახსნები (მელას ანიმაცია) --}}
@section('content')
<style>
    .xp-wrap { display: flex; flex-direction: column; gap: 14px; }
    .xp-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 12px; flex-wrap: wrap; }
    .xp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 12px; }
    .xp-card { background: #fff; border: 1.5px solid #ECE9E4; border-radius: 18px; padding: 14px 16px; display: flex; flex-direction: column; gap: 8px; }
    .xp-card.off { opacity: .55; }
    .xp-t { font-size: 15px; font-weight: 800; }
    .xp-pill { display: inline-flex; align-items: center; gap: 4px; border-radius: 99px; padding: 3px 10px; font-size: 12px; font-weight: 800; background: #F2EFEB; color: #4F473F; white-space: nowrap; text-decoration: none; }
    .xp-pill.org { background: #FFF3EA; color: #C24A0A; }
    .xp-pill.grn { background: #DFF5E3; color: #14612F; }
    .xp-ids { display: flex; flex-wrap: wrap; gap: 6px; }
    .xp-par { font-size: 12.5px; color: #6B625A; line-height: 1.6; }
    .xp-par code { background: #F7F4EF; border-radius: 6px; padding: 1px 6px; color: #2B2622; }
    .xp-act { display: flex; gap: 8px; margin-top: auto; flex-wrap: wrap; }
</style>
<div class="xp-wrap">
    <div class="xp-head">
        <div>
            <h1 class="ks-h1" style="margin:0;">🦊 კითხვების ახსნები</h1>
            <p class="ks-muted" style="margin:4px 0 0;font-size:14px;">მელას ანიმაცია, რომელიც ბავშვს ვარჯიშში კითხვას უხსნის. ახსნა კითხვის id-ს ებმის; ერთ ახსნას შეიძლება რამდენიმე (ტყუპი) კითხვა ჰქონდეს.</p>
        </div>
        <a href="{{ route('admin.explanations.create') }}" class="ks-btn ks-btn-primary ks-btn-sm">+ ახალი ახსნა</a>
    </div>

    {{-- ანიმაციის ტიპები: საიდან იწყება ახალი ახსნა --}}
    <div style="font-size:13px;font-weight:800;color:#6B625A;margin-top:4px;">ანიმაციის ტიპები — აირჩიე და მიაბი კითხვას:</div>
    <div class="xp-grid">
        @foreach(\App\Models\QuestionExplanation::TYPES as $__k => $__t)
        @php [$__name, $__desc] = array_pad(explode(' — ', $__t['label'], 2), 2, ''); @endphp
        <a href="{{ route('admin.explanations.create', ['type' => $__k]) }}" class="xp-card" style="text-decoration:none;color:inherit;border-style:dashed;border-color:#FFC49A;background:#FFF8F1;">
            <div class="xp-t">🦊 {{ $__name }}</div>
            <div class="xp-par">{{ $__desc }}</div>
            <div class="xp-par">ველები: @foreach($__t['fields'] as [$__l]){{ $__l }}{{ $loop->last ? '' : ' · ' }}@endforeach</div>
            <span class="xp-pill org" style="align-self:flex-start;margin-top:auto;">+ ამ ტიპით ახსნის შექმნა</span>
        </a>
        @endforeach
    </div>
    <div style="font-size:13px;font-weight:800;color:#6B625A;margin-top:6px;">შექმნილი ახსნები:</div>

    @if(session('success'))<div class="ks-card" style="background:#E8F7EE;color:#14532D;font-weight:700;">{{ session('success') }}</div>@endif

    @if($list->isEmpty())
    <div class="ks-card ks-muted">ჯერ არცერთი ახსნა არ შეგიქმნია. აირჩიე ზემოთ ანიმაციის ტიპი, ჩაწერე კითხვის id და შეავსე ველები.</div>
    @else
    <div class="xp-grid">
        @foreach($list as $e)
        @php $def = \App\Models\QuestionExplanation::TYPES[$e->type] ?? null; @endphp
        <div class="xp-card {{ $e->is_active ? '' : 'off' }}">
            <div style="display:flex;justify-content:space-between;gap:8px;align-items:flex-start;">
                <div class="xp-t">{{ $e->title ?: ($def ? explode(' — ', $def['label'])[0] : $e->type) }}</div>
                <span class="xp-pill {{ $e->is_active ? 'grn' : '' }}">{{ $e->is_active ? 'ჩართული' : 'გამორთული' }}</span>
            </div>
            <div class="xp-ids">
                @foreach($e->templates as $t)
                <a class="xp-pill org" href="{{ route('admin.questions.edit', $t->id) }}" title="{{ $t->title }}">#{{ $t->id }}</a>
                @endforeach
            </div>
            <div class="xp-par">
                @foreach(($def['fields'] ?? []) as $k => [$label])
                {{ $label }}: <code>{{ $e->params[$k] ?? '—' }}</code><br>
                @endforeach
            </div>
            <div class="xp-act">
                <a href="{{ route('admin.explanations.edit', $e) }}" class="ks-btn ks-btn-sm">რედაქტირება</a>
                <form method="POST" action="{{ route('admin.explanations.toggle', $e) }}">@csrf @method('PATCH')<button class="ks-btn ks-btn-sm">{{ $e->is_active ? 'გამორთვა' : 'ჩართვა' }}</button></form>
                <form method="POST" action="{{ route('admin.explanations.destroy', $e) }}" onsubmit="return confirm('წავშალო ეს ახსნა?')">@csrf @method('DELETE')<button class="ks-btn ks-btn-sm" style="color:#B42318;">წაშლა</button></form>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection
