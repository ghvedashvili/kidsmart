@extends('layouts.app')
{{-- დასახარისხებელი: „დასახარისხებელი“ კლასის კითხვების გადატანა სწორ კლასში / თემაში / დონეზე --}}
@section('content')
@include('teacher.partials.styles')
@php
    $__topics = $targets->flatMap(fn ($g) => $g->topics->map(fn ($t) => ['id' => $t->id, 'g' => $g->id, 'n' => $t->name . ($t->is_active ? '' : ' (გამორთული)')]))->values();
    $__max = $targets->mapWithKeys(fn ($g) => [$g->id => (int) ($g->max_level ?: 3)]);
@endphp
<style>
    .ts-list { display: flex; flex-direction: column; gap: 12px; }
    .ts-item { display: flex; flex-direction: column; gap: 10px; transition: opacity .3s, transform .3s; }
    .ts-item.gone { opacity: 0; transform: translateX(30px); }
    .ts-text { font-size: 15px; line-height: 1.55; color: #2B2622; white-space: pre-line; }
    .ts-meta { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; font-size: 12px; color: #6B625A; }
    .ts-move { display: flex; flex-wrap: wrap; gap: 8px; align-items: flex-end; padding: 10px 12px; border-radius: 14px; background: #FFF9F4; border: 1.5px dashed #FFC49A; }
    .ts-move label { display: flex; flex-direction: column; gap: 3px; font-size: 11px; font-weight: 800; color: #6B625A; margin: 0; }
    .ts-move select { border: 1.5px solid #ECE9E4; border-radius: 10px; padding: 7px 9px; font-family: inherit; font-size: 14px; background: #fff; color: #2B2622; max-width: 100%; }
    .ts-move select:focus { outline: none; border-color: #E2590F; }
    .ts-move .grow { flex: 1 1 220px; }
    .ts-err { font-size: 13px; font-weight: 700; color: #A12626; }
    .ts-hist .tqh { display: flex; flex-direction: column; gap: 6px; }
    .ts-hist .tqh-row { display: flex; gap: 10px; align-items: flex-start; font-size: 13px; }
    .ts-hist .tqh-row > i { width: 24px; height: 24px; border-radius: 50%; background: #FFF3EA; color: #C24A0A; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 12px; }
    .ts-hist .tqh-meta { color: #6B625A; } .ts-hist .tqh-meta b { color: #2B2622; }
    .ts-hist .tqh-text { margin-top: 2px; background: #F7F6F3; border-radius: 10px; padding: 6px 10px; color: #2B2622; white-space: pre-line; }
    .ts-move textarea { width: 100%; border: 1.5px solid #ECE9E4; border-radius: 10px; padding: 7px 10px; font-family: inherit; font-size: 14px; resize: vertical; background: #fff; color: #2B2622; }
    .ts-move textarea:focus { outline: none; border-color: #E2590F; }
    .ts-search { display: flex; gap: 8px; padding: 10px 12px; }
    .ts-search input { flex: 1 1 auto; min-width: 0; border: 2px solid #ECE9E4; border-radius: 12px; padding: 9px 12px; font-size: 14px; font-family: inherit; }
    .ts-toast { position: fixed; left: 50%; bottom: 24px; transform: translateX(-50%); background: #1E8A4C; color: #fff; padding: 10px 16px; border-radius: 12px; font-weight: 800; font-size: 14px; z-index: 2000; box-shadow: 0 8px 22px rgba(0,0,0,.18); }
    @media (max-width: 760px) { .ts-toast { bottom: calc(86px + env(safe-area-inset-bottom)); } }
</style>

<div class="tq-page">
    <div class="tq-head">
      <div>
        <h1><i class="bi bi-inboxes"></i> დასახარისხებელი</h1>
        <p style="margin:6px 0 0;color:#6B625A;font-size:14px;">
            კითხვები {{ $sortGrades->pluck('name')->implode(', ') ?: '„დასახარისხებელი“ კლასიდან' }}. თითოეულს აურჩიე სწორი კლასი, თემა და დონე და დააჭირე „გადატანას“ — კითხვა ადმინის დადასტურების შემდეგ ჩაერთვება. შენიშვნის ან რეკომენდაციის დაწერაც შეგიძლია.
        </p>
      </div>
    </div>

    @if($sortGrades->isEmpty())
        <div class="tq-card" style="text-align:center;color:#6B625A;">ადმინს ჯერ არცერთი კლასი არ აქვს მონიშნული „დასახარისხებლად“.</div>
    @else
    <form method="GET" class="tq-card ts-search" role="search">
        <input type="search" name="search" value="{{ $search }}" placeholder="ძებნა: სიტყვა ან ID (#123)">
        <button type="submit" class="tq-btn tq-btn-main tq-btn-sm"><i class="bi bi-search"></i> ძებნა</button>
    </form>

    <div style="font-size:13px;color:#6B625A;">დარჩა <b id="tsLeft">{{ $questions->total() }}</b> კითხვა</div>

    <div class="ts-list">
        @forelse($questions as $__q)
        @php $__p = $preview[$__q->id] ?? ['text' => $__q->template_text, 'answer' => null]; @endphp
        <div class="tq-card ts-item" id="ts{{ $__q->id }}">
            <div class="ts-meta">
                <span class="tq-pill id">#{{ $__q->id }}</span>
                <span class="tq-pill">{{ $__q->topic?->name }}</span>
                <span class="tq-pill">დონე {{ $__q->difficulty }}</span>
                @if($__q->is_olympiad)<span class="tq-pill o">ოლიმპიადა</span>@endif
                @unless($__q->is_active)<span class="tq-pill">გამორთული</span>@endunless
            </div>
            @if($__q->title)<div style="font-weight:800;">{{ $__q->title }}</div>@endif
            <div class="ts-text">{{ $__p['text'] }}</div>
            @if($__p['answer'] !== null && $__p['answer'] !== '')<div style="font-size:13px;color:#14612F;font-weight:700;">✓ პასუხი: {{ $__p['answer'] }}</div>@endif

            @php $__hist = array_values(array_filter((array) (((array) ($__q->teacher_data ?? []))['history'] ?? []), 'is_array')); @endphp
            <div class="ts-hist" @if(! $__hist) hidden @endif>@include('teacher.partials.history', ['history' => $__hist])</div>

            <form class="ts-move" method="POST" action="{{ route('teacher.sort.move', $__q) }}" data-ts="{{ $__q->id }}" data-note="{{ route('teacher.sort.note', $__q) }}">
                @csrf
                <label>კლასი
                    <select class="ts-g" required>
                        <option value="">— აირჩიე —</option>
                        @foreach($targets as $__g)<option value="{{ $__g->id }}">{{ $__g->name }}{{ $__g->is_active ? '' : ' (გამორთული)' }}</option>@endforeach
                    </select>
                </label>
                <label class="grow">თემა
                    <select name="topic_id" class="ts-t" required disabled><option value="">— ჯერ კლასი —</option></select>
                </label>
                <label>დონე
                    <select name="difficulty" class="ts-d" required>
                        @for($__d = 1; $__d <= 5; $__d++)<option value="{{ $__d }}" @selected($__d === (int) $__q->difficulty)>{{ $__d }}</option>@endfor
                    </select>
                </label>
                <label style="flex:1 1 100%;">შენიშვნა / რეკომენდაცია ადმინისთვის (არასავალდებულო)
                    <textarea name="note" class="ts-note" rows="2" maxlength="1000" placeholder="მაგ.: პასუხი არასწორად ითვლება, ან ეს კითხვა უფრო მე-4 კლასს შეეფერება"></textarea>
                </label>
                <button type="submit" class="tq-btn tq-btn-main tq-btn-sm"><i class="bi bi-box-arrow-right"></i> გადატანა (ადმინის დასტურით)</button>
                <button type="button" class="tq-btn tq-btn-ghost tq-btn-sm ts-onlynote"><i class="bi bi-chat-left-text"></i> მხოლოდ შენიშვნა</button>
                <span class="ts-err" role="alert"></span>
            </form>
        </div>
        @empty
        <div class="tq-card" style="text-align:center;color:#6B625A;">
            <div style="font-size:34px;">🎉</div>
            {{ $search !== '' ? 'ამ ძებნით კითხვა ვერ მოიძებნა.' : 'ყველაფერი დახარისხებულია!' }}
        </div>
        @endforelse
    </div>

    @if($questions->hasPages())<div>{{ $questions->links('admin.pagination') }}</div>@endif
    @endif
</div>

<script>
(function () {
    const TOPICS = @json($__topics);
    const MAX = @json($__max);
    document.querySelectorAll('.ts-move').forEach(function (f) {
        const g = f.querySelector('.ts-g'), t = f.querySelector('.ts-t'), d = f.querySelector('.ts-d'), err = f.querySelector('.ts-err');
        g.addEventListener('change', function () {
            const list = TOPICS.filter(x => String(x.g) === g.value);
            t.innerHTML = '<option value="">— აირჩიე —</option>' + list.map(x => '<option value="' + x.id + '">' + x.n.replace(/</g, '&lt;') + '</option>').join('');
            t.disabled = !g.value;
            const max = MAX[g.value] || 5;
            Array.from(d.options).forEach(o => { o.hidden = o.disabled = +o.value > max; });
            if (+d.value > max) d.value = String(max);
        });
        // მხოლოდ შენიშვნა — კითხვა ადგილზე რჩება, შენიშვნა ისტორიაში ჩნდება
        f.querySelector('.ts-onlynote').addEventListener('click', function () {
            const ta = f.querySelector('.ts-note'), btn = this;
            err.textContent = '';
            if (!ta.value.trim()) { err.textContent = 'ჩაწერე შენიშვნა.'; ta.focus(); return; }
            btn.disabled = true;
            const fd = new FormData(); fd.append('_token', f.querySelector('input[name=_token]').value); fd.append('note', ta.value);
            fetch(f.dataset.note, { method: 'POST', body: fd, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(r => r.json().then(j => ({ ok: r.ok, j })))
                .then(({ ok, j }) => {
                    btn.disabled = false;
                    if (!ok) { err.textContent = (j.errors && Object.values(j.errors)[0][0]) || j.message || 'ვერ დაემატა.'; return; }
                    ta.value = '';
                    const card = document.getElementById('ts' + f.dataset.ts), box = card.querySelector('.ts-hist');
                    let list = box.querySelector('.tqh');
                    if (!list) { list = document.createElement('div'); list.className = 'tqh'; box.appendChild(list); }
                    const row = document.createElement('div'); row.className = 'tqh-row comment';
                    const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
                    row.innerHTML = '<i class="bi bi-chat-left-text" aria-hidden="true"></i><div><div class="tqh-meta"><b>მასწავლებელი · ' + esc(j.row.name) + '</b> დაამატა კომენტარი · ' + esc(j.row.at) + '</div><div class="tqh-text">' + esc(j.row.text) + '</div></div>';
                    list.appendChild(row); box.hidden = false;
                    const toast = document.createElement('div'); toast.className = 'ts-toast'; toast.textContent = '✓ ' + j.message;
                    document.body.appendChild(toast); setTimeout(() => toast.remove(), 2200);
                })
                .catch(() => { btn.disabled = false; err.textContent = 'კავშირის შეცდომა — სცადე თავიდან.'; });
        });
        f.addEventListener('submit', function (e) {
            e.preventDefault();
            err.textContent = '';
            if (!t.value) { err.textContent = 'აირჩიე კლასი და თემა.'; return; }
            const btn = f.querySelector('button[type=submit]');
            btn.disabled = true;
            fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(r => r.json().then(j => ({ ok: r.ok, j })))
                .then(({ ok, j }) => {
                    if (!ok) { btn.disabled = false; err.textContent = (j.errors && Object.values(j.errors)[0][0]) || j.message || 'ვერ გადავიდა.'; return; }
                    const card = document.getElementById('ts' + f.dataset.ts);
                    card.classList.add('gone');
                    setTimeout(() => card.remove(), 320);
                    const left = document.getElementById('tsLeft'); if (left) left.textContent = Math.max(0, (+left.textContent || 1) - 1);
                    const toast = document.createElement('div'); toast.className = 'ts-toast'; toast.textContent = '✓ ' + j.message;
                    document.body.appendChild(toast); setTimeout(() => toast.remove(), 2600);
                })
                .catch(() => { btn.disabled = false; err.textContent = 'კავშირის შეცდომა — სცადე თავიდან.'; });
        });
    });
})();
</script>
@endsection
