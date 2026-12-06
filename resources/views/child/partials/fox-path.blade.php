{{-- მელიას ბილიკი: ცა, ბალახი და მოკლაკნილი ბილიკი — ქვები = კითხვები (გავლილი — სავსე ✓, დარჩენილი — ცარიელი რგოლი),
     მელია მიმდინარე ქვაზე დგას და ხტება. გამოყენება: <div class="fp" id="..."></div> + KsFoxPath(el, {onPick}).update(states, cur, label)
     states: [true|false...] (პასუხგაცემული?). ერთხელ იტვირთება (ტესტი, დამდგენი ტესტი). --}}
@once
<style>
.fp { position: relative; height: var(--fp-h, 178px); border-radius: 28px; overflow: hidden; user-select: none; -webkit-user-select: none;
    background: linear-gradient(180deg, #BDE7FF 0%, #E3F5FF 62%, #FFF6EC 62%); }
.fp svg.fp-bg { position: absolute; inset: 0; width: 100%; height: 100%; }
.fp-stone { position: absolute; width: var(--s, 26px); height: var(--s, 26px); margin: calc(var(--s, 26px) / -2) 0 0 calc(var(--s, 26px) / -2); border-radius: 50%;
    background: #fff; border: 4px solid #E2590F; box-sizing: border-box; padding: 0; cursor: pointer; z-index: 2;
    box-shadow: 0 3px 0 rgba(122, 58, 6, .25); transition: background .25s, transform .25s; }
.ks-fitting, .ks-fitting * { transition: none !important; animation: none !important; }
.fp-stone.done { background: #E2590F; }
.fp-stone.done::after { content: ''; position: absolute; left: 30%; top: 12%; width: 24%; height: 46%; border: solid #fff; border-width: 0 3px 3px 0; transform: rotate(45deg); }
.fp-stone.now { transform: scale(1.25); box-shadow: 0 0 0 5px rgba(255, 255, 255, .7), 0 3px 0 rgba(122, 58, 6, .25); }
.fp-stone:focus-visible { outline: 3px solid #2B2622; outline-offset: 3px; }
.fp-stone[disabled] { cursor: default; }
.fp-fox { position: absolute; width: 58px; height: 58px; margin: -78px 0 0 -29px; z-index: 3; pointer-events: none;
    transition: left .5s cubic-bezier(.4, 0, .2, 1), top .5s cubic-bezier(.4, 0, .2, 1); }
.fp-fox.hop svg { animation: fpHop .5s ease; }
@keyframes fpHop { 0% { transform: translateY(0); } 45% { transform: translateY(-26px) rotate(-6deg); } 100% { transform: translateY(0); } }
.fp-lbl { position: absolute; left: 16px; top: 12px; z-index: 4; background: rgba(255, 255, 255, .85); border-radius: 99px; padding: 5px 12px;
    font-size: 13px; font-weight: 900; color: #2B2622; }
.fp-cheer { position: absolute; z-index: 5; transform: translate(-50%, -100%); margin-top: -86px; background: #fff; border-radius: 14px; padding: 5px 10px;
    font-size: 12.5px; font-weight: 900; color: #C24A0A; white-space: nowrap; box-shadow: 0 3px 0 rgba(0, 0, 0, .08); animation: fpCheer 2.2s ease forwards; }
@keyframes fpCheer { 0% { opacity: 0; } 10%, 80% { opacity: 1; } 100% { opacity: 0; } }
@media (min-width: 900px) { .fp { height: var(--fp-h, 210px); border-radius: 30px; } .fp-fox { width: 70px; height: 70px; margin: -92px 0 0 -35px; } }
@media (prefers-reduced-motion: reduce) { .fp-fox { transition: none; } .fp-fox.hop svg { animation: none; } }
</style>
<script>
/**
 * KsFit — გვერდი არ უნდა ისქროლებოდეს: ყუთი ეკრანის სიმაღლეზე ზუსტად ეტევა (ბავშვის ქვედა მენიუს გათვალისწინებით),
 * მიმდინარე ბარათი კი, თუ კითხვა დიდია, ტექსტს და ღილაკებს ამცირებს (--qs), ბოლო შემთხვევაში — ბარათის შიგნით სქროლი.
 */
window.KsFit = function (box, getCard) {
    var lastRes = null;
    // ეკრანის ქვედა კიდეზე მიმაგრებული მენიუ (ბავშვის ტაბები ან სხვა) — მის ზემოთ უნდა დავეტიოთ
    function reserved() {
        var max = 0, seen = [];
        [.25, .5, .75].forEach(function (fx) {
            var els = document.elementsFromPoint ? document.elementsFromPoint(window.innerWidth * fx, window.innerHeight - 3) : [];
            els.forEach(function (el) {
                for (var n = el; n && n !== document.body; n = n.parentElement) {
                    if (seen.indexOf(n) >= 0 || box.contains(n) || n.contains(box)) break;
                    seen.push(n);
                    var cs = getComputedStyle(n);
                    if ((cs.position === 'fixed' || cs.position === 'sticky') && cs.display !== 'none' && cs.visibility !== 'hidden') {
                        var r = n.getBoundingClientRect();
                        if (r.bottom >= window.innerHeight - 4 && r.height < window.innerHeight / 2) max = Math.max(max, window.innerHeight - r.top);
                        break;
                    }
                }
            });
        });
        return Math.round(max) + (max ? 8 : 14);
    }
    function run() {
        if (window.scrollY) window.scrollTo(0, 0);
        var top = box.getBoundingClientRect().top + window.scrollY, res = reserved();
        lastRes = res;
        // ყუთის ქვედა კიდე = ეკრანის ქვედა კიდე (ქვედა მენიუს ზემოთ) — ქვედა ღილაკები ყოველთვის ჩანს
        document.documentElement.style.setProperty('--ks-res', res + 'px');
        box.style.height = Math.max(300, window.innerHeight - top - res) + 'px';
        var c = getCard && getCard();
        if (!c) return;
        // ჯერ პასუხის ღილაკები პატარავდება (--qs, ~0.65-მდე), ტექსტი ნაკლებად (--qt, 0.8-მდე) — რომ წაკითხვადი დარჩეს
        function set(s) { c.style.setProperty('--qs', s.toFixed(2)); c.style.setProperty('--qt', Math.max(.8, 1 - (1 - s) * .4).toFixed(2)); }
        // გაზომვისას ანიმაციები (transition) გამორთულია — თორემ ზომა ძველი ჩანს და ზედმეტად პატარავდება
        c.classList.add('ks-fitting');
        c.style.overflowY = 'hidden';
        var s = 1; set(s);
        while (c.scrollHeight > c.clientHeight + 1 && s > .66) { s -= .04; set(s); }   // ღილაკები ძალიან არ პატარავდება — დანარჩენი ბარათის შიგნით ისქროლება
        if (c.scrollHeight > c.clientHeight + 1) c.style.overflowY = 'auto';
        void c.offsetHeight;
        c.classList.remove('ks-fitting');
    }
    var t; window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(run, 120); });
    // პირველ ჩატვირთვაზე ზედა ნაწილი (შრიფტები, ზედა ზოლი, სურათები) შეიძლება მოგვიანებით გაიზარდოს —
    // მაშინ ყუთი ეკრანს ქვემოთ გადიოდა და ქვედა ღილაკები („გამოტოვება“) აღარ ჩანდა. ხელახლა ვზომავთ.
    // ქვედა მენიუ გვერდის ბოლოშია და პირველი გაზომვისას ჯერ არ არსებობს — ამიტომ მის სიმაღლესაც ვამოწმებთ
    var lastTop = null;
    function recheck() {
        var top = Math.round(box.getBoundingClientRect().top + window.scrollY);
        var bottom = box.getBoundingClientRect().bottom;
        if (top !== lastTop || reserved() !== lastRes || bottom > window.innerHeight + 1) { lastTop = top; run(); }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', recheck);
    window.addEventListener('load', recheck);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(recheck);
    [150, 500, 1200].forEach(function (ms) { setTimeout(recheck, ms); });
    if (window.ResizeObserver) {
        var rt; new ResizeObserver(function () { clearTimeout(rt); rt = setTimeout(recheck, 80); }).observe(document.body);
    }
    return function () { run(); lastTop = Math.round(box.getBoundingClientRect().top + window.scrollY); };
};
window.KsFoxPath = function (el, opts) {
    opts = opts || {};
    var FOX = '<svg width="100%" height="100%" viewBox="0 0 120 120" aria-hidden="true"><path d="M22 18 L48 40 L26 56 Z" fill="#F26B1D"/><path d="M98 18 L72 40 L94 56 Z" fill="#F26B1D"/><path d="M28 26 L42 40 L30 48 Z" fill="#FFD9BF"/><path d="M92 26 L78 40 L90 48 Z" fill="#FFD9BF"/><ellipse cx="60" cy="66" rx="40" ry="36" fill="#F26B1D"/><path d="M20 70 Q40 66 60 86 Q80 66 100 70 Q96 100 60 104 Q24 100 20 70 Z" fill="#FFFFFF"/><circle cx="45" cy="62" r="6" fill="#1D1A17"/><circle cx="75" cy="62" r="6" fill="#1D1A17"/><circle cx="47" cy="60" r="2" fill="#FFFFFF"/><circle cx="77" cy="60" r="2" fill="#FFFFFF"/><ellipse cx="60" cy="82" rx="6" ry="4.5" fill="#1D1A17"/><path d="M52 92 Q60 98 68 92" stroke="#1D1A17" stroke-width="3" fill="none" stroke-linecap="round"/></svg>';
    var states = [], cur = 0, label = '', fox = null, pts = [], lastCur = -1;
    function geom() {
        var w = el.clientWidth || 360, h = el.clientHeight || 178, n = Math.max(1, states.length);
        var pad = Math.max(26, Math.min(50, w * .07)), base = h * .66, amp = Math.min(22, h * .12);
        pts = [];
        for (var i = 0; i < n; i++) {
            var x = n === 1 ? w / 2 : pad + (w - 2 * pad) * i / (n - 1);
            pts.push([x, base + Math.sin(i * 1.25 + .6) * amp]);
        }
        return { w: w, h: h };
    }
    function draw() {
        var g = geom(), n = pts.length, s = n > 16 ? 18 : (n > 11 ? 22 : 26);
        var d = 'M' + pts[0][0] + ' ' + pts[0][1];
        for (var i = 1; i < n; i++) { var mx = (pts[i - 1][0] + pts[i][0]) / 2; d += ' C' + mx + ' ' + pts[i - 1][1] + ' ' + mx + ' ' + pts[i][1] + ' ' + pts[i][0] + ' ' + pts[i][1]; }
        var done = '', di = 0;
        // გავლილი მონაკვეთი (ზედიზედ პასუხგაცემულამდე) — უფრო მუქი
        while (di < n - 1 && states[di] && states[di + 1]) di++;
        var hill = 'M0 ' + (g.h * .62) + ' Q' + g.w * .25 + ' ' + (g.h * .52) + ' ' + g.w * .5 + ' ' + (g.h * .6) + ' T' + g.w + ' ' + (g.h * .56) + ' L' + g.w + ' ' + g.h + ' L0 ' + g.h + 'Z';
        var html = '<svg class="fp-bg" viewBox="0 0 ' + g.w + ' ' + g.h + '" preserveAspectRatio="none" aria-hidden="true">'
            + '<circle cx="' + (g.w - 46) + '" cy="40" r="22" fill="#FFD84D"/>'
            + '<g fill="#fff" opacity=".9"><ellipse cx="' + g.w * .18 + '" cy="38" rx="34" ry="13"/><ellipse cx="' + (g.w * .18 + 26) + '" cy="30" rx="22" ry="13"/><ellipse cx="' + g.w * .55 + '" cy="52" rx="28" ry="10"/></g>'
            + '<path d="' + hill + '" fill="#A6DD8F"/>'
            + '<path d="' + d + '" stroke="#F6D2A8" stroke-width="16" fill="none" stroke-linecap="round"/>'
            + '<path d="' + d + '" stroke="#FFE7CC" stroke-width="5" fill="none" stroke-linecap="round" stroke-dasharray="2 12"/>'
            + '</svg>';
        el.innerHTML = html;
        if (label) { var lb = document.createElement('span'); lb.className = 'fp-lbl'; lb.textContent = label; el.appendChild(lb); }
        pts.forEach(function (p, i) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'fp-stone' + (states[i] ? ' done' : '') + (i === cur ? ' now' : '');
            b.style.cssText = 'left:' + p[0] + 'px;top:' + p[1] + 'px;--s:' + s + 'px';
            b.setAttribute('aria-label', 'კითხვა ' + (i + 1) + (states[i] ? ' — პასუხი გაცემულია' : ' — პასუხი არ არის'));
            if (i === cur) b.setAttribute('aria-current', 'step');
            if (opts.onPick) b.addEventListener('click', function () { opts.onPick(i); }); else b.disabled = true;
            el.appendChild(b);
        });
        fox = document.createElement('div');
        fox.className = 'fp-fox';
        fox.innerHTML = FOX;
        var p = pts[Math.min(cur, n - 1)];
        fox.style.left = p[0] + 'px'; fox.style.top = p[1] + 'px';
        el.appendChild(fox);
        el.style.setProperty('--fox-x', p[0] + 'px');
    }
    var api = {
        update: function (st, c, lbl) {
            var moved = lastCur !== -1 && c !== lastCur, from = pts[Math.min(lastCur, pts.length - 1)];
            states = st; cur = c; label = lbl || '';
            draw();
            if (moved && from) {
                // მელია წინა ქვიდან ახალზე ხტება
                var to = [fox.style.left, fox.style.top];
                fox.style.transition = 'none'; fox.style.left = from[0] + 'px'; fox.style.top = from[1] + 'px';
                void fox.offsetWidth;
                fox.style.transition = ''; fox.style.left = to[0]; fox.style.top = to[1];
                fox.classList.add('hop');
            }
            lastCur = c;
            if (opts.onMove) opts.onMove(pts[Math.min(cur, pts.length - 1)][0], el.clientWidth);
        },
        cheer: function (text) {
            var p = pts[Math.min(cur, pts.length - 1)]; if (!p) return;
            var c = document.createElement('div');
            c.className = 'fp-cheer'; c.textContent = text;
            c.style.left = Math.max(70, Math.min(el.clientWidth - 70, p[0])) + 'px'; c.style.top = p[1] + 'px';
            el.appendChild(c); setTimeout(function () { c.remove(); }, 2300);
        }
    };
    var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { if (states.length) { draw(); if (opts.onMove) opts.onMove(pts[Math.min(cur, pts.length - 1)][0], el.clientWidth); } }, 120); });
    return api;
};
</script>
@endonce
