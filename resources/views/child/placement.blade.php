@extends('layouts.app')
{{-- დონის დამდგენი ტესტი: 10 კითხვა თითო-თითოდ; ზემოთ ბურთულები (გავლილი — სავსე, დარჩენილი — ცარიელი რგოლი).
     სწორია/არასწორია არ ჩანს. ბოლოს — წოდება. --}}
@section('content')
<style>
    .pl { --o: #E2590F; --o2: #C24A0A; --t1: #FFF3EA; --t2: #FFE3CC; --ink: #2B2622; --mut: #6B625A; --line: #ECE9E4;
        max-width: 620px; margin: 0 auto; padding: 10px 16px 40px; color: var(--ink); font-family: 'Noto Sans Georgian', system-ui, sans-serif; display: flex; flex-direction: column; gap: 16px; }
    .pl [hidden] { display: none !important; }
    .pl-head { text-align: center; display: flex; flex-direction: column; align-items: center; gap: 4px; }
    .pl-head .ic { font-size: 40px; line-height: 1; }
    .pl-head h1 { margin: 0; font-size: 22px; font-weight: 900; }
    .pl-head p { margin: 0; font-size: 14px; color: var(--mut); font-weight: 600; line-height: 1.5; }

    /* ბურთულები ხაზებით */
    .pl-dots { display: flex; align-items: center; justify-content: space-between; padding: 6px 4px; }
    .pl-dot { flex: 0 0 auto; width: 22px; height: 22px; border-radius: 50%; border: 3px solid #FFC49A; background: #fff; box-sizing: border-box; transition: background .3s, border-color .3s, transform .3s; position: relative; }
    .pl-dot.done { background: var(--o); border-color: var(--o); }
    .pl-dot.done::after { content: ''; position: absolute; left: 6px; top: 3px; width: 4px; height: 8px; border: solid #fff; border-width: 0 2.5px 2.5px 0; transform: rotate(45deg); }
    .pl-dot.now { border-color: var(--o); transform: scale(1.3); box-shadow: 0 0 0 4px rgba(226, 89, 15, .15); }
    .pl-ln { flex: 1 1 auto; height: 4px; margin: 0 2px; border-radius: 2px; background: #FFE3CC; transition: background .3s; }
    .pl-ln.done { background: var(--o); }
    .pl-count { text-align: center; font-size: 13px; font-weight: 800; color: var(--mut); margin-top: -8px; }

    .pl-card { position: relative; background: #fff; border-radius: 26px; padding: 24px 20px 22px; box-shadow: 0 8px 0 #F3E3D3, 0 18px 30px rgba(226, 89, 15, .06); transition: opacity .2s, transform .2s; }
    #plQ::before { content: ''; position: absolute; top: -11px; left: var(--tail, 40px); width: 24px; height: 24px; margin-left: -12px; background: #fff; transform: rotate(45deg); border-radius: 4px; transition: left .5s cubic-bezier(.4, 0, .2, 1); }
    .pl-opt { background: #FFF8F1; border-color: #F3E3D3; box-shadow: 0 4px 0 #F0DCC8; }
    .pl-opt:active:not(:disabled) { transform: translateY(3px); box-shadow: 0 1px 0 #F0DCC8; }
    /* კითხვების დროს გვერდი არ ისქროლება: .pl = ეკრანის სიმაღლე, ბარათი ავსებს, დიდი კითხვა პატარავდება */
    body.ks-child .ks-child-shell { padding-bottom: 0 !important; }
    .pl.fit { overflow: hidden; padding-bottom: 6px; gap: 12px; }
    .pl.fit .pl-head p { display: none; }
    .pl.fit .pl-head .ic { display: none; }
    .pl.fit .pl-head h1 { font-size: 18px; }
    .fp#plPath { --fp-h: clamp(100px, 19vh, 170px); flex: 0 0 auto; }
    .pl.fit #plQ > * { flex-shrink: 0; }
    .pl.fit #plQ > .pl-q { margin-top: auto; }
    .pl.fit #plQ > .pl-opts, .pl.fit #plQ > .pl-in { margin-bottom: auto; }
    .pl.fit #plQ { flex: 1 1 auto; min-height: 0; display: flex; flex-direction: column; justify-content: flex-start; padding: calc(22px * var(--qs, 1)) 18px calc(20px * var(--qs, 1)); }
    .pl.fit #plQ[hidden] { display: none !important; }
    #plQ .pl-q { font-size: calc(clamp(1.05rem, 3.4vw, 1.25rem) * var(--qt, 1)); margin-bottom: calc(16px * var(--qs, 1)); line-height: 1.5; }
    #plQ .pl-opts { gap: calc(12px * var(--qs, 1)); }
    #plQ .pl-opt { min-height: calc(62px * var(--qs, 1)); padding: calc(12px * var(--qs, 1)) 10px; font-size: calc(clamp(1.1rem, 4.2vw, 1.35rem) * var(--qs, 1)); }
    @media (min-width: 900px) {
        .pl { max-width: 860px; }
        #plQ .pl-q { font-size: calc(1.4rem * var(--qt, 1)); }
        #plQ .pl-opt { min-height: calc(86px * var(--qs, 1)); font-size: calc(1.55rem * var(--qs, 1)); }
        #plPath { margin: 0 !important; }
        .pl-q { font-size: 1.4rem; }
        .pl-opts { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 14px; }
        .pl-opt { min-height: 86px; font-size: 1.55rem; border-radius: 22px; }
        .pl-card { padding: 32px 32px 28px; }
    }
    .pl-card.out { opacity: 0; transform: translateX(-16px); }
    .pl-q { font-size: clamp(1.05rem, 3.4vw, 1.25rem); font-weight: 700; line-height: 1.6; white-space: pre-line; margin: 0 0 16px; }
    .pl-opts { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .pl-opt { min-height: 62px; padding: 12px 10px; border-radius: 18px; border: 2.5px solid var(--line); background: #F7F6F3; font-family: inherit; font-size: clamp(1.1rem, 4.2vw, 1.35rem); font-weight: 900; color: var(--ink); cursor: pointer; transition: border-color .15s, transform .15s, background .15s; }
    .pl-opt:hover:not(:disabled) { border-color: #FFC49A; transform: translateY(-2px); }
    .pl-opt.sel { border-color: var(--o); background: var(--t1); }
    .pl-opt:disabled { cursor: default; }
    .pl-in { display: flex; gap: 10px; }
    .pl-in input { flex: 1 1 auto; min-width: 0; height: 58px; border-radius: 18px; border: 2.5px solid #FFC49A; background: var(--t1); font-family: inherit; font-size: 1.3rem; font-weight: 900; text-align: center; color: var(--ink); outline: none; }
    .pl-in input:focus { border-color: var(--o); }
    .pl-btn { height: 58px; padding: 0 24px; border: 0; border-radius: 29px; background: var(--o); color: #fff; font-family: inherit; font-size: 16px; font-weight: 900; cursor: pointer; }
    .pl-btn:hover { background: var(--o2); }
    .pl-btn:disabled { opacity: .5; cursor: default; }
    .pl-btn.wide { width: 100%; }
    .pl-btn.ghost { background: #fff; color: var(--ink); border: 2px solid var(--line); }
    .pl-err { text-align: center; color: #A12626; font-weight: 800; font-size: 14px; }

    .pl-intro { text-align: center; display: flex; flex-direction: column; gap: 14px; align-items: center; }
    .pl-intro ul { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 8px; text-align: left; }
    .pl-intro li { font-size: 14.5px; font-weight: 700; color: var(--ink); display: flex; gap: 10px; align-items: flex-start; }
    .pl-intro li span { flex: 0 0 auto; }

    .pl-done { text-align: center; display: flex; flex-direction: column; gap: 12px; align-items: center; }
    .pl-star { width: 150px; height: 150px; border-radius: 50%; background: radial-gradient(circle at 35% 30%, #FFE7C4, #FFC56E); display: flex; flex-direction: column; align-items: center; justify-content: center; box-shadow: 0 10px 0 rgba(194, 74, 10, .15); animation: plPop .6s cubic-bezier(.3, 1.6, .5, 1); }
    .pl-star b { font-size: 54px; font-weight: 900; line-height: 1; color: #7A3A06; }
    .pl-star small { font-size: 13px; font-weight: 800; color: #9A5A1C; }
    .pl-done h2 { margin: 0; font-size: 22px; font-weight: 900; }
    .pl-done p { margin: 0; color: var(--mut); font-weight: 600; font-size: 14px; line-height: 1.55; }
    .pl-acts { display: flex; gap: 10px; flex-wrap: wrap; justify-content: center; width: 100%; }
    @keyframes plPop { 0% { transform: scale(.3); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }
    @media (max-width: 420px) { .pl-dot { width: 18px; height: 18px; border-width: 2.5px; } .pl-dot.done::after { left: 4.5px; top: 2px; width: 3.5px; height: 7px; } }
</style>

<div class="pl" id="pl">
    <div class="pl-head">
        <span class="ic" aria-hidden="true">🧭</span>
        <h1>გავიგოთ, საიდან დავიწყოთ!</h1>
        <p>{{ $total }} კითხვა — ზოგი იოლი იქნება, ზოგი რთული. ეს ჩვეულებრივი ამოცანებია, ნიშანი არ იწერება.</p>
    </div>

    @include('child.partials.fox-path')
    <div class="fp" id="plPath" style="margin:0 -16px;"></div>
    <div class="pl-dots" id="plDots" aria-hidden="true" hidden></div>
    <div class="pl-count" id="plCount" aria-live="polite" hidden></div>

    <div class="pl-card pl-intro" id="plIntro">
        <ul>
            <li><span>✏️</span>თითო კითხვა გამოჩნდება — აირჩიე ან ჩაწერე პასუხი.</li>
            <li><span>🤔</span>თუ არ იცი, ნუ ღელავ — აირჩიე ის, რაც უფრო სწორი გგონია.</li>
            <li><span>⭐</span>ბოლოს გაიგებ შენს წოდებას და დაიწყება შენი მისიები!</li>
        </ul>
        <button type="button" class="pl-btn wide" id="plStart">{{ $answered ? 'გავაგრძელოთ' : 'დავიწყოთ!' }}</button>
    </div>

    <div class="pl-card" id="plQ" hidden>
        <p class="pl-q" id="plText"></p>
        <div class="pl-opts" id="plOpts"></div>
        <form class="pl-in" id="plIn" hidden autocomplete="off">
            <input type="text" inputmode="numeric" id="plInput" aria-label="პასუხი" placeholder="?">
            <button type="submit" class="pl-btn" id="plNext">შემდეგი</button>
        </form>
    </div>
    <div class="pl-err" id="plErr" hidden></div>

    <div class="pl-card pl-done" id="plDone" hidden>
        <div class="pl-star"><b id="plRank">⭐</b><small id="plRankSub">წოდება</small></div>
        <h2>ყოჩაღ, {{ auth()->user()->name }}! 🎉</h2>
        <p id="plRankName" hidden></p>
        <p>ეს შენი წოდებაა. ახლა შეგიძლია დღის მისია შეასრულო — რაც მეტს ივარჯიშებ, მით უფრო მაღლა ახვალ!</p>
        <div class="pl-acts">
            <a href="{{ route('test.start') }}" class="pl-btn" style="display:inline-flex;align-items:center;text-decoration:none;">დღის მისია</a>
            <a href="{{ route('dashboard') }}" class="pl-btn ghost" style="display:inline-flex;align-items:center;text-decoration:none;">მთავარი</a>
        </div>
    </div>
</div>

<script>
(function () {
    var Q_URL = @json(route('placement.question')), A_URL = @json(route('placement.answer')), CSRF = @json(csrf_token());
    var TOTAL = @json($total), answered = @json($answered), busy = false, cur = null, DASH = @json(route('dashboard'));
    // უკან დაბრუნებისას (ბრაუზერის ქეშიდან) — სერვერმა გადაწყვიტოს: დაწერილია → მთავარი გვერდი
    window.addEventListener('pageshow', function (e) { if (e.persisted) location.replace(location.href); });
    var $ = function (id) { return document.getElementById(id); };

    var path = KsFoxPath($('plPath'), {
        scene: KsDayScene(),
        onMove: function (x) {
            var c = $('plQ'), pr = $('plPath').getBoundingClientRect(), cr = c.getBoundingClientRect();
            if (cr.width) c.style.setProperty('--tail', Math.max(30, Math.min(cr.width - 30, pr.left + x - cr.left)) + 'px');
        }
    }), cheered = false;
    var fit = KsFit($('pl'), function () { return $('plQ').hidden ? null : $('plQ'); });
    function dots(nowIdx) {
        var st = []; for (var k = 0; k < TOTAL; k++) st.push(k < answered);
        path.update(st, Math.min(nowIdx, TOTAL - 1), answered >= TOTAL ? 'მზადაა! 🎉' : 'კითხვა ' + Math.min(answered + 1, TOTAL) + ' / ' + TOTAL);
        if (answered === TOTAL / 2 && !cheered) { cheered = true; path.cheer('ნახევარი გავიარეთ! 💪'); }
        var box = $('plDots'); box.innerHTML = '';
        for (var i = 0; i < TOTAL; i++) {
            if (i) { var ln = document.createElement('span'); ln.className = 'pl-ln' + (i <= answered ? ' done' : ''); box.appendChild(ln); }
            var d = document.createElement('span');
            d.className = 'pl-dot' + (i < answered ? ' done' : (i === nowIdx ? ' now' : ''));
            box.appendChild(d);
        }
        $('plCount').textContent = answered >= TOTAL ? 'ყველა კითხვა გავლილია!' : 'კითხვა ' + (Math.min(answered + 1, TOTAL)) + ' / ' + TOTAL + ' · დარჩა ' + (TOTAL - answered);
    }
    function err(t) { $('plErr').textContent = t; $('plErr').hidden = !t; }

    function load() {
        err('');
        fetch(Q_URL, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (res) {
                if (res.j && res.j.redirect) { location.replace(res.j.redirect); return; }
                if (!res.ok) throw new Error(res.j.error || 'შეცდომა');
                cur = res.j; answered = cur.index - 1; show();
            })
            .catch(function (e) { err((e.message || 'შეცდომა') + ' — განაახლე გვერდი'); });
    }

    function show() {
        dots(answered);
        $('plText').textContent = cur.question;
        var box = $('plOpts'); box.innerHTML = '';
        if (cur.type === 'mc') {
            box.hidden = false; $('plIn').hidden = true;
            cur.options.forEach(function (o) {
                var b = document.createElement('button');
                b.type = 'button'; b.className = 'pl-opt'; b.textContent = o;
                b.addEventListener('click', function () { b.classList.add('sel'); send(o); });
                box.appendChild(b);
            });
        } else {
            box.hidden = true; $('plIn').hidden = false;
            $('plInput').value = ''; setTimeout(function () { $('plInput').focus(); }, 50);
        }
        var c = $('plQ'); c.hidden = false; c.classList.remove('out');
        $('pl').classList.add('fit'); fit();
        dots(answered);   // ბუშტის „კუდი“ მელიასკენ (ბარათი ახლა ჩანს)
    }

    function send(ans) {
        if (busy) return;
        busy = true;
        document.querySelectorAll('.pl-opt').forEach(function (b) { b.disabled = true; });
        $('plNext').disabled = true;
        var fd = new FormData(); fd.append('answer', ans);
        fetch(A_URL, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (res) {
                if (!res.ok) throw new Error(res.j.error || 'შეცდომა');
                answered++;
                $('plQ').classList.add('out');
                setTimeout(function () {
                    busy = false; $('plNext').disabled = false;
                    if (res.j.done) return finish(res.j.rank);
                    load();
                }, 220);
            })
            .catch(function (e) { busy = false; $('plNext').disabled = false; document.querySelectorAll('.pl-opt').forEach(function (b) { b.disabled = false; b.classList.remove('sel'); }); err((e.message || 'შეცდომა') + ' — სცადე თავიდან'); });
    }

    function finish(rank) {
        $('pl').classList.remove('fit'); $('pl').style.height = '';
        // ისტორიაში ეს გვერდი მთავარით ჩანაცვლდება — „უკან“ აღარ დააბრუნებს დამდგენ ტესტზე
        try { history.replaceState(null, '', DASH); } catch (e) {}
        dots(TOTAL);
        $('plQ').hidden = true;
        $('plRank').textContent = rank ? rank.icon : '⭐';
        if (rank) { $('plRankName').textContent = rank.name || ('წოდება ' + rank.number); $('plRankName').hidden = false; $('plRankName').style.cssText = 'font-size:20px;font-weight:900;color:#2B2622;'; }
        $('plDone').hidden = false;
    }

    $('plStart').addEventListener('click', function () { $('plIntro').hidden = true; load(); });
    $('plIn').addEventListener('submit', function (e) {
        e.preventDefault();
        var v = $('plInput').value.trim();
        if (v === '') { $('plInput').focus(); return; }
        send(v);
    });
    dots(answered);
})();
</script>
@endsection
