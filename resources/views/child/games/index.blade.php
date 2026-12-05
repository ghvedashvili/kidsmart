@extends('layouts.app')
@section('content')
@php
    // თამაშის „სტიკერი“: მონსტრი (თუ სურათი არ აქვს), ფერი, ჯგუფი, ფონის სიმბოლოები (ახალი თამაში — დაამატე აქ)
    $__look = [
        'number_munchers'     => ['m19', '#FF6B57', 'math',  ['3', '7', '+', '9'], true],
        'math_numbers'        => ['m05', '#F5A50F', 'math',  ['?', '+', '=', '5']],
        'math_signs'          => ['m07', '#8B6CF6', 'math',  ['+', '−', '×', '÷']],
        'math_chain'          => ['m04', '#FF8A3D', 'math',  ['×2', '+5', '−3']],
        'math_move'           => ['m10', '#24ABBF', 'math',  ['↔', '8', '=', '6']],
        'math_rain'           => ['m15', '#4D9FFF', 'math',  ['7×8', '?', '12']],
        'code_breaker'        => ['m09', '#7C5CE0', 'logic', ['3', '?', '7', '★']],
        'memory'              => ['m08', '#34B97F', 'logic', ['?', '?', '★']],
        'quoridor'            => ['m18', '#139D97', 'vs',    ['▦', '▦', '▦']],
        'tic_tac_eat'         => ['m12', '#FF6FAA', 'vs',    ['X', 'O', 'X']],
        'wolves_and_hare'     => ['m14', '#43A047', 'vs',    ['●', '○', '●']],
        'rock_paper_scissors' => ['m02', '#EE4F4F', 'vs',    ['✊', '✋', '✌']],
    ];
    // ბარათის სურათი — თამაშის მინიშნება (SVG, ფერი = ბარათის ფერი); მჭამელებზე მონსტრი რჩება
    $__art = [
        'math_numbers' => '<rect x="2" y="64" width="116" height="38" rx="12" fill="#fff"/> <rect x="10" y="70" width="24" height="26" rx="6" fill="none" stroke="currentColor" stroke-width="3" stroke-dasharray="5 3"/> <text x="76" y="91" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="21" fill="#2B2622" text-anchor="middle" >+ 4 = 9</text> <path d="M44 40 C30 46 22 54 22 64" fill="none" stroke="#fff" stroke-width="3" stroke-dasharray="4 4" stroke-linecap="round"/> <g transform="rotate(-10 62 30)"><rect x="44" y="10" width="36" height="40" rx="9" fill="#FFE14D" stroke="#fff" stroke-width="3"/><text x="62" y="39" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="26" fill="#2B2622" text-anchor="middle" >5</text></g>',
        'math_signs' => '<rect x="2" y="66" width="116" height="36" rx="12" fill="#fff"/> <text x="20" y="91" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="21" fill="#2B2622" text-anchor="middle" >6</text><circle cx="44" cy="84" r="12" fill="none" stroke="currentColor" stroke-width="3" stroke-dasharray="4 3"/><text x="86" y="91" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="21" fill="#2B2622" text-anchor="middle" >3 = 2</text> <g><circle cx="18" cy="30" r="13" fill="#fff" opacity=".95"/><text x="18" y="37" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="19" fill="currentColor" text-anchor="middle" >+</text><circle cx="46" cy="42" r="13" fill="#fff" opacity=".95"/><text x="46" y="49" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="19" fill="currentColor" text-anchor="middle" >−</text><circle cx="74" cy="30" r="13" fill="#fff" opacity=".95"/><text x="74" y="37" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="19" fill="currentColor" text-anchor="middle" >×</text><circle cx="102" cy="42" r="13" fill="#fff" opacity=".95"/><text x="102" y="49" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="19" fill="currentColor" text-anchor="middle" >÷</text></g>',
        'math_chain' => '<rect x="52" y="8" width="16" height="108" rx="6" fill="#fff" opacity=".45"/> <circle cx="60" cy="14" r="11" fill="#FFE14D" stroke="#fff" stroke-width="3"/><text x="60" y="19" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="13" fill="#2B2622" text-anchor="middle" >4</text> <rect x="24" y="34" width="72" height="30" rx="8" fill="#fff"/><text x="60" y="55" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="19" fill="currentColor" text-anchor="middle" >× 2</text><circle cx="32" cy="42" r="3" fill="currentColor" opacity=".5"/> <rect x="24" y="74" width="72" height="30" rx="8" fill="#fff"/><text x="60" y="95" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="19" fill="currentColor" text-anchor="middle" >+ 5</text><circle cx="32" cy="82" r="3" fill="currentColor" opacity=".5"/> <rect x="38" y="108" width="44" height="10" rx="3" fill="#2B2622" opacity=".25"/>',
        'math_move' => '<rect x="2" y="74" width="16" height="26" rx="5" fill="#fff" stroke="#E6DCCF" stroke-width="2"/><rect x="2" y="96" width="16" height="4" rx="2" fill="#E6DCCF"/><text x="10.0" y="93" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="16" fill="#2B2622" text-anchor="middle">1</text><rect x="20" y="74" width="16" height="26" rx="5" fill="#fff" stroke="#E6DCCF" stroke-width="2"/><rect x="20" y="96" width="16" height="4" rx="2" fill="#E6DCCF"/><text x="28.0" y="93" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="16" fill="#2B2622" text-anchor="middle">2</text><text x="41" y="93" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="18" fill="#fff" text-anchor="middle">+</text><rect x="50" y="74" width="16" height="26" rx="5" fill="#fff" stroke="#E6DCCF" stroke-width="2"/><rect x="50" y="96" width="16" height="4" rx="2" fill="#E6DCCF"/><text x="58.0" y="93" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="16" fill="#2B2622" text-anchor="middle">3</text><text x="73" y="93" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="18" fill="#fff" text-anchor="middle">=</text><rect x="82" y="74" width="16" height="26" rx="5" fill="rgba(255,255,255,.25)" stroke="#fff" stroke-width="2" stroke-dasharray="4 3"/><rect x="101" y="74" width="16" height="26" rx="5" fill="#fff" stroke="#E6DCCF" stroke-width="2"/><rect x="101" y="96" width="16" height="4" rx="2" fill="#E6DCCF"/><text x="109.0" y="93" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="16" fill="#2B2622" text-anchor="middle">5</text><path d="M58 40 C76 26 92 40 90 66" fill="none" stroke="#fff" stroke-width="3" stroke-dasharray="4 4" stroke-linecap="round"/><path d="M84 61 L90 69 L96 61" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/><g transform="rotate(-10 48 36)"><rect x="38" y="20" width="20" height="30" rx="5" fill="#fff" stroke="#E2590F" stroke-width="2"/><rect x="38" y="46" width="20" height="4" rx="2" fill="#E2590F"/><text x="48.0" y="42" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="19" fill="#2B2622" text-anchor="middle">1</text></g>',
        'math_rain' => '<g fill="#fff"><circle cx="40" cy="28" r="17"/><circle cx="66" cy="20" r="21"/><circle cx="90" cy="31" r="15"/><rect x="24" y="30" width="80" height="17" rx="8.5"/></g> <g><path d="M26 52 L39 72 A16 16 0 1 1 13 72 Z" fill="#fff" opacity=".96"/><text x="26" y="86" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="12" fill="currentColor" text-anchor="middle" >3+4</text><path d="M62 72 L75 92 A16 16 0 1 1 49 92 Z" fill="#fff" opacity=".96"/><text x="62" y="106" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="12" fill="currentColor" text-anchor="middle" >7×8</text><path d="M98 48 L111 68 A16 16 0 1 1 85 68 Z" fill="#fff" opacity=".96"/><text x="98" y="82" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="12" fill="currentColor" text-anchor="middle" >9−2</text></g>',
        'code_breaker' => '<path d="M36 52 V38 a24 24 0 0 1 48 0 V52" fill="none" stroke="#fff" stroke-width="10" stroke-linecap="round"/> <rect x="18" y="50" width="84" height="64" rx="14" fill="#FFE14D" stroke="#fff" stroke-width="4"/> <rect x="27" y="66" width="20" height="30" rx="5" fill="#fff"/><text x="37" y="88" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="18" fill="#2B2622" text-anchor="middle" >3</text><rect x="50" y="66" width="20" height="30" rx="5" fill="#fff"/><text x="60" y="88" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="18" fill="#2B2622" text-anchor="middle" >?</text><rect x="73" y="66" width="20" height="30" rx="5" fill="#fff"/><text x="83" y="88" font-family="Noto Sans Georgian,Arial,sans-serif" font-weight="900" font-size="18" fill="#2B2622" text-anchor="middle" >7</text>',
        'memory' => '<g transform="rotate(-10 40 62)"><rect x="12" y="24" width="52" height="72" rx="10" fill="#fff"/><text x="38" y="72" font-family="Arial" font-weight="900" font-size="34" fill="currentColor" text-anchor="middle">?</text></g> <g transform="rotate(9 82 62)"><rect x="56" y="22" width="54" height="74" rx="10" fill="#fff" stroke="#FFE14D" stroke-width="4"/><image href="{MON}" x="58" y="34" width="50" height="50"/></g>',
        'quoridor' => '<rect x="10" y="10" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="30" y="10" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="50" y="10" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="70" y="10" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="90" y="10" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="10" y="30" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="30" y="30" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="50" y="30" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="70" y="30" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="90" y="30" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="10" y="50" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="30" y="50" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="50" y="50" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="70" y="50" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="90" y="50" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="10" y="70" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="30" y="70" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="50" y="70" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="70" y="70" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="90" y="70" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="10" y="90" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="30" y="90" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="50" y="90" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="70" y="90" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><rect x="90" y="90" width="17" height="17" rx="4" fill="#fff" opacity=".9"/><circle cx="58.5" cy="18.5" r="6.5" fill="#E2412B"/><circle cx="58.5" cy="98.5" r="6.5" fill="#2B2622"/> <rect x="28" y="47" width="37" height="5" rx="2.5" fill="#FFE14D"/><rect x="87" y="50" width="5" height="37" rx="2.5" fill="#FFE14D"/>',
        'tic_tac_eat' => '<g stroke="#fff" stroke-width="6" stroke-linecap="round"><line x1="46" y1="14" x2="46" y2="106"/><line x1="76" y1="14" x2="76" y2="106"/><line x1="14" y1="44" x2="106" y2="44"/><line x1="14" y1="76" x2="106" y2="76"/></g> <text x="30" y="38" font-size="24" text-anchor="middle">🐰</text><text x="61" y="69" font-size="30" text-anchor="middle">🦊</text><text x="92" y="101" font-size="24" text-anchor="middle">🐰</text><text x="92" y="38" font-size="20" text-anchor="middle">🦊</text>',
        'wolves_and_hare' => '<g stroke="#fff" stroke-width="2.6" stroke-linecap="round" opacity=".85"><line x1="60.0" y1="10.0" x2="36.5" y2="31.1"/><line x1="60.0" y1="10.0" x2="60.0" y2="31.1"/><line x1="60.0" y1="10.0" x2="83.5" y2="31.1"/><line x1="36.5" y1="31.1" x2="60.0" y2="31.1"/><line x1="36.5" y1="31.1" x2="36.5" y2="57.0"/><line x1="36.5" y1="31.1" x2="60.0" y2="57.0"/><line x1="60.0" y1="31.1" x2="83.5" y2="31.1"/><line x1="60.0" y1="31.1" x2="60.0" y2="57.0"/><line x1="83.5" y1="31.1" x2="60.0" y2="57.0"/><line x1="83.5" y1="31.1" x2="83.5" y2="57.0"/><line x1="36.5" y1="57.0" x2="60.0" y2="57.0"/><line x1="36.5" y1="57.0" x2="36.5" y2="82.8"/><line x1="60.0" y1="57.0" x2="83.5" y2="57.0"/><line x1="60.0" y1="57.0" x2="36.5" y2="82.8"/><line x1="60.0" y1="57.0" x2="60.0" y2="82.8"/><line x1="60.0" y1="57.0" x2="83.5" y2="82.8"/><line x1="83.5" y1="57.0" x2="83.5" y2="82.8"/><line x1="36.5" y1="82.8" x2="60.0" y2="82.8"/><line x1="36.5" y1="82.8" x2="60.0" y2="104.0"/><line x1="60.0" y1="82.8" x2="83.5" y2="82.8"/><line x1="60.0" y1="82.8" x2="60.0" y2="104.0"/><line x1="83.5" y1="82.8" x2="60.0" y2="104.0"/></g><circle cx="60.0" cy="10.0" r="7" fill="#fff" stroke="#2E7D32" stroke-width="2.2"/><circle cx="36.5" cy="31.1" r="7" fill="#fff" stroke="#2E7D32" stroke-width="2.2"/><circle cx="60.0" cy="31.1" r="10" fill="#fff" stroke="#2E7D32" stroke-width="2.2"/><text x="60.0" y="35.300000000000004" font-size="12" text-anchor="middle">🐰</text><circle cx="83.5" cy="31.1" r="7" fill="#fff" stroke="#2E7D32" stroke-width="2.2"/><circle cx="36.5" cy="57.0" r="7" fill="#fff" stroke="#2E7D32" stroke-width="2.2"/><circle cx="60.0" cy="57.0" r="7" fill="#fff" stroke="#2E7D32" stroke-width="2.2"/><circle cx="83.5" cy="57.0" r="7" fill="#fff" stroke="#2E7D32" stroke-width="2.2"/><circle cx="36.5" cy="82.8" r="10" fill="#fff" stroke="#2E7D32" stroke-width="2.2"/><text x="36.5" y="87.0" font-size="12" text-anchor="middle">🐺</text><circle cx="60.0" cy="82.8" r="10" fill="#fff" stroke="#2E7D32" stroke-width="2.2"/><text x="60.0" y="87.0" font-size="12" text-anchor="middle">🐺</text><circle cx="83.5" cy="82.8" r="10" fill="#fff" stroke="#2E7D32" stroke-width="2.2"/><text x="83.5" y="87.0" font-size="12" text-anchor="middle">🐺</text><circle cx="60.0" cy="104.0" r="10" fill="#fff" stroke="#2E7D32" stroke-width="2.2"/><text x="60.0" y="108.2" font-size="12" text-anchor="middle">🐺</text>',
        'rock_paper_scissors' => '<circle cx="60" cy="62" r="46" fill="#fff" opacity=".25"/><text x="36" y="56" font-size="34" text-anchor="middle">✊</text><text x="86" y="62" font-size="34" text-anchor="middle">✋</text><text x="58" y="106" font-size="34" text-anchor="middle">✌️</text>',
    ];
    $__fallback = ['#FF8A3D', '#8B6CF6', '#34B97F', '#4D9FFF', '#FF6FAA', '#F5A50F'];
    $__cats = ['math' => ['🧮', 'მათემატიკა'], 'logic' => ['🧩', 'ლოგიკა'], 'vs' => ['⚔️', 'ითამაშე მეგობართან ან კომპიუტერთან'], 'other' => ['🎲', 'სხვა თამაშები']];
    $__pos = [[8, 16, -12, 22], [60, 6, 10, 18], [38, 50, -6, 26], [10, 72, 14, 17], [70, 58, -10, 20]];
    $__groups = $games->values()->map(function ($g, $i) use ($__look, $__fallback) {
        $l = $__look[$g['slug']] ?? null;
        $g['mon']   = $l[0] ?? sprintf('m%02d', ($i % 22) + 1);
        $g['color'] = $l[1] ?? $__fallback[$i % count($__fallback)];
        $g['cat']   = $l[2] ?? 'other';
        $g['sym']   = $l[3] ?? ['+', '?', '★'];
        $g['new']   = ! empty($l[4]);
        return $g;
    })->groupBy('cat');
