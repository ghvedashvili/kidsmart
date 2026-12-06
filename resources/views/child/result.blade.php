<!DOCTYPE html>
<html lang="ka">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1, user-scalable=no">
<title>შედეგი</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Georgian:wdth,wght@62.5..100,100..900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Noto Sans Georgian', system-ui, sans-serif; background: #F7F6F3; min-height: 100vh; color: #2B2622; }

.rs-head { position: relative; overflow: hidden; background: #F7883E; border-radius: 0 0 40px 40px; min-height: 230px; }
.rs-blob { position: absolute; border-radius: 50%; background: #FFA766; }
.rs-blob-1 { left: -60px; top: 150px; width: 260px; height: 260px; }
.rs-blob-2 { right: -30px; top: -60px; width: 220px; height: 220px; }
.rs-head-in { position: relative; max-width: 760px; margin: 0 auto; padding: 48px 24px 90px; display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.rs-head-txt { display: flex; flex-direction: column; gap: 8px; }
.rs-eyebrow { font-size: 14px; font-weight: 700; color: #3D1A04; }
.rs-title { margin: 0; font-size: clamp(30px, calc(1.375rem + 3vw), 44px); line-height: .9; font-weight: 900; font-stretch: 66%; text-transform: uppercase; color: #fff; max-width: 440px; overflow-wrap: anywhere; }
.rs-fox { flex-shrink: 0; margin-top: 20px; }
.rs-main { max-width: 760px; margin: 0 auto; padding: 0 20px; }
.rs-score { position: relative; margin-top: -70px; background: #fff; border-radius: 28px; padding: 20px; box-shadow: 0 10px 30px rgba(150,80,20,.15); display: flex; align-items: center; gap: 18px; }
.rs-ring { width: 96px; height: 96px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.rs-ring-in { width: 76px; height: 76px; border-radius: 50%; background: #fff; display: flex; align-items: center; justify-content: center; }
.rs-ring-in span { font-size: 26px; font-weight: 900; line-height: 1; }
.rs-score-txt { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
.rs-score-big { font-size: 18px; font-weight: 800; }
.rs-score-sub { font-size: 13px; color: #6B625A; }
.rs-chip { align-self: flex-start; font-size: 12px; font-weight: 700; border-radius: 999px; padding: 4px 10px; }
.rs-won { padding-top: 18px; display: flex; flex-direction: column; gap: 12px; }
.rs-h { font-size: clamp(20px, calc(1.1rem + .6vw), 24px); font-weight: 800; }
.rs-won-grid { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 10px; }
.rs-tile { border-radius: 20px; padding: 14px; display: flex; align-items: center; gap: 10px; text-decoration: none; color: #2B2622; min-width: 0; }
a.rs-tile:hover { color: #2B2622; filter: brightness(.98); }
.rs-tile-t { display: flex; flex-direction: column; min-width: 0; }
.rs-tile-t b { font-size: 20px; font-weight: 900; }
.rs-tile-t small { font-size: 12px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.rs-level { border-radius: 20px; padding: 14px 16px; font-size: 14px; font-weight: 800; }
@media (max-width: 480px) { .rs-fox svg { width: 110px; height: 110px; } .rs-head-in { padding-top: 40px; } }

/* ── სადღესასწაულო თავი: ვარსკვლავები, მელია, კონფეტი ── */
.cb { position: relative; overflow: hidden; border-radius: 0 0 40px 40px; padding: 26px 20px 86px; text-align: center; color: #fff;
    background: radial-gradient(circle at 50% 0%, #FFB46B 0%, #F7883E 45%, #E2590F 100%); }
.cb.s1 { background: radial-gradient(circle at 50% 0%, #FFD39A 0%, #F5A54F 50%, #E58A2E 100%); }
.cb-rays { position: absolute; left: 50%; top: 150px; width: 900px; height: 900px; margin: -450px 0 0 -450px; pointer-events: none; opacity: .18;
    background: repeating-conic-gradient(#fff 0 8deg, transparent 8deg 22deg); border-radius: 50%; animation: cbSpin 40s linear infinite; }
@keyframes cbSpin { to { transform: rotate(360deg); } }
.cb-eyebrow { position: relative; font-size: 13px; font-weight: 800; color: #3D1A04; opacity: .85; }
.cb-stars { position: relative; display: flex; justify-content: center; align-items: flex-end; gap: 6px; margin: 10px 0 4px; }
.cb-star { width: 64px; height: 64px; opacity: 0; transform: scale(.2) rotate(-40deg); animation: cbStar .55s cubic-bezier(.3, 1.6, .5, 1) forwards; filter: drop-shadow(0 4px 0 rgba(122, 45, 4, .35)); }
.cb-star.mid { width: 84px; height: 84px; margin-bottom: 10px; }
.cb-star:nth-child(1) { animation-delay: .25s; } .cb-star:nth-child(2) { animation-delay: .6s; } .cb-star:nth-child(3) { animation-delay: .95s; }
@keyframes cbStar { to { opacity: 1; transform: none; } }
.cb-fox-row { position: relative; display: flex; align-items: flex-end; justify-content: center; gap: 10px; margin-top: 6px; }
.cb-fox { flex: 0 0 auto; display: flex; background: #fff; border-radius: 50%; padding: 8px; box-shadow: 0 5px 0 rgba(122, 45, 4, .2); animation: cbJump 1s ease 1.2s 3; }
@keyframes cbJump { 0%, 100% { transform: translateY(0); } 40% { transform: translateY(-18px) rotate(-6deg); } }
.cb-say { position: relative; max-width: 300px; background: #fff; color: #2B2622; border-radius: 20px; padding: 12px 16px; font-size: 16px; font-weight: 900; line-height: 1.35; text-align: left; box-shadow: 0 5px 0 rgba(122, 45, 4, .2); margin-bottom: 40px; }
.cb-say::after { content: ''; position: absolute; left: -9px; bottom: 16px; border: 8px solid transparent; border-right: 12px solid #fff; border-left: 0; }
.cb-score { position: relative; display: inline-flex; gap: 8px; align-items: center; margin-top: 6px; background: rgba(255, 255, 255, .22); border-radius: 99px; padding: 6px 16px; font-size: 15px; font-weight: 900; }
.cf { position: fixed; z-index: 50; top: -16px; width: 9px; height: 15px; border-radius: 2px; pointer-events: none; animation: cfFall 2.6s cubic-bezier(.3, .6, .6, 1) forwards; }
@keyframes cfFall { to { transform: translate(var(--dx), 108vh) rotate(var(--r)); } }
.rs-main .rs-won { position: relative; margin-top: -58px; background: #fff; border-radius: 28px; padding: 18px; box-shadow: 0 10px 30px rgba(150, 80, 20, .15); }
@media (min-width: 900px) { .cb { border-radius: 0 0 48px 48px; padding-top: 34px; } .cb-star { width: 78px; height: 78px; } .cb-star.mid { width: 100px; height: 100px; } .cb-say { font-size: 18px; max-width: 380px; } }
@media (prefers-reduced-motion: reduce) { .cb-rays, .cb-fox { animation: none; } .cb-star { animation-duration: .01s; } .cf { display: none; } }

/* Review */
.review-wrap { max-width: 760px; margin: 0 auto; padding: 8px 20px 40px; box-sizing: border-box; }
.section-title { font-size: 1.35rem; font-weight: 800; color: #2B2622; margin: 22px 0 12px; }
.q-review { background: #fff; border-radius: 22px; padding: 16px 18px; margin-bottom: 12px; border-left: 6px solid #ECE9E4; box-shadow: 0 2px 0 #ECE9E4; }
.q-review.correct { border-left-color: #3FAE6E; }
.q-review.wrong   { border-left-color: #E5484D; }
.q-review.skipped { border-left-color: #F5B301; }
.q-header { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; }
.q-badge { font-size: .76rem; font-weight: 800; padding: 3px 11px; border-radius: 99px; color: #fff; }
.q-badge.correct { background: #1E8A4C; }
.q-badge.wrong   { background: #C62828; }
.q-badge.skipped { background: #F5B301; color: #3D2A00; }
.q-text-r { font-size: 1rem; font-weight: 700; color: #2B2622; line-height: 1.55; margin-bottom: 8px; }
.ans-row { font-size: .9rem; font-weight: 700; }
.ans-correct { color: #1E7A45; }
.ans-wrong   { color: #B42318; }
.ans-note    { color: #6B625A; }

/* Coins + achievements banner */
.reward-bar { max-width: 760px; margin: 0 auto; padding: 16px 16px 0; display: flex; flex-direction: column; align-items: flex-start; gap: 8px; }
.coins-pill { display: inline-flex; align-items: center; gap: 8px; background: #C24A0A; color: #fff; border-radius: 99px; padding: 10px 20px; font-size: 1rem; font-weight: 900; box-shadow: 0 2px 0 #ECE9E4; }
.ach-unlocked { display: flex; flex-wrap: wrap; gap: 8px; }
.ach-pill { display: inline-flex; align-items: center; gap: 6px; background: #E2590F; color: #fff; border-radius: 99px; padding: 8px 16px; font-size: .84rem; font-weight: 800; animation: popIn .4s cubic-bezier(0.34,1.56,0.64,1) both; }
@keyframes popIn { from { transform: scale(.5); opacity: 0; } to { transform: scale(1); opacity: 1; } }
.ach-pill:nth-child(2) { animation-delay: .1s; }
.ach-pill:nth-child(3) { animation-delay: .2s; }
.ach-pill:nth-child(4) { animation-delay: .3s; }

/* Bottom */
.bottom-btns {
    position: fixed; bottom: 0; left: 0; right: 0;
    background: linear-gradient(to top, #F7F6F3 70%, rgba(255,248,241,0));
    padding: 20px 20px calc(16px + env(safe-area-inset-bottom));
    display: flex; flex-direction: column; align-items: center; gap: 6px;
}
.bottom-btns .btn-retry { width: 100%; max-width: 720px; flex: none; height: 58px; border-radius: 29px; font-size: 1.1rem; }
.btn-link { height: 44px; display: flex; align-items: center; justify-content: center; font-size: 15px; font-weight: 700; color: #B6460A; text-decoration: none; }
.btn-link:hover { color: #8A3407; text-decoration: underline; }
.btn-retry, .btn-home, .btn-hist {
    flex: 1; max-width: 300px; border-radius: 26px; height: 52px; padding: 0 16px;
    font-family: inherit; font-size: .95rem; font-weight: 800;
    cursor: pointer; border: none; transition: background .15s;
    text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 6px;
}
.btn-retry { background: #E2590F; color: #fff; flex: 2; max-width: 420px; }
.btn-retry:hover { background: #E2590F; color: #fff; }
.btn-hist { background: #fff; color: #2B2622; border: 2px solid #ECE9E4 !important; }
.btn-hist:hover { background: #FFF3EA; color: #2B2622; }
.btn-home { background: #F1EFEB; color: #2B2622; flex: 0 0 52px; padding: 0; }
.btn-home:hover { background: #E6E2DC; }

</style>
</head>
<body>

@php
    $correct = $test->correct_count;
    $total   = $test->total_questions;
    $pct     = $total > 0 ? round($correct / $total * 100) : 0;
    // 1–3 ვარსკვლავი: 80%+ → 3, 50%+ → 2, დანარჩენი → 1 (ყოველთვის მინიმუმ ერთი — მცდელობისთვის)
    $stars   = $pct >= 80 ? 3 : ($pct >= 50 ? 2 : 1);
@endphp

@php
    $__name   = auth()->user()->name;
    $__title  = $pct >= 70 ? 'ყოჩაღ, ' . $__name . '!' : ($pct >= 50 ? 'კარგია, ' . $__name . '!' : 'კიდევ სცადე!');
    $__ring   = $pct >= 70 ? '#1E8A4C' : ($pct >= 50 ? '#F5B301' : '#E5484D');
    $__label  = $pct >= 90 ? 'გამოჩენილი შედეგი!' : ($pct >= 70 ? 'ძალიან კარგი შედეგი' : ($pct >= 50 ? 'გააგრძელე ვარჯიში' : 'ივარჯიშე და გამოგივა'));
    $__lblBg  = $pct >= 70 ? '#DFF5E3;color:#14612F' : ($pct >= 50 ? '#FFF1C2;color:#6B4A00' : '#FDE2E2;color:#A12626');
    $__newAch = $achievement_result['new_achievements'] ?? [];
    $__lvl    = $achievement_result['level_change'] ?? null;
    $__rank   = $achievement_result['rank'] ?? null;
@endphp

@php
    $__say = $stars === 3 ? 'ვაუ, ' . $__name . '! შენ ნამდვილი ჩემპიონი ხარ! 🏆'
        : ($stars === 2 ? 'ყოჩაღ, ' . $__name . '! ძალიან კარგად იმუშავე! 👏' : 'კარგი მცდელობაა, ' . $__name . '! ხვალ კიდევ უკეთესი იქნება 💪');
    $__star = fn ($on) => '<svg viewBox="0 0 24 24"><path d="M12 2.5l2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.3l-5.8 3.1 1.1-6.5L2.6 9.3l6.5-.9L12 2.5z" fill="' . ($on ? '#FFD84D' : 'rgba(255,255,255,.35)') . '" stroke="' . ($on ? '#FFF3B0' : 'rgba(255,255,255,.5)') . '" stroke-width="1.2" stroke-linejoin="round"/></svg>';
@endphp
<header class="cb s{{ $stars }}">
    <div class="cb-rays" aria-hidden="true"></div>
    <div class="cb-eyebrow">{{ $test->is_olympiad ? 'ოლიმპიადა დასრულდა' : 'ტესტი დასრულდა' }}</div>
    <h1 class="sr-only" style="position:absolute;left:-9999px;">{{ $__title }}</h1>
    <div class="cb-stars" role="img" aria-label="{{ $stars }} ვარსკვლავი 3-დან">
        <span class="cb-star">{!! $__star($stars >= 1) !!}</span>
        <span class="cb-star mid">{!! $__star($stars >= 2) !!}</span>
        <span class="cb-star">{!! $__star($stars >= 3) !!}</span>
    </div>
    <div class="cb-score">{{ $correct }} / {{ $total }} სწორი · {{ $pct }}%</div>
    <div class="cb-fox-row">
        <span class="cb-fox" aria-hidden="true">@include('partials.ks-fox', ['size' => 88, 'color' => '#F26B1D', 'smile' => true])</span>
        <span class="cb-say">{{ $__say }}</span>
    </div>
</header>
<script>
// კონფეტი: 3 ⭐ — ბევრი, 2 — საშუალოდ, 1 — ცოტა
(function () {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var n = {{ $stars === 3 ? 70 : ($stars === 2 ? 40 : 16) }}, cols = ['#FF7A45', '#4D9FFF', '#FFD84D', '#34B97F', '#8B6CF6', '#FF6FAA'];
    for (var i = 0; i < n; i++) {
        var c = document.createElement('i');
        c.className = 'cf';
        c.style.left = (Math.random() * 100) + 'vw';
        c.style.background = cols[i % cols.length];
        c.style.setProperty('--dx', (Math.random() * 160 - 80) + 'px');
        c.style.setProperty('--r', (Math.random() * 900 - 450) + 'deg');
        c.style.animationDelay = (.9 + Math.random() * 1.2) + 's';
        document.body.appendChild(c);
        (function (el) { setTimeout(function () { el.remove(); }, 5200); })(c);
    }
})();
</script>

<main class="rs-main">

    @if($achievement_result)
    <section class="rs-won">
        <span class="rs-h">შენ მოიგე</span>
        <div class="rs-won-grid">
            <div class="rs-tile" style="background:#FFF1C2;">
                <svg width="34" height="34" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="#F5B301"/><circle cx="12" cy="12" r="6.5" fill="none" stroke="#FFE08A" stroke-width="2"/></svg>
                <span class="rs-tile-t"><b>+{{ $achievement_result['coins'] }}</b><small style="color:#6B4A00;">მონეტა · სულ {{ $achievement_result['total_coins'] }}</small></span>
            </div>
            @if(count($__newAch))
            <a href="{{ route('achievements') }}" class="rs-tile" style="background:#FFF3EA;">
                @if($__newAch[0]['image'])
                <img src="{{ $__newAch[0]['image'] }}" alt="" style="width:34px;height:34px;object-fit:contain;">
                @else
                <span style="font-size:28px;line-height:1;">🏅</span>
                @endif
                <span class="rs-tile-t"><b style="font-size:14px;line-height:1.25;">{{ count($__newAch) > 1 ? count($__newAch) . ' ახალი მედალი' : 'ახალი მედალი' }}</b><small style="color:#A33E08;">{{ $__newAch[0]['name'] }}</small></span>
            </a>
            @else
            <a href="{{ route('achievements') }}" class="rs-tile" style="background:#FFF3EA;">
                <span style="font-size:28px;line-height:1;">🏅</span>
                <span class="rs-tile-t"><b style="font-size:14px;line-height:1.25;">ჩემი მედლები</b><small style="color:#A33E08;">ნახე ყველა →</small></span>
            </a>
            @endif
        </div>
        @if(count($__newAch) > 1)
        <div class="ach-unlocked">
            @foreach(array_slice($__newAch, 1) as $ach)
            <span class="ach-pill">
                @if($ach['image'])<img src="{{ $ach['image'] }}" style="width:18px;height:18px;object-fit:contain;" alt="">@else 🏅 @endif
                {{ $ach['name'] }}
            </span>
            @endforeach
        </div>
        @endif
        @if($__lvl === 'grade_up')
        <div class="rs-level" style="background:#DFF5E3;color:#14612F;">🎓 გილოცავ!@if($__rank) ახალი წოდება — <b>{{ $__rank['label'] }}</b>!@endif ახლა უფრო საინტერესო კითხვები გელოდება!</div>
        @elseif($__lvl === 'up')
        <div class="rs-level" style="background:#DFF5E3;color:#14612F;">🚀 შესანიშნავია!@if($__rank) ახალი წოდება — <b>{{ $__rank['label'] }}</b>!@endif ახლა ცოტა უფრო რთული კითხვები გელოდება</div>
        @elseif($__lvl === 'down')
        <div class="rs-level" style="background:#FFF1C2;color:#6B4A00;">💪 კითხვები ცოტა გამარტივდება — ივარჯიშე და დაბრუნდები!</div>
        @endif
    </section>
    @endif
</main>

<div style="height:150px;"></div>
<div class="bottom-btns">
    <a href="{{ route('dashboard') }}" class="btn-retry">მთავარზე დაბრუნება <i class="bi bi-arrow-right"></i></a>
    <a href="{{ route('my.test.show', $test) }}" class="btn-link">შეცდომების ნახვა</a>
</div>

</body>
</html>
