@extends('layouts.app')
@section('content')
@php
    $__s     = auth()->user()->childSetting;
    $__topics = $__s?->grade_id
        ? \App\Models\Topic::forGrade($__s->grade_id)->withCount('videos')->ordered()->get() // მხოლოდ თემები, სადაც ამ კლასის კითხვაა
        : collect();
    $__stats = $__topics->isEmpty() ? collect() : \App\Models\PracticeAnswerLog::where('child_id', auth()->id())
        ->whereIn('topic_id', $__topics->pluck('id'))
        ->where('grade_id', $__s->grade_id)
        ->selectRaw('topic_id, COUNT(*) as n, SUM(CASE WHEN is_correct THEN 1 ELSE 0 END) as ok')
        ->groupBy('topic_id')->get()->keyBy('topic_id');
    // რამდენი კითხვაა თითო თემაში ზუსტად ამ ბავშვის კლასისა და დონისთვის (ის, რაც ვარჯიშში შეხვდება)
    $__cnt = $__topics->isEmpty() ? collect() : \App\Models\QuestionTemplate::whereIn('topic_id', $__topics->pluck('id'))
        ->where('grade_id', $__s->grade_id)
        ->where('difficulty', $__s->difficulty)
        ->where('is_olympiad', false)
        ->where('is_active', true)
        ->whereNotIn('question_type', ['scale', 'data_table'])
        ->selectRaw('topic_id, COUNT(*) as c')
        ->groupBy('topic_id')->pluck('c', 'topic_id');
    // ფერადი ბარათები (როგორც თამაშებზე): ფერი რიგით, სიმბოლო — თემის სახელიდან
    $__cols = ['#FF6B57', '#F5A50F', '#8B6CF6', '#24ABBF', '#34B97F', '#4D9FFF', '#FF6FAA', '#FF8A3D', '#139D97', '#7C5CE0'];
    $__symOf = function (string $n, int $i) {
        $map = [['მიმატ', '+'], ['შეკრ', '+'], ['გამოკლ', '−'], ['გამრავლ', '×'], ['გაყოფ', '÷'], ['წილად', '½'], ['გეომეტრ', '△'], ['ფიგურ', '△'],
            ['საათ', '🕐'], ['დრო', '🕐'], ['ფულ', '₾'], ['ლარ', '₾'], ['სიგრძ', '📏'], ['საზომ', '📏'], ['წონ', '⚖'], ['ამოცან', '?'], ['თანმიმდევრ', '…'],
            ['შედარ', '<>'], ['ათეულ', '10'], ['რიცხვ', '123'], ['ლოგიკ', '🧩'], ['დიაგრამ', '📊'], ['პერიმეტრ', '▭'], ['ფართობ', '▦']];
        foreach ($map as [$k, $v]) if (mb_stripos($n, $k) !== false) return $v;
        return ['+', '×', '?', '=', '÷', '−'][$i % 6];
    };
