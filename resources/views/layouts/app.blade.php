<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KidSmart</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <meta name="theme-color" content="#080808">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link href="https://fonts.googleapis.com/css2?family=Goldman&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@700;800;900&family=Fredoka+One&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    {{-- redesign-kidsmart: ახალი შრიფტი და საერთო დიზაინ-სისტემა --}}
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Georgian:wdth,wght@62.5..100,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/kidsmart-ui.css') }}?v={{ file_exists(public_path('css/kidsmart-ui.css')) ? filemtime(public_path('css/kidsmart-ui.css')) : 1 }}">
    <style>
        html {
            background-color: #fdf8f0;
            background-image:
                linear-gradient(rgba(173,200,222,0.55) 1px, transparent 1px),
                linear-gradient(90deg, rgba(173,200,222,0.55) 1px, transparent 1px);
            background-size: 32px 32px;
            overscroll-behavior: none;
            scroll-behavior: smooth;
        }
        body { background: transparent; overscroll-behavior: none; padding-top: {{ (auth()->check() && in_array(auth()->user()->role, ['child', 'parent'])) ? '0' : '56px' }}; }

        #page-loader {
            position: fixed; inset: 0; background: #080808;
            display: flex; align-items: center; justify-content: center;
            z-index: 999999; transition: opacity 0.3s ease;
        }
        #page-loader.fade-out { opacity: 0; pointer-events: none; }

        .app-loader {
            position: fixed; inset: 0; background: rgba(0,0,0,0.65);
            backdrop-filter: blur(4px); display: flex; flex-direction: column;
            align-items: center; justify-content: center; z-index: 99999;
        }
        .app-loader.hidden { display: none; }

        /* ── themed loader: cycling math symbols ── */
        .ks-loader { display: flex; flex-direction: column; align-items: center; gap: 16px; }
        .ks-loader-stage { position: relative; width: 68px; height: 68px; }
        .ks-loader-ring {
            position: absolute; inset: -8px; border-radius: 50%;
            border: 3px solid rgba(108,92,231,0.28);
            animation: ksRing 2.4s ease-in-out infinite;
        }
        .ks-loader-symbol {
            position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
            font-family: 'Fredoka One', cursive; font-size: 2.3rem; line-height: 1;
            opacity: 0; transform: scale(0.4) rotate(-15deg);
            animation: ksSym 2.4s cubic-bezier(0.34,1.56,0.64,1) infinite;
        }
        .ks-loader-symbol:nth-child(2) { color: #fdcb6e; animation-delay: 0s; }
        .ks-loader-symbol:nth-child(3) { color: #ff7675; animation-delay: 0.6s; }
        .ks-loader-symbol:nth-child(4) { color: #55efc4; animation-delay: 1.2s; }
        .ks-loader-symbol:nth-child(5) { color: #FFC49A; animation-delay: 1.8s; }
        @keyframes ksSym {
            0%   { opacity: 0; transform: scale(0.4) rotate(-15deg); }
            12%  { opacity: 1; transform: scale(1.15) rotate(4deg); }
            22%  { opacity: 1; transform: scale(1) rotate(0deg); }
            32%  { opacity: 0; transform: scale(0.6) rotate(10deg); }
            100% { opacity: 0; }
        }
        @keyframes ksRing {
            0%, 100% { transform: scale(0.85); opacity: 0.3; }
            50%      { transform: scale(1.08); opacity: 0.75; }
        }
        .loader-text { font-family: 'Nunito', sans-serif; font-weight: 800; color: #fff; font-size: 0.82rem; opacity: 0.85; letter-spacing: 0.02em; }
    </style>
    @stack('head')
</head>
@php
    // redesign-kidsmart: ადმინის გვერდებს გვერდითი მენიუ აქვს ზედა ზოლის ნაცვლად
    $__ksAdmin = auth()->check()
        && (request()->routeIs('admin.*') || request()->routeIs('test.preview'))
        && (auth()->user()->isAdmin() || \App\Models\RolePermission::hasAnyAdminPage(auth()->user()->role));
    // redesign-kidsmart: ბავშვის გვერდებს აქვს საერთო გარსი (მენიუ ტესტის წერისასაც ჩანს)
    // თამაშის გვერდი: მენიუს გარეშე — მხოლოდ ზედა ზოლი („← თამაშები“) და თვითონ თამაში, სქროლის გარეშე
    $__ksGame = auth()->check() && request()->routeIs('games.memory', 'games.rps', 'games.wolves-hare', 'games.quoridor', 'games.math-numbers', 'games.math-signs', 'games.math-chain', 'games.math-rain', 'games.code-breaker', 'games.tic-tac-eat', 'games.math-move');
    $__ksChild = !$__ksAdmin && auth()->check() && auth()->user()->role === 'child'
        && request()->routeIs('dashboard', 'test.show', 'practice.topics', 'practice.show', 'my.tests', 'my.test.show', 'achievements', 'games.index', 'market.child', 'olympiad.index', 'videos.library');
    // ადმინიც მშობელია: ადმინის გვერდების გარეთ მშობლის გარსს ხედავს („ადმინ რეჟიმი“ ღილაკით გადადის)
    $__ksParent = !$__ksAdmin && auth()->check() && in_array(auth()->user()->role, ['parent', 'admin'])
        && request()->routeIs('dashboard', 'child.hub', 'child.stats', 'child.practice-stats', 'child.olympiad-stats', 'child.achievements', 'child.test.show', 'market.index');
    // მასწავლებლის გარსი (მშობლის სტილით) — teacher.* გვერდებზე
    $__ksTeacher = !$__ksAdmin && auth()->check() && request()->routeIs('teacher.*');
    if ($__ksTeacher) $__ksParent = false;
    // iPhone: „დაამატე მთავარ ეკრანზე“ თავისით შევთავაზოთ მშობელს, როცა შვილმა უკვე დაასრულა ტესტი (შეტყობინებას აზრი აქვს)
    $__ksIosOffer = $__ksParent && request()->routeIs('dashboard')
        && \App\Models\Test::whereIn('child_id', auth()->user()->children()->pluck('users.id'))->whereNotNull('completed_at')->exists();
@endphp
<body class="@yield('bodyClass'){{ $__ksAdmin ? ' ks-admin' : '' }}{{ $__ksChild ? ' ks-child' : '' }}{{ $__ksParent || $__ksTeacher ? ' ks-parent' : '' }}{{ $__ksTeacher ? ' ks-teacher' : '' }}{{ !auth()->check() && request()->is('/') ? ' ks-landing' : '' }}{{ request()->routeIs('games.memory', 'games.rps', 'games.wolves-hare', 'games.quoridor') ? ' ks-game' : '' }}{{ $__ksGame ? ' ks-gamefit' : '' }}">

<div id="page-loader">
    <div class="ks-loader">
        <div class="ks-loader-stage">
            <div class="ks-loader-ring"></div>
            <div class="ks-loader-symbol">+</div>
            <div class="ks-loader-symbol">−</div>
            <div class="ks-loader-symbol">×</div>
            <div class="ks-loader-symbol">÷</div>
        </div>
        <div class="loader-text"><img src="/img/logo.png" alt="KidSmart" style="height:44px;width:auto;"></div>
    </div>
</div>

{{-- Pull-to-refresh (mobile) — თამაშის გვერდებზე გამორთულია, რომ ქვემოთ გასმამ თამაში არ განაახლოს --}}
@unless(request()->routeIs('games.*') && ! request()->routeIs('games.index'))
<style>
#ptr-indicator {
    position: fixed; top: 0; left: 50%; z-index: 9998;
    width: 40px; height: 40px; border-radius: 50%;
    background: #fff; box-shadow: 0 2px 12px rgba(0,0,0,0.18);
    display: flex; align-items: center; justify-content: center;
    transform: translate(-50%, -60px); opacity: 0;
    transition: transform 0.25s ease-out, opacity 0.2s ease-out;
    pointer-events: none;
}
#ptr-indicator.ptr-nt { transition: none; }
#ptr-arrow { transition: transform 0.15s; }
#ptr-indicator.ptr-spin #ptr-arrow { animation: ptr-spin 0.7s linear infinite; }
@keyframes ptr-spin { to { transform: rotate(360deg); } }
</style>
<div id="ptr-indicator">
    <svg id="ptr-arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#F07A2E" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 5v14M5 12l7 7 7-7"/>
    </svg>
</div>
<script>
(function() {
    var THRESHOLD = 70, MAX_PULL = 120;
    var indicator = document.getElementById('ptr-indicator');
    var arrow = document.getElementById('ptr-arrow');
    var startY = 0, pulling = false, ready = false, refreshing = false;

    function atTop() {
        return (window.scrollY || document.documentElement.scrollTop || document.body.scrollTop || 0) <= 0;
    }
    function reset() {
        indicator.classList.remove('ptr-spin');
        indicator.style.opacity = 0;
        indicator.style.transform = 'translate(-50%, -60px)';
        arrow.style.transform = 'rotate(0deg)';
        pulling = false; ready = false;
    }

    window.addEventListener('touchstart', function(e) {
        if (refreshing || !atTop() || e.touches.length !== 1) return;
        startY = e.touches[0].clientY;
        pulling = true;
        indicator.classList.remove('ptr-nt');
    }, { passive: true });

    window.addEventListener('touchmove', function(e) {
        if (!pulling || refreshing) return;
        var dy = e.touches[0].clientY - startY;
        if (dy <= 0 || !atTop()) { reset(); return; }
        var dist = Math.min(dy, MAX_PULL);
        indicator.style.opacity = Math.min(dist / THRESHOLD, 1);
        indicator.style.transform = 'translate(-50%,' + (-60 + dist * 0.85) + 'px)';
        ready = dist > THRESHOLD;
        arrow.style.transform = ready ? 'rotate(180deg)' : 'rotate(0deg)';
    }, { passive: true });

    window.addEventListener('touchend', function() {
        if (!pulling || refreshing) { pulling = false; return; }
        pulling = false;
        if (ready) {
            refreshing = true;
            indicator.style.transform = 'translate(-50%, 16px)';
            indicator.style.opacity = 1;
            indicator.classList.add('ptr-spin');
            setTimeout(function() { window.location.reload(); }, 300);
        } else {
            reset();
        }
    }, { passive: true });

    window.addEventListener('touchcancel', reset, { passive: true });
})();
</script>
@endunless

{{-- PWA Modal --}}
<style>
.pwa-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.75);backdrop-filter:blur(6px);z-index:99999;display:flex;align-items:flex-end;justify-content:center;opacity:0;pointer-events:none;transition:opacity 0.3s ease;}
.pwa-overlay.open{opacity:1;pointer-events:auto;}
.pwa-card{width:100%;max-width:480px;background:#C24A0A;border:1px solid #222;border-radius:20px 20px 0 0;padding:28px 24px 40px;transform:translateY(30px);transition:transform 0.35s cubic-bezier(0.34,1.56,0.64,1);}
.pwa-overlay.open .pwa-card{transform:translateY(0);}
.pwa-handle{width:40px;height:4px;background:#333;border-radius:2px;margin:0 auto 24px;}
.pwa-title{font-family:'Goldman',monospace;font-size:1rem;color:#ddd;text-align:center;letter-spacing:0.06em;margin-bottom:6px;}
.pwa-subtitle{font-family:'Goldman',monospace;font-size:0.7rem;color:#555;text-align:center;letter-spacing:0.05em;margin-bottom:28px;}
.pwa-tabs{display:flex;gap:8px;margin-bottom:24px;}
.pwa-tab{flex:1;padding:8px;border:1px solid #2a2a2a;border-radius:8px;background:none;color:#555;font-family:'Goldman',monospace;font-size:0.72rem;letter-spacing:0.05em;cursor:pointer;transition:all 0.15s;display:flex;align-items:center;justify-content:center;gap:6px;}
.pwa-tab.active{border-color:#444;color:#ddd;background:#1a1a1a;}
.pwa-steps{display:flex;flex-direction:column;gap:16px;}
.pwa-step{display:flex;align-items:center;gap:14px;}
.pwa-step-num{width:32px;height:32px;border-radius:50%;border:1px solid #2a2a2a;display:flex;align-items:center;justify-content:center;font-family:'Goldman',monospace;font-size:0.7rem;color:#555;flex-shrink:0;}
.pwa-step-icon{width:40px;height:40px;background:#1a1a1a;border:1px solid #2a2a2a;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.pwa-step-text{font-family:'Goldman',monospace;font-size:0.72rem;color:#888;letter-spacing:0.03em;line-height:1.6;}
.pwa-step-text strong{color:#bbb;font-weight:normal;}
.pwa-install-native-btn{width:100%;margin-top:24px;padding:13px;background:#1a1a1a;border:1px solid #2a2a2a;border-radius:8px;color:#ccc;font-family:'Goldman',monospace;font-size:0.8rem;letter-spacing:0.08em;cursor:pointer;transition:all 0.15s;display:flex;align-items:center;justify-content:center;gap:8px;}
.pwa-install-native-btn:hover{border-color:#444;color:#fff;}
</style>

<div class="pwa-overlay" id="pwaOverlay" onclick="if(event.target===this)closePwaModal()">
    <div class="pwa-card">
        <div class="pwa-handle"></div>
        <div class="pwa-title">KIDSMART APP</div>
        <div class="pwa-subtitle">დააყენე უფასოდ · ინტერნეტის გარეშეც</div>
        <div class="pwa-tabs">
            <button class="pwa-tab active" id="tabIos" onclick="switchTab('ios')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.8-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M13 3.5c.73-.83 1.94-1.46 2.94-1.5.13 1.17-.34 2.35-1.04 3.19-.69.85-1.83 1.51-2.95 1.42-.15-1.15.41-2.35 1.05-3.11"/></svg>
                iOS
            </button>
            <button class="pwa-tab" id="tabAndroid" onclick="switchTab('android')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M17.523 15.341A7 7 0 0117 12.5a7 7 0 01-7-7 7 7 0 01-.523 2.659L7.5 6.182A8.944 8.944 0 007 9.5c0 4.971 4.029 9 9 9a8.944 8.944 0 003.318-.5l-1.795-2.659zM6.341 6.477A7 7 0 006.5 12.5a7 7 0 007 7 7 7 0 00.659-.341l-7.818-12.682zM15.5 2a1 1 0 110 2 1 1 0 010-2zM8.5 2a1 1 0 110 2 1 1 0 010-2z"/></svg>
                Android
            </button>
        </div>
        <div id="stepsIos" class="pwa-steps">
            <div class="pwa-step"><div class="pwa-step-num">1</div><div class="pwa-step-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#888" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div><div class="pwa-step-text">გახსენი <strong>Safari</strong> ბრაუზერი და გადადი ამ გვერდზე</div></div>
            <div class="pwa-step"><div class="pwa-step-num">2</div><div class="pwa-step-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#888" stroke-width="1.8"><path d="M4 12v8a2 2 0 002 2h12a2 2 0 002-2v-8"/><polyline points="16 6 12 2 8 6"/><line x1="12" y1="2" x2="12" y2="15"/></svg></div><div class="pwa-step-text">ეკრანის ბოლოში დააჭირე <strong>Share ↑</strong> ღილაკს</div></div>
            <div class="pwa-step"><div class="pwa-step-num">3</div><div class="pwa-step-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#888" stroke-width="1.8"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="12" y1="17" x2="12" y2="21"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="10" x2="12" y2="14"/><line x1="10" y1="12" x2="14" y2="12"/></svg></div><div class="pwa-step-text">სიაში იპოვე <strong>„Add to Home Screen"</strong></div></div>
            <div class="pwa-step"><div class="pwa-step-num">4</div><div class="pwa-step-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#888" stroke-width="1.8"><polyline points="20 6 9 17 4 12"/></svg></div><div class="pwa-step-text">ზედა მარჯვნივ დააჭირე <strong>„Add"</strong></div></div>
        </div>
        <div id="stepsAndroid" class="pwa-steps" style="display:none;">
            <div class="pwa-step"><div class="pwa-step-num">1</div><div class="pwa-step-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#888" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div><div class="pwa-step-text">გახსენი <strong>Chrome</strong> ბრაუზერი</div></div>
            <div class="pwa-step"><div class="pwa-step-num">2</div><div class="pwa-step-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="#888"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg></div><div class="pwa-step-text">მენიუ <strong>⋮</strong> → <strong>„Add to Home screen"</strong></div></div>
            <div class="pwa-step"><div class="pwa-step-num">3</div><div class="pwa-step-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#888" stroke-width="1.8"><polyline points="20 6 9 17 4 12"/></svg></div><div class="pwa-step-text">დააჭირე <strong>„Install"</strong> ან <strong>„Add"</strong></div></div>
            <button class="pwa-install-native-btn" id="nativeInstallBtn" style="display:none;" onclick="triggerNativeInstall()">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v13M8 9l4-4 4 4"/><path d="M3 17v2a2 2 0 002 2h14a2 2 0 002-2v-2"/></svg>
                დაყენება
            </button>
        </div>
    </div>
</div>

@include('layouts.navigation')

@stack('toasts')

<div class="container-fluid px-0" style="position:relative;z-index:1;">
    @if($__ksAdmin)
    <div class="ks-admin-shell">
        @include('layouts.admin-sidebar')
        <main class="ks-admin-main">
            @yield('content')
        </main>
    </div>
    @elseif($__ksChild)
    @include('layouts.child-shell')
    @elseif($__ksTeacher)
    @include('layouts.teacher-shell')
    @elseif($__ksParent)
    @include('layouts.parent-shell')
    @else
    @yield('content')
    @endif
</div>

{{-- Modals are pushed here, outside .container-fluid — that div's z-index:1
     creates its own stacking context, which would trap any modal rendered
     inside it below the shared top-bar (z-index:500) no matter how high the
     modal's own z-index is set. --}}
@stack('modals')

@if($__ksGame)
{{-- თამაში ეკრანზე ეტევა: გვერდი არ სქროლდება — თამაშის ბლოკი საჭიროებისამებრ პატარავდება --}}
<style>
    html:has(body.ks-gamefit), body.ks-gamefit { height: 100%; overflow: hidden !important; overscroll-behavior: none; }
    body.ks-gamefit .wrap { min-height: 0 !important; }
    /* თამაშის სათაური: პატარა და ჰორიზონტალურად ცენტრში */
    body.ks-game .wrap h1 { font-size: 24px !important; line-height: 1.2 !important; text-align: center !important; flex: 1 1 100%; margin: 0 0 4px !important; }
    @media (max-width: 900px) { body.ks-game .wrap h1 { font-size: 20px !important; } }
    body.ks-game .subtitle { text-align: center !important; }
    /* body.ks-game კლასს ეჯახება თამაშების სიის ბარათის სტილი (.ks-game — flex, ქვემოთ სწორება, padding, hover) */
    body.ks-game { display: block !important; padding: 0 !important; min-height: 0 !important; border-radius: 0 !important; transform: none !important; gap: 0 !important; }
    /* თამაშების გლობალური button/form სტილები ზედა ზოლს არ უნდა შეეხოს */
    body.ks-gamefit .child-top-bar { flex-wrap: nowrap; }
    body.ks-gamefit .child-top-bar form { display: block !important; width: auto !important; margin: 0 !important; }
    body.ks-gamefit .child-top-bar button, body.ks-gamefit .child-top-bar button:hover { background: #fff !important; color: #2B2622 !important; border: 2px solid #ECE9E4 !important; border-radius: 22px !important; height: 44px; padding: 0 16px !important; font-family: 'Noto Sans Georgian', system-ui, sans-serif !important; font-size: 14px !important; font-weight: 800 !important; margin: 0 !important; }
    @media (max-width: 900px) { body.ks-gamefit .child-top-bar .ks-clogout-top { width: 44px !important; padding: 0 !important; } }
    body.ks-gamefit [data-gfit] { transform-origin: top center; will-change: transform; }
</style>
<script>
(function () {
    var el = null;
    function fit() {
        if (!el) return;
        el.style.transform = '';
        var top = el.getBoundingClientRect().top;
        var avail = window.innerHeight - top - 6;
        var h = el.offsetHeight, w = el.offsetWidth;
        var s = Math.min(1, avail / h, (document.documentElement.clientWidth) / w);
        if (s < 1) el.style.transform = 'scale(' + Math.max(.45, s) + ')';
    }
    function init() {
        el = document.querySelector('.mp, .wrap');
        if (!el) return;
        el.setAttribute('data-gfit', '');
        // fixed ფანჯრები transform-ის შიგნით გაფუჭდებოდა — გადავიტანოთ body-ში
        el.querySelectorAll('*').forEach(function (n) {
            if (getComputedStyle(n).position === 'fixed') document.body.appendChild(n);
        });
        window.scrollTo(0, 0);
        fit();
        if (window.ResizeObserver) new ResizeObserver(function () { requestAnimationFrame(fit); }).observe(el);
        addEventListener('resize', fit);
        addEventListener('orientationchange', function () { setTimeout(fit, 200); });
        setTimeout(fit, 300); setTimeout(fit, 1000);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
</script>
@endif

{{-- iPhone/iPad: მთავარ ეკრანზე დამატება + შეტყობინებების ჩართვა --}}
@if(auth()->check() && ! $__ksAdmin)
    @include('partials.ios-install', ['iosOffer' => $__ksIosOffer])
@endif

{{-- გიდი „მელა“ (მშობელი / ბავშვი) --}}
@if(!empty($__ksParent) || !empty($__ksChild))
    @include('partials.guide')
@endif

<div id="app-loader" class="app-loader hidden">
    <div class="ks-loader">
        <div class="ks-loader-stage">
            <div class="ks-loader-ring"></div>
            <div class="ks-loader-symbol">+</div>
            <div class="ks-loader-symbol">−</div>
            <div class="ks-loader-symbol">×</div>
            <div class="ks-loader-symbol">÷</div>
        </div>
        <div class="loader-text">იტვირთება…</div>
    </div>
</div>

{{-- Cookie consent --}}
<div id="cookieBanner" style="
    display:none; position:fixed; bottom:0; left:0; right:0; z-index:9999;
    background:#fff; border-top:1px solid #e8e8e8;
    padding:16px 20px; font-family:'Goldman',monospace;
    box-shadow:0 -4px 24px rgba(0,0,0,0.07);
">
    <div style="max-width:640px; margin:0 auto;">
        <div style="font-size:0.78rem; color:#111; letter-spacing:0.06em; margin-bottom:6px;">
            ჩვენ ვიყენებთ Cookies-ს
        </div>
        <div style="font-size:0.67rem; color:#888; letter-spacing:0.04em; line-height:1.6; margin-bottom:14px;">
            Google Analytics გვეხმარება გავიგოთ, როგორ იყენებენ ვიზიტორები ჩვენს საიტს.
            მონაცემები ანონიმურია და მხოლოდ საიტის გაუმჯობესებისთვის გამოიყენება.
        </div>
        <div style="display:flex; gap:8px;">
            <button onclick="cookieChoice(false)" style="
                font-family:'Goldman',monospace; font-size:0.72rem; letter-spacing:0.08em;
                background:transparent; border:1px solid #ddd; border-radius:4px;
                color:#888; padding:9px 20px; cursor:pointer; transition:border-color 0.2s,color 0.2s;
            " onmouseover="this.style.borderColor='#aaa';this.style.color='#333'"
               onmouseout="this.style.borderColor='#ddd';this.style.color='#888'">
                უარყოფა
            </button>
            <button onclick="cookieChoice(true)" style="
                font-family:'Goldman',monospace; font-size:0.72rem; letter-spacing:0.08em;
                background:#C24A0A; border:none; border-radius:4px;
                color:#fff; padding:9px 20px; cursor:pointer; transition:background 0.2s;
            " onmouseover="this.style.background='#333'"
               onmouseout="this.style.background='#111'">
                თანხმობა
            </button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@if(session('login_error'))
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Swal !== 'undefined') {
        Swal.fire({ icon: 'error', title: 'ვერ შევედი', text: @json(session('login_error')), confirmButtonText: 'გასაგებია' });
    }
});
</script>
@endif
<script>
// ── Cookie consent ──
(function() {
    var consent = localStorage.getItem('ks_cookie_consent');
    if (consent === 'true') {
        loadGA();
    } else if (consent === null) {
        document.getElementById('cookieBanner').style.display = 'block';
    }
})();

function cookieChoice(accepted) {
    localStorage.setItem('ks_cookie_consent', accepted ? 'true' : 'false');
    document.getElementById('cookieBanner').style.display = 'none';
    if (accepted) loadGA();
}

function loadGA() {
    var GA_ID = 'G-4KBZMW9QQ3';
    if (!GA_ID) return;
    var s = document.createElement('script');
    s.src = 'https://www.googletagmanager.com/gtag/js?id=' + GA_ID;
    s.async = true;
    document.head.appendChild(s);
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', GA_ID, { anonymize_ip: true });
}

// ── PWA install prompt ──
let _pwaPrompt = null;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    _pwaPrompt = e;
    const btn = document.getElementById('nativeInstallBtn');
    if (btn) btn.style.display = 'flex';
});
function openPwaModal() {
    const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
    // iPhone/iPad — ახალი ნაბიჯ-ნაბიჯ ინსტრუქცია მელათი (partials/ios-install)
    if (window.KsIos) { window.KsIos.open('steps'); return; }
    switchTab(isIos ? 'ios' : 'android');
    document.getElementById('pwaOverlay').classList.add('open');
}
function closePwaModal() {
    document.getElementById('pwaOverlay').classList.remove('open');
}
function switchTab(tab) {
    document.getElementById('stepsIos').style.display     = tab === 'ios'     ? 'flex' : 'none';
    document.getElementById('stepsAndroid').style.display = tab === 'android' ? 'flex' : 'none';
    document.getElementById('tabIos').classList.toggle('active',     tab === 'ios');
    document.getElementById('tabAndroid').classList.toggle('active', tab === 'android');
}
function triggerNativeInstall() {
    if (!_pwaPrompt) return;
    _pwaPrompt.prompt();
    _pwaPrompt.userChoice.then(() => { _pwaPrompt = null; closePwaModal(); });
}

// ── Page loader ──
window.addEventListener('load', () => {
    const pl = document.getElementById('page-loader');
    if (!pl) return;
    pl.classList.add('fade-out');
    setTimeout(() => pl.remove(), 300);
});

// ── App loader ──
window.AppLoader = {
    show(text = 'Loading…') {
        const loader = document.getElementById('app-loader');
        if (!loader) return;
        loader.querySelector('.loader-text').innerText = text;
        loader.classList.remove('hidden');
    },
    hide() {
        const loader = document.getElementById('app-loader');
        if (loader) loader.classList.add('hidden');
    }
};

document.addEventListener('click', e => {
    const link = e.target.closest('a[data-loader]');
    if (link) AppLoader.show(link.dataset.loaderText || 'Loading…');
});
</script>

<script>
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').then(reg => {
        @auth
        const vapidKey = '{{ config("services.vapid.public_key") }}';

        function urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - base64String.length % 4) % 4);
            const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
            const raw = atob(base64);
            return Uint8Array.from([...raw].map(c => c.charCodeAt(0)));
        }

        window._swReg = reg;

        function updateNotifUI(granted) {
            const iconD = document.getElementById('notif-icon-desktop');
            if (iconD) { iconD.className = granted ? 'bi bi-bell-fill' : 'bi bi-bell'; iconD.style.color = granted ? '#4ade80' : ''; }
            const iconM = document.getElementById('notif-icon-mobile');
            if (iconM) { iconM.className = granted ? 'bi bi-bell-fill' : 'bi bi-bell'; iconM.style.color = granted ? '#4ade80' : ''; }
            const dashBtn  = document.getElementById('notifBtn');
            const dashIcon = document.getElementById('notifIcon');
            const dashText = document.getElementById('notifText');
            if (dashIcon) dashIcon.className = granted ? 'bi bi-bell-fill' : 'bi bi-bell';
            if (dashText) dashText.textContent = granted ? 'შეტყობინებები: ჩართულია' : 'შეტყობინებების ჩართვა';
            if (dashBtn)  dashBtn.classList.toggle('on', granted);
            if (window._notifToast) {
                window._notifToast = false;
                var t = document.getElementById('ks-notif-toast');
                if (!t) {
                    t = document.createElement('div');
                    t.id = 'ks-notif-toast';
                    t.style.cssText = 'position:fixed;bottom:80px;left:50%;transform:translateX(-50%) translateY(8px);background:#1a1a1a;color:#fff;padding:9px 20px;border-radius:10px;font-family:"Nunito",sans-serif;font-size:0.85rem;font-weight:700;z-index:99999;transition:opacity 0.3s,transform 0.3s;pointer-events:none;white-space:nowrap;opacity:0;';
                    document.body.appendChild(t);
                }
                t.textContent = granted ? '🔔 შეტყობინებები ჩართულია' : '🔕 შეტყობინებები გამორთულია';
                t.style.opacity = '1';
                t.style.transform = 'translateX(-50%) translateY(0)';
                clearTimeout(t._tid);
                t._tid = setTimeout(function() { t.style.opacity = '0'; t.style.transform = 'translateX(-50%) translateY(8px)'; }, 2500);
            }
        }

        const notifSupported = (typeof Notification !== 'undefined') && ('pushManager' in reg);

        if (notifSupported) {
            reg.pushManager.getSubscription().then(sub => {
                updateNotifUI(!!sub && Notification.permission === 'granted');
            });
        }

        @if(session('just_registered'))
        // first login ever on this account — proactively ask for notification permission
        // instead of waiting for the user to find the toggle themselves. The browser's
        // own consent prompt still has to appear (no way around that), we just trigger it.
        if (notifSupported && Notification.permission === 'default') {
            setTimeout(() => {
                if (typeof window.enablePushNotifications === 'function') window.enablePushNotifications();
            }, 1200);
        }
        @endif

        window.toggleNotifications = function() {
            console.log('[KS] toggleNotifications called. notifSupported=', notifSupported, 'permission=', typeof Notification !== 'undefined' ? Notification.permission : 'N/A', '_swReg=', window._swReg);
            if (!notifSupported) {
                // iPhone: საიტი მთავარ ეკრანზე უნდა დაემატოს (ან iOS განახლდეს) — მელა აჩვენებს როგორ
                if (window.KsIos) { window.KsIos.explain(); return; }
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'info', title: 'შეტყობინებები ვერ ჩაირთო', text: 'ეს ბრაუზერი შეტყობინებებს არ უჭერს მხარს. სცადე Chrome, Edge ან Safari-ს ახალი ვერსია.', confirmButtonText: 'გასაგებია' });
                }
                return;
            }
            if (Notification.permission === 'granted') {
                window._swReg.pushManager.getSubscription().then(sub => {
                    if (sub) {
                        sub.unsubscribe().then(() => {
                            fetch('{{ route("push.unsubscribe") }}', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                body: JSON.stringify({ endpoint: sub.endpoint }),
                            });
                            updateNotifUI(false);
                        });
                    } else {
                        window.enablePushNotifications();
                    }
                });
            } else {
                window.enablePushNotifications();
            }
        };

        window.enablePushNotifications = function() {
            console.log('[KS] enablePush. _swReg=', window._swReg, 'notifSupported=', notifSupported);
            if (!window._swReg || !notifSupported) return;
            Notification.requestPermission().then(perm => {
                console.log('[KS] permission result:', perm);
                if (perm === 'denied') {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'warning', title: 'შეტყობინებები დაბლოკილია', text: 'ბრაუზერის მისამართ ბარში 🔒 → Notifications → Allow', confirmButtonText: 'გასაგებია' });
                    }
                    return;
                }
                if (perm !== 'granted') return;
                window._swReg.pushManager.getSubscription().then(existing => {
                    if (existing) { updateNotifUI(true); return; }
                    window._swReg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: urlBase64ToUint8Array(vapidKey),
                    }).then(sub => {
                        fetch('{{ route("push.subscribe") }}', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                            body: JSON.stringify(sub),
                        });
                        updateNotifUI(true);
                    }).catch(err => console.warn('Push subscribe failed:', err));
                });
            });
        };
        @endauth
    }).catch(err => console.error('SW error:', err));
}
</script>
@yield('scripts')
@include('partials.ks-blank')
</body>
</html>
