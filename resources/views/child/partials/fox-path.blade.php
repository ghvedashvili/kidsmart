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
.fp-stone.miss { background: #F3E7DA; border-color: #D9B99A; }
.fp.fp-swap { animation: fpSwap .7s ease; }
@keyframes fpSwap { 0% { filter: brightness(1); } 40% { filter: brightness(1.6) saturate(.6); } 100% { filter: none; } }
.fp-scene { position: absolute; right: 14px; top: 12px; z-index: 4; background: rgba(255, 255, 255, .88); border-radius: 99px; padding: 5px 12px; font-size: 12px; font-weight: 900; color: #2B2622; max-width: 58%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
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
    font-size: 13.5px; font-weight: 900; color: #C24A0A; white-space: nowrap; box-shadow: 0 3px 0 rgba(0, 0, 0, .08); animation: fpCheer 2.2s ease forwards; }
@keyframes fpCheer { 0% { opacity: 0; } 10%, 80% { opacity: 1; } 100% { opacity: 0; } }
@media (min-width: 900px) { .fp { height: var(--fp-h, 210px); border-radius: 30px; } .fp-fox { width: 70px; height: 70px; margin: -92px 0 0 -35px; } }
@media (prefers-reduced-motion: reduce) { .fp-fox { transition: none; } .fp-fox.hop svg { animation: none; } }
</style>
<script>
/**
 * KsFit — გვერდი არ უნდა ისქროლებოდეს: ყუთი ეკრანის სიმაღლეზე ზუსტად ეტევა (ბავშვის ქვედა მენიუს გათვალისწინებით),
 * მიმდინარე ბარათი კი, თუ კითხვა დიდია, ტექსტს და ღილაკებს ამცირებს (--qs), ბოლო შემთხვევაში — ბარათის შიგნით სქროლი.
 */
/** დღის სცენა — ყოველდღე სხვა ფონი (0..6) */
window.KsDayScene = function () { var d = new Date(); return Math.floor((d.getTime() - d.getTimezoneOffset() * 60000) / 864e5) % 7; };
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
    var states = [], cur = 0, label = '', fox = null, pts = [], lastCur = -1, scene = ((opts.scene || 0) % 7 + 7) % 7;
    var tag = '';
    // ── 7 სცენა: ცა, მიწა, ბილიკი და მორთულობა (ყველაფერი SVG, ზომას ერგება) ──
    function svgScene(k, w, h) {
        var o = '', i, x;
        var hill = function (y1, y2, y3, col) { return '<path d="M0 ' + h * y1 + ' Q' + w * .25 + ' ' + h * y2 + ' ' + w * .5 + ' ' + h * y3 + ' T' + w + ' ' + h * (y1 - .04) + ' L' + w + ' ' + h + ' L0 ' + h + 'Z" fill="' + col + '"/>'; };
        var cloud = function (cx, cy, s, col) { return '<g fill="' + (col || '#fff') + '" opacity=".9"><ellipse cx="' + cx + '" cy="' + cy + '" rx="' + 34 * s + '" ry="' + 13 * s + '"/><ellipse cx="' + (cx + 24 * s) + '" cy="' + (cy - 8 * s) + '" rx="' + 22 * s + '" ry="' + 13 * s + '"/></g>'; };
        var sun = function (cx, cy, r, col) { return '<circle cx="' + cx + '" cy="' + cy + '" r="' + r + '" fill="' + (col || '#FFD84D') + '"/>'; };
        var pine = function (px, py, s, col) { return '<g fill="' + col + '"><path d="M' + px + ' ' + (py - 46 * s) + ' L' + (px + 18 * s) + ' ' + (py - 14 * s) + ' L' + (px - 18 * s) + ' ' + (py - 14 * s) + 'Z"/><path d="M' + px + ' ' + (py - 30 * s) + ' L' + (px + 22 * s) + ' ' + py + ' L' + (px - 22 * s) + ' ' + py + 'Z"/></g><rect x="' + (px - 3 * s) + '" y="' + py + '" width="' + 6 * s + '" height="' + 8 * s + '" fill="#7A4B2A"/>'; };
        var tree = function (px, py, s, col) { return '<rect x="' + (px - 3 * s) + '" y="' + (py - 12 * s) + '" width="' + 6 * s + '" height="' + 16 * s + '" fill="#8A5A34"/><circle cx="' + px + '" cy="' + (py - 24 * s) + '" r="' + 17 * s + '" fill="' + col + '"/>'; };
        switch (k) {
            case 0: // მდელო
                o = sun(w - 46, 40, 22) + cloud(w * .18, 38, 1) + cloud(w * .55, 52, .8) + hill(.62, .52, .6, '#A6DD8F');
                for (i = 0; i < 6; i++) { x = w * (.08 + i * .17); o += '<g fill="' + ['#FF7AA8', '#FFD84D', '#fff'][i % 3] + '"><circle cx="' + x + '" cy="' + (h * .92) + '" r="3.5"/></g>'; }
                break;
            case 1: // ტყე
                o = sun(w - 50, 36, 18, '#FFE58A') + hill(.58, .5, .56, '#5DAE63');
                for (i = 0; i < 9; i++) o += pine(w * (.04 + i * .12), h * (.6 + (i % 2) * .04), .9 + (i % 3) * .15, ['#2F7D4A', '#3B9158', '#24693D'][i % 3]);
                o += hill(.7, .64, .7, '#78C474');
                break;
            case 2: // ზღვა
                o = sun(w - 48, 38, 20) + cloud(w * .2, 34, .9) + '<rect x="0" y="' + h * .5 + '" width="' + w + '" height="' + h * .2 + '" fill="#47B2E6"/>';
                for (i = 0; i < 7; i++) o += '<path d="M' + w * (i / 7) + ' ' + h * .56 + ' q' + w / 28 + ' -6 ' + w / 14 + ' 0" stroke="#fff" stroke-width="2.5" fill="none" opacity=".8"/>';
                o += hill(.66, .6, .66, '#F7DFA5') + '<path d="M' + (w * .9) + ' ' + h * .7 + ' q6 -40 -4 -64" stroke="#8A5A34" stroke-width="6" fill="none"/><g fill="#3BA55C"><ellipse cx="' + (w * .9 - 18) + '" cy="' + (h * .7 - 64) + '" rx="20" ry="7" transform="rotate(-20 ' + (w * .9 - 18) + ' ' + (h * .7 - 64) + ')"/><ellipse cx="' + (w * .9 + 12) + '" cy="' + (h * .7 - 66) + '" rx="20" ry="7" transform="rotate(25 ' + (w * .9 + 12) + ' ' + (h * .7 - 66) + ')"/></g>';
                break;
            case 3: // თოვლიანი მთები
                o = sun(w - 50, 34, 16, '#FFF1A8') + cloud(w * .12, 30, .8);
                [[.0, .62, .25, .12], [.22, .62, .5, .08], [.5, .62, .78, .14], [.72, .62, 1.05, .1]].forEach(function (m) {
                    var a = w * m[0], b = w * m[2], top = h * m[3], mid = (a + b) / 2;
                    o += '<path d="M' + a + ' ' + h * m[1] + ' L' + mid + ' ' + top + ' L' + b + ' ' + h * m[1] + 'Z" fill="#8FA6C4"/><path d="M' + (mid - (mid - a) * .3) + ' ' + (top + (h * m[1] - top) * .3) + ' L' + mid + ' ' + top + ' L' + (mid + (b - mid) * .3) + ' ' + (top + (h * m[1] - top) * .3) + ' L' + (mid + 6) + ' ' + (top + (h * m[1] - top) * .38) + ' L' + (mid - 6) + ' ' + (top + (h * m[1] - top) * .3) + 'Z" fill="#fff"/>';
                });
                o += hill(.64, .56, .62, '#F1F7FC');
                for (i = 0; i < 18; i++) o += '<circle cx="' + ((i * 53) % w) + '" cy="' + ((i * 37) % (h * .6)) + '" r="2" fill="#fff" opacity=".9"/>';
                break;
            case 4: // სოფელი
                o = sun(w - 48, 36, 18) + cloud(w * .16, 32, .9) + cloud(w * .58, 44, .7);
                // შორეული მინდვრები (ზოლები)
                o += hill(.5, .42, .5, '#C9E27A') + hill(.56, .5, .56, '#E8D36A') + hill(.62, .56, .62, '#9ACD6B');
                // სახლები: თეთრი კედელი, წითელი სახურავი, ფანჯარა
                [[.1, .52, 1], [.3, .47, .8], [.78, .5, .95]].forEach(function (hh) {
                    var hx = w * hh[0], hy = h * hh[1], k2 = hh[2];
                    o += '<rect x="' + (hx - 14 * k2) + '" y="' + (hy - 16 * k2) + '" width="' + 28 * k2 + '" height="' + 18 * k2 + '" fill="#FFF8EE"/>'
                        + '<path d="M' + (hx - 18 * k2) + ' ' + (hy - 15 * k2) + ' L' + hx + ' ' + (hy - 30 * k2) + ' L' + (hx + 18 * k2) + ' ' + (hy - 15 * k2) + 'Z" fill="#D9472B"/>'
                        + '<rect x="' + (hx - 9 * k2) + '" y="' + (hy - 11 * k2) + '" width="' + 7 * k2 + '" height="' + 7 * k2 + '" fill="#7CC4F0"/>'
                        + '<rect x="' + (hx + 3 * k2) + '" y="' + (hy - 10 * k2) + '" width="' + 6 * k2 + '" height="' + 12 * k2 + '" fill="#A0683A"/>';
                });
                // ქარის წისქვილი
                (function () { var mx = w * .55, my = h * .5; o += '<path d="M' + (mx - 7) + ' ' + my + ' L' + (mx - 4) + ' ' + (my - 34) + ' L' + (mx + 4) + ' ' + (my - 34) + ' L' + (mx + 7) + ' ' + my + 'Z" fill="#E9D8C0"/>'
                    + '<g stroke="#8A5A34" stroke-width="3" stroke-linecap="round"><line x1="' + (mx - 14) + '" y1="' + (my - 48) + '" x2="' + (mx + 14) + '" y2="' + (my - 20) + '"/><line x1="' + (mx + 14) + '" y1="' + (my - 48) + '" x2="' + (mx - 14) + '" y2="' + (my - 20) + '"/></g><circle cx="' + mx + '" cy="' + (my - 34) + '" r="3" fill="#8A5A34"/>'; })();
                // ახლო მინდორი და ხის ღობე
                o += hill(.72, .66, .72, '#86C25E');
                for (i = 0; i < 14; i++) { x = w * (i / 13); o += '<rect x="' + (x - 2) + '" y="' + (h * .86) + '" width="4" height="' + (h * .1) + '" fill="#B9844F"/>'; }
                o += '<rect x="0" y="' + (h * .88) + '" width="' + w + '" height="3" fill="#B9844F"/><rect x="0" y="' + (h * .93) + '" width="' + w + '" height="3" fill="#B9844F"/>';
                // თივის ზვინი
                o += '<path d="M' + (w * .92 - 14) + ' ' + (h * .66) + ' q14 -26 28 0 z" fill="#F2C94C"/>';
                break;
            case 5: // შემოდგომა
                o = sun(w - 46, 40, 20, '#FFC266') + cloud(w * .3, 34, .8, '#FFF6EC') + hill(.6, .52, .58, '#E9A75B');
                for (i = 0; i < 7; i++) o += tree(w * (.06 + i * .15), h * (.62 + (i % 2) * .03), .9 + (i % 2) * .2, ['#E2590F', '#F5A623', '#C0392B', '#E8862E'][i % 4]);
                for (i = 0; i < 10; i++) o += '<ellipse cx="' + ((i * 71) % w) + '" cy="' + ((i * 29) % (h * .55) + 14) + '" rx="4" ry="2.4" fill="' + ['#E2590F', '#F5A623', '#C0392B'][i % 3] + '" transform="rotate(' + (i * 40) + ' ' + ((i * 71) % w) + ' ' + ((i * 29) % (h * .55) + 14) + ')"/>';
                o += hill(.74, .68, .74, '#D99348');
                break;
            case 6: // ღამე
                for (i = 0; i < 26; i++) o += '<circle cx="' + ((i * 47 + 13) % w) + '" cy="' + ((i * 31 + 7) % (h * .55)) + '" r="' + (1 + (i % 3) * .6) + '" fill="#fff" opacity="' + (.5 + (i % 2) * .4) + '"/>';
                o += '<circle cx="' + (w - 54) + '" cy="40" r="20" fill="#FFF3B8"/><circle cx="' + (w - 44) + '" cy="34" r="17" fill="#26346E"/>' + hill(.62, .54, .6, '#2E6A52') + hill(.76, .7, .76, '#245A45');
                for (i = 0; i < 5; i++) o += '<circle cx="' + (w * (.15 + i * .18)) + '" cy="' + (h * (.5 + (i % 2) * .1)) + '" r="2.2" fill="#FFF07A" opacity=".9"/>';
                break;
        }
        return o;
    }
    var SCENES = [
        { name: 'მდელო', sky: '#BDE7FF,#E3F5FF', path: '#F6D2A8' },
        { name: 'ტყე', sky: '#CDEFD9,#EEF9F1', path: '#E7C79A' },
        { name: 'ზღვა', sky: '#8ED4FF,#DDF4FF', path: '#FFFFFF' },
        { name: 'მთები', sky: '#B9D8FF,#EEF6FF', path: '#D9C2A3' },
        { name: 'სოფელი', sky: '#C9ECFF,#F2FAFF', path: '#F3DDBA' },
        { name: 'შემოდგომა', sky: '#FFD8B8,#FFF1E4', path: '#FBE3C2' },
        { name: 'ღამე', sky: '#16204F,#3B4A8C', path: '#B9A48A' },
    ];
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
        var sc = SCENES[scene];
        el.style.background = 'linear-gradient(180deg,' + sc.sky + ')';
        var html = '<svg class="fp-bg" viewBox="0 0 ' + g.w + ' ' + g.h + '" preserveAspectRatio="none" aria-hidden="true">'
            + svgScene(scene, g.w, g.h)
            + '<path d="' + d + '" stroke="' + sc.path + '" stroke-width="16" fill="none" stroke-linecap="round" opacity=".95"/>'
            + '<path d="' + d + '" stroke="#fff" stroke-width="4" fill="none" stroke-linecap="round" stroke-dasharray="2 12" opacity=".7"/>'
            + '</svg>';
        el.innerHTML = html;
        if (opts.showScene) { var sn = document.createElement('span'); sn.className = 'fp-scene'; sn.textContent = tag || sc.name; el.appendChild(sn); }
        if (label) { var lb = document.createElement('span'); lb.className = 'fp-lbl'; lb.textContent = label; el.appendChild(lb); }
        pts.forEach(function (p, i) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'fp-stone' + (states[i] === 'miss' ? ' miss' : (states[i] ? ' done' : '')) + (i === cur ? ' now' : '');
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
        // ზედა მარჯვენა წარწერა სცენის სახელის ნაცვლად (ვარჯიში: კითხვის თემა)
        setTag: function (t) {
            tag = t || '';
            var sn = el.querySelector('.fp-scene');
            if (sn) sn.textContent = tag || SCENES[scene].name;
        },
        scenes: SCENES.length,
        sceneName: function (k) { return SCENES[((k % 7) + 7) % 7].name; },
        // ფონის შეცვლა (ვარჯიში: ყოველ 5 კითხვაზე) — მელია ბილიკის დასაწყისში ბრუნდება
        setScene: function (k) {
            scene = ((k % 7) + 7) % 7; lastCur = -1;
            el.classList.remove('fp-swap'); void el.offsetWidth; el.classList.add('fp-swap');
        },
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
            el.appendChild(c);
            // მელია ზედა კიდესთანაა და ბუშტი სურათს გარეთ (მოჭრილი) გადის — მაშინ მელიის გვერდით
            if (fox && c.offsetTop - c.offsetHeight < 4) {
                var fw = fox.offsetWidth, w = c.offsetWidth, fx = p[0], cy = fox.offsetTop + fox.offsetHeight / 2;
                c.style.marginTop = '0'; c.style.transform = 'translateY(-50%)'; c.style.top = cy + 'px';
                // შუისკენ — რომ კუთხის წარწერებს (თემა, კითხვის ნომერი) არ გადაეფაროს
                var right = fx < el.clientWidth / 2 ? fx + fw / 2 + 8 + w <= el.clientWidth - 6 : fx - fw / 2 - 8 - w < 6;
                c.style.left = (right ? fx + fw / 2 + 8 : Math.max(6, fx - fw / 2 - 8 - w)) + 'px';
            }
            setTimeout(function () { c.remove(); }, 2300);
        }
    };
    var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { if (states.length) { draw(); if (opts.onMove) opts.onMove(pts[Math.min(cur, pts.length - 1)][0], el.clientWidth); } }, 120); });
    return api;
};
</script>
@endonce
