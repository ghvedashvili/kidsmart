{{-- ფორმულის ფუნქციები ბრაუზერში (გადახედვა/შემოწმება) — app/Support/ks_math.php-ის ზუსტი ასლი. ახალი ფუნქცია ორივეგან დაამატე. --}}
@once
<script>
window.KS_MF = (function () {
    var I = function (xs) { return [].map.call(xs, function (x) { return Math.trunc(Number(x)) || 0; }); };
    var srt = function (xs, desc) { return I(xs).sort(function (a, b) { return desc ? b - a : a - b; }); };
    // ძველი ფუნქციები (topsum…median) PHP-ში რიცხვებს არ ამრგვალებს — აქაც ისე, რომ ათწილადებზე გადახედვა არ აირიოს
    var srtN = function (xs, desc) { return [].map.call(xs, Number).sort(function (a, b) { return desc ? b - a : a - b; }); };
    var tot = function (a) { return a.reduce(function (s, x) { return s + x; }, 0); };
    var pick = function (xs, f) { return I(xs).filter(f); };
    var ext = function (a, mx) { return a.length ? (mx ? Math.max.apply(null, a) : Math.min.apply(null, a)) : 0; };
    var ev = function (n) { return n % 2 === 0; }, od = function (n) { return n % 2 !== 0; };
    var d1 = function (n) { return Math.abs(n) <= 9; }, d2 = function (n) { return Math.abs(n) >= 10 && Math.abs(n) <= 99; };
    var rest = function (args, k) { return [].slice.call(args, k); };
    var pos = function (x, xs, desc) { var i = srt(xs, desc).indexOf(Math.trunc(Number(x))); return i < 0 ? 0 : i + 1; };
    return {
        topsum: function (k) { return tot(srtN(rest(arguments, 1), true).slice(0, Math.max(0, Math.trunc(k)))); },
        botsum: function (k) { return tot(srtN(rest(arguments, 1), false).slice(0, Math.max(0, Math.trunc(k)))); },
        kmax: function (k) { var a = srtN(rest(arguments, 1), true); var v = a[Math.max(0, Math.trunc(k) - 1)]; return v === undefined ? 0 : v; },
        kmin: function (k) { var a = srtN(rest(arguments, 1), false); var v = a[Math.max(0, Math.trunc(k) - 1)]; return v === undefined ? 0 : v; },
        median: function () { var a = srtN(arguments, false), n = a.length; return n ? (n % 2 ? a[(n - 1) / 2] : Math.floor((a[n / 2 - 1] + a[n / 2]) / 2)) : 0; },
        sum: function () { return tot(I(arguments)); },
        cnt_gt: function (x) { return pick(rest(arguments, 1), function (n) { return n > x; }).length; },
        cnt_lt: function (x) { return pick(rest(arguments, 1), function (n) { return n < x; }).length; },
        cnt_ge: function (x) { return pick(rest(arguments, 1), function (n) { return n >= x; }).length; },
        cnt_le: function (x) { return pick(rest(arguments, 1), function (n) { return n <= x; }).length; },
        cnt_eq: function (x) { return pick(rest(arguments, 1), function (n) { return n == x; }).length; },
        sum_gt: function (x) { return tot(pick(rest(arguments, 1), function (n) { return n > x; })); },
        sum_lt: function (x) { return tot(pick(rest(arguments, 1), function (n) { return n < x; })); },
        sum_ge: function (x) { return tot(pick(rest(arguments, 1), function (n) { return n >= x; })); },
        sum_le: function (x) { return tot(pick(rest(arguments, 1), function (n) { return n <= x; })); },
        cnt_in: function (a, b) { return pick(rest(arguments, 2), function (n) { return n > a && n < b; }).length; },
        sum_in: function (a, b) { return tot(pick(rest(arguments, 2), function (n) { return n > a && n < b; })); },
        cnt_even: function () { return pick(arguments, ev).length; },
        cnt_odd: function () { return pick(arguments, od).length; },
        cnt_1d: function () { return pick(arguments, d1).length; },
        cnt_2d: function () { return pick(arguments, d2).length; },
        sum_even: function () { return tot(pick(arguments, ev)); },
        sum_odd: function () { return tot(pick(arguments, od)); },
        sum_1d: function () { return tot(pick(arguments, d1)); },
        sum_2d: function () { return tot(pick(arguments, d2)); },
        max_even: function () { return ext(pick(arguments, ev), true); },
        min_even: function () { return ext(pick(arguments, ev), false); },
        max_odd: function () { return ext(pick(arguments, od), true); },
        min_odd: function () { return ext(pick(arguments, od), false); },
        max_1d: function () { return ext(pick(arguments, d1), true); },
        min_1d: function () { return ext(pick(arguments, d1), false); },
        max_2d: function () { return ext(pick(arguments, d2), true); },
        min_2d: function () { return ext(pick(arguments, d2), false); },
        pos_asc: function (x) { return pos(x, rest(arguments, 1), false); },
        pos_desc: function (x) { return pos(x, rest(arguments, 1), true); },
        near: function (x) {
            var b = null;
            I(rest(arguments, 1)).forEach(function (n) { if (b === null || Math.abs(n - x) < Math.abs(b - x) || (Math.abs(n - x) === Math.abs(b - x) && n < b)) b = n; });
            return b === null ? 0 : b;
        },
        near_cnt: function (x) {
            var d = I(rest(arguments, 1)).map(function (n) { return Math.abs(n - x); });
            if (!d.length) return 0;
            var m = Math.min.apply(null, d);
            return d.filter(function (v) { return v === m; }).length;
        },
        distinct: function () { var s = {}; I(arguments).forEach(function (n) { s[n] = 1; }); return Object.keys(s).length; },
        pair_cnt: function (s) {
            var a = I(rest(arguments, 1)), c = 0;
            for (var i = 0; i < a.length; i++) for (var j = i + 1; j < a.length; j++) if (a[i] + a[j] == s) c++;
            return c;
        }
    };
})();
</script>
@endonce
