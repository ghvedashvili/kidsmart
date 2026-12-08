<?php

/*
 * KidSmart — დამატებითი ფუნქციები კითხვის ფორმულებისთვის.
 * QuestionTemplate::evalExpr()/generateNumeric() ფორმულას eval()-ით ითვლის და
 * მხოლოდ MATH_FNS სიაში არსებულ სახელებს უშვებს — ეს ფუნქციები იქ არის დამატებული.
 * (form.blade.php-ის JS-ში იგივე ფუნქციებია გადახედვისთვის.)
 *
 *   topsum(k, a, b, c, ...)  — k ყველაზე დიდი რიცხვის ჯამი   („3 ყველაზე ძვირი ნივთი“)
 *   botsum(k, a, b, c, ...)  — k ყველაზე პატარა რიცხვის ჯამი
 *   kmax(k, a, b, c, ...)    — k-ური ყველაზე დიდი              (kmax(2, ...) = მეორე უდიდესი)
 *   kmin(k, a, b, c, ...)    — k-ური ყველაზე პატარა            (კლებადობით/ზრდადობით დალაგებისას k-ური)
 *   median(a, b, c, ...)     — შუა რიცხვი დალაგების შემდეგ (ლუწ რაოდენობაზე — ორი შუას საშუალო, ქვემოთ დამრგვალებული)
 *
 * რიცხვთა სიმრავლე (x — ზღვარი; „შორის“ — a და b არ ითვლება; ერთნიშნა 0–9, ორნიშნა 10–99):
 *   sum(...)                         — ყველას ჯამი
 *   cnt_gt / cnt_lt / cnt_ge / cnt_le / cnt_eq (x, ...)  — რამდენია x-ზე მეტი / ნაკლები / მეტი-ან-ტოლი / ნაკლები-ან-ტოლი / x-ის ტოლი
 *   sum_gt / sum_lt / sum_ge / sum_le (x, ...)           — იმავე რიცხვების ჯამი
 *   cnt_in(a, b, ...) / sum_in(a, b, ...)               — a-ზე მეტი და b-ზე ნაკლები: რაოდენობა / ჯამი
 *   cnt_even / cnt_odd / cnt_1d / cnt_2d (...)          — რამდენი ლუწი / კენტი / ერთნიშნა / ორნიშნა
 *   sum_even / sum_odd / sum_1d / sum_2d (...)          — მათი ჯამი
 *   max_even / min_even / max_odd / min_odd (...)       — უდიდესი/უმცირესი ლუწი/კენტი (თუ არცერთია — 0)
 *   max_1d / min_1d / max_2d / min_2d (...)             — უდიდესი/უმცირესი ერთნიშნა/ორნიშნა (თუ არცერთია — 0)
 *   pos_asc(x, ...) / pos_desc(x, ...)                  — x-ის ადგილი ზრდადობით / კლებადობით დალაგებისას (1-დან; თუ არ არის — 0)
 *   near(x, ...)                                        — x-თან ყველაზე ახლო რიცხვი (თანაბარზე — პატარა)
 *   near_cnt(x, ...)                                    — რამდენი რიცხვია ამ უმცირეს მანძილზე (პირობაში: near_cnt(...) == 1)
 *   distinct(...)                                       — რამდენი განსხვავებული რიცხვია (პირობაში: distinct(N1,N2,N3,N4) == 4)
 *   pair_cnt(s, ...)                                    — რამდენ წყვილს აქვს ჯამი s (პირობაში: pair_cnt(S, ...) == 1)
 *
 * დამატებისას: სახელი აქაც, KS_MATH_FNS-შიც და resources/views/partials/ks-math-js.blade.php-შიც.
 */