@endphp
<style>
    .lp { display: flex; flex-direction: column; gap: 16px; max-width: 760px; width: 100%; font-family: 'Noto Sans Georgian', system-ui, sans-serif; color: #2B2622; }
    .lp-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; }
    .lp-head small { font-size: 13px; color: #6B625A; }
    .lp-title { margin: 4px 0 0; font-size: 46px; line-height: .95; font-weight: 900; font-stretch: 68%; text-transform: uppercase; }
    .lp-grade { font-size: 13px; font-weight: 700; background: #fff; border: 1px solid #ECE9E4; border-radius: 999px; padding: 8px 14px; white-space: nowrap; }
    .lp-start { position: relative; overflow: hidden; text-decoration: none; color: #fff; background: linear-gradient(120deg, #E2590F, #FF8A3D); border-radius: 26px; padding: 20px; display: flex; align-items: center; gap: 14px;
        box-shadow: 0 6px 0 rgba(0, 0, 0, .12), 0 14px 24px rgba(226, 89, 15, .2); transition: transform .15s; }
    .lp-start:hover { color: #fff; transform: translateY(-2px); }
    .lp-start::after { content: '+ × ÷ ='; position: absolute; right: 70px; top: 6px; font-size: 34px; font-weight: 900; color: rgba(255, 255, 255, .16); letter-spacing: 6px; pointer-events: none; }
    .lp-start-ic { width: 54px; height: 54px; border-radius: 50%; background: #E2590F; display: flex; align-items: center; justify-content: center; font-size: 26px; flex-shrink: 0; }
    .lp-start-t { flex: 1; display: flex; flex-direction: column; gap: 3px; }
    .lp-start-t b { font-size: 17px; font-weight: 800; }
    .lp-start-t span { font-size: 12px; color: #FFE3CC; line-height: 1.4; }
    .lp-start-ic { background: #fff; color: #E2590F; }
    .lp-start-ic i { margin-left: 3px; }
    /* დესკტოპი: კომპაქტური ღილაკი შუაში, არა მთელ სიგანეზე */
    @media (min-width: 900px) {
        .lp-start { align-self: center; width: auto; max-width: 520px; padding: 12px 26px 12px 12px; border-radius: 99px; gap: 14px; }
        .lp-start::after { display: none; }
        .lp-start-ic { width: 48px; height: 48px; font-size: 24px; }
        .lp-start-t b { font-size: 18px; }
        .lp-start-t span { font-size: 12.5px; }
    }
    .lp-h { font-size: 18px; font-weight: 800; margin: 4px 0 -4px; }
    .lp-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 14px; }
    .lp-card { position: relative; overflow: hidden; isolation: isolate; text-decoration: none; color: #fff; border-radius: 24px; padding: 16px 16px 14px; min-height: 150px; display: flex; flex-direction: column; gap: 6px;
        box-shadow: 0 6px 0 rgba(0, 0, 0, .12), 0 14px 24px rgba(43, 38, 34, .12); transition: transform .15s, box-shadow .15s; }
    .lp-card:hover { color: #fff; transform: translateY(-3px); }
    .lp-card:active { transform: translateY(3px); box-shadow: 0 3px 0 rgba(0, 0, 0, .12); }
    .lp-card::after { content: ''; position: absolute; right: -40px; bottom: -60px; width: 160px; height: 160px; border-radius: 50%; background: rgba(255, 255, 255, .18); z-index: -1; }
    .lp-big { position: absolute; right: 12px; bottom: 6px; font-size: 64px; font-weight: 900; line-height: 1; color: rgba(255, 255, 255, .9); text-shadow: 0 4px 0 rgba(0, 0, 0, .12); z-index: -1; transition: transform .25s cubic-bezier(.3, 1.6, .5, 1); }
    .lp-card:hover .lp-big { transform: rotate(-8deg) scale(1.1); }
    .lp-card b { font-size: 17px; font-weight: 900; line-height: 1.25; max-width: 78%; text-shadow: 0 2px 0 rgba(0, 0, 0, .12); overflow-wrap: anywhere; }
    .lp-card small { font-size: 12px; font-weight: 700; opacity: .95; max-width: 70%; }
    .lp-prog { margin-top: auto; max-width: 62%; display: flex; flex-direction: column; gap: 4px; }
    .lp-prog i { display: block; height: 8px; border-radius: 4px; background: rgba(255, 255, 255, .3); overflow: hidden; }
    .lp-prog i span { display: block; height: 8px; border-radius: 4px; background: #fff; }
    .lp-prog em { font-style: normal; font-size: 12px; font-weight: 900; }
    .lp-card.lp-off { filter: grayscale(.85); opacity: .45; cursor: default; box-shadow: none; }
    .lp-card.lp-off:hover, .lp-card.lp-off:active { transform: none; }
    .lp-card.lp-off:hover .lp-big { transform: none; }
    .lp-new { position: absolute; top: 12px; right: 12px; background: #FFE14D; color: #5A3E00; font-size: 11px; font-weight: 900; border-radius: 99px; padding: 3px 9px; transform: rotate(6deg); }
    @media (max-width: 520px) { .lp-list { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; } .lp-card { min-height: 140px; padding: 13px 12px 12px; border-radius: 20px; } .lp-card b { font-size: 15px; max-width: 100%; } .lp-big { font-size: 48px; } .lp-prog { max-width: 70%; } }
    .lp-topic { text-decoration: none; color: #2B2622; background: #fff; border-radius: 20px; padding: 12px 14px; display: flex; align-items: center; gap: 12px; box-shadow: 0 2px 0 #ECE9E4; }
    .lp-topic:hover { color: #2B2622; background: #FFFAF5; }
    .lp-sym { width: 48px; height: 48px; border-radius: 14px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 26px; font-weight: 900; }
    .lp-body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 6px; }
    .lp-top { display: flex; justify-content: space-between; gap: 8px; }
    .lp-name { font-size: 14px; font-weight: 700; }
    .lp-pct { font-size: 12px; font-weight: 700; color: #6B625A; flex-shrink: 0; }
    .lp-bar { height: 8px; border-radius: 4px; background: #F1EFEB; display: block; overflow: hidden; }
    .lp-bar span { display: block; height: 8px; border-radius: 4px; }
    .lp-sub { font-size: 11px; color: #6B625A; }
    .lp-empty { background: #fff; border-radius: 20px; padding: 24px; text-align: center; color: #6B625A; font-size: 14px; }
</style>

<div class="lp">
    <div class="ks-cp-hero blue">
        <span class="ks-cp-hero-ic" aria-hidden="true">🎯</span>
        <span class="ks-cp-eyebrow">აირჩიე თემა და ივარჯიშე</span>
        <h1 class="ks-cp-title">ვარჯიში</h1>
    </div>

    <a href="{{ route('practice.show', 'auto') }}" class="lp-start">
        <span class="lp-start-ic"><i class="bi bi-play-fill"></i></span>
        <span class="lp-start-t"><b>ვარჯიშის დაწყება</b><span>კითხვები ყველა თემიდან რიგრიგობით, შენზე მორგებული</span></span>
        <i class="bi bi-arrow-right" style="font-size:22px;"></i>
    </a>

    <div class="lp-h">ივარჯიშე თემების მიხედვით</div>
    <div class="lp-list">
        @forelse($__topics as $__t)
        @php
            $__c   = $__cols[$loop->index % count($__cols)];
            $__st  = $__stats->get($__t->id);
            $__n   = (int) ($__st->n ?? 0);
            $__pct = $__n > 0 ? (int) round($__st->ok / $__n * 100) : null;
            $__q   = (int) ($__cnt[$__t->id] ?? 0);
        @endphp
        @if($__q === 0)
        {{-- ამ კლასში თემა არის, მაგრამ ბავშვის დონის კითხვა ჯერ არა — მკრთალი, არ იხსნება --}}
        <div class="lp-card lp-off" style="background: {{ $__c }};" aria-disabled="true">
            <span class="lp-big" aria-hidden="true">{{ $__symOf($__t->name, $loop->index) }}</span>
            <b>{{ $__t->name }}</b>
            <small>შენი დონის კითხვები მალე დაემატება</small>
        </div>
        @else
        <a href="{{ route('practice.show', $__t->id) }}" class="lp-card" style="background: {{ $__c }};">
            <span class="lp-big" aria-hidden="true">{{ $__symOf($__t->name, $loop->index) }}</span>
            @if(!$__n)<span class="lp-new">ახალი!</span>@endif
            <b>{{ $__t->name }}</b>
            <small>{{ $__q }} კითხვა{{ $__t->videos_count ? ' · 🎬 ვიდეო' : '' }}</small>
            @if($__pct !== null)
            <span class="lp-prog"><i><span style="width: {{ max(4, $__pct) }}%"></span></i><em>✓ {{ (int) $__st->ok }} სწორი · {{ $__pct }}%</em></span>
            @endif
        </a>
        @endif
        @empty
        <div class="lp-empty">თემები მალე გამოჩნდება — მშობელმა ჯერ პარამეტრები არ დააყენა.</div>
        @endforelse
    </div>

    {{-- ვიდეო გაკვეთილები თემების მიხედვით --}}
    <div class="lp-h" id="secVideos">ვიდეო გაკვეთილები</div>
    <div class="ks-cp-list">
        @forelse($videoTopics as $vtopic)
        <div class="ks-cp-acc" id="vtc{{ $vtopic->id }}">
            <div class="ks-cp-acc-h" onclick="document.getElementById('vtc{{ $vtopic->id }}').classList.toggle('open')">
                <span class="ks-cp-row-ic" style="background:#FFF1C2;color:#C98A00;"><i class="bi bi-play-fill"></i></span>
                <span class="ks-cp-acc-t" style="font-size:15px;">{{ $vtopic->name }}</span>
                <span class="ks-cp-chip">{{ $vtopic->videos->count() }} ვიდეო</span>
                <i class="bi bi-chevron-right ks-cp-acc-arrow"></i>
            </div>
            <div class="ks-cp-acc-b">
                <div class="ks-cp-vids">
                @foreach($vtopic->videos as $vid)
                <div class="ks-cp-vid">
                    <iframe src="{{ $vid->embedUrl() }}"
                        title="{{ $vid->title ?: $vtopic->name }}"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen loading="lazy"></iframe>
                    @if($vid->title)
                    <div class="ks-cp-vid-t">{{ $vid->title }}</div>
                    @endif
                </div>
                @endforeach
                </div>
            </div>
        </div>
        @empty
        <div class="lp-empty">ვიდეოები ჯერ არ დამატებულა</div>
        @endforelse
    </div>
</div>
@endsection
