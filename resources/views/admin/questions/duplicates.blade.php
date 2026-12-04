@extends('layouts.app')
{{-- არსებულ კითხვებში დუბლიკატების / ძალიან მსგავსი კითხვების ძებნა --}}
@section('content')
<style>
    .dp-wrap { display: flex; flex-direction: column; gap: 14px; }
    .dp-filter { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; background: #fff; border: 1.5px solid #ECE9E4; border-radius: 16px; padding: 12px 14px; }
    .dp-filter label { display: flex; flex-direction: column; gap: 4px; font-size: 12px; font-weight: 800; color: #6B625A; margin: 0; }
    .dp-filter select, .dp-filter input[type=number] { border: 1.5px solid #ECE9E4; border-radius: 10px; padding: 7px 10px; font-family: inherit; font-size: 14px; background: #fff; color: #2B2622; }
    .dp-filter .chk { flex-direction: row; align-items: center; gap: 6px; font-size: 13px; padding-bottom: 8px; }
    .dp-sum { font-size: 14px; color: #4F473F; font-weight: 700; }
    .dp-g { background: #fff; border: 1.5px solid #ECE9E4; border-radius: 18px; padding: 12px 14px; display: flex; flex-direction: column; gap: 10px; }
    .dp-g.same { border-color: #F5C2C2; background: #FFFBFB; }
    .dp-gh { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .dp-pill { display: inline-flex; align-items: center; gap: 4px; border-radius: 99px; padding: 3px 10px; font-size: 12px; font-weight: 800; background: #F2EFEB; color: #4F473F; }
    .dp-pill.red { background: #FDE2E2; color: #A12626; }
    .dp-pill.org { background: #FFF3EA; color: #C24A0A; }
    .dp-pill.off { background: #ECE9E4; color: #8A8078; }
    .dp-items { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 10px; }
    .dp-it { border: 1px solid #ECE9E4; border-radius: 14px; padding: 10px 12px; display: flex; flex-direction: column; gap: 6px; background: #FDFCFA; }
    .dp-it .t { font-size: 14px; line-height: 1.5; color: #2B2622; white-space: pre-line; }
    .dp-it .m { font-size: 12px; color: #6B625A; display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .dp-it .fx { font: 12px ui-monospace, Menlo, Consolas, monospace; color: #6B625A; word-break: break-word; }
    .dp-it a.id { font-weight: 800; color: #fff; background: #4F473F; border-radius: 8px; padding: 1px 8px; text-decoration: none; }
    .dp-pairs { font-size: 12px; color: #6B625A; }
</style>

<div class="aw dp-wrap">
    <div class="ks-page-head">
        <div>
            <div class="ks-eyebrow"><a href="{{ route('admin.questions.index') }}" style="color:inherit;">კითხვები</a> · დუბლიკატები</div>
            <h1 class="ks-page-title">მსგავსი კითხვების ძებნა</h1>
        </div>
    </div>

    <form method="GET" class="dp-filter">
        <label>მსგავსება მინიმუმ
            <select name="threshold">
                @foreach([100 => '100% — მხოლოდ იდენტური', 95 => '95%', 90 => '90%', 85 => '85%', 80 => '80%', 70 => '70%', 60 => '60% — ბევრი შედეგი'] as $__v => $__l)
                <option value="{{ $__v }}" @selected($threshold == $__v)>{{ $__l }}</option>
                @endforeach
            </select>
        </label>
        <label>ვადარებთ
            <select name="scope">
                <option value="grade" @selected($scope === 'grade')>იმავე კლასში</option>
                <option value="topic" @selected($scope === 'topic')>იმავე თემაში</option>
                <option value="all" @selected($scope === 'all')>ყველა კლასში</option>
            </select>
        </label>
        <label>კლასი
            <select name="grade_id">
                <option value="">— ყველა —</option>
                @foreach($grades as $__g)<option value="{{ $__g->id }}" @selected($gradeId == $__g->id)>{{ $__g->name }}{{ $__g->is_active ? '' : ' (გამორთული)' }}</option>@endforeach
            </select>
        </label>
        <input type="hidden" name="inactive" value="0">
        <label class="chk"><input type="checkbox" name="inactive" value="1" @checked($withOff)> გამორთული კითხვებიც</label>
        <button type="submit" class="btn btn-primary-ks"><i class="bi bi-search"></i> ძებნა</button>
    </form>

    <div class="dp-sum">
        შემოწმდა {{ $checked }} კითხვა · ნაპოვნია {{ $total }} ჯგუფი
        @if($total > $maxGroups) <span style="color:#6B625A;font-weight:600;">(ნაჩვენებია პირველი {{ $maxGroups }} — გაზარდე ზღვარი ან აირჩიე კლასი)</span>@endif
    </div>

    @forelse($groups as $__g)
    <div class="dp-g {{ $__g['identical'] ? 'same' : '' }}">
        <div class="dp-gh">
            @if($__g['identical'])
                <span class="dp-pill red"><i class="bi bi-files"></i> იდენტური</span>
            @else
                <span class="dp-pill org">მსგავსება {{ round($__g['max']) }}%</span>
            @endif
            <span class="dp-pill">{{ $__g['items']->count() }} კითხვა</span>
            <span class="dp-pairs">
                @foreach(array_slice($__g['pairs'], 0, 6) as $__p)
                    #{{ $__p['a'] }} ↔ #{{ $__p['b'] }}: {{ round($__p['pct']) }}%{{ $__p['same'] ? ', ფორმულაც ერთნაირი' : '' }}@if(! $loop->last) · @endif
                @endforeach
            </span>
        </div>
        <div class="dp-items">
            @foreach($__g['items'] as $__q)
            <div class="dp-it">
                <div class="m">
                    <a class="id" href="{{ route('admin.questions.edit', $__q->id) }}" target="_blank" rel="noopener" title="რედაქტირება ახალ ჩანართში">#{{ $__q->id }}</a>
                    <span>{{ $__q->topic?->grade?->name }} · {{ $__q->topic?->name }}</span>
                    <span class="dp-pill">დონე {{ $__q->difficulty }}</span>
                    @if($__q->is_olympiad)<span class="dp-pill org">ოლიმპიადა</span>@endif
                    @unless($__q->is_active)<span class="dp-pill off">გამორთული</span>@endunless
                </div>
                @if($__q->title)<div style="font-weight:800;font-size:13px;">{{ $__q->title }}</div>@endif
                <div class="t">{{ $__q->template_text }}</div>
                @if($__q->correct_formula)<div class="fx">= {{ $__q->correct_formula }}</div>@endif
            </div>
            @endforeach
        </div>
    </div>
    @empty
    <div class="dp-g" style="text-align:center;color:#6B625A;">
        <div style="font-size:32px;">✨</div>
        ამ ფილტრით დუბლიკატი ვერ მოიძებნა.
    </div>
    @endforelse
</div>
@endsection