if (! defined('KS_MATH_FNS')) {
    define('KS_MATH_FNS', [
        'round', 'floor', 'ceil', 'abs', 'min', 'max', 'pow', 'sqrt',
        'topsum', 'botsum', 'kmax', 'kmin', 'median',
        'sum', 'cnt_gt', 'cnt_lt', 'cnt_ge', 'cnt_le', 'cnt_eq', 'sum_gt', 'sum_lt', 'sum_ge', 'sum_le', 'cnt_in', 'sum_in',
        'cnt_even', 'cnt_odd', 'cnt_1d', 'cnt_2d', 'sum_even', 'sum_odd', 'sum_1d', 'sum_2d',
        'max_even', 'min_even', 'max_odd', 'min_odd', 'max_1d', 'min_1d', 'max_2d', 'min_2d',
        'pos_asc', 'pos_desc', 'near', 'near_cnt', 'distinct', 'pair_cnt',
    ]);
}

if (! function_exists('topsum')) {
    function topsum($k, ...$xs) { rsort($xs); return array_sum(array_slice($xs, 0, max(0, (int) $k))); }
}
if (! function_exists('botsum')) {
    function botsum($k, ...$xs) { sort($xs); return array_sum(array_slice($xs, 0, max(0, (int) $k))); }
}
if (! function_exists('kmax')) {
    function kmax($k, ...$xs) { rsort($xs); return $xs[max(0, (int) $k - 1)] ?? 0; }
}
if (! function_exists('kmin')) {
    function kmin($k, ...$xs) { sort($xs); return $xs[max(0, (int) $k - 1)] ?? 0; }
}
if (! function_exists('median')) {
    function median(...$xs) {
        if (! $xs) return 0;
        sort($xs);
        $n = count($xs);
        return $n % 2 ? $xs[intdiv($n, 2)] : intdiv($xs[$n / 2 - 1] + $xs[$n / 2], 2);
    }
}

