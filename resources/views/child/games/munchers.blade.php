@extends('layouts.app')
{{-- რიცხვის მჭამელები: მონსტრი ითხოვს რიცხვებს („მომეცი 3 კენტი რიცხვი“) — 9 ფუნთუშიდან აჭამე სწორები, სანამ დრო გავა.
     ყოველი გამოკვებილი მონსტრის შემდეგ მოდის ახალი; ყოველ 4 მონსტრზე პირობები რთულდება. 3 სიცოცხლე. --}}
@section('content')
@include('partials.achievement-toast')
<style>
    .nm, .nm-ov { --o: #E2590F; --o2: #C24A0A; --t1: #FFF3EA; --t2: #FFE3CC; --ink: #2B2622; --mut: #6B625A; --line: #ECE9E4; --ok: #1E8A4C; --bad: #C2372B; color: var(--ink); font-family: 'Noto Sans Georgian', system-ui, sans-serif; }
    .nm { max-width: 560px; margin: 0 auto; padding: 8px 14px 12px; display: flex; flex-direction: column; gap: 10px; height: calc(100dvh - 70px); box-sizing: border-box; user-select: none; -webkit-user-select: none; touch-action: manipulation; }
    .nm-hud { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-shrink: 0; }
    .nm-pill { display: inline-flex; align-items: center; gap: 6px; background: #fff; border-radius: 99px; padding: 6px 14px; font-weight: 900; font-size: 15px; box-shadow: 0 1px 0 var(--line); }
    .nm-pill small { font-size: 12px; font-weight: 800; color: var(--mut); }
    .nm-pill.combo { color: var(--o2); background: var(--t1); }
    .nm-hearts { font-size: 18px; letter-spacing: 2px; }

    .nm-stage { position: relative; flex-shrink: 0; display: flex; align-items: flex-end; gap: 10px; min-height: 150px; padding: 12px 12px 0; border-radius: 26px; background: linear-gradient(180deg, #FFFFFF 0%, #FFF3EA 100%); box-shadow: 0 2px 0 var(--line), 0 12px 30px rgba(226, 89, 15, .08); overflow: hidden; }
    .nm-mon { position: relative; flex: 0 0 auto; width: clamp(110px, 34%, 170px); aspect-ratio: 1; transition: transform .45s cubic-bezier(.3, 1.4, .5, 1), opacity .35s; transform-origin: 50% 100%; }
    .nm-mon img { width: 100%; height: 100%; object-fit: contain; display: block; pointer-events: none; }
    .nm-mon.out-l { transform: translateX(-130%) rotate(-12deg); opacity: 0; transition: none; }
    .nm-mon.out-r { transform: translateX(260%) rotate(14deg); opacity: 0; transition: transform .55s ease-in, opacity .5s; }
    .nm-mon.chomp { animation: nmChomp .28s ease; }
    .nm-mon.yuck { animation: nmYuck .4s ease; }
    .nm-mon.happy { animation: nmHappy .6s ease 2; }
    .nm-mon.sad { filter: grayscale(.7); transform: translateY(8px) scale(.94); }
    @keyframes nmChomp { 0% { transform: scale(1); } 40% { transform: scale(1.12, .88); } 100% { transform: scale(1); } }
    @keyframes nmYuck { 0%, 100% { transform: rotate(0); } 25% { transform: rotate(-9deg); } 75% { transform: rotate(9deg); } }
    @keyframes nmHappy { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-16px); } }

    .nm-talk { flex: 1 1 auto; min-width: 0; align-self: stretch; display: flex; flex-direction: column; justify-content: center; gap: 8px; padding-bottom: 12px; }
    .nm-bubble { position: relative; background: #fff; border: 2.5px solid var(--o); border-radius: 20px; padding: 10px 14px; font-size: 17px; font-weight: 800; line-height: 1.4; min-height: 52px; }
    .nm-bubble::before { content: ''; position: absolute; left: -12px; bottom: 16px; border: 7px solid transparent; border-right: 12px solid var(--o); border-left: 0; }
    .nm-bubble::after { content: ''; position: absolute; left: -7px; bottom: 18px; border: 5px solid transparent; border-right: 9px solid #fff; border-left: 0; }
    .nm-bubble b { color: var(--o2); font-weight: 900; }
    .nm-bubble.say { border-color: var(--bad); }
    .nm-bubble.say::before { border-right-color: var(--bad); }
    .nm-bubble.good { border-color: var(--ok); }
    .nm-bubble.good::before { border-right-color: var(--ok); }
    .nm-plate { display: flex; gap: 6px; align-items: center; min-height: 18px; }
    .nm-plate i { width: 16px; height: 16px; border-radius: 50%; border: 2.5px solid #FFC49A; background: #fff; transition: background .2s, border-color .2s; }
    .nm-plate i.on { background: var(--o); border-color: var(--o); }
    .nm-time { position: absolute; left: 0; right: 0; bottom: 0; height: 7px; background: rgba(226, 89, 15, .12); }
    .nm-time span { position: absolute; left: 0; top: 0; bottom: 0; width: 100%; background: var(--o); transform-origin: 0 50%; }
    .nm-time.low span { background: var(--bad); }

    .nm-gridwrap { flex: 1 1 auto; min-height: 0; display: flex; align-items: center; justify-content: center; }
    .nm-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; width: 100%; }
    .nm-tile { position: relative; aspect-ratio: 1; border: 0; border-radius: 50%; cursor: pointer; font-family: inherit; font-size: clamp(22px, 7vw, 34px); font-weight: 900; color: #5A2E0C;
        background: radial-gradient(circle at 35% 30%, #FFE7C4 0%, #FFCF94 55%, #F4B36A 100%); box-shadow: inset 0 -5px 0 rgba(160, 82, 20, .25), 0 6px 14px rgba(43, 38, 34, .1); transition: transform .08s, opacity .2s; }
    .nm-tile::before, .nm-tile::after { content: ''; position: absolute; width: 7%; height: 7%; border-radius: 50%; background: #8A4B1C; opacity: .45; }
    .nm-tile::before { left: 22%; top: 30%; } .nm-tile::after { right: 24%; bottom: 26%; }
    .nm-tile:active { transform: scale(.94); }
    .nm-tile:focus-visible { outline: 3px solid rgba(226, 89, 15, .5); outline-offset: 3px; }
    .nm-tile.gone { opacity: 0; pointer-events: none; }
    .nm-tile.bad { animation: nmShake .35s; background: radial-gradient(circle at 35% 30%, #FFD6D2 0%, #F4A49B 100%); color: var(--bad); }
    .nm-tile.show { box-shadow: 0 0 0 4px var(--ok), 0 6px 14px rgba(43, 38, 34, .1); }
    .nm-tile[disabled] { cursor: default; }
    .nm-fly { position: fixed; z-index: 1300; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 900; color: #5A2E0C; pointer-events: none;
        background: radial-gradient(circle at 35% 30%, #FFE7C4 0%, #FFCF94 55%, #F4B36A 100%); transition: transform .38s cubic-bezier(.5, 0, .7, .4), opacity .38s; }
    .nm-pop { position: absolute; z-index: 5; font-weight: 900; font-size: 18px; color: var(--o2); pointer-events: none; animation: nmPop .8s ease-out forwards; }
    @keyframes nmPop { 0% { opacity: 0; transform: translateY(0); } 20% { opacity: 1; } 100% { opacity: 0; transform: translateY(-36px); } }
    @keyframes nmShake { 0%, 100% { transform: translateX(0); } 25% { transform: translateX(-7px); } 75% { transform: translateX(7px); } }
    @media (max-height: 700px) { .nm-stage { min-height: 120px; } .nm-mon { width: clamp(90px, 28%, 130px); } .nm-bubble { font-size: 15px; } .nm { gap: 8px; } }

    .nm-ov { position: fixed; inset: 0; background: rgba(43, 38, 34, .55); display: flex; align-items: center; justify-content: center; padding: 18px; z-index: 1200; }
    .nm-ov[hidden] { display: none; }
    .nm-modal { background: #fff; border-radius: 26px; padding: 22px 20px 20px; width: 100%; max-width: 380px; text-align: center; display: flex; flex-direction: column; gap: 10px; align-items: center; }
    .nm-modal img { width: 96px; height: 96px; object-fit: contain; }
    .nm-modal h2 { margin: 0; font-size: 22px; font-weight: 900; }
    .nm-modal p { margin: 0; color: var(--mut); font-size: 14px; line-height: 1.55; }
    .nm-stats { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; }
    .nm-stats span { background: var(--t1); border-radius: 14px; padding: 8px 12px; font-size: 13px; font-weight: 800; color: var(--mut); }
    .nm-stats b { display: block; font-size: 22px; color: var(--ink); }
    .nm-best { font-size: 13px; font-weight: 800; color: var(--o2); background: var(--t1); border-radius: 99px; padding: 4px 12px; }
    .nm-go { width: 100%; height: 52px; border: 0; border-radius: 16px; background: var(--o); color: #fff; font-family: inherit; font-size: 17px; font-weight: 900; cursor: pointer; }
    .nm-go:active { background: var(--o2); }
    .nm-link { color: var(--o2); font-weight: 800; font-size: 13px; text-decoration: none; }
</style>

<div class="nm" id="nm">
    <div class="nm-hud">
        <span class="nm-pill"><small>ქულა</small> <span id="nmScore">0</span></span>
        <span class="nm-pill combo" id="nmComboBox">კომბო ×<span id="nmCombo">1</span></span>
        <span class="nm-pill nm-hearts" id="nmLives" aria-label="სიცოცხლე">❤️❤️❤️</span>
    </div>
    <div class="nm-stage" id="nmStage">
        <div class="nm-mon out-l" id="nmMon"><img id="nmMonImg" src="{{ asset('images/monsters/m08.png') }}" alt="მონსტრი"></div>
        <div class="nm-talk">
            <div class="nm-bubble" id="nmBubble" aria-live="polite">…</div>
            <div class="nm-plate" id="nmPlate" aria-hidden="true"></div>
        </div>
        <div class="nm-time" id="nmTime"><span id="nmTimeBar"></span></div>
    </div>
    <div class="nm-gridwrap" id="nmGridWrap">
        <div class="nm-grid" id="nmGrid"></div>
    </div>
</div>

<div class="nm-ov" id="nmOv">
    <div class="nm-modal" role="dialog" aria-modal="true" aria-labelledby="nmMTitle">
        <img src="{{ asset('images/monsters/m08.png') }}" alt="" id="nmMImg">
        <h2 id="nmMTitle">{{ $game['name'] }}</h2>
        <p id="nmMText">მონსტრები მშივრები არიან! ყური დაუგდე, რა რიცხვებს ითხოვენ, და აჭამე სწორი ფუნთუშები, სანამ დრო გავა. არასწორი ფუნთუშა დროს წაგართმევს.</p>
        <div class="nm-stats" id="nmMStats" hidden>
            <span>ქულა<b id="nmSScore">0</b></span>
            <span>გამოკვებილი<b id="nmSFed">0</b></span>
        </div>
        <span class="nm-best" id="nmMBest" @if(!$best) hidden @endif>შენი რეკორდი: <b id="nmBestVal">{{ $best }}</b> ქულა</span>
        <button type="button" class="nm-go" id="nmGo">დავიწყოთ!</button>
        <a href="{{ route('games.index') }}" class="nm-link" id="nmMBack" hidden>სხვა თამაშები</a>
    </div>
</div>

<script>
(function () {
    var FINISH_URL = @json(route('games.munchers.finish')), CSRF = @json(csrf_token());
    var MON_BASE = @json(asset('images/monsters')), MON_COUNT = 22;
    var START_TIER = @json($tier);
    var BEST = @json($best);
    var $ = function (id) { return document.getElementById(id); };
    var root = $('nm'), grid = $('nmGrid'), wrap = $('nmGridWrap'), mon = $('nmMon'), monImg = $('nmMonImg'), bubble = $('nmBubble'), plate = $('nmPlate'), bar = $('nmTimeBar'), timeBox = $('nmTime');

    // ── ზომა: ყველაფერი ეკრანზე ეტევა ──
    function fit() {
        var top = root.getBoundingClientRect().top + window.scrollY;
        root.style.height = Math.max(460, window.innerHeight - top) + 'px';
        var r = wrap.getBoundingClientRect();
        grid.style.maxWidth = Math.max(220, Math.min(r.width, r.height)) + 'px';
    }
    addEventListener('resize', fit);
    addEventListener('orientationchange', function () { setTimeout(fit, 200); });

    // ── ხმა ──
    var actx = null;
    function tone(f1, f2, d, type, vol) {
        try {
            actx = actx || new (window.AudioContext || window.webkitAudioContext)();
            var o = actx.createOscillator(), g = actx.createGain(), t = actx.currentTime;
            o.type = type || 'triangle'; o.connect(g); g.connect(actx.destination);
            o.frequency.setValueAtTime(f1, t); o.frequency.exponentialRampToValueAtTime(f2, t + d);
            g.gain.setValueAtTime(vol || .2, t); g.gain.exponentialRampToValueAtTime(.0001, t + d);
            o.start(t); o.stop(t + d);
        } catch (e) {}
    }
    var sfx = {
        chomp: function () { tone(300, 150, .12, 'square', .12); setTimeout(function () { tone(260, 130, .1, 'square', .1); }, 110); },
        bad: function () { tone(220, 110, .3, 'sawtooth', .15); },
        fed: function () { tone(523, 784, .12); setTimeout(function () { tone(659, 1046, .18); }, 120); },
        lost: function () { tone(330, 165, .5, 'sawtooth', .15); }
    };

    // ── დამხმარეები ──
    var rint = function (a, b) { return a + Math.floor(Math.random() * (b - a + 1)); };
    var pick = function (a) { return a[Math.floor(Math.random() * a.length)]; };
    function shuffle(a) { for (var i = a.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)), t = a[i]; a[i] = a[j]; a[j] = t; } return a; }
    var isOdd = function (n) { return n % 2 === 1; };
    var digitSum = function (n) { return String(n).split('').reduce(function (s, c) { return s + (+c); }, 0); };

    // ── დონეები (tier): რიცხვების ზღვარი და რამდენი რიცხვი სჭირდება მონსტრს ──
    var TIER = {
        1: { max: 20,  need: [2, 3] },
        2: { max: 30,  need: [3, 3] },
        3: { max: 60,  need: [3, 4] },
        4: { max: 100, need: [3, 4] },
        5: { max: 100, need: [4, 4] }
    };

    // ── მოთხოვნები: min — რომელი დონიდან ჩნდება. make(t) → {say, ok(n)} ან {say, answers:[...], noPair}
    // სიტყვები: „კენტი/ლუწი“, „-ზე მეტი/ნაკლები“, „-ით“, „-ჯერ“, „უნაშთოდ იყოფა“, „ათეული“, „ჯამი/სხვაობა/ნამრავლი“.
    var RULES = [
        { id: 'odd', min: 1, w: 3, make: function (t, k) { var o = Math.random() < .5;
            return { say: 'მომეცი <b>' + k + '</b> ' + (o ? 'კენტი' : 'ლუწი') + ' რიცხვი', ok: function (n) { return isOdd(n) === o; } }; } },
        { id: 'gt', min: 1, w: 2, make: function (t, k) { var mx = TIER[t].max, x = rint(Math.round(mx * .3), Math.round(mx * .6)), gt = Math.random() < .5;
            return { say: 'მომეცი <b>' + k + '</b> რიცხვი, რომელიც <b>' + x + '</b>-ზე ' + (gt ? 'მეტია' : 'ნაკლებია'), ok: function (n) { return gt ? n > x : n < x; } }; } },
        { id: 'pm', min: 1, w: 3, make: function (t) { var mx = TIER[t].max, d = rint(1, t < 3 ? 3 : 9), b = rint(d + 1, mx - d);
            if (Math.random() < .35) { var up = Math.random() < .5; return { say: 'მომეცი <b>' + b + '</b>-ზე <b>' + d + '</b>-ით ' + (up ? 'მეტი' : 'ნაკლები') + ' რიცხვი', answers: [up ? b + d : b - d] }; }
            return { say: 'მომეცი <b>' + b + '</b>-ზე <b>' + d + '</b>-ით მეტი და <b>' + d + '</b>-ით ნაკლები რიცხვები', answers: [b + d, b - d] }; } },
        { id: 'between', min: 2, w: 2, make: function (t, k) { var mx = TIER[t].max, a = rint(1, mx - k - 4), b = a + k + rint(2, 6);
            return { say: 'მომეცი <b>' + k + '</b> რიცხვი, რომელიც <b>' + a + '</b>-სა და <b>' + b + '</b>-ს შორისაა', ok: function (n) { return n > a && n < b; } }; } },
        { id: 'oddgt', min: 2, w: 3, make: function (t, k) { var mx = TIER[t].max, x = rint(3, Math.round(mx * .5)), o = Math.random() < .5;
            return { say: 'მომეცი <b>' + x + '</b>-ზე მეტი <b>' + k + '</b> ' + (o ? 'კენტი' : 'ლუწი') + ' რიცხვი', ok: function (n) { return n > x && isOdd(n) === o; } }; } },
        { id: 'times', min: 2, w: 3, make: function (t) { var m = t < 3 ? 2 : rint(2, t < 4 ? 3 : 5), q = rint(2, Math.max(2, Math.floor(Math.sqrt(TIER[t].max / m)) + 2)), b = m * q;
            if (b * m <= TIER[t].max && Math.random() < .4) return { say: 'მომეცი <b>' + b + '</b>-ზე <b>' + m + '</b>-ჯერ მეტი და <b>' + m + '</b>-ჯერ ნაკლები რიცხვები', answers: [b * m, q] };
            if (b * m <= TIER[t].max && Math.random() < .5) return { say: 'მომეცი <b>' + b + '</b>-ზე <b>' + m + '</b>-ჯერ მეტი რიცხვი', answers: [b * m] };
            return { say: 'მომეცი <b>' + b + '</b>-ზე <b>' + m + '</b>-ჯერ ნაკლები რიცხვი', answers: [q] }; } },
        { id: 'sum', min: 2, w: 2, make: function (t) { var T = rint(8, Math.min(TIER[t].max, t < 3 ? 20 : 60)), a = rint(1, T - 1);
            if (a * 2 === T) a = a - 1 || a + 1;
            return { say: 'მომეცი <b>2</b> რიცხვი, რომელთა ჯამია <b>' + T + '</b>', answers: [a, T - a], pair: function (x, y) { return x + y === T; } }; } },
        { id: 'mult', min: 3, w: 3, make: function (t, k) { var m = pick(t < 4 ? [2, 3, 4, 5, 10] : [3, 4, 6, 7, 8, 9]);
            return { say: 'მომეცი <b>' + k + '</b> რიცხვი, რომელიც <b>' + m + '</b>-ზე უნაშთოდ იყოფა', ok: function (n) { return n % m === 0; } }; } },
        { id: 'diff', min: 3, w: 2, make: function (t) { var D = rint(3, 15), a = rint(1, TIER[t].max - D);
            return { say: 'მომეცი <b>2</b> რიცხვი, რომელთა სხვაობაა <b>' + D + '</b>', answers: [a, a + D], pair: function (x, y) { return Math.abs(x - y) === D; } }; } },
        { id: 'tens', min: 3, w: 2, make: function (t, k) { var ten = rint(1, Math.floor((TIER[t].max - 1) / 10));
            return { say: 'მომეცი <b>' + k + '</b> რიცხვი, რომელშიც <b>' + ten + '</b> ათეულია', ok: function (n) { return Math.floor(n / 10) === ten; }, lo: 1 }; } },
        { id: 'dsum', min: 4, w: 2, make: function (t, k) { var s = rint(5, 12);
            return { say: 'მომეცი <b>' + k + '</b> რიცხვი, რომლის ციფრების ჯამია <b>' + s + '</b>', ok: function (n) { return digitSum(n) === s; }, lo: 10 }; } },
        { id: 'round', min: 4, w: 2, make: function (t, k) { var R = 10 * rint(2, 9);
            return { say: 'მომეცი <b>' + k + '</b> რიცხვი, რომელიც ათეულებამდე დამრგვალებით <b>' + R + '</b> ხდება', ok: function (n) { return Math.round(n / 10) * 10 === R; }, lo: R - 15, hi: R + 15 }; } },
        { id: 'prod', min: 4, w: 2, make: function () { var a = rint(2, 9), b = rint(2, 9); if (a === b) b = a === 9 ? 8 : a + 1;
            return { say: 'მომეცი <b>2</b> რიცხვი, რომელთა ნამრავლია <b>' + (a * b) + '</b>', answers: [a, b], pair: function (x, y) { return x * y === a * b; } }; } },
        { id: 'oddmult', min: 5, w: 2, make: function (t, k) { var m = pick([3, 5, 7]), o = Math.random() < .5;
            return { say: 'მომეცი <b>' + k + '</b> ' + (o ? 'კენტი' : 'ლუწი') + ' რიცხვი, რომელიც <b>' + m + '</b>-ზე იყოფა', ok: function (n) { return n % m === 0 && isOdd(n) === o; } }; } }
    ];

    // ── რაუნდის აწყობა: ზუსტად need სწორი + დანარჩენი არასწორი (ხშირად „ახლოს“ მდგომი — უფრო საინტერესოა) ──
    var lastRule = null;
    function buildRound(t) {
        for (var tries = 0; tries < 60; tries++) {
            var pool = RULES.filter(function (r) { return r.min <= t && r.id !== lastRule; }), sum = 0, r;
            pool.forEach(function (x) { sum += x.w; });
            var roll = Math.random() * sum;
            for (var i = 0; i < pool.length; i++) { roll -= pool[i].w; if (roll <= 0) { r = pool[i]; break; } }
            r = r || pool[0];
            var k = rint(TIER[t].need[0], TIER[t].need[1]), mx = TIER[t].max, q = r.make(t, k);
            var lo = Math.max(1, q.lo || 1), hi = q.hi ? Math.min(q.hi, 199) : mx;
            var ok = q.ok || function (n) { return q.answers.indexOf(n) >= 0; };
            var good;
            if (q.answers) {
                good = q.answers.filter(function (n, i, a) { return n >= 1 && a.indexOf(n) === i; });
                if (good.length !== q.answers.length) continue;
                hi = Math.max(hi, Math.max.apply(null, good) + 5);
            } else {
                var cands = []; for (var n = lo; n <= hi; n++) if (ok(n)) cands.push(n);
                if (cands.length < k) continue;
                good = shuffle(cands).slice(0, k);
            }
            var bad = [], near = [], far = [];
            for (var n2 = lo; n2 <= hi; n2++) {
                if (ok(n2) || good.indexOf(n2) >= 0) continue;
                (good.some(function (g) { return Math.abs(g - n2) <= 2; }) ? near : far).push(n2);
            }
            shuffle(near); shuffle(far);
            var want = 9 - good.length, src = near.slice(0, Math.ceil(want / 2)).concat(far);
            for (var j = 0; j < src.length && bad.length < want; j++) {
                var d = src[j];
                if (bad.indexOf(d) >= 0) continue;
                // წყვილის პირობა: სხვა წყვილი იგივე ჯამს/სხვაობას/ნამრავლს არ უნდა იძლეოდეს
                if (q.pair && good.concat(bad).some(function (e) { return q.pair(d, e); })) continue;
                bad.push(d);
            }
            if (bad.length < want) continue;
            lastRule = r.id;
            return { say: q.say, need: good.length, good: good, ok: ok, pair: !!q.pair, tiles: shuffle(good.concat(bad)) };
        }
        return { say: 'მომეცი <b>2</b> ლუწი რიცხვი', need: 2, good: [2, 4], ok: function (n) { return n % 2 === 0; }, tiles: shuffle([2, 4, 1, 3, 5, 7, 9, 11, 13]) };
    }

    // ── მდგომარეობა ──
    var running = false, score = 0, combo = 1, lives = 3, fed = 0, tier = START_TIER;
    var round = null, got = 0, picked = [], tLeft = 0, tTotal = 1, lastT = 0, busy = false, lastMon = 0, raf = 0;

    function hud() {
        $('nmScore').textContent = score;
        $('nmCombo').textContent = combo;
        $('nmComboBox').style.visibility = combo > 1 ? 'visible' : 'hidden';
        $('nmLives').textContent = '❤️'.repeat(lives) + '🤍'.repeat(3 - lives);
    }
    function talk(html, cls) { bubble.className = 'nm-bubble' + (cls ? ' ' + cls : ''); bubble.innerHTML = html; }
    function drawPlate() { plate.innerHTML = ''; for (var i = 0; i < round.need; i++) { var d = document.createElement('i'); if (i < got) d.className = 'on'; plate.appendChild(d); } }

    function nextMonster() {
        busy = true;
        var m; do { m = rint(1, MON_COUNT); } while (m === lastMon);
        lastMon = m;
        monImg.src = MON_BASE + '/m' + (m < 10 ? '0' : '') + m + '.png';
        mon.className = 'nm-mon out-l';
        void mon.offsetWidth;
        tier = Math.min(5, START_TIER + Math.floor(fed / 4));
        round = buildRound(tier); got = 0; picked = [];
        // დრო: მეტი რიცხვი / წყვილი → მეტი დრო; მაღალ დონეზე ოდნავ ნაკლები
        tTotal = Math.max(10, 16 + round.need * 3 + (round.pair ? 4 : 0) - tier * 1.5 - Math.min(4, fed * .15));
        tLeft = tTotal;
        grid.innerHTML = '';
        round.tiles.forEach(function (n) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'nm-tile'; b.textContent = n; b.dataset.n = n;
            b.setAttribute('aria-label', 'რიცხვი ' + n);
            b.addEventListener('click', function () { tap(b); });
            grid.appendChild(b);
        });
        talk(round.say); drawPlate(); tick(true);
        requestAnimationFrame(function () { mon.className = 'nm-mon'; setTimeout(function () { busy = false; lastT = performance.now(); }, 350); });
    }

    function flyTo(tile, done) {
        var a = tile.getBoundingClientRect(), m = mon.getBoundingClientRect();
        var f = document.createElement('div');
        f.className = 'nm-fly'; f.textContent = tile.textContent;
        f.style.cssText = 'left:' + a.left + 'px;top:' + a.top + 'px;width:' + a.width + 'px;height:' + a.height + 'px;font-size:' + getComputedStyle(tile).fontSize;
        document.body.appendChild(f);
        tile.classList.add('gone');
        var dx = (m.left + m.width * .5) - (a.left + a.width / 2), dy = (m.top + m.height * .55) - (a.top + a.height / 2);
        requestAnimationFrame(function () { f.style.transform = 'translate(' + dx + 'px,' + dy + 'px) scale(.25)'; f.style.opacity = '.3'; });
        setTimeout(function () { f.remove(); done(); }, 380);
    }
    function pop(text) {
        var p = document.createElement('div');
        p.className = 'nm-pop'; p.textContent = text;
        p.style.left = (mon.offsetLeft + mon.offsetWidth * .55) + 'px'; p.style.top = (mon.offsetTop + 4) + 'px';
        $('nmStage').appendChild(p);
        setTimeout(function () { p.remove(); }, 800);
    }

    function tap(tile) {
        if (!running || busy) return;
        var n = +tile.dataset.n;
        // წყვილში მეორე რიცხვი პირველს უნდა ერგებოდეს (მაგ. ჯამი 10: 3 → მხოლოდ 7)
        var good = round.ok(n) && picked.indexOf(n) < 0;
        if (good && round.pair && picked.length === 1) good = round.good.indexOf(n) >= 0 && round.good.indexOf(picked[0]) >= 0;
        if (good) {
            picked.push(n); got++;
            var pts = 10 * combo; score += pts; combo = Math.min(5, combo + 1);
            hud(); drawPlate(); pop('+' + pts);
            flyTo(tile, function () { mon.classList.remove('chomp'); void mon.offsetWidth; mon.classList.add('chomp'); sfx.chomp(); });
            if (got >= round.need) monsterFed();
        } else {
            combo = 1; hud(); sfx.bad();
            tLeft = Math.max(0, tLeft - 3);
            tile.classList.remove('bad'); void tile.offsetWidth; tile.classList.add('bad');
            mon.classList.remove('yuck'); void mon.offsetWidth; mon.classList.add('yuck');
            talk('ფუ! <b>' + n + '</b> არ მინდა 😖<br><small style="font-weight:700;color:#6B625A">' + round.say + '</small>', 'say');
            setTimeout(function () { if (running && round && got < round.need) talk(round.say); }, 1400);
        }
    }

    function monsterFed() {
        busy = true; fed++;
        var bonus = Math.ceil(tLeft) * 2;
        score += bonus; hud();
        setTimeout(function () {
            sfx.fed();
            talk('მადლობა! 😋 <b>+' + bonus + '</b> დროის ბონუსი', 'good');
            mon.className = 'nm-mon happy';
            setTimeout(function () { mon.className = 'nm-mon out-r'; }, 1000);
            setTimeout(function () { if (running) nextMonster(); }, 1600);
        }, 420);
    }

    function monsterLeft() {
        busy = true; lives--; combo = 1; hud(); sfx.lost();
        mon.className = 'nm-mon sad';
        // სწორი პასუხების ჩვენება — ბავშვი ხედავს, რა უნდოდა მონსტრს
        grid.querySelectorAll('.nm-tile:not(.gone)').forEach(function (b) {
            b.disabled = true;
            var n = +b.dataset.n;
            if (round.good.indexOf(n) >= 0 && picked.indexOf(n) < 0) b.classList.add('show');
        });
        talk('ვაი, ვერ მომასწარი… 😢 მწვანედ მონიშნულები მინდოდა', 'say');
        setTimeout(function () {
            if (lives <= 0) return gameOver();
            mon.className = 'nm-mon out-r';
            setTimeout(function () { if (running) nextMonster(); }, 600);
        }, 2200);
    }

    function tick(drawOnly) {
        var p = Math.max(0, tLeft / tTotal);
        bar.style.transform = 'scaleX(' + p + ')';
        timeBox.classList.toggle('low', p < .3);
        if (drawOnly) return;
    }
    function loop(now) {
        raf = requestAnimationFrame(loop);
        if (!running) return;
        var dt = Math.min(.1, (now - lastT) / 1000); lastT = now;
        if (busy) { tick(true); return; }
        tLeft -= dt;
        tick(true);
        if (tLeft <= 0) { tLeft = 0; monsterLeft(); }
    }

    function start() {
        $('nmOv').hidden = true;
        score = 0; combo = 1; lives = 3; fed = 0; lastRule = null; running = true;
        hud(); fit(); nextMonster();
        cancelAnimationFrame(raf); lastT = performance.now(); raf = requestAnimationFrame(loop);
    }

    function gameOver() {
        running = false;
        $('nmMTitle').textContent = fed ? 'ყოჩაღ! 🎉' : 'კიდევ სცადე!';
        $('nmMText').textContent = 'მონსტრები ისევ მოშივდებიან — მოდი, კიდევ ვითამაშოთ!';
        $('nmMImg').src = monImg.src;
        $('nmSScore').textContent = score; $('nmSFed').textContent = fed;
        $('nmMStats').hidden = false; $('nmMBack').hidden = false;
        $('nmGo').textContent = 'კიდევ ერთხელ';
        if (score > BEST) { BEST = score; $('nmBestVal').textContent = BEST; $('nmMBest').hidden = false; }
        $('nmOv').hidden = false;
        var fd = new FormData();
        fd.append('score', score); fd.append('fed', fed);
        fetch(FINISH_URL, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (j.is_best) { $('nmMTitle').textContent = 'ახალი რეკორდი! 🏆'; }
                if (j.new_achievements && j.new_achievements.length && window.showAchievementToasts) window.showAchievementToasts(j.new_achievements);
            }).catch(function () {});
    }

    $('nmGo').addEventListener('click', start);
    document.addEventListener('visibilitychange', function () { lastT = performance.now(); });
    fit(); hud();
    window.__nm = { buildRound: buildRound, RULES: RULES };   // ტესტებისთვის
})();
</script>
@endsection
