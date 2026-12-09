@extends('layouts.app')
@push('head')
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@700;800;900&family=Fredoka+One&display=swap" rel="stylesheet">
@endpush
@section('ksBackUrl'){{ route('practice.topics') }}@endsection
@section('ksBackLabel', 'ვარჯიში')
@section('content')
@include('partials.achievement-toast')
<style>
    body { background: transparent !important; }
    .wrap { max-width: 720px; margin: 0 auto; padding: 4px 0 40px; font-family: 'Noto Sans Georgian', system-ui, sans-serif; color: #2B2622; }

    /* ── Header ── */
    .topbar { display:flex; align-items:center; justify-content:space-between; padding:0 16px; }
    .back { font-size:0.86rem; font-weight:800; color:#2B2622; text-decoration:none; padding:8px 14px; background:white; border-radius:14px; border:1px solid #ECE9E4; }
    .topbar { justify-content: center; }
    .title { margin: 6px 0 0; font-size: 24px; line-height: 1.2; font-weight: 900; color: #2B2622; text-align: center; }
    @media (max-width: 900px) { .title { font-size: 20px; } }
    .topic-tag { font-weight:800; font-size:0.9rem; color:#8A3407; background:#FFE3CC; border-radius:99px; padding:6px 16px; margin:10px auto 0; display:table; }
    .topic-tag:empty { display: none; }

    /* ── Question card ── */
    .q-card { background:white; border-radius:28px; margin:16px; padding:28px 22px 24px; box-shadow:0 2px 0 #ECE9E4; min-height:200px; }
    .q-label { font-weight:800; font-size:0.78rem; color:#6B625A; letter-spacing:0.06em; text-transform:uppercase; margin-bottom:14px; }
    .q-text { font-size:clamp(1.05rem,3.4vw,1.25rem); font-weight:700; color:#2B2622; line-height:1.6; margin-bottom:6px; white-space: pre-line; }
    .q-hint { font-weight:600; font-size:0.86rem; color:#6B625A; margin-bottom:18px; border-left:3px solid #FFE3CC; padding-left:10px; }

    /* ── MC options ── */
    .opts { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top: 16px; }
    .opt-btn {
        padding:14px 10px; min-height:62px; border-radius:18px; border:2.5px solid #ECE9E4;
        font-family:inherit; font-weight:900; font-size:clamp(1.1rem,4.2vw,1.35rem); color:#2B2622;
        background:#F7F6F3; cursor:pointer; transition:all 0.15s; text-align:center;
    }
    .opt-btn:hover:not(:disabled) { border-color:#FFC49A; transform: translateY(-2px); }
    .opt-btn.correct  { border-color:#3FAE6E; background:#E8F7EE; color:#14532D; }
    .opt-btn.wrong    { border-color:#E5484D; background:#FDECEA; color:#B42318; }
    .opt-btn.reveal   { border-color:#7FCB9C; background:#E8F7EE; color:#14532D; opacity:0.7; }

    /* ── Pyramid ── */
    .pyramid { display:flex; flex-direction:column; align-items:center; gap:6px; }
    .pyr-row { display:flex; gap:6px; }
    .pyr-cell {
        width:58px; height:58px; border-radius:16px; display:flex; align-items:center; justify-content:center;
        font-family:inherit; font-weight:900; font-size:1.15rem;
    }
    .pyr-cell.given { background:#E2590F; color:white; }
    .pyr-cell.hidden input {
        width:100%; height:100%; border:2.5px solid #FFC49A; border-radius:16px; background:#FFF3EA;
        color:#A33E08; font-family:inherit; font-weight:900; font-size:1.15rem;
        text-align:center; outline:none; padding:0;
    }
    .pyr-cell.hidden input:focus { border-color:#E2590F; }
    .pyr-cell.hidden.correct-cell input { border-color:#3FAE6E !important; background:#E8F7EE !important; color:#14532D !important; }
    .pyr-cell.hidden.wrong-cell input   { border-color:#E5484D !important; background:#FDECEA !important; color:#B42318 !important; }

    /* ── Check button ── */
    .check-btn {
        display:block; width:calc(100% - 32px); margin:0 16px;
        height:58px; border:none; border-radius:29px;
        font-family:inherit; font-weight:800; font-size:1.1rem; color:white;
        background:#C24A0A; cursor:pointer; transition:background 0.15s;
    }
    .check-btn:hover { background:#A33E08; }
    .check-btn:disabled { opacity:0.45; cursor:not-allowed; }

    /* ── Feedback bar ── */
    .feedback { margin:12px 16px 0; padding:14px 18px; border-radius:18px; font-weight:800; font-size:1.05rem; display:none; }
    .feedback.correct { background:#E8F7EE; color:#14532D; }
    .feedback.wrong   { background:#FFF5EE; color:#8A3407; border:2px dashed #FFC49A; }
    #qCard { position: relative; box-shadow: 0 8px 0 #F3E3D3, 0 18px 30px rgba(226, 89, 15, .06); margin-top: 18px; }
    #qCard::before { content: ''; position: absolute; top: -11px; left: var(--tail, 40px); width: 24px; height: 24px; margin-left: -12px; background: #fff; transform: rotate(45deg); border-radius: 4px; transition: left .5s cubic-bezier(.4, 0, .2, 1); }
    #pPath { --fp-h: clamp(100px, 19vh, 190px); }
    /* ── გვერდი არ ისქროლება: .wrap = ეკრანის სიმაღლე, ბარათი ავსებს, დიდი კითხვა პატარავდება (--qs / --qt) ── */
    body.ks-child .ks-child-shell { padding-bottom: 0 !important; }
    .wrap.fit { display: flex; flex-direction: column; padding-bottom: 6px; }
    .wrap.fit > * { flex: 0 0 auto; }
    .wrap.fit #qCard { flex: 1 1 auto; min-height: 0; flex-direction: column; margin-bottom: 10px; padding: calc(22px * var(--qs, 1)) 18px calc(18px * var(--qs, 1)); }
    .wrap.fit #qCard > * { flex-shrink: 0; }
    .wrap.fit .spinner.show { flex: 1 1 auto; }
    #qCard .q-text { font-size: calc(clamp(1.05rem, 3.4vw, 1.25rem) * var(--qt, 1)); line-height: 1.5; }
    #qCard .opts { margin-top: calc(14px * var(--qs, 1)); gap: calc(12px * var(--qs, 1)); }
    #qCard .opt-btn { min-height: calc(62px * var(--qs, 1)); padding: calc(12px * var(--qs, 1)) 10px; font-size: calc(clamp(1.1rem, 4.2vw, 1.35rem) * var(--qs, 1)); }
    .wrap.fit .feedback { margin-top: 0; padding: 10px 16px; }
    .wrap.fit .check-btn, .wrap.fit .next-btn { margin-top: 8px; height: 52px; }
    /* 💡 მინიშნება — დაჭერამდე დამალულია */
    .hint-btn { align-self: flex-start; margin-top: calc(12px * var(--qs, 1)); border: 2px dashed #FFC49A; background: #FFF8F1; color: #8A3407; border-radius: 99px; padding: 6px 14px; font-family: inherit; font-size: .9rem; font-weight: 800; cursor: pointer; }
    .hint-btn:hover { background: #FFF3EA; border-color: #E2590F; }
    #qCard .q-hint { margin: calc(10px * var(--qs, 1)) 0 0; background: #FFF8F1; border-left: 4px solid #FFC23D; border-radius: 0 12px 12px 0; padding: 8px 12px; color: #6B4A00; animation: hintIn .3s ease; }
    @keyframes hintIn { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }
    /* განლაგება (ks-cmain) პირდაპირ შვილებს მთელ სიგანეზე ჭიმავს — ვარჯიში დესკტოპზე შუაში, ვიწროდ */
    @media (min-width: 901px) { body:not(.ks-game) .ks-cmain > #pWrap.wrap { max-width: 760px !important; margin-left: auto !important; margin-right: auto !important; } }
    /* დესკტოპი: ფართო, დიდი ტექსტი, პასუხები ერთ რიგში */
    @media (min-width: 900px) {
        /* ბარათი აღარ იჭიმება მთელ სიმაღლეზე — შიგთავსის ზომისაა, ზედ ბილიკის ქვეშ; პასუხები 2×2 */
        .wrap { max-width: 760px; }
        .wrap.fit #qCard { flex: 0 1 auto; min-height: 0; }
        .wrap.fit .spinner.show { flex: 0 0 auto; padding: 40px 0; }
        #pPath { --fp-h: clamp(140px, 23vh, 210px); }
        .wrap.fit #qCard { padding: calc(30px * var(--qs, 1)) 34px calc(26px * var(--qs, 1)); }
        #qCard .q-text { font-size: calc(1.4rem * var(--qt, 1)); }
        #qCard .opts { grid-template-columns: 1fr 1fr; gap: calc(14px * var(--qs, 1)); }
        #qCard .opt-btn { min-height: calc(72px * var(--qs, 1)); font-size: calc(1.5rem * var(--qs, 1)); border-radius: 22px; }
        .check-btn, .next-btn { max-width: 420px; margin-left: auto !important; margin-right: auto !important; }
    }
    /* რეაქცია პასუხზე: მელია, შექება, მონეტა, ზედიზედ */
    .fb-in { display:flex; align-items:center; gap:14px; }
    .fb-fox { flex:0 0 auto; width:62px; height:62px; }
    .feedback.correct .fb-fox { animation: fbJump .6s ease; }
    .feedback.wrong .fb-fox { animation: fbTilt .6s ease; }
    .fb-t { display:flex; flex-direction:column; gap:3px; min-width:0; }
    .fb-t b { font-size:1.35rem; font-weight:900; }
    .fb-t span { font-size:.95rem; font-weight:700; opacity:.9; }
    .fb-chips { display:flex; gap:6px; flex-wrap:wrap; margin-top:4px; }
    .fb-chips i { font-style:normal; background:#fff; border-radius:99px; padding:4px 12px; font-size:.95rem; font-weight:900; display:inline-flex; align-items:center; gap:5px; line-height:1.2; }
    .fb-chips i.coin { color:#8A5A00; box-shadow:0 2px 0 rgba(0,0,0,.06); }
    .fb-coin { width:20px; height:20px; flex:0 0 auto; }
    .feedback.correct .fb-t { flex-direction:row; flex-wrap:wrap; align-items:center; column-gap:12px; }
    .feedback.correct .fb-chips { margin-top:0; }
    @keyframes fbJump { 0%,100% { transform:translateY(0); } 40% { transform:translateY(-18px) rotate(-8deg); } }
    @keyframes fbTilt { 0%,100% { transform:rotate(0); } 30% { transform:rotate(-10deg); } 60% { transform:rotate(8deg); } }
    .confetti { position:fixed; z-index:2000; top:-14px; width:9px; height:15px; border-radius:2px; pointer-events:none; animation: cfFall 1.6s cubic-bezier(.3,.6,.6,1) forwards; }
    @keyframes cfFall { to { transform: translate(var(--dx), 105vh) rotate(var(--r)); opacity:.9; } }
    .opt-btn { box-shadow: 0 4px 0 #E6E1DA; }
    .opt-btn:active:not(:disabled) { transform: translateY(3px); box-shadow: 0 1px 0 #E6E1DA; }
    @media (prefers-reduced-motion: reduce) { .confetti { display:none; } .fb-fox { animation:none !important; } }

    /* ── Next button ── */
    .next-btn {
        display:none; width:calc(100% - 32px); margin:10px 16px 0;
        height:58px; border:none; border-radius:29px;
        font-family:inherit; font-weight:800; font-size:1.1rem; color:white;
        background:#C24A0A; cursor:pointer; transition:background 0.15s;
    }
    .next-btn:hover { background:#A53E08; }

    /* ── Code question ── */
    .code-eq-box { background:#FFF6DC;border-radius:16px;padding:12px 16px;margin-bottom:14px;border:2px dashed #F2CF6B; }
    .code-eq { font-weight:700; font-size:1.05rem; color:#2B2622; margin:3px 0; }
    .code-target-row { display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-bottom:10px; }
    .code-sym-box { width:52px;height:52px;border-radius:14px;background:#E2590F;color:white;display:flex;align-items:center;justify-content:center;font-size:1.5rem;flex-shrink:0; }
    .code-inp-row { display:flex;gap:8px;justify-content:center;flex-wrap:wrap; }
    .code-inp { width:52px;height:52px;border-radius:14px;border:2.5px solid #FFC49A;background:#FFF3EA;color:#A33E08;font-family:inherit;font-weight:900;font-size:1.15rem;text-align:center;outline:none;padding:0;transition:border-color .15s; }
    .code-inp:focus { border-color:#E2590F; }
    .code-inp.correct-inp { border-color:#3FAE6E !important;background:#E8F7EE !important;color:#14532D !important; }
    .code-inp.wrong-inp   { border-color:#E5484D !important;background:#FDECEA !important;color:#B42318 !important; }

    /* ── Crossword ── */
    .cw-grid { display:grid;gap:4px;align-items:center;justify-items:center;margin:0 auto; }
    .cw-inp { width:100%;height:100%;border:2.5px solid #FFC49A;border-radius:14px;background:#FFF3EA;color:#A33E08;font-family:inherit;font-weight:900;font-size:1.05rem;text-align:center;outline:none;padding:0;transition:border-color .15s; }
    .cw-inp:focus { border-color:#E2590F; }
    .cw-inp.correct-inp { border-color:#3FAE6E !important;background:#E8F7EE !important;color:#14532D !important; }
    .cw-inp.wrong-inp   { border-color:#E5484D !important;background:#FDECEA !important;color:#B42318 !important; }
    .cw-given { width:52px;height:52px;border-radius:14px;background:#DFF5E3;border:2.5px solid #9FD9B5;color:#14532D;font-family:inherit;font-weight:900;font-size:1.05rem;display:flex;align-items:center;justify-content:center; }
    .cw-op  { font-family:inherit;font-weight:900;font-size:1.05rem;color:#6B625A;text-align:center; }
    .cw-eq  { font-family:inherit;font-weight:900;font-size:0.9rem;color:#B5AAA0;text-align:center; }
    .cw-res { width:100%;height:100%;border-radius:12px;background:#F1EFEB;display:flex;align-items:center;justify-content:center;font-family:inherit;font-size:1rem;color:#2B2622;font-weight:900; }

    /* ── Spinner ── */
    .spinner { display:none; text-align:center; padding:40px; font-weight:700; color:#6B625A; font-size:1rem; }
    .spinner.show { display:block; }
    @media (max-width: 900px) { .title { font-size: 40px; } .q-card { margin: 14px 0; } .feedback, .check-btn, .next-btn { margin-left: 0; margin-right: 0; width: 100%; } .topbar { padding: 0; } .topic-tag { margin-left: 0; } }
</style>

<div class="wrap" id="pWrap">
    {{-- უკან დაბრუნება ზედა ზოლშია (child-shell, ksBackUrl); სათაური „ვარჯიში“ აღარ ჩანს — მხოლოდ თემა --}}
    @if($type !== 'auto')
    <div class="topbar">
        <h1 class="title">
            @if($type === 'pyramid') პირამიდა
            @else {{ $topic->name }}
            @endif
        </h1>
    </div>
    @endif


    @include('child.partials.fox-path')
    @include('partials.ks-explain')
    {{-- მელიას ბილიკი: 5 ქვა; ყოველ პასუხზე მელია ხტება, 5 კითხვის შემდეგ ფონი იცვლება (7 სცენა) --}}
    <div class="fp" id="pPath" style="margin:12px 0 4px;"></div>

    <div class="spinner show" id="spinner">⏳ იტვირთება...</div>

    <div class="q-card" id="qCard" style="display:none;">
        <div class="q-label" id="qLabel">კითხვა</div>

        {{-- MC question --}}
        <div id="mcArea" style="display:none;">
            <div class="q-text" id="qText"></div>
            <div class="opts" id="optsGrid"></div>
        </div>

        {{-- Pyramid question --}}
        <div id="pyrArea" style="display:none;">
            <div class="q-text" style="margin-bottom:18px;">შეავსე ცარიელი უჯრები</div>
            <div class="pyramid" id="pyramid"></div>
        </div>

        {{-- Code question --}}
        <div id="codeArea" style="display:none;">
            <div class="q-text" style="margin-bottom:14px;">🕵️ გაშიფრე კოდი</div>
            <div class="code-eq-box" id="codeEqs"></div>
            <div style="font-size:0.78rem;font-weight:800;color:#6B625A;text-align:center;margin-bottom:6px;">სამიზნე კოდი</div>
            <div class="code-target-row" id="codeSyms"></div>
            <div class="code-inp-row" id="codeInps"></div>
        </div>

        {{-- Crossword question --}}
        <div id="cwArea" style="display:none;">
            <div class="q-text" style="margin-bottom:16px;">🧮 შეავსე კროსვორდი</div>
            <div id="cwGrid" style="display:grid;gap:4px;align-items:center;justify-items:center;margin:0 auto;max-width:max-content;">
            </div>
        </div>

        {{-- 💡 მინიშნება ბოლოში ჩაისმება (JS) --}}
        {{-- Free-number-input question --}}
        <div id="inputArea" style="display:none;">
            <div class="q-text" id="inputQText"></div>
            <div style="display:flex;justify-content:center;margin-top:16px;">
                <input type="number" id="inputAnswerField" class="code-inp" style="width:110px;height:56px;font-size:1.3rem;">
            </div>
        </div>
    </div>

    <div class="feedback" id="feedback"></div>
    <button class="check-btn" id="checkBtn" style="display:none;" onclick="checkAnswer()">შემოწმება ✨</button>
    <button class="next-btn" id="nextBtn" onclick="loadQuestion()">შემდეგი კითხვა →</button>
</div>

<script>
const SLUG  = @json($slug);
const CSRF  = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
let currentQ = null;

// ── Load question ────────────────────────────────────────────────────────
// ── ეკრანზე ჩატევა (გვერდი არ ისქროლება) ──
document.getElementById('pWrap').classList.add('fit');
const pFit = KsFit(document.getElementById('pWrap'), () => { const c = document.getElementById('qCard'); return c.style.display === 'none' ? null : c; });
// ── მელიას ბილიკი ──
let pScene = KsDayScene(), pSeg = [], pIdx = 0;
const pPath = KsFoxPath(document.getElementById('pPath'), {
    scene: pScene, showScene: true,
    onMove: (x) => {
        const c = document.getElementById('qCard'), pr = document.getElementById('pPath').getBoundingClientRect(), cr = c.getBoundingClientRect();
        if (cr.width) c.style.setProperty('--tail', Math.max(30, Math.min(cr.width - 30, pr.left + x - cr.left)) + 'px');
    },
});
function pDraw() {
    const st = [0, 1, 2, 3, 4].map(i => pSeg[i] === undefined ? false : pSeg[i]);
    pPath.update(st, Math.min(pIdx, 4), 'ვარჯიში · ' + Math.min(pIdx + 1, 5) + ' / 5');
}
async function loadQuestion() {
    // 5 კითხვა გავლილია → ახალი ადგილი
    if (pIdx >= 5) {
        pScene++; pSeg = []; pIdx = 0;
        pPath.setScene(pScene); pDraw();
        pPath.cheer('ახალი ადგილი — ' + pPath.sceneName(pScene) + '! ✨');
    }
    showSpinner();
    document.getElementById('feedback').style.display  = 'none';
    document.getElementById('nextBtn').style.display   = 'none';
    document.getElementById('checkBtn').style.display  = 'none';
    document.getElementById('checkBtn').disabled       = false;

    try {
        const r = await fetch(`/practice/${SLUG}/question`);
        const q = await r.json();
        if (q.error) { showSpinner(q.error); return; }
        currentQ = q;
        renderQuestion(q);
    } catch(e) {
        showSpinner('შეცდომა — სცადე თავიდან');
    }
}

// ── Render ───────────────────────────────────────────────────────────────
function renderQuestion(q) {
    document.getElementById('spinner').classList.remove('show');
    document.getElementById('qCard').style.display = 'flex';
    pDraw();

    // თემა — ბილიკის სურათზე, ზედა მარჯვენა კუთხეში (სცენის სახელის ნაცვლად)
    pPath.setTag(q.topic_name ? '📘 ' + q.topic_name : @json($type === 'pyramid' ? '🔺 პირამიდა' : ($topic?->name ? '📘 ' . $topic->name : '')));

    document.getElementById('mcArea').style.display   = 'none';
    document.getElementById('pyrArea').style.display  = 'none';
    document.getElementById('codeArea').style.display = 'none';
    document.getElementById('cwArea').style.display   = 'none';
    document.getElementById('inputArea').style.display = 'none';

    // 💡 მინიშნება — ღილაკით, დაჭერამდე დამალული (ჯერ თვითონ სცადოს)
    const card = document.getElementById('qCard');
    card.querySelectorAll('.hint-btn, #qHint').forEach(el => el.remove());
    if (q.hint) {
        const hb = document.createElement('button');
        hb.type = 'button'; hb.className = 'hint-btn'; hb.textContent = '💡 მინიშნება';
        hb.addEventListener('click', () => {
            const h = document.createElement('div');
            h.className = 'q-hint'; h.id = 'qHint'; h.textContent = q.hint;
            hb.replaceWith(h);
            pFit();
        });
        setTimeout(() => { card.appendChild(hb); pFit(); }, 0);
    }
    setTimeout(pFit, 0);

    if (q.type === 'mc') {
        document.getElementById('mcArea').style.display  = 'block';
        document.getElementById('qLabel').textContent = 'კითხვა';
        document.getElementById('qText').textContent  = q.question;

        const grid = document.getElementById('optsGrid');
        grid.innerHTML = '';
        q.options.forEach(opt => {
            const btn = document.createElement('button');
            btn.className     = 'opt-btn';
            btn.textContent   = opt;
            btn.onclick       = () => pickMC(opt, btn);
            grid.appendChild(btn);
        });
    } else if (q.type === 'pyramid') {
        document.getElementById('pyrArea').style.display = 'block';
        document.getElementById('qLabel').textContent    = 'პირამიდა';
        renderPyramid(q.rows);
        document.getElementById('checkBtn').style.display = 'block';
    } else if (q.type === 'code') {
        document.getElementById('codeArea').style.display = 'block';
        document.getElementById('qLabel').textContent     = '🕵️ კოდი';
        renderCode(q);
        document.getElementById('checkBtn').style.display = 'block';
    } else if (q.type === 'crossword') {
        document.getElementById('cwArea').style.display   = 'block';
        document.getElementById('qLabel').textContent     = '🧮 კროსვორდი';
        renderCrossword(q);
        document.getElementById('checkBtn').style.display = 'block';
    } else if (q.type === 'input') {
        document.getElementById('inputArea').style.display = 'block';
        document.getElementById('qLabel').textContent      = 'კითხვა';
        document.getElementById('inputQText').textContent  = q.question;
        const field = document.getElementById('inputAnswerField');
        field.value = '';
        field.classList.remove('correct-inp', 'wrong-inp');
        document.getElementById('checkBtn').style.display = 'block';
    }
}

// ── MC answer ────────────────────────────────────────────────────────────
async function pickMC(answer, btn) {
    const btns = document.querySelectorAll('.opt-btn');
    btns.forEach(b => b.disabled = true);

    const r    = await postAnswer({ answer });
    const data = await r.json();

    const correct = data.correct_answer;
    btns.forEach(b => {
        if (b.textContent === correct) b.classList.add(b.textContent === answer ? 'correct' : 'reveal');
    });
    if (!data.correct) btn.classList.add('wrong');

    showFeedback(data);
}

// ── Pyramid render ───────────────────────────────────────────────────────
function renderPyramid(rows) {
    const container = document.getElementById('pyramid');
    container.innerHTML = '';
    rows.forEach((row, r) => {
        const rowEl = document.createElement('div');
        rowEl.className = 'pyr-row';
        row.forEach((val, c) => {
            const cell = document.createElement('div');
            cell.className = 'pyr-cell ' + (val === null ? 'hidden' : 'given');
            cell.dataset.r = r;
            cell.dataset.c = c;
            if (val === null) {
                const inp = document.createElement('input');
                inp.type = 'number';
                inp.min  = 1;
                cell.appendChild(inp);
            } else {
                cell.textContent = val;
            }
            rowEl.appendChild(cell);
        });
        container.appendChild(rowEl);
    });
}

// ── Code render ──────────────────────────────────────────────────────────
function renderCode(q) {
    const eqBox = document.getElementById('codeEqs');
    eqBox.innerHTML = '';
    (q.equations || []).forEach(eq => {
        const d = document.createElement('div');
        d.className   = 'code-eq';
        d.textContent = eq;
        eqBox.appendChild(d);
    });

    const symRow = document.getElementById('codeSyms');
    symRow.innerHTML = '';
    (q.target || []).forEach(sym => {
        const d = document.createElement('div');
        d.className   = 'code-sym-box';
        d.textContent = sym;
        symRow.appendChild(d);
    });

    const inpRow = document.getElementById('codeInps');
    inpRow.innerHTML = '';
    (q.target || []).forEach((_, pos) => {
        const inp = document.createElement('input');
        inp.type         = 'number';
        inp.className    = 'code-inp';
        inp.placeholder  = '?';
        inp.dataset.pos  = pos;
        inpRow.appendChild(inp);
    });
}

// ── Crossword render ──────────────────────────────────────────────────────
function renderCrossword(q) {
    const R = q.rows || 2, C = q.cols || 2;
    const rowOps = q.row_ops || Array(R).fill('+');
    const colOps = q.col_ops || Array(C).fill('+');
    const rowResults = q.row_results || [];
    const colResults = q.col_results || [];

    const SZ=52, OP=24, EQ=20, RES=46;
    const colParts=[]; for(let c=0;c<C;c++){colParts.push(SZ+'px');if(c<C-1)colParts.push(OP+'px');} colParts.push(EQ+'px',RES+'px');
    const rowParts=[]; for(let r=0;r<R;r++){rowParts.push(SZ+'px');if(r<R-1)rowParts.push(OP+'px');} rowParts.push(EQ+'px',RES+'px');

    const grid = document.getElementById('cwGrid');
    grid.style.gridTemplateColumns = colParts.join(' ');
    grid.style.gridTemplateRows = rowParts.join(' ');
    grid.innerHTML = '';

    const revealedSet = new Set((q.revealed || []).map(Number));
    const revealedVals = q.revealed_values || {};

    for (let dr=0; dr<=2*R; dr++) {
        for (let dc=0; dc<=2*C; dc++) {
            let el = document.createElement('div');
            if (dr <= 2*R-2) {
                if (dr%2===0) {
                    const r=dr/2;
                    if (dc<=2*C-2) {
                        if (dc%2===0) {
                            const pos = r*C + dc/2;
                            if (revealedSet.has(pos)) {
                                el.className = 'cw-given';
                                el.textContent = revealedVals[pos] ?? '';
                            } else {
                                el = document.createElement('input');
                                el.type='number'; el.className='cw-inp'; el.placeholder='?';
                                el.dataset.pos = pos;
                            }
                        } else { el.className='cw-op'; el.textContent=rowOps[r]||'+'; }
                    } else if(dc===2*C-1) { el.className='cw-eq'; el.textContent='='; }
                    else { el.className='cw-res'; el.textContent=rowResults[r]??'?'; }
                } else {
                    if(dc<=2*C-2&&dc%2===0){el.className='cw-op';el.textContent=colOps[dc/2]||'+';}
                }
            } else if(dr===2*R-1) {
                if(dc<=2*C-2&&dc%2===0){el.className='cw-eq';el.textContent='=';}
            } else {
                if(dc<=2*C-2&&dc%2===0){el.className='cw-res';el.textContent=colResults[dc/2]??'?';}
            }
            grid.appendChild(el);
        }
    }
}

// ── Unified check dispatch ────────────────────────────────────────────────
function checkAnswer() {
    if (currentQ && currentQ.type === 'code') {
        checkCode();
    } else if (currentQ && currentQ.type === 'crossword') {
        checkCrossword();
    } else if (currentQ && currentQ.type === 'input') {
        checkInput();
    } else {
        checkPyramid();
    }
}

// ── Free-number-input check ─────────────────────────────────────────────
async function checkInput() {
    const field = document.getElementById('inputAnswerField');
    document.getElementById('checkBtn').disabled = true;
    const r    = await postAnswer({ answer: field.value });
    const data = await r.json();

    field.classList.add(data.correct ? 'correct-inp' : 'wrong-inp');
    if (!data.correct && data.correct_answer !== undefined) field.value = data.correct_answer;

    showFeedback(data);
    document.getElementById('checkBtn').style.display = 'none';
}

// ── Pyramid check ────────────────────────────────────────────────────────
async function checkPyramid() {
    const hidden = document.querySelectorAll('.pyr-cell.hidden');
    const answers = {};
    hidden.forEach(cell => {
        answers[`${cell.dataset.r},${cell.dataset.c}`] = cell.querySelector('input').value;
    });

    document.getElementById('checkBtn').disabled = true;
    const r    = await postAnswer({ answers });
    const data = await r.json();

    if (data.results) {
        Object.entries(data.results).forEach(([pos, res]) => {
            const [rr, cc] = pos.split(',');
            const cell = document.querySelector(`.pyr-cell[data-r="${rr}"][data-c="${cc}"]`);
            if (cell) {
                cell.classList.add(res.correct ? 'correct-cell' : 'wrong-cell');
                if (!res.correct) cell.querySelector('input').value = res.value;
            }
        });
    }

    showFeedback(data);
    document.getElementById('checkBtn').style.display = 'none';
}

// ── Code check ───────────────────────────────────────────────────────────
async function checkCode() {
    const inps = document.querySelectorAll('.code-inp');
    const code_answers = {};
    inps.forEach(inp => { code_answers[inp.dataset.pos] = inp.value; });

    document.getElementById('checkBtn').disabled = true;
    const r    = await postAnswer({ code_answers });
    const data = await r.json();

    if (data.results) {
        Object.entries(data.results).forEach(([pos, res]) => {
            const inp = document.querySelector(`.code-inp[data-pos="${pos}"]`);
            if (inp) {
                inp.classList.add(res.correct ? 'correct-inp' : 'wrong-inp');
                if (!res.correct) inp.value = res.value;
            }
        });
    }

    showFeedback(data);
    document.getElementById('checkBtn').style.display = 'none';
}

// ── Crossword check ───────────────────────────────────────────────────────
async function checkCrossword() {
    const crossword_answers = {};
    // Include pre-revealed values
    if (currentQ && currentQ.revealed_values) {
        Object.entries(currentQ.revealed_values).forEach(([pos, val]) => {
            crossword_answers[pos] = val;
        });
    }
    document.querySelectorAll('#cwGrid .cw-inp').forEach(inp => {
        crossword_answers[inp.dataset.pos] = inp.value;
    });

    document.getElementById('checkBtn').disabled = true;
    const r    = await postAnswer({ crossword_answers });
    const data = await r.json();

    if (data.results) {
        Object.entries(data.results).forEach(([pos, res]) => {
            const inp = document.querySelector(`#cwGrid .cw-inp[data-pos="${pos}"]`);
            if (inp) {
                inp.classList.add(res.correct ? 'correct-inp' : 'wrong-inp');
                if (!res.correct) inp.value = res.value;
            }
        });
    }

    showFeedback(data);
    document.getElementById('checkBtn').style.display = 'none';
}

// ── Post answer ──────────────────────────────────────────────────────────
function postAnswer(body) {
    return fetch(`/practice/${SLUG}/answer`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({ key: currentQ.key, ...body }),
    });
}

// ── Show feedback ─────────────────────────────────────────────────────────
let ksStreak = 0;
const KS_FOX = '<svg class="fb-fox" viewBox="0 0 120 120" aria-hidden="true"><path d="M22 18 L48 40 L26 56 Z" fill="#F26B1D"/><path d="M98 18 L72 40 L94 56 Z" fill="#F26B1D"/><path d="M28 26 L42 40 L30 48 Z" fill="#FFD9BF"/><path d="M92 26 L78 40 L90 48 Z" fill="#FFD9BF"/><ellipse cx="60" cy="66" rx="40" ry="36" fill="#F26B1D"/><path d="M20 70 Q40 66 60 86 Q80 66 100 70 Q96 100 60 104 Q24 100 20 70 Z" fill="#FFFFFF"/><circle cx="45" cy="62" r="6" fill="#1D1A17"/><circle cx="75" cy="62" r="6" fill="#1D1A17"/><circle cx="47" cy="60" r="2" fill="#FFFFFF"/><circle cx="77" cy="60" r="2" fill="#FFFFFF"/><ellipse cx="60" cy="82" rx="6" ry="4.5" fill="#1D1A17"/><path d="M52 92 Q60 98 68 92" stroke="#1D1A17" stroke-width="3" fill="none" stroke-linecap="round"/></svg>';
// 🪙 emoji ზოგ კომპიუტერზე (Windows) ცარიელ კვადრატად ჩანს — მონეტა SVG-ით
const KS_COIN = '<svg class="fb-coin" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10.5" fill="#F5A50F"/><circle cx="12" cy="12" r="7.6" fill="#FFC23D" stroke="#E08E00" stroke-width="1.4"/><path d="M12 7.6v8.8M9.6 9.8h4.2M9.6 14.2h4.2" stroke="#B86E00" stroke-width="1.8" stroke-linecap="round"/></svg>';
const KS_PRAISE = ['ბრწყინვალე! 🎉', 'ზუსტად! ⭐', 'ყოჩაღ! 👏', 'შესანიშნავია! 🚀', 'მაგარია! 💪', 'სწორია! 🎯', 'ჭკვიანი ხარ! 🧠', 'ასე გააგრძელე! 🔥', 'ვაუ, როგორ სწრაფად! ⚡', 'ჩემპიონი! 🏆', 'შენ ეს შეგიძლია! 🌟', 'ერთად წინ! 🦊'];
const KS_SOFT = ['თითქმის! 😊', 'ახლოს იყავი! 🙂', 'არაუშავს, ვცადოთ შემდეგი! 💛', 'შეცდომით ვსწავლობთ! 📚'];
function ksEsc(s) { return String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }
function ksConfetti() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const cols = ['#FF7A45', '#4D9FFF', '#FFC23D', '#34B97F', '#8B6CF6', '#FF6FAA'];
    for (let i = 0; i < 28; i++) {
        const c = document.createElement('i');
        c.className = 'confetti';
        c.style.left = (Math.random() * 100) + 'vw';
        c.style.background = cols[i % cols.length];
        c.style.setProperty('--dx', (Math.random() * 120 - 60) + 'px');
        c.style.setProperty('--r', (Math.random() * 720 - 360) + 'deg');
        c.style.animationDelay = (Math.random() * .25) + 's';
        document.body.appendChild(c);
        setTimeout(() => c.remove(), 2000);
    }
}
function showFeedback(data) {
    const fb = document.getElementById('feedback');
    fb.style.display = 'block';

    if (data.correct) {
        ksStreak++;
        fb.className = 'feedback correct';
        const chips = (data.coins > 0 ? '<i class="coin">' + KS_COIN + '+' + ksEsc(data.coins) + '</i>' : '') + (ksStreak >= 2 ? '<i>🔥 ' + ksStreak + ' ზედიზედ!</i>' : '');
        // მელია ბილიკზე ამბობს შექებას და შემდეგ ქვაზე ხტება
        pSeg[pIdx] = true; pIdx++; pDraw();
        pPath.cheer(pIdx >= 5 ? '5 კითხვა გავიარეთ! 🎉' : KS_PRAISE[Math.floor(Math.random() * KS_PRAISE.length)]);
        fb.innerHTML = '<div class="fb-in"><div class="fb-t"><b>✓ სწორია!</b>' + (chips ? '<div class="fb-chips">' + chips + '</div>' : '') + '</div></div>';
        ksConfetti();
    } else {
        ksStreak = 0;
        fb.className = 'feedback wrong';
        const right = data.correct_answer !== undefined && data.correct_answer !== null ? 'სწორი პასუხია: <b style="font-size:1rem">' + ksEsc(data.correct_answer) + '</b>. ' : '';
        pSeg[pIdx] = 'miss'; pIdx++; pDraw();
        pPath.cheer(pIdx >= 5 ? '5 კითხვა გავიარეთ! 🎉' : KS_SOFT[Math.floor(Math.random() * KS_SOFT.length)]);
        fb.innerHTML = '<div class="fb-in"><div class="fb-t"><b>' + (right || 'თითქმის! 😊') + '</b><span>შემდეგზე აუცილებლად გამოგივა!</span></div></div>';
    }

    // 🦊 მელას ახსნა: ღილაკი ყოველთვის, შეცდომისას — ავტომატურად იხსნება
    if (currentQ && currentQ.explain && window.KSExplain) {
        const q = currentQ, xb = document.createElement('button');
        xb.type = 'button'; xb.className = 'kx-open'; xb.textContent = '🦊 მელა აგიხსნის';
        const openX = () => KSExplain.open(Object.assign({ question: q.question }, q.explain));
        xb.addEventListener('click', openX);
        (fb.querySelector('.fb-t') || fb).appendChild(xb);
        if (!data.correct) setTimeout(() => { if (currentQ === q) openX(); }, 1200);
    }

    document.getElementById('nextBtn').style.display = 'block';
    pFit();

    showAchievementToasts(data.new_achievements);
}

// ── Spinner ───────────────────────────────────────────────────────────────
function showSpinner(msg) {
    document.getElementById('qCard').style.display   = 'none';
    const s = document.getElementById('spinner');
    s.textContent = msg ?? '⏳ იტვირთება...';
    s.classList.add('show');
}

// ── Init ──────────────────────────────────────────────────────────────────
loadQuestion();
</script>
@endsection