// ── რიცხვთა სიმრავლე ──
if (! function_exists('ks_pick')) {
    /** @internal ფილტრი: დაბრუნებს მხოლოდ იმ რიცხვებს, რომლებიც $f-ს აკმაყოფილებს */
    function ks_pick(array $xs, callable $f): array { return array_values(array_filter(array_map('intval', $xs), $f)); }
    function ks_is1d($n) { return abs($n) <= 9; }
    function ks_is2d($n) { return abs($n) >= 10 && abs($n) <= 99; }
    function ks_ext(array $xs, bool $max) { return $xs ? ($max ? max($xs) : min($xs)) : 0; }
}
if (! function_exists('sum'))      { function sum(...$xs) { return array_sum(array_map('intval', $xs)); } }
if (! function_exists('cnt_gt'))   { function cnt_gt($x, ...$xs) { return count(ks_pick($xs, fn ($n) => $n > $x)); } }
if (! function_exists('cnt_lt'))   { function cnt_lt($x, ...$xs) { return count(ks_pick($xs, fn ($n) => $n < $x)); } }
if (! function_exists('cnt_ge'))   { function cnt_ge($x, ...$xs) { return count(ks_pick($xs, fn ($n) => $n >= $x)); } }
if (! function_exists('cnt_le'))   { function cnt_le($x, ...$xs) { return count(ks_pick($xs, fn ($n) => $n <= $x)); } }
if (! function_exists('cnt_eq'))   { function cnt_eq($x, ...$xs) { return count(ks_pick($xs, fn ($n) => $n == $x)); } }
if (! function_exists('sum_gt'))   { function sum_gt($x, ...$xs) { return array_sum(ks_pick($xs, fn ($n) => $n > $x)); } }
if (! function_exists('sum_lt'))   { function sum_lt($x, ...$xs) { return array_sum(ks_pick($xs, fn ($n) => $n < $x)); } }
if (! function_exists('sum_ge'))   { function sum_ge($x, ...$xs) { return array_sum(ks_pick($xs, fn ($n) => $n >= $x)); } }
if (! function_exists('sum_le'))   { function sum_le($x, ...$xs) { return array_sum(ks_pick($xs, fn ($n) => $n <= $x)); } }
if (! function_exists('cnt_in'))   { function cnt_in($a, $b, ...$xs) { return count(ks_pick($xs, fn ($n) => $n > $a && $n < $b)); } }
if (! function_exists('sum_in'))   { function sum_in($a, $b, ...$xs) { return array_sum(ks_pick($xs, fn ($n) => $n > $a && $n < $b)); } }
if (! function_exists('cnt_even')) { function cnt_even(...$xs) { return count(ks_pick($xs, fn ($n) => $n % 2 == 0)); } }
if (! function_exists('cnt_odd'))  { function cnt_odd(...$xs) { return count(ks_pick($xs, fn ($n) => $n % 2 != 0)); } }
if (! function_exists('cnt_1d'))   { function cnt_1d(...$xs) { return count(ks_pick($xs, 'ks_is1d')); } }
if (! function_exists('cnt_2d'))   { function cnt_2d(...$xs) { return count(ks_pick($xs, 'ks_is2d')); } }
if (! function_exists('sum_even')) { function sum_even(...$xs) { return array_sum(ks_pick($xs, fn ($n) => $n % 2 == 0)); } }
if (! function_exists('sum_odd'))  { function sum_odd(...$xs) { return array_sum(ks_pick($xs, fn ($n) => $n % 2 != 0)); } }
if (! function_exists('sum_1d'))   { function sum_1d(...$xs) { return array_sum(ks_pick($xs, 'ks_is1d')); } }
if (! function_exists('sum_2d'))   { function sum_2d(...$xs) { return array_sum(ks_pick($xs, 'ks_is2d')); } }
if (! function_exists('max_even')) { function max_even(...$xs) { return ks_ext(ks_pick($xs, fn ($n) => $n % 2 == 0), true); } }
if (! function_exists('min_even')) { function min_even(...$xs) { return ks_ext(ks_pick($xs, fn ($n) => $n % 2 == 0), false); } }
if (! function_exists('max_odd'))  { function max_odd(...$xs) { return ks_ext(ks_pick($xs, fn ($n) => $n % 2 != 0), true); } }
if (! function_exists('min_odd'))  { function min_odd(...$xs) { return ks_ext(ks_pick($xs, fn ($n) => $n % 2 != 0), false); } }
if (! function_exists('max_1d'))   { function max_1d(...$xs) { return ks_ext(ks_pick($xs, 'ks_is1d'), true); } }
if (! function_exists('min_1d'))   { function min_1d(...$xs) { return ks_ext(ks_pick($xs, 'ks_is1d'), false); } }
if (! function_exists('max_2d'))   { function max_2d(...$xs) { return ks_ext(ks_pick($xs, 'ks_is2d'), true); } }
if (! function_exists('min_2d'))   { function min_2d(...$xs) { return ks_ext(ks_pick($xs, 'ks_is2d'), false); } }
if (! function_exists('pos_asc'))  {
    function pos_asc($x, ...$xs) { $a = array_map('intval', $xs); sort($a); $i = array_search((int) $x, $a, true); return $i === false ? 0 : $i + 1; }
}
if (! function_exists('pos_desc')) {
    function pos_desc($x, ...$xs) { $a = array_map('intval', $xs); rsort($a); $i = array_search((int) $x, $a, true); return $i === false ? 0 : $i + 1; }
}
if (! function_exists('near')) {
    function near($x, ...$xs) {
        $best = null;
        foreach (array_map('intval', $xs) as $n) {
            if ($best === null || abs($n - $x) < abs($best - $x) || (abs($n - $x) == abs($best - $x) && $n < $best)) $best = $n;
        }
        return $best ?? 0;
    }
}
if (! function_exists('near_cnt')) {
    function near_cnt($x, ...$xs) {
        if (! $xs) return 0;
        $d = array_map(fn ($n) => abs((int) $n - $x), $xs);
        $m = min($d);
        return count(array_filter($d, fn ($v) => $v == $m));
    }
}
if (! function_exists('distinct')) { function distinct(...$xs) { return count(array_unique(array_map('intval', $xs))); } }
if (! function_exists('pair_cnt')) {
    function pair_cnt($s, ...$xs) {
        $a = array_map('intval', $xs); $c = 0;
        for ($i = 0; $i < count($a); $i++) for ($j = $i + 1; $j < count($a); $j++) if ($a[$i] + $a[$j] == $s) $c++;
        return $c;
    }
}
