{{-- მელას ახსნის ანიმაცია (KSExplain). ჩართვა: KSExplain.open({type, params, question}) ან KSExplain.run(el, …).
     ახსნები ადმინში: admin/explanations — კითხვის id-ს ებმის. --}}
@once
<style>
  /* ── ანიმაციის კომპონენტი ── */
  .kx { position: relative; background: #fff; border-radius: 28px; box-shadow: 0 4px 0 #ECE9E4; overflow: hidden; user-select: none; }
  .kx-q { padding: 16px 18px 0; font-size: 14.5px; font-weight: 600; color: #6B625A; line-height: 1.5; }
  .kx-top { display: flex; align-items: flex-start; gap: 12px; padding: 14px 18px 4px; min-height: 108px; }
  .kx-fox { width: 74px; height: 74px; flex-shrink: 0; position: relative; z-index: 5; transition: transform .7s cubic-bezier(.3,1.4,.5,1); }
  .kx-fox.talk svg { animation: kxTalk .45s ease-in-out infinite alternate; transform-origin: 50% 90%; }
  @keyframes kxTalk { from { transform: rotate(-3deg) scale(1); } to { transform: rotate(3deg) scale(1.04); } }
  .kx-fox.hop svg { animation: kxHop .55s ease; }
  @keyframes kxHop { 40% { transform: translateY(-18px); } }
  .kx-bub { position: relative; flex: 1; background: #FFF3E8; border: 2px solid #FFD9BF; border-radius: 20px; padding: 12px 16px; font-size: 17px; font-weight: 700; line-height: 1.5; min-height: 74px; }
  .kx-bub::before { content: ''; position: absolute; left: -11px; top: 24px; border: 10px solid transparent; border-right-color: #FFD9BF; border-left: 0; }
  .kx-bub::after { content: ''; position: absolute; left: -7px; top: 26px; border: 8px solid transparent; border-right-color: #FFF3E8; border-left: 0; }
  .kx-bub b { color: #E2590F; }
  .kx-cur { display: inline-block; width: 2px; height: 1em; background: #E2590F; vertical-align: -2px; margin-left: 2px; animation: kxBlink .8s steps(1) infinite; }
  @keyframes kxBlink { 50% { opacity: 0; } }

  .kx-stage { position: relative; margin: 6px 14px 0; height: 252px; }
  .kx-kid { position: absolute; left: 0; display: flex; flex-direction: column; align-items: center; width: 84px; gap: 2px; }
  .kx-av { width: 46px; height: 46px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 900; color: #fff; }
  .kx-nm { font-size: 12.5px; font-weight: 800; max-width: 84px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .kx-cnt { position: absolute; top: -6px; right: 8px; min-width: 26px; height: 26px; border-radius: 13px; background: #2B2622; color: #fff; font-size: 13px; font-weight: 900; display: flex; align-items: center; justify-content: center; padding: 0 6px; transition: transform .3s; }
  .kx-cnt.pop { transform: scale(1.35); }
  .kx-tray { position: absolute; left: 92px; right: 0; height: 64px; border-radius: 18px; background: #F7F4EF; }
  .kx-col { position: absolute; border-radius: 14px; background: #E8F7EE; border: 2px dashed #34B97F; opacity: 0; transform: scaleY(.6); transition: opacity .4s, transform .4s; }
  .kx-col.on { opacity: 1; transform: none; }
  .kx-o { position: absolute; border-radius: 50%; background: radial-gradient(circle at 35% 32%, #FFC56B 0 18%, #FF9A1F 55%, #E86F00 100%);
    box-shadow: inset -2px -3px 0 rgba(0,0,0,.08); transition: left .8s cubic-bezier(.45,0,.25,1), top .8s cubic-bezier(.45,0,.25,1), transform .45s cubic-bezier(.3,1.6,.5,1), filter .4s, opacity .4s; z-index: 2; }
  .kx-o::after { content: ''; position: absolute; width: 36%; height: 22%; left: 46%; top: -8%; background: #34B97F; border-radius: 0 80% 0 80%; transform: rotate(-15deg); }
  .kx-o.hidden { transform: scale(0); opacity: 0; }
  .kx-o.pair { filter: saturate(.55) brightness(1.05); }
  .kx-o.extra { box-shadow: 0 0 0 3px #FF4D4D; animation: kxPulse 1s ease-in-out infinite; }
  @keyframes kxPulse { 50% { box-shadow: 0 0 0 6px rgba(255,77,77,.35); } }
  .kx-o.give { box-shadow: 0 0 0 3px #1FA463; animation: none; }
  .kx-o.lift { transform: translateY(-10px) scale(1.08); }
  .kx-o.fly { z-index: 4; }
  .kx-o.dance { animation: kxDance .6s ease 2; }
  @keyframes kxDance { 50% { transform: translateY(-12px); } }
  .kx-o .kx-n { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 900; color: #fff; text-shadow: 0 1px 0 rgba(0,0,0,.25); opacity: 0; transition: opacity .25s; }
  .kx-o.num .kx-n { opacity: 1; }
  .kx-brace { position: absolute; height: 26px; border: 3px solid #FF4D4D; border-top: 0; border-radius: 0 0 12px 12px; opacity: 0; transition: opacity .4s, left .5s, width .5s; z-index: 1; }
  .kx-brace.on { opacity: 1; }
  .kx-brace span { position: absolute; left: 50%; top: 100%; transform: translateX(-50%); margin-top: 3px; white-space: nowrap; font-size: 13px; font-weight: 900; color: #fff; background: #FF4D4D; border-radius: 99px; padding: 2px 10px; }
  .kx-cut { position: absolute; width: 4px; border-radius: 2px; background: #2B2622; opacity: 0; transform: scaleY(0); transition: opacity .3s, transform .5s cubic-bezier(.3,1.6,.5,1); z-index: 3; }
  .kx-cut.on { opacity: 1; transform: none; }
  .kx-res { position: absolute; left: 50%; bottom: 0; transform: translate(-50%, 10px); opacity: 0; transition: all .5s cubic-bezier(.3,1.6,.5,1); background: #2B2622; color: #fff; border-radius: 16px; padding: 8px 18px; font-size: 20px; font-weight: 900; white-space: nowrap; z-index: 6; }
  .kx-res.on { opacity: 1; transform: translate(-50%, 0); }
  .kx-res em { font-style: normal; color: #FFC56B; }

  .kx-sum { display: none; margin: 4px 14px 0; background: #FFF8F1; border: 2px dashed #FFC49A; border-radius: 20px; padding: 12px 10px; animation: kxSumIn .4s ease; }
  .kx-sum.on { display: block; }
  @keyframes kxSumIn { from { opacity: 0; transform: translateY(6px); } }
  .kx-f { display: flex; justify-content: center; align-items: flex-start; flex-wrap: wrap; gap: 4px 6px; }
  .kx-t { display: flex; flex-direction: column; align-items: center; gap: 3px; min-width: 18px; }
  .kx-t b { font-size: 26px; font-weight: 900; line-height: 1.2; color: #2B2622; }
  .kx-t small { font-size: 11.5px; font-weight: 700; color: #6B625A; max-width: 92px; text-align: center; line-height: 1.25; }
  .kx-t.pa b { color: #8B6CF6; } .kx-t.pb b { color: #24ABBF; } .kx-t.hf b { color: #E2590F; }
  .kx-t.ans b { color: #fff; background: #1FA463; border-radius: 12px; padding: 0 12px; }
  .kx-f-note { text-align: center; font-size: 13px; font-weight: 600; color: #6B625A; margin-top: 8px; }
  .kx-qbox { position: absolute; border-radius: 14px; background: #24ABBF; color: #fff; font-size: 30px; font-weight: 900; display: flex; align-items: center; justify-content: center; opacity: 0; transform: scale(.5); transition: opacity .4s, transform .45s cubic-bezier(.3,1.6,.5,1); z-index: 3; }
  .kx-qbox.on { opacity: 1; transform: none; animation: kxQ 1.6s ease-in-out infinite; }
  @keyframes kxQ { 50% { transform: rotate(-4deg) scale(1.04); } }
  .kx-o.ghost { opacity: .3; filter: grayscale(.6); box-shadow: 0 0 0 2px #FF4D4D; }
  .kx-o.orig { box-shadow: 0 0 0 3px #24ABBF; }
  .kx-brace.blue { border-color: #24ABBF; } .kx-brace.blue span { background: #24ABBF; }
  .kx-bar { display: flex; align-items: center; gap: 8px; padding: 12px 14px 14px; border-top: 1px solid #F1EEE9; margin-top: 10px; }
  .kx-btn { width: 44px; height: 44px; border-radius: 50%; border: 0; background: #F4F1EC; color: #2B2622; font-size: 18px; cursor: pointer; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
  .kx-btn:hover { background: #ECE7E0; }
  .kx-btn.main { width: 52px; height: 52px; background: #E2590F; color: #fff; font-size: 20px; }
  .kx-btn:disabled { opacity: .35; cursor: default; }
  .kx-dots { flex: 1; display: flex; justify-content: center; gap: 6px; }
  .kx-dot { width: 26px; height: 8px; border-radius: 4px; background: #ECE7E0; border: 0; padding: 0; cursor: pointer; overflow: hidden; position: relative; }
  .kx-dot.done { background: #FFB27A; }
  .kx-dot.cur { background: #ECE7E0; }
  .kx-dot.cur i { position: absolute; left: 0; top: 0; bottom: 0; background: #E2590F; width: 0; }
  @media (max-width: 560px) {
    .kx-top { padding: 12px 12px 2px; gap: 8px; min-height: 96px; }
    .kx-fox { width: 56px; height: 56px; }
    .kx-bub { font-size: 15px; padding: 10px 12px; }
    .kx-stage { margin: 6px 8px 0; }
    .kx-kid { width: 64px; } .kx-nm { max-width: 64px; font-size: 11.5px; } .kx-av { width: 40px; height: 40px; font-size: 17px; } .kx-cnt { right: 0; }
    .kx-tray { left: 68px; }
    .kx-dot { width: 18px; }
  }
  @media (prefers-reduced-motion: reduce) { .kx-o, .kx-fox, .kx-brace, .kx-cut, .kx-res { transition-duration: .01s !important; animation: none !important; } }
  /* ფანჯარა (ვარჯიშში) */
  .kx-modal { position: fixed; inset: 0; z-index: 2000; background: rgba(43,38,34,.55); display: flex; align-items: center; justify-content: center; padding: 12px; animation: kxFade .25s ease; }
  @keyframes kxFade { from { opacity: 0; } }
  .kx-modal-in { position: relative; width: 100%; max-width: 780px; max-height: 100%; overflow: auto; border-radius: 28px; }
  .kx-modal-x { position: absolute; top: 10px; right: 10px; z-index: 10; width: 38px; height: 38px; border-radius: 50%; border: 0; background: #F4F1EC; color: #2B2622; font-size: 18px; font-weight: 900; cursor: pointer; }
  .kx-modal .kx-q { padding-right: 56px; }
  .kx-modal .kx-top { padding-right: 56px; }
  .kx-open { display: inline-flex; align-items: center; gap: 6px; margin-top: 8px; border: 0; border-radius: 99px; padding: 8px 16px; background: #E2590F; color: #fff; font-family: inherit; font-size: .95rem; font-weight: 800; cursor: pointer; box-shadow: 0 3px 0 #B8460A; }
  .kx-open:hover { background: #F26B1D; }
</style>
<script>
/* KSExplain.equalize — „ვინ ვის რამდენი მისცეს, რომ თანაბრად ჰქონდეთ“
   ზოგადი: ნებისმიერი a, b (1–20). ანიმაცია ავტომატურად მიდის, ღილაკებით შეიძლება ნაბიჯ-ნაბიჯ. */
(function () {
  var FOX = '<svg width="100%" height="100%" viewBox="0 0 120 120" aria-hidden="true"><path d="M22 18 L48 40 L26 56 Z" fill="#F26B1D"/><path d="M98 18 L72 40 L94 56 Z" fill="#F26B1D"/><path d="M28 26 L42 40 L30 48 Z" fill="#FFD9BF"/><path d="M92 26 L78 40 L90 48 Z" fill="#FFD9BF"/><ellipse cx="60" cy="66" rx="40" ry="36" fill="#F26B1D"/><path d="M20 70 Q40 66 60 86 Q80 66 100 70 Q96 100 60 104 Q24 100 20 70 Z" fill="#FFFFFF"/><circle cx="45" cy="62" r="6" fill="#1D1A17"/><circle cx="75" cy="62" r="6" fill="#1D1A17"/><circle cx="47" cy="60" r="2" fill="#FFFFFF"/><circle cx="77" cy="60" r="2" fill="#FFFFFF"/><ellipse cx="60" cy="82" rx="6" ry="4.5" fill="#1D1A17"/><path d="M52 92 Q60 98 68 92" stroke="#1D1A17" stroke-width="3" fill="none" stroke-linecap="round"/></svg>';

  // ქართული მიცემითი: თეკლა → თეკლას, გიორგი → გიორგის
  function dat(n) { return n + 'ს'; } // სახელები: თეკლას, ალექსანდრეს, გიორგის
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  function equalize(root, o) {
    var A = Math.max(0, Math.min(20, o.a | 0)), B = Math.max(0, Math.min(20, o.b | 0));
    var nA = o.nameA || 'პირველი', nB = o.nameB || 'მეორე', item = o.item || 'ბურთი';
    var big = A >= B ? 'a' : 'b', hiN = big === 'a' ? A : B, loN = big === 'a' ? B : A;
    var nHi = big === 'a' ? nA : nB, nLo = big === 'a' ? nB : nA;
    var d = hiN - loN, half = d / 2, odd = d % 2 === 1, eq = (A + B) / 2;

    // ── ნაბიჯები: რას ამბობს მელა და როგორ გამოიყურება სცენა ──
    var steps = [];
    steps.push({ say: 'გამარჯობა! მოდი, ერთად დავთვალოთ. <b>' + esc(dat(nA)) + '</b> აქვს <b>' + A + '</b> ' + esc(item) + ', <b>' + esc(dat(nB)) + '</b> კი — <b>' + B + '</b>.', st: 'count' });
    if (d === 0) {
      steps.push({ say: 'შეხედე, ორივეს ერთნაირი აქვს! არაფრის მიცემა არ სჭირდება. პასუხი: <b>0</b>.', st: 'equal' });
    } else {
      steps.push({ say: 'ახლა წყვილებად დავალაგოთ და გავიგოთ, რამდენი ცალით მეტი აქვს <b>' + esc(dat(nHi)) + '</b>.', st: 'pairs' });
      steps.push({ say: 'ხედავ? <b>' + esc(dat(nHi)) + '</b> ზედმეტი დარჩა <b>' + d + '</b> ' + esc(item) + '. ზედმეტი: ' + hiN + ' − ' + loN + ' = <b>' + d + '</b>.', st: 'extra' });
      if (odd) {
        steps.push({ say: '<b>' + d + '</b> ორად ვერ იყოფა თანაბრად... ამიტომ ზუსტად თანაბრად ვერ გაიყოფენ — ერთი ზედმეტი დარჩება.', st: 'odd' });
      } else {
        steps.push({ say: 'ახლა ვნახოთ, ' + esc(nHi) + ' რომ ' + esc(dat(nLo)) + ' ზედმეტის <b>ნახევარს</b> მისცემს, რა მოხდება. ნახევარი: ' + d + ' ÷ 2 = <b>' + half + '</b>.', st: 'split' });
        steps.push({ say: 'ახლა, როგორც ჩანს, ' + esc(dat(nLo)) + ' და ' + esc(dat(nHi)) + ' <b>თანაბარი</b> რაოდენობის ' + esc(item) + ' აქვთ — <b>' + eq + '</b>-<b>' + eq + '</b>!', st: 'give' });
        steps.push({ say: 'ესე იგი, თუ ' + esc(nHi) + ' ' + esc(dat(nLo)) + ' მისცემს <b>ზედმეტის ნახევარს</b> (იმისას, რაც ' + esc(nLo) + 'სთან შედარებით მეტი აქვს), მათ <b>თანაბარი</b> რაოდენობა ექნებათ.', st: 'done' });
      }
    }

    root.innerHTML =
      '<div class="kx">' +
      (o.question ? '<div class="kx-q">' + esc(o.question) + '</div>' : '') +
      '<div class="kx-top"><div class="kx-fox">' + FOX + '</div><div class="kx-bub" aria-live="polite"></div></div>' +
      '<div class="kx-stage"></div>' +
      '<div class="kx-sum"></div>' +
      '<div class="kx-bar">' +
      '<button class="kx-btn" data-k="restart" title="თავიდან">⟲</button>' +
      '<button class="kx-btn" data-k="prev" title="წინა">◀</button>' +
      '<button class="kx-btn main" data-k="play" title="პაუზა">❚❚</button>' +
      '<button class="kx-btn" data-k="next" title="შემდეგი">▶</button>' +
      '<div class="kx-dots"></div></div></div>';

    var kx = root.querySelector('.kx'), stage = kx.querySelector('.kx-stage'), bub = kx.querySelector('.kx-bub'),
        foxEl = kx.querySelector('.kx-fox'), sumEl = kx.querySelector('.kx-sum'), dots = kx.querySelector('.kx-dots'), playBtn = kx.querySelector('[data-k=play]');

    // ── სცენის აგება ──
    var ROW_Y = { a: 22, b: 136 }, TRAY_H = 64;
    function kid(key, name, n, color) {
      var k = document.createElement('div'); k.className = 'kx-kid'; k.style.top = (ROW_Y[key] - 4) + 'px';
      k.innerHTML = '<div class="kx-av" style="background:' + color + '">' + esc(name.charAt(0)) + '</div><div class="kx-nm">' + esc(name) + '</div><div class="kx-cnt">' + n + '</div>';
      stage.appendChild(k);
      var t = document.createElement('div'); t.className = 'kx-tray'; t.style.top = ROW_Y[key] + 'px'; stage.appendChild(t);
      return k.querySelector('.kx-cnt');
    }
    var cnt = { a: kid('a', nA, A, '#8B6CF6'), b: kid('b', nB, B, '#24ABBF') };

    var maxN = Math.max(A, B, 1), W, gap, size, x0;
    function geom() {
      var tray = stage.querySelector('.kx-tray'); W = tray.offsetWidth; x0 = tray.offsetLeft;
      gap = Math.min(46, (W - 16) / maxN); size = Math.max(14, Math.min(34, gap - 5));
    }
    geom();
    function sx(i) { return x0 + 8 + i * gap + (gap - size) / 2; }
    function sy(row) { return ROW_Y[row] + (TRAY_H - size) / 2; }

    var cols = [];
    for (var i = 0; i < maxN; i++) { var c = document.createElement('div'); c.className = 'kx-col'; stage.appendChild(c); cols.push(c); }
    var brace = document.createElement('div'); brace.className = 'kx-brace'; brace.innerHTML = '<span></span>'; stage.appendChild(brace);
    var cut = document.createElement('div'); cut.className = 'kx-cut'; stage.appendChild(cut);
    var res = document.createElement('div'); res.className = 'kx-res'; stage.appendChild(res);

    // ფორთოხლები: own = ვისია ახლა, slot = მერამდენეა რიგში
    var balls = [];
    function mk(row, n) { for (var i = 0; i < n; i++) { var e = document.createElement('div'); e.className = 'kx-o'; e.innerHTML = '<span class="kx-n"></span>'; stage.appendChild(e); balls.push({ el: e, row0: row, i0: i }); } }
    mk('a', A); mk('b', B);

    // ── მდგომარეობა ნაბიჯისთვის (k) — იგივე ფუნქცია ანიმაციითაც და მყისიერადაც ──
    function layout(k, animate) {
      geom();
      var st = steps[k].st, order = ['count', 'pairs', 'extra', 'split', 'give', 'done'];
      var lvl = order.indexOf(st); if (st === 'odd') lvl = 2.5; if (st === 'equal') lvl = 1;
      var moved = lvl >= 4, gaveFrom = loN + half; // ვაძლევთ ზედმეტის მარჯვენა ნახევარს

      balls.forEach(function (b, idx) {
        var e = b.el, row = b.row0, slot = b.i0, cls = [];
        var isHi = row === big, isExtra = isHi && b.i0 >= loN, isGive = isExtra && !odd && b.i0 >= gaveFrom;
        if (moved && isGive) { row = big === 'a' ? 'b' : 'a'; slot = loN + (b.i0 - gaveFrom); }
        // count ნაბიჯი: ჩნდება სათითაოდ, ნომრებით
        var delay = 0;
        if (k === 0 && animate) { delay = (row === 'a' ? b.i0 : A + b.i0) * 140 + (row === 'b' ? 500 : 0); cls.push('num'); }
        if (lvl >= 1 && lvl < 5 && slot < loN && !(moved && isGive)) cls.push('pair');
        if (lvl >= 2 && lvl < 4 && isExtra) { cls.push('extra'); if (lvl === 2 && animate) { cls.push('num'); } }
        if (lvl >= 3 && lvl < 4 && isGive) { cls.push('give', 'lift'); }
        if (st === 'odd' && isExtra) cls.push('extra');
        if (lvl === 5) cls.push('dance');
        if (moved && isGive && lvl === 4) cls.push('fly', 'give');
        e.className = 'kx-o ' + cls.join(' ');
        // ნომრები
        var nEl = e.firstChild;
        nEl.textContent = (lvl === 2 && isExtra) ? (b.i0 - loN + 1) : (b.i0 + 1);
        e.style.width = e.style.height = size + 'px';
        e.style.transitionDelay = animate ? (lvl === 4 && isGive ? (700 + (b.i0 - gaveFrom) * 260) + 'ms' : (k === 0 ? delay + 'ms' : (lvl === 1 && slot < loN ? slot * 120 + 'ms' : '0ms'))) : '0ms';
        if (!animate) e.style.transition = 'none';
        e.style.left = sx(slot) + 'px'; e.style.top = sy(row) + 'px';
        if (k === 0 && animate) { e.classList.add('hidden'); (function (el, cl) { setTimeout(function () { el.classList.remove('hidden'); }, 30); setTimeout(function () { el.classList.remove('num'); }, 3800); })(e); }
        if (!animate) { void e.offsetWidth; e.style.transition = ''; }
      });

      // წყვილების მწვანე სვეტები
      var pairN = lvl === 5 ? eq : (lvl >= 1 ? loN : 0); if (st === 'equal') pairN = A;
      cols.forEach(function (c, i) {
        c.style.left = (sx(i) - 4) + 'px'; c.style.width = (size + 8) + 'px';
        c.style.top = (ROW_Y.a + 4) + 'px'; c.style.height = (ROW_Y.b + TRAY_H - ROW_Y.a - 8) + 'px';
        c.style.transitionDelay = animate ? (i * 120) + 'ms' : '0ms';
        c.classList.toggle('on', i < pairN);
      });
      // ზედმეტის ფრჩხილი
      var ry = sy(big) + size + 6;
      brace.style.left = (sx(loN) - 4) + 'px'; brace.style.width = (sx(hiN - 1) - sx(loN) + size + 8) + 'px'; brace.style.top = ry + 'px';
      brace.firstChild.textContent = 'ზედმეტი: ' + d;
      brace.classList.toggle('on', (lvl >= 2 && lvl < 4) && d > 0);
      // გამყოფი ხაზი შუაში
      cut.style.left = (sx(gaveFrom) - (gap - size) / 2 - 2) + 'px'; cut.style.top = (ROW_Y[big] - 6) + 'px'; cut.style.height = (TRAY_H + 12) + 'px';
      cut.classList.toggle('on', lvl >= 3 && lvl < 4 && !odd);
      // მრიცხველები
      var ca = A, cb = B; if (moved) { ca = eq; cb = eq; }
      setCnt('a', ca, animate && moved && lvl === 4); setCnt('b', cb, animate && moved && lvl === 4);
      // შედეგი
      res.innerHTML = st === 'equal' ? 'პასუხი: <em>0</em>' : '';
      res.classList.toggle('on', st === 'equal');
      // შემაჯამებელი ფორმულა — თითო რიცხვის ქვეშ წერია, რას ნიშნავს
      if (lvl === 5) {
        var t = function (v, cap, cls) { return '<span class="kx-t ' + (cls || '') + '"><b>' + v + '</b><small>' + cap + '</small></span>'; };
        sumEl.innerHTML = '<div class="kx-f">' + t('(', '') + t(hiN, esc(dat(nHi)) + ' ' + esc(item), big === 'a' ? 'pa' : 'pb') + t('−', '') + t(loN, esc(dat(nLo)) + ' ' + esc(item), big === 'a' ? 'pb' : 'pa') + t(')', '') +
          t('÷ 2', 'ნახევარი', 'hf') + t('=', '') + t(half, 'რამდენი უნდა მისცეს', 'ans') + '</div>' +
          '<div class="kx-f-note"><b>' + hiN + ' − ' + loN + ' = ' + d + '</b> — ზედმეტი · <b>' + d + ' ÷ 2 = ' + half + '</b> — ზედმეტის ნახევარი</div>';
        sumEl.classList.add('on');
      } else { sumEl.classList.remove('on'); sumEl.innerHTML = ''; }
      // მელა: მიცემისას მიდის ზედმეტთან და მოაქვს
      foxEl.style.transition = animate ? '' : 'none';
      if (lvl === 4 && animate) {
        // მელა ჩამოდის რიგებს შორის, გასაცემ ფორთოხლებთან
        foxEl.style.transition = 'none'; foxEl.style.transform = ''; var fr = foxEl.getBoundingClientRect(), sr = stage.getBoundingClientRect(); void foxEl.offsetWidth; foxEl.style.transition = '';
        var fx = sr.left + sx(gaveFrom) + (half * gap) / 2 - fr.left - fr.width / 2, fy = sr.top + (ROW_Y.a + TRAY_H + ROW_Y.b) / 2 - fr.top - fr.height / 2;
        foxEl.style.transform = 'translate(' + fx + 'px,' + fy + 'px) scale(.6)';
        setTimeout(function () { foxEl.classList.remove('hop'); void foxEl.offsetWidth; foxEl.classList.add('hop'); }, 500);
        setTimeout(function () { if (cur === k) foxEl.style.transform = ''; }, 900 + half * 260 + 700);
      } else foxEl.style.transform = '';
      if (!animate) { void foxEl.offsetWidth; foxEl.style.transition = ''; }
    }
    function setCnt(row, n, anim) {
      var el = cnt[row];
      if (anim) setTimeout(function () { el.textContent = n; el.classList.add('pop'); setTimeout(function () { el.classList.remove('pop'); }, 300); }, 900 + half * 260 + 400);
      else el.textContent = n;
    }

    // ── მელას ლაპარაკი (ბეჭდვით) ──
    var typeT = null;
    function say(html, instant, done) {
      clearInterval(typeT); foxEl.classList.remove('talk');
      if (instant) { bub.innerHTML = html; done && done(); return; }
      // ტეგებს ვტოვებთ მთლიანად, ტექსტს — ასო-ასო
      var parts = html.split(/(<[^>]+>)/), out = '', pi = 0, ci = 0;
      foxEl.classList.add('talk');
      typeT = setInterval(function () {
        while (pi < parts.length && (parts[pi].charAt(0) === '<' || ci >= parts[pi].length)) { if (parts[pi].charAt(0) === '<') out += parts[pi]; pi++; ci = 0; }
        if (pi >= parts.length) { clearInterval(typeT); bub.innerHTML = out; foxEl.classList.remove('talk'); done && done(); return; }
        out += parts[pi].charAt(ci++);
        bub.innerHTML = out + '<span class="kx-cur"></span>';
      }, 32);
    }
    function plainLen(h) { return h.replace(/<[^>]+>/g, '').length; }

    // ── მართვა: ავტომატური სვლა + ღილაკები ──
    var cur = -1, playing = true, autoT = null, dotT = null, t0 = 0, dur = 0;
    var DUR_EXTRA = { count: (A + B) * 140 + 900, pairs: loN * 120 + 800, extra: 800, split: 900, give: 900 + half * 260 + 1200, done: 1000, odd: 600, equal: 800 };
    steps.forEach(function (s, i) { var b = document.createElement('button'); b.className = 'kx-dot'; b.innerHTML = '<i></i>'; b.title = 'ნაბიჯი ' + (i + 1); b.onclick = function () { go(i, false); }; dots.appendChild(b); });

    function go(k, fromAuto) {
      if (k < 0 || k >= steps.length) return;
      clearTimeout(autoT); cancelAnimationFrame(dotT);
      var anim = fromAuto || k === cur + 1; // წინ ერთი ნაბიჯი — ანიმაციით; უკან/გადახტომა — მყისიერად
      cur = k;
      layout(k, anim);
      // „ნაჩვენები“ — თუ გადავხტით, წინა ნაბიჯების ბოლო მდგომარეობა უკვე სწორია (layout დეტერმინისტულია)
      say(steps[k].say, !anim);
      [].forEach.call(dots.children, function (d, i) { d.className = 'kx-dot' + (i < k ? ' done' : i === k ? ' cur' : ''); d.firstChild.style.width = i < k ? '100%' : '0'; });
      kx.querySelector('[data-k=prev]').disabled = k === 0;
      kx.querySelector('[data-k=next]').disabled = k === steps.length - 1;
      dur = Math.max(plainLen(steps[k].say) * 32, DUR_EXTRA[steps[k].st] || 800) + 2200; // + კითხვის დრო
      t0 = performance.now();
      if (playing) schedule();
      else dots.children[k].firstChild.style.width = '0';
    }
    function schedule() {
      clearTimeout(autoT); cancelAnimationFrame(dotT);
      var left = Math.max(0, dur - (performance.now() - t0));
      if (cur >= steps.length - 1) { dots.children[cur].firstChild.style.width = '100%'; setPlaying(false, true); return; }
      autoT = setTimeout(function () { go(cur + 1, true); }, left);
      (function tick() { var p = Math.min(1, (performance.now() - t0) / dur); dots.children[cur].firstChild.style.width = (p * 100) + '%'; if (p < 1 && playing) dotT = requestAnimationFrame(tick); })();
    }
    var pausedAt = 0;
    function setPlaying(p, ended) {
      playing = p; playBtn.textContent = p ? '❚❚' : (ended ? '⟲' : '▶'); playBtn.title = p ? 'პაუზა' : (ended ? 'კიდევ ერთხელ' : 'გაგრძელება');
      if (!p) { pausedAt = performance.now() - t0; clearTimeout(autoT); cancelAnimationFrame(dotT); }
    }
    kx.querySelector('.kx-bar').addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-k]'); if (!b) return;
      var k = b.dataset.k;
      if (k === 'restart') { setPlaying(true); go(0, true); }
      else if (k === 'prev') { setPlaying(false); go(cur - 1, false); }
      else if (k === 'next') { setPlaying(false); go(cur + 1, true); }
      else if (k === 'play') {
        if (playing) setPlaying(false);
        else if (cur >= steps.length - 1) { setPlaying(true); go(0, true); }
        else { setPlaying(true); t0 = performance.now() - pausedAt; schedule(); }
      }
    });
    function onResize() { if (!root.isConnected) { window.removeEventListener('resize', onResize); return; } if (cur >= 0) layout(cur, false); }
    window.addEventListener('resize', onResize);

    setTimeout(function () { go(0, true); }, 300);
    return { destroy: function () { clearTimeout(autoT); clearInterval(typeT); cancelAnimationFrame(dotT); window.removeEventListener('resize', onResize); root.innerHTML = ''; } };
  }

  /* KSExplain.equalizeBack — „A-მ B-ს G მისცა და თანაბრად აქვთ. რამდენი ჰქონდა B-ს?“
     პასუხი: A − G − G. ანიმაცია: მიცემა → თანაბარი → საჩუქრის ჩამოკლება. */
  function equalizeBack(root, o) {
    var A = Math.max(0, Math.min(20, o.a | 0)), G = Math.max(0, Math.min(20, o.g | 0));
    var nA = o.nameA || 'პირველი', nB = o.nameB || 'მეორე', item = o.item || 'ბურთი';
    var after = A - G, orig = A - 2 * G, bad = G < 1 || orig < 0;

    var steps = [];
    steps.push({ say: '<b>' + esc(dat(nA)) + '</b> აქვს <b>' + A + '</b> ' + esc(item) + '. ' + esc(dat(nB)) + ' რამდენი აქვს — <b>არ ვიცით</b>. მოდი, გავიგოთ!', st: 'count' });
    if (bad) {
      steps.push({ say: 'ჰმ... ' + esc(nA) + ' ' + A + '-დან ' + G + '-ს რომ მისცემს, ' + after + ' დარჩება — და ' + esc(nB) + 'ს ამაზე მეტი ექნება. ასე თანაბრად ვერ იქნებიან!', st: 'bad' });
    } else {
      steps.push({ say: esc(nA) + ' ' + esc(dat(nB)) + ' აძლევს <b>' + G + '</b> ' + esc(item) + '. ' + esc(dat(nA)) + ' დარჩა ' + A + ' − ' + G + ' = <b>' + after + '</b>.', st: 'give' });
      steps.push({ say: 'ახლა მათ <b>თანაბარი</b> აქვთ! ესე იგი ' + esc(dat(nB)) + 'ც ახლა <b>' + after + '</b> აქვს.', st: 'equal' });
      steps.push({ say: 'მაგრამ ამ ' + after + '-დან <b>' + G + '</b> ' + esc(nA) + 'მ აჩუქა. მოვაკლოთ და ვნახოთ, რამდენი ჰქონდა თავიდან: ' + after + ' − ' + G + ' = <b>' + orig + '</b>.', st: 'back' });
      steps.push({ say: 'ესე იგი, ' + esc(dat(nB)) + ' თავიდან ჰქონდა <b>' + orig + '</b> ' + esc(item) + '. მიცემული რიცხვი ორჯერ აკლდება: ერთხელ ' + esc(dat(nA)) + ' დააკლდა, მეორედ ' + esc(dat(nB)) + ' მოემატა.', st: 'done' });
    }

    root.innerHTML =
      '<div class="kx">' +
      (o.question ? '<div class="kx-q">' + esc(o.question) + '</div>' : '') +
      '<div class="kx-top"><div class="kx-fox">' + FOX + '</div><div class="kx-bub" aria-live="polite"></div></div>' +
      '<div class="kx-stage"></div>' +
      '<div class="kx-sum"></div>' +
      '<div class="kx-bar">' +
      '<button class="kx-btn" data-k="restart" title="თავიდან">⟲</button>' +
      '<button class="kx-btn" data-k="prev" title="წინა">◀</button>' +
      '<button class="kx-btn main" data-k="play" title="პაუზა">❚❚</button>' +
      '<button class="kx-btn" data-k="next" title="შემდეგი">▶</button>' +
      '<div class="kx-dots"></div></div></div>';

    var kx = root.querySelector('.kx'), stage = kx.querySelector('.kx-stage'), bub = kx.querySelector('.kx-bub'),
        foxEl = kx.querySelector('.kx-fox'), sumEl = kx.querySelector('.kx-sum'), dots = kx.querySelector('.kx-dots'), playBtn = kx.querySelector('[data-k=play]');

    var ROW_Y = { a: 22, b: 136 }, TRAY_H = 64;
    function kid(key, name, n, color) {
      var k = document.createElement('div'); k.className = 'kx-kid'; k.style.top = (ROW_Y[key] - 4) + 'px';
      k.innerHTML = '<div class="kx-av" style="background:' + color + '">' + esc(name.charAt(0)) + '</div><div class="kx-nm">' + esc(name) + '</div><div class="kx-cnt">' + n + '</div>';
      stage.appendChild(k);
      var t = document.createElement('div'); t.className = 'kx-tray'; t.style.top = ROW_Y[key] + 'px'; stage.appendChild(t);
      return k.querySelector('.kx-cnt');
    }
    var cnt = { a: kid('a', nA, A, '#8B6CF6'), b: kid('b', nB, '?', '#24ABBF') };

    var maxN = Math.max(A, 1) + 2, W, gap, size, x0; // +2 — „?“ ყუთისთვის ადგილი
    function geom() { var tray = stage.querySelector('.kx-tray'); W = tray.offsetWidth; x0 = tray.offsetLeft; gap = Math.min(46, (W - 16) / maxN); size = Math.max(14, Math.min(34, gap - 5)); }
    geom();
    function sx(i) { return x0 + 8 + i * gap + (gap - size) / 2; }
    function sy(row) { return ROW_Y[row] + (TRAY_H - size) / 2; }

    var cols = [];
    for (var i = 0; i < Math.max(A, 1); i++) { var c = document.createElement('div'); c.className = 'kx-col'; stage.appendChild(c); cols.push(c); }
    var qbox = document.createElement('div'); qbox.className = 'kx-qbox'; qbox.textContent = '?'; stage.appendChild(qbox);
    var brace = document.createElement('div'); brace.className = 'kx-brace'; brace.innerHTML = '<span></span>'; stage.appendChild(brace);
    var brace2 = document.createElement('div'); brace2.className = 'kx-brace blue'; brace2.innerHTML = '<span></span>'; stage.appendChild(brace2);

    // ბურთები: giver — A ცალი; საჩუქარი = ბოლო G; მიმღების საკუთარი — orig ცალი („?“-ში დამალული)
    var balls = [];
    function mk(kind, n) { for (var i = 0; i < n; i++) { var e = document.createElement('div'); e.className = 'kx-o'; e.innerHTML = '<span class="kx-n"></span>'; stage.appendChild(e); balls.push({ el: e, kind: kind, i: i }); } }
    if (!bad) { mk('keep', after); mk('gift', G); mk('own', orig); } else mk('keep', A);

    function layout(k, animate) {
      geom();
      var st = steps[k].st, lvl = { count: 0, bad: 0, give: 1, equal: 2, back: 3, done: 4 }[st];
      var qw = 2 * gap - 6; // „?“ ყუთის სიგანე
      qbox.style.left = (x0 + 8) + 'px'; qbox.style.top = (ROW_Y.b + 6) + 'px'; qbox.style.width = qw + 'px'; qbox.style.height = (TRAY_H - 12) + 'px';
      qbox.classList.toggle('on', lvl < 2);

      balls.forEach(function (b) {
        var e = b.el, row = 'a', slot = b.i, cls = [], delay = 0, hidden = false;
        if (b.kind === 'gift') slot = after + b.i;
        if (b.kind === 'own') { row = 'b'; slot = b.i; hidden = lvl < 2; }
        if (b.kind === 'gift' && lvl >= 1) {
          row = 'b';
          slot = lvl === 1 ? 2 + b.i : orig + b.i; // ჯერ „?“-ის გვერდით, მერე თავის ადგილას
          if (lvl === 1 && animate) { delay = 700 + b.i * 260; cls.push('fly'); }
        }
        if (b.kind === 'gift' && lvl >= 1 && lvl <= 2) cls.push('give');
        if (b.kind === 'gift' && lvl >= 3) cls.push('ghost');
        if (b.kind === 'own' && lvl >= 3) cls.push('orig', 'num');
        if (lvl === 2 && slot < after) cls.push('pair');
        if (k === 0 && animate && row === 'a') { cls.push('num'); delay = b.i * 140; }
        if (lvl === 4 && b.kind !== 'gift') cls.push('dance');
        if (hidden) cls.push('hidden');
        e.className = 'kx-o ' + cls.join(' ');
        e.firstChild.textContent = b.kind === 'own' ? (b.i + 1) : (b.kind === 'keep' ? b.i + 1 : after + b.i + 1);
        e.style.width = e.style.height = size + 'px';
        if (lvl === 2 && b.kind === 'own' && animate) delay = 300 + b.i * 150;
        e.style.transitionDelay = animate ? delay + 'ms' : '0ms';
        if (!animate) e.style.transition = 'none';
        e.style.left = sx(slot) + 'px'; e.style.top = sy(row) + 'px';
        if (k === 0 && animate && row === 'a') { e.classList.add('hidden'); (function (el) { setTimeout(function () { el.classList.remove('hidden'); }, 30); setTimeout(function () { el.classList.remove('num'); }, 3500); })(e); }
        if (!animate) { void e.offsetWidth; e.style.transition = ''; }
      });

      cols.forEach(function (c, i) {
        c.style.left = (sx(i) - 4) + 'px'; c.style.width = (size + 8) + 'px';
        c.style.top = (ROW_Y.a + 4) + 'px'; c.style.height = (ROW_Y.b + TRAY_H - ROW_Y.a - 8) + 'px';
        c.style.transitionDelay = animate ? (i * 100) + 'ms' : '0ms';
        c.classList.toggle('on', !bad && lvl === 2 && i < after);
      });
      // ფრჩხილები: საჩუქარი (წითელი) და თავიდან ჰქონდა (ლურჯი)
      var by = sy('b') + size + 6;
      brace.style.left = (sx(orig) - 4) + 'px'; brace.style.width = (sx(after - 1) - sx(orig) + size + 8) + 'px'; brace.style.top = by + 'px';
      brace.firstChild.textContent = 'მიიღო: ' + G;
      brace.classList.toggle('on', !bad && lvl === 3);
      brace2.style.left = (sx(0) - 4) + 'px'; brace2.style.width = Math.max(size + 8, sx(Math.max(orig - 1, 0)) - sx(0) + size + 8) + 'px'; brace2.style.top = by + 'px';
      brace2.firstChild.textContent = 'ჰქონდა: ' + orig;
      brace2.classList.toggle('on', !bad && lvl === 3 && orig > 0);

      // მრიცხველები
      var ca = lvl >= 1 ? after : A, cb = lvl === 0 ? '?' : (lvl === 1 ? '?+' + G : (lvl === 2 ? after : orig));
      if (animate && lvl === 1) setTimeout(function () { if (cur === k) { cnt.a.textContent = ca; cnt.b.textContent = cb; pop(cnt.a); pop(cnt.b); } }, 900 + G * 260 + 300);
      else { cnt.a.textContent = ca; cnt.b.textContent = cb; if (animate && lvl >= 2) pop(cnt.b); }

      if (lvl === 4) {
        var t = function (v, cap, cls) { return '<span class="kx-t ' + (cls || '') + '"><b>' + v + '</b><small>' + cap + '</small></span>'; };
        sumEl.innerHTML = '<div class="kx-f">' + t(A, esc(dat(nA)) + ' ჰქონდა', 'pa') + t('− ' + G, 'მისცა', 'hf') + t('=', '') + t(after, 'ახლა ორივეს') +
          t('− ' + G, esc(nB) + 'მ მიიღო', 'hf') + t('=', '') + t(orig, esc(dat(nB)) + ' ჰქონდა', 'ans') + '</div>' +
          '<div class="kx-f-note">მოკლედ: <b>' + A + ' − ' + G + ' − ' + G + ' = ' + orig + '</b> ანუ <b>' + A + ' − 2 × ' + G + ' = ' + orig + '</b></div>';
        sumEl.classList.add('on');
      } else { sumEl.classList.remove('on'); sumEl.innerHTML = ''; }

      // მელა საჩუქრის მიტანისას ჩამოდის რიგებს შორის
      foxEl.style.transition = animate ? '' : 'none';
      if (lvl === 1 && animate) {
        foxEl.style.transition = 'none'; foxEl.style.transform = ''; var fr = foxEl.getBoundingClientRect(), sr = stage.getBoundingClientRect(); void foxEl.offsetWidth; foxEl.style.transition = '';
        var fx = sr.left + sx(after) + (G * gap) / 2 - fr.left - fr.width / 2, fy = sr.top + (ROW_Y.a + TRAY_H + ROW_Y.b) / 2 - fr.top - fr.height / 2;
        foxEl.style.transform = 'translate(' + fx + 'px,' + fy + 'px) scale(.6)';
        setTimeout(function () { foxEl.classList.remove('hop'); void foxEl.offsetWidth; foxEl.classList.add('hop'); }, 500);
        setTimeout(function () { if (cur === k) foxEl.style.transform = ''; }, 900 + G * 260 + 700);
      } else foxEl.style.transform = '';
      if (!animate) { void foxEl.offsetWidth; foxEl.style.transition = ''; }
    }
    function pop(el) { el.classList.add('pop'); setTimeout(function () { el.classList.remove('pop'); }, 300); }

    var typeT = null;
    function say(html, instant) {
      clearInterval(typeT); foxEl.classList.remove('talk');
      if (instant) { bub.innerHTML = html; return; }
      var parts = html.split(/(<[^>]+>)/), out = '', pi = 0, ci = 0;
      foxEl.classList.add('talk');
      typeT = setInterval(function () {
        while (pi < parts.length && (parts[pi].charAt(0) === '<' || ci >= parts[pi].length)) { if (parts[pi].charAt(0) === '<') out += parts[pi]; pi++; ci = 0; }
        if (pi >= parts.length) { clearInterval(typeT); bub.innerHTML = out; foxEl.classList.remove('talk'); return; }
        out += parts[pi].charAt(ci++);
        bub.innerHTML = out + '<span class="kx-cur"></span>';
      }, 32);
    }
    function plainLen(h) { return h.replace(/<[^>]+>/g, '').length; }

    var cur = -1, playing = true, autoT = null, dotT = null, t0 = 0, dur = 0, pausedAt = 0;
    var DUR_EXTRA = { count: A * 140 + 900, give: 900 + G * 260 + 1200, equal: orig * 150 + 1200, back: 1000, done: 1000, bad: 600 };
    steps.forEach(function (s, i) { var b = document.createElement('button'); b.className = 'kx-dot'; b.innerHTML = '<i></i>'; b.title = 'ნაბიჯი ' + (i + 1); b.onclick = function () { go(i, false); }; dots.appendChild(b); });
    function go(k, fromAuto) {
      if (k < 0 || k >= steps.length) return;
      clearTimeout(autoT); cancelAnimationFrame(dotT);
      var anim = fromAuto || k === cur + 1;
      cur = k; layout(k, anim); say(steps[k].say, !anim);
      [].forEach.call(dots.children, function (d, i) { d.className = 'kx-dot' + (i < k ? ' done' : i === k ? ' cur' : ''); d.firstChild.style.width = i < k ? '100%' : '0'; });
      kx.querySelector('[data-k=prev]').disabled = k === 0;
      kx.querySelector('[data-k=next]').disabled = k === steps.length - 1;
      dur = Math.max(plainLen(steps[k].say) * 32, DUR_EXTRA[steps[k].st] || 800) + 2200;
      t0 = performance.now();
      if (playing) schedule(); else dots.children[k].firstChild.style.width = '0';
    }
    function schedule() {
      clearTimeout(autoT); cancelAnimationFrame(dotT);
      var left = Math.max(0, dur - (performance.now() - t0));
      if (cur >= steps.length - 1) { dots.children[cur].firstChild.style.width = '100%'; setPlaying(false, true); return; }
      autoT = setTimeout(function () { go(cur + 1, true); }, left);
      (function tick() { var p = Math.min(1, (performance.now() - t0) / dur); dots.children[cur].firstChild.style.width = (p * 100) + '%'; if (p < 1 && playing) dotT = requestAnimationFrame(tick); })();
    }
    function setPlaying(p, ended) {
      playing = p; playBtn.textContent = p ? '❚❚' : (ended ? '⟲' : '▶'); playBtn.title = p ? 'პაუზა' : (ended ? 'კიდევ ერთხელ' : 'გაგრძელება');
      if (!p) { pausedAt = performance.now() - t0; clearTimeout(autoT); cancelAnimationFrame(dotT); }
    }
    kx.querySelector('.kx-bar').addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-k]'); if (!b) return;
      var k = b.dataset.k;
      if (k === 'restart') { setPlaying(true); go(0, true); }
      else if (k === 'prev') { setPlaying(false); go(cur - 1, false); }
      else if (k === 'next') { setPlaying(false); go(cur + 1, true); }
      else if (k === 'play') {
        if (playing) setPlaying(false);
        else if (cur >= steps.length - 1) { setPlaying(true); go(0, true); }
        else { setPlaying(true); t0 = performance.now() - pausedAt; schedule(); }
      }
    });
    function onResize() { if (!root.isConnected) { window.removeEventListener('resize', onResize); return; } if (cur >= 0) layout(cur, false); }
    window.addEventListener('resize', onResize);
    setTimeout(function () { go(0, true); }, 300);
    return { destroy: function () { clearTimeout(autoT); clearInterval(typeT); cancelAnimationFrame(dotT); window.removeEventListener('resize', onResize); root.innerHTML = ''; } };
  }

  // run(root, {type, params, question}) — params იგივეა, რაც ადმინში (name_a, a, name_b, b, item)
  function run(root, cfg) {
    var p = (cfg && cfg.params) || {};
    if (cfg.type === 'equalize') return equalize(root, { a: p.a, b: p.b, nameA: p.name_a, nameB: p.name_b, item: p.item, question: cfg.question });
    if (cfg.type === 'equalize_back') return equalizeBack(root, { a: p.a, g: p.g, nameA: p.name_a, nameB: p.name_b, item: p.item, question: cfg.question });
    root.innerHTML = ''; return { destroy: function () {} };
  }
  window.KSExplain = { equalize: equalize, equalizeBack: equalizeBack, run: run };
})();


// ფანჯარაში გახსნა: KSExplain.open({type, params, question})
(function () {
  window.KSExplain.open = function (cfg) {
    var m = document.createElement('div'); m.className = 'kx-modal';
    m.innerHTML = '<div class="kx-modal-in" role="dialog" aria-modal="true" aria-label="მელა გიხსნის"><button type="button" class="kx-modal-x" aria-label="დახურვა">✕</button><div class="kx-modal-body"></div></div>';
    document.body.appendChild(m);
    var inst = window.KSExplain.run(m.querySelector('.kx-modal-body'), cfg);
    function close() { inst && inst.destroy(); m.remove(); document.removeEventListener('keydown', onKey); }
    function onKey(e) { if (e.key === 'Escape') close(); }
    m.querySelector('.kx-modal-x').onclick = close;
    m.addEventListener('click', function (e) { if (e.target === m) close(); });
    document.addEventListener('keydown', onKey);
    return { close: close };
  };
})();
</script>
@endonce