@endphp
<style>
.ks-gsec { display: flex; align-items: center; gap: 10px; margin: 6px 0 -2px; font-size: 18px; font-weight: 900; color: #2B2622; }
.ks-gsec span { font-size: 22px; line-height: 1; }
.ks-gsec small { font-size: 13px; color: #6B625A; font-weight: 700; }
.ks-gg { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 16px; }
.ks-gc { position: relative; display: flex; flex-direction: column; min-height: 178px; border-radius: 26px; padding: 16px 16px 14px; color: #fff; overflow: hidden; text-decoration: none;
    box-shadow: 0 6px 0 rgba(0, 0, 0, .12), 0 14px 24px rgba(43, 38, 34, .12); transition: transform .15s, box-shadow .15s; isolation: isolate; }
.ks-gc:hover { color: #fff; transform: translateY(-3px); box-shadow: 0 9px 0 rgba(0, 0, 0, .12), 0 18px 28px rgba(43, 38, 34, .16); }
.ks-gc:active { transform: translateY(3px); box-shadow: 0 3px 0 rgba(0, 0, 0, .12), 0 8px 14px rgba(43, 38, 34, .12); }
.ks-gc:focus-visible { outline: 3px solid #2B2622; outline-offset: 3px; }
.ks-gc-pat { position: absolute; inset: 0; pointer-events: none; z-index: -1; }
.ks-gc-pat i { position: absolute; font-style: normal; font-weight: 900; color: rgba(255, 255, 255, .22); line-height: 1; }
.ks-gc::after { content: ''; position: absolute; right: -40px; bottom: -60px; width: 170px; height: 170px; border-radius: 50%; background: rgba(255, 255, 255, .18); z-index: -1; }
.ks-gc-mon { position: absolute; right: -6px; bottom: -8px; width: 112px; height: 112px; object-fit: contain; z-index: 1; filter: drop-shadow(0 6px 6px rgba(0, 0, 0, .18)); transform: rotate(-6deg); transition: transform .25s cubic-bezier(.3, 1.6, .5, 1); pointer-events: none; }
.ks-gc-art { position: absolute; right: 2px; bottom: 2px; width: 102px; height: 102px; z-index: 1; filter: drop-shadow(0 5px 5px rgba(0, 0, 0, .16)); transform: rotate(-4deg); transition: transform .25s cubic-bezier(.3, 1.6, .5, 1); pointer-events: none; }
.ks-gc:hover .ks-gc-art { transform: rotate(3deg) scale(1.08) translateY(-4px); }
.ks-gc-cookie { position: absolute; z-index: 2; right: 84px; bottom: 62px; width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 15px; font-weight: 900; color: #5A2E0C; background: radial-gradient(circle at 35% 30%, #FFE7C4 0%, #FFCF94 55%, #F4B36A 100%); box-shadow: 0 3px 0 rgba(0, 0, 0, .15); transform: rotate(-12deg); pointer-events: none; }
.ks-gc:hover .ks-gc-mon { transform: rotate(4deg) scale(1.08) translateY(-4px); }
.ks-gc-n { position: relative; z-index: 2; font-size: 19px; font-weight: 900; line-height: 1.2; max-width: 72%; text-shadow: 0 2px 0 rgba(0, 0, 0, .12); overflow-wrap: anywhere; }
.ks-gc-s { position: relative; z-index: 2; margin-top: 6px; font-size: 12.5px; font-weight: 700; line-height: 1.35; max-width: 62%; opacity: .95; }
.ks-gc-play { position: relative; z-index: 2; margin-top: auto; align-self: flex-start; display: inline-flex; align-items: center; gap: 5px; background: #fff; color: #2B2622; border-radius: 99px; padding: 7px 14px; font-size: 13px; font-weight: 900; box-shadow: 0 3px 0 rgba(0, 0, 0, .12); }
.ks-gc-new { position: absolute; z-index: 3; top: 12px; right: 12px; background: #FFE14D; color: #5A3E00; font-size: 11px; font-weight: 900; border-radius: 99px; padding: 4px 9px; transform: rotate(6deg); box-shadow: 0 2px 0 rgba(0, 0, 0, .15); }
.ks-gc-lock { position: absolute; z-index: 3; top: 12px; right: 12px; width: 34px; height: 34px; border-radius: 50%; background: #fff; display: flex; align-items: center; justify-content: center; font-size: 17px; box-shadow: 0 2px 0 rgba(0, 0, 0, .12); }
.ks-gc.is-locked { filter: grayscale(.55); opacity: .75; }
@media (max-width: 520px) {
    .ks-gg { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .ks-gc { min-height: 168px; padding: 13px 12px 12px; border-radius: 22px; }
    .ks-gc-n { font-size: 15px; max-width: 100%; }
    .ks-gc-s { font-size: 11.5px; max-width: 70%; }
    .ks-gc-mon { width: 78px; height: 78px; right: -8px; bottom: -6px; }
    .ks-gc-art { width: 76px; height: 76px; right: 0; bottom: 0; }
    .ks-gc-cookie { right: 58px; bottom: 50px; width: 26px; height: 26px; font-size: 12px; }
    .ks-gc-play { padding: 6px 11px; font-size: 12px; }
    .ks-gc-new { top: auto; bottom: 74px; right: 8px; }
    .ks-gsec { font-size: 16px; }
}
@media (prefers-reduced-motion: reduce) { .ks-gc, .ks-gc-mon { transition: none; } }
</style>
<div class="ks-cp">
    <div class="ks-cp-hero green">
        <span class="ks-cp-hero-ic" aria-hidden="true">🎮</span>
        <span class="ks-cp-eyebrow">დაისვენე და ითამაშე</span>
        <h1 class="ks-cp-title">თამაშები</h1>
        <span class="ks-cp-sub">ითამაშე KidSmart-თან და გააუმჯობესე შენი ანგარიში!</span>
    </div>

    @if(session('error'))<div role="alert" style="background:#FFF1C2;color:#5A3E00;border-radius:16px;padding:12px 16px;font-weight:700;">{{ session('error') }}</div>@endif
    @if($games->isEmpty())<div style="background:#fff;border-radius:20px;padding:30px 16px;text-align:center;color:#6B625A;font-weight:700;">თამაშები ჯერ არ არის.</div>@endif
    @if(!empty($locked))
    <div role="status" style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;background:#FFF3EA;border:2px solid #FFC49A;border-radius:20px;padding:14px 16px;">
        <span aria-hidden="true" style="font-size:30px;line-height:1;">🔒</span>
        <span style="flex:1;min-width:200px;"><b style="display:block;font-size:16px;font-weight:900;color:#2B2622;">ჯერ დღის ტესტი დაწერე</b><span style="font-size:14px;color:#6B625A;">{{ !empty($allLocked) ? 'თამაშები გაიხსნება, როგორც კი დღევანდელ ტესტს დაასრულებ.' : 'ჩაკეტილი თამაშები გაიხსნება, როგორც კი დღევანდელ ტესტს დაასრულებ. დანარჩენის თამაში ახლავე შეგიძლია.' }}</span></span>
        <a href="{{ route('test.start') }}" style="display:inline-flex;align-items:center;gap:6px;height:46px;padding:0 18px;border-radius:16px;background:#E2590F;color:#fff;font-weight:900;text-decoration:none;">დღის ტესტი <i class="bi bi-arrow-right"></i></a>
    </div>
    @endif

    @foreach(['math', 'logic', 'vs', 'other'] as $__c)
        @continue(empty($__groups[$__c]))
        <div class="ks-gsec"><span aria-hidden="true">{{ $__cats[$__c][0] }}</span>{{ $__cats[$__c][1] }} <small>{{ count($__groups[$__c]) }} თამაში</small></div>
        <div class="ks-gg">
            @foreach($__groups[$__c] as $game)
            <a href="{{ !empty($game['locked']) ? route('test.start') : route($game['route']) }}" class="ks-gc{{ !empty($game['locked']) ? ' is-locked' : '' }}" style="background: {{ $game['color'] }};"@if(!empty($game['locked'])) aria-label="{{ $game['name'] }} — ჯერ დღის ტესტი დაწერე"@endif>
                <span class="ks-gc-pat" aria-hidden="true">@foreach($game['sym'] as $__i => $__s)@php $__p = $__pos[$__i % count($__pos)]; @endphp<i style="left:{{ $__p[0] }}%;top:{{ $__p[1] }}%;transform:rotate({{ $__p[2] }}deg);font-size:{{ $__p[3] }}px">{{ $__s }}</i>@endforeach</span>
                @if(!empty($game['locked']))<span class="ks-gc-lock" aria-hidden="true">🔒</span>@elseif($game['new'])<span class="ks-gc-new">ახალი!</span>@endif
                <span class="ks-gc-n">{{ $game['name'] }}</span>
                <span class="ks-gc-s">
                    @if(($game['type'] ?? 'versus') === 'puzzle')
                        {{ $game['best_score'] ? 'რეკორდი: ' . $game['best_score'] . ' ამოხსნილი' : ($game['desc'] ?? 'ახალი თამაში!') }}
                    @elseif(($game['type'] ?? 'versus') === 'quest')
                        {{ $game['stars'] ? '★ ' . $game['stars'] . ' · სახლი ' . ($game['house'] + 1) . ' / 22' : ($game['desc'] ?? 'ახალი თამაში!') }}
                    @elseif(($game['type'] ?? 'versus') === 'rain')
                        {{ $game['best_score'] ? 'რეკორდი: ' . $game['best_score'] . ' ქულა' : ($game['desc'] ?? 'ახალი თამაში!') }}
                    @elseif(($game['type'] ?? 'versus') === 'score')
                        {{ $game['best_score'] ? 'საუკეთესო: ' . $game['best_score'] . ' წყვილი' : 'იპოვე ერთნაირი მონსტრები' }}
                    @else
                        {{ $game['wins'] }} მოგება · {{ $game['losses'] }} წაგება
                    @endif
                </span>
                <span class="ks-gc-play" aria-hidden="true">{{ !empty($game['locked']) ? '🔒 ჩაკეტილია' : '▶ ითამაშე' }}</span>
                @if(isset($__art[$game['slug']]))
                    <svg class="ks-gc-art" viewBox="0 0 120 120" style="color: {{ $game['color'] }};" aria-hidden="true">{!! str_replace('{MON}', asset('images/monsters/m08.png'), $__art[$game['slug']]) !!}</svg>
                @else
                    <img class="ks-gc-mon" src="{{ asset('images/monsters/' . $game['mon'] . '.png') }}" alt="" loading="lazy" width="112" height="112">
                    @if($game['slug'] === 'number_munchers')<span class="ks-gc-cookie" aria-hidden="true">7</span>@endif
                @endif
            </a>
            @endforeach
        </div>
    @endforeach
</div>
@endsection
