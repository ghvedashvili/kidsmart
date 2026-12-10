{{--
    ერთი შაბლონის რიგი — ცხრილის უჯრები (ჩეკბოქსი · კითხვა · მეტა · სტატუსი · მოქმედებები).
    მშობელი (.q-line) არის CSS grid: დესკტოპზე ერთი ხაზი-ცხრილი, მობილურზე კომპაქტური ბარათი.
    გამოიყენება ცალკე რიგშიც და ჯგუფის ბარათის თითო წევრშიც (index.blade.php).

    $sample    — QuestionTemplateController::listSample() — ნამდვილი გენერატორის ნიმუში
    $rowExtra  — 'add' (ახალი დონე ამ კითხვასთან) | 'ungroup' (ჯგუფიდან მოხსნა) | null
--}}
@php
    $sample = $samples[$tpl->id] ?? ['text' => $tpl->template_text];
    $hl = fn ($s) => preg_replace('/(\d+(?:[.,]\d+)?)/u', '<span class="var-num">$1</span>', e($s));
@endphp

@unless($showTrashed)
<input type="checkbox" class="q-check q-item q-c-check" value="{{ $tpl->id }}"
    data-group-id="{{ $tpl->question_group_id ?? '' }}"
    data-difficulty="{{ $tpl->difficulty }}"
    onchange="updateBar()" aria-label="მონიშვნა #{{ $tpl->id }}">
@else
<span class="q-c-check"></span>
@endunless

<div class="q-c-main">
    @if($tpl->title)
    <div class="q-title">★ {{ $tpl->title }}</div>
    @endif
    <div class="q-sample" title="შაბლონი: {{ $tpl->template_text }}">
        @if(isset($sample['error']))
            <div class="q-text q-err">⚠ {{ $sample['error'] }}</div>
            <div class="q-tpl">{{ $tpl->template_text }}</div>
        @elseif(isset($sample['special']))
            <div class="q-text"><span class="q-special">{{ $sample['special'] }}</span>{{ $sample['text'] ? ' ' . $sample['text'] : '' }}</div>
        @else
            <div class="q-text">{!! $hl($sample['text']) !!}</div>
            @if(($sample['answer'] ?? null) !== null && $sample['answer'] !== '')
            <div class="q-ans" title="ფორმულა: {{ $tpl->correct_formula }}">პასუხი: <b>{{ $sample['answer'] }}</b></div>
            @endif
        @endif
    </div>
    @unless($showGroups ?? true)
    <div class="q-ctx">📘 {{ $tpl->topic?->name }}</div>
    @endunless
</div>

<div class="q-c-meta">
    <span class="q-tag grade" title="კლასი">{{ $tpl->grade?->name ?? '—' }}</span>
    <span class="q-tag qid" title="კითხვის ID — ძებნაში ჩაწერე #{{ $tpl->id }}">#{{ $tpl->id }}</span>
    @if($tpl->is_olympiad)
    <span class="q-tag oly">🏆 ოლიმპ.</span>
    @else
    <span class="q-tag lvl lvl-{{ $tpl->difficulty }}">დონე {{ $tpl->difficulty }}</span>
    @endif
    @if($tpl->theme)
    <span class="q-tag theme" title="თემატიკა">{{ $tpl->theme->icon ?? '' }} {{ $tpl->theme->name }}</span>
    @endif
</div>

<div class="q-c-status">
    @if($showTrashed)
    <form method="POST" action="{{ route('admin.questions.restore', $tpl->id) }}">
        @csrf
        <button type="submit" class="q-status-btn restore">↺ აღდგენა</button>
    </form>
    @else
    <form method="POST" action="{{ route('admin.questions.toggle-active', $tpl) }}">
        @csrf @method('PATCH')
        <button type="submit" class="q-status-btn {{ $tpl->is_active ? 'active' : 'inactive' }}" title="{{ $tpl->is_active ? 'დააჭირე გასაჩერებლად' : 'დააჭირე გასააქტიურებლად' }}">{{ $tpl->is_active ? '✓ აქტიური' : '⏸ გაჩერებული' }}</button>
    </form>
    @endif
</div>

<div class="q-c-actions">
    @unless($showTrashed)
    <input type="number" class="q-seq" min="1" placeholder="№" value="{{ $tpl->sequence }}"
        data-tpl-id="{{ $tpl->id }}" onchange="saveQSequence(this)" title="რიგითობა თემაში">
    @endunless
    @unless(isset($sample['special']) || $showTrashed)
    <button type="button" class="q-action-btn" onclick="regenPreview(this)" title="სხვა ნიმუში">↺</button>
    @endunless
    <button type="button" class="q-action-btn" onclick="openLivePreview({{ $tpl->id }})" title="ლაივ პრევიუ (ვარიანტებით)">👁</button>
    @unless($showTrashed)
    <a href="{{ route('admin.questions.edit', $tpl) }}" class="q-action-btn q-edit" title="რედაქტირება">✎</a>
    @php
        $rsData = [
            'data-id'         => $tpl->id,
            'data-grade'      => $tpl->grade_id,
            'data-topic'      => $tpl->topic_id,
            'data-theme'      => $tpl->theme_id,
            'data-difficulty' => $tpl->difficulty,
            'data-qtype'      => $tpl->question_type,
            'data-olympiad'   => $tpl->is_olympiad ? 1 : 0,
        ];
    @endphp
    <details class="q-more">
        <summary class="q-action-btn" title="მეტი">⋯</summary>
        <div class="q-menu">
            <button type="button" @foreach($rsData as $k => $v) {{ $k }}="{{ $v }}" @endforeach
                onclick="closeQMenus();openReassign(this,'move')">⇄ კლასის / თემის / დონის შეცვლა</button>
            <button type="button" @foreach($rsData as $k => $v) {{ $k }}="{{ $v }}" @endforeach
                onclick="closeQMenus();openReassign(this,'copy')">⎘ დუბლირება სხვაგან</button>
            @if(($rowExtra ?? null) === 'add')
            <a href="{{ route('admin.questions.create', ['base_id' => $tpl->id]) }}">＋ ახალი დონე (ჯგუფად)</a>
            @elseif(($rowExtra ?? null) === 'ungroup')
            <button type="button" onclick="closeQMenus();ungroupTemplate({{ $tpl->id }})">✂ ჯგუფიდან მოხსნა</button>
            @endif
            <form method="POST" action="{{ route('admin.questions.destroy', $tpl) }}">
                @csrf @method('DELETE')
                <button type="button" class="danger" onclick="closeQMenus();confirmDeleteQuestion(this)">✕ წაშლა</button>
            </form>
        </div>
    </details>
    @endunless
</div>
