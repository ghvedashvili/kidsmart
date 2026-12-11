<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

// topsum / botsum / kmax / kmin / median / cnt_gt / sum_even … — ფორმულებისთვის (სია და აღწერა: app/Support/ks_math.php)
require_once __DIR__ . '/../Support/ks_math.php';

class QuestionTemplate extends Model
{
    use SoftDeletes;

    protected $fillable = ['topic_id', 'grade_id', 'theme_id', 'question_group_id', 'difficulty', 'is_olympiad', 'is_active', 'sequence', 'answer_type', 'question_type', 'title', 'template_text', 'hint_text', 'correct_formula', 'num_config', 'distractors', 'conditions',
        'created_by', 'review_status', 'review_comment', 'reviewed_by', 'reviewed_at', 'submitted_at', 'teacher_data', 'flagged_by', 'flagged_at'];

    protected $casts = ['num_config' => 'array', 'distractors' => 'array', 'conditions' => 'array', 'is_olympiad' => 'boolean', 'is_active' => 'boolean', 'sequence' => 'integer',
        'teacher_data' => 'array', 'reviewed_at' => 'datetime', 'submitted_at' => 'datetime', 'flagged_at' => 'datetime'];

    // მასწავლებლის კითხვის განხილვის სტატუსები (null — ადმინის/ძველი კითხვა)
    public const REVIEW_PENDING  = 'pending';
    public const REVIEW_REJECTED = 'rejected';
    public const REVIEW_APPROVED = 'approved';
    // მასწავლებელმა არსებულ (ბავშვებთან ჩართულ) კითხვაზე შეცდომა აღმოაჩინა → გამოირთო და ადმინთან გაიგზავნა
    public const REVIEW_FLAGGED  = 'flagged';

    protected static function booted(): void
    {
        static::saving(function (self $t) {
            $user = auth()->user();
            // მასწავლებლის შექმნილი კითხვა ბავშვებთან მხოლოდ ადმინის დადასტურების შემდეგ ხვდება —
            // ადმინის ფორმიდან შენახვისასაც (თუ მასწავლებელს იქ წვდომა აქვს)
            if ($user && $user->role === 'teacher') {
                if (! $t->exists) {
                    $t->created_by ??= $user->id;
                    $t->review_status = self::REVIEW_PENDING;
                    $t->submitted_at ??= now();
                }
                if ($t->review_status !== self::REVIEW_APPROVED) $t->is_active = false;
                return;
            }
            // ადმინმა განსახილველი კითხვა პირდაპირ ჩართო → დადასტურებულად ჩაითვალოს
            if ($t->isDirty('is_active') && $t->is_active && in_array($t->review_status, [self::REVIEW_PENDING, self::REVIEW_REJECTED, self::REVIEW_FLAGGED], true)) {
                // შენიშვნიანი კითხვა თავის წინა სტატუსს უბრუნდება (ადმინის კითხვა — null)
                $t->review_status = $t->review_status === self::REVIEW_FLAGGED
                    ? (((array) ($t->teacher_data ?? []))['flag']['prev_status'] ?? null)
                    : self::REVIEW_APPROVED;
                $t->reviewed_by ??= $user?->id;
                $t->reviewed_at = now();
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function flagger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'flagged_by');
    }

    /**
     * კითხვის ამოღება ყველგან, სადაც ბავშვი შეიძლება შეხვდეს: ახალ ტესტებს, ვარჯიშს და ოლიმპიადას
     * is_active=false უკვე გამორიცხავს; აქ — უკვე შექმნილი, ჯერ დაუსრულებელი ტესტებიდან ამოღება.
     * ბრუნდება შეცვლილი ტესტების რაოდენობა.
     */
    public function withdrawFromOpenTests(): int
    {
        $rows = TestQuestion::where('template_id', $this->id)
            ->whereHas('test', fn ($q) => $q->whereNull('completed_at'))
            ->get(['id', 'test_id']);
        if ($rows->isEmpty()) return 0;

        \Illuminate\Support\Facades\DB::transaction(function () use ($rows) {
            foreach ($rows->groupBy('test_id') as $testId => $qs) {
                TestQuestion::whereIn('id', $qs->pluck('id'))->delete();
                $left = TestQuestion::where('test_id', $testId)->count();
                // ცარიელი ტესტი TestController::show()-ში თავისით წაიშლება
                Test::whereKey($testId)->update(['total_questions' => $left]);
            }
        });
        return $rows->pluck('test_id')->unique()->count();
    }

    private function evalExpr(string $expr, array $vars): int
    {
        $e = $expr;
        foreach ($vars as $k => $v) {
            $e = str_replace($k, (string) $v, $e);
        }
        // Any bare word surviving variable substitution must be one of the
        // whitelisted math functions — everything else (an unresolved
        // variable, a typo'd/foreign identifier) is dropped here, BEFORE the
        // general character filter below, so eval() can never be handed a
        // real PHP function/constant name to call.
        $e = preg_replace_callback('/[a-zA-Z_][a-zA-Z0-9_]*/', fn ($m) => in_array($m[0], self::MATH_FNS, true) ? $m[0] : '', $e);
        $e = preg_replace('/[^0-9a-zA-Z_+\-*\/(),\s%.]/', '', $e);
        // @ only suppresses warnings — malformed input (e.g. an unresolved variable
        // name leaving stray tokens, or two numbers left adjacent with no operator
        // between them) makes eval() throw a real ParseError/Error, which @ does NOT
        // catch. Without this try/catch, one bad formula crashes the whole request.
        try {
            $result = @eval("return (int)({$e});");
        } catch (\Throwable $ex) {
            $result = false;
        }
        return ($result === false || !is_numeric($result) || !is_finite((float) $result)) ? 0 : (int) $result;
    }

    private function conditionsMet(array $conditions, array $vars): bool
    {
        foreach ($conditions as $c) {
            $l = $this->evalExpr((string) ($c['left']  ?? '0'), $vars);
            $r = $this->evalExpr((string) ($c['right'] ?? '0'), $vars);
            $ok = match($c['op'] ?? '') {
                '>'   => $l > $r,
                '<'   => $l < $r,
                '>='  => $l >= $r,
                '<='  => $l <= $r,
                '=='  => $l === $r,
                '!='  => $l !== $r,
                '%0'  => $r !== 0 && $l % $r === 0,
                '!%0' => $r !== 0 && $l % $r !== 0,
                default => true,
            };
            if (!$ok) return false;
        }
        return true;
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    /** კითხვის კლასი — თემები ყველა კლასისთვის საერთოა, კლასი და დონე კითხვას აქვს */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function theme(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Theme::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(QuestionGroup::class, 'question_group_id');
    }

    public function isPyramid(): bool    { return $this->question_type === 'pyramid'; }
    public function isCode(): bool       { return $this->question_type === 'code'; }
    public function isCrossword(): bool  { return $this->question_type === 'crossword'; }
    public function isScale(): bool      { return $this->question_type === 'scale'; }
    public function isDataTable(): bool  { return $this->question_type === 'data_table'; }

    public function generate(?Theme $theme = null): array
    {
        if ($this->isPyramid())   return $this->generatePyramid();
        if ($this->isCode())      return $this->generateCode();
        if ($this->isCrossword()) return $this->generateCrossword();
        if ($this->isScale())     return $this->generateScale();
        if ($this->isDataTable()) return $this->generateDataTable();
        return $this->answer_type === 'text'
            ? $this->generateText($theme)
            : $this->generateNumeric($theme);
    }

    /**
     * Balance-scale puzzle: two pans, each holding a fixed (admin-authored)
     * composition of "weight" items (value shown directly) and/or "emoji" items
     * (weight hidden, rolled fresh each generation — see ScaleService::build()).
     * One side ends up lighter; the child must say what it takes to balance it —
     * either a plain number (weight-kind answer, or emoji-kind with answer_type
     * numeric_input, which also names the emoji in the prompt) or, in MC mode,
     * pick the correct "{count} {emoji}" figure from 4 options (emoji identity
     * not revealed in advance).
     */
    public function generateScale(): array
    {
        $cfg     = $this->num_config ?? [];
        $symbols = is_array($cfg['symbols'] ?? null) ? $cfg['symbols'] : [];
        $left    = is_array($cfg['left']    ?? null) ? $cfg['left']    : [];
        $right   = is_array($cfg['right']   ?? null) ? $cfg['right']   : [];
        $countMin = max(1, (int) ($cfg['count_min'] ?? 1));
        $countMax = max($countMin, (int) ($cfg['count_max'] ?? 6));
        $isMc     = $this->answer_type !== 'numeric_input';
        $hasCustomPrompt = trim((string) $this->template_text) !== '';

        // Letters (A, B, C...) are the names the admin builds both {{A}}-style
        // template_text tokens and "conditions" rows against — assigned
        // positionally from $symbols in save order, same as the admin form's
        // display labels (scaleSymbolLabel()).
        $letterMap = [];
        $li = 0;
        foreach (array_keys($symbols) as $key) {
            $letterMap[chr(65 + $li)] = $key;
            $li++;
        }

        // Conditions constrain how the symbols' rolled weights relate to each
        // other, reusing the same conditionsMet()/evalExpr() engine the plain
        // numeric templates use — just against these letter-named weights
        // instead of N1/N2. Checked on every ScaleService::build() attempt, so
        // an impossible condition just exhausts the retry budget like any other
        // unsatisfiable constraint (caught below as QuestionGenerationException).
        $conditions = $this->conditions ?? [];
        $conditionsCheck = empty($conditions) ? null : function (array $weights) use ($conditions, $letterMap) {
            $letterWeights = [];
            foreach ($letterMap as $letter => $key) {
                $letterWeights[$letter] = $weights[$key] ?? 0;
            }
            return $this->conditionsMet($conditions, $letterWeights);
        };

        try {
            $result = \App\Services\ScaleService::build($symbols, $left, $right, $countMin, $countMax, $hasCustomPrompt, $conditionsCheck);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('QuestionTemplate: scale config never resolved after retries', [
                'template_id' => $this->id,
                'error'       => $e->getMessage(),
            ]);
            throw new \App\Exceptions\QuestionGenerationException("Template #{$this->id}: scale config never resolved");
        }

        // The answer symbol is chosen automatically (see ScaleService::build()),
        // not admin-picked — varies freely between generations of the same
        // template, as long as it's one of the symbols not placed on either pan.
        $answerKey   = $result['answer_key'];
        $answerKind  = $result['blank_kind'];
        $answerValue = (int) $result['answer_value'];

        if ($answerKind === 'weight') {
            $ansData = $this->buildMcOptions($answerValue);
        } elseif ($isMc) {
            $ansData = \App\Services\ScaleService::buildEmojiOptions($symbols, $answerKey, $answerValue, $countMin, $countMax, $result['weights']);
        } else {
            $ansData = ['options' => null, 'correct_answer' => (string) $answerValue];
        }

        $isMcResolved = ! empty($ansData['options']);

        $defaultPrompt = $isMcResolved
            ? 'რომელი ვარიანტი დააბალანსებს სასწორს? ⚖️'
            : ($answerKind === 'weight'
                ? 'რა წონა აკლია, რომ სასწორი დაბალანსდეს? ⚖️'
                : 'რამდენი ' . ($result['blank_symbol'] ?? '') . ' დასამატებელია, რომ სასწორი დაბალანსდეს? ⚖️');
        $prompt = $hasCustomPrompt ? $this->template_text : $defaultPrompt;

        // {{A}}, {{B}}... in a custom prompt resolve to that symbol's rolled
        // value — the number itself for a weight-kind symbol (the just-solved
        // answer value if it won this round as the answer — checked FIRST,
        // since every symbol now gets a throwaway provisional roll regardless,
        // so `??` alone would wrongly prefer that over the real solved value —
        // or its own rolled weight otherwise), or the emoji character for an
        // emoji-kind symbol (never its hidden weight, which would spoil the puzzle).
        foreach ($letterMap as $letter => $key) {
            $conf = $symbols[$key] ?? [];
            if (($conf['kind'] ?? 'emoji') === 'weight') {
                $val = ($key === $answerKey) ? $answerValue : ($result['weights'][$key] ?? '?');
            } else {
                $val = $conf['symbol'] ?? '❓';
            }
            $prompt = str_replace("{{{$letter}}}", (string) $val, $prompt);
        }

        $questionData = [
            'type'         => 'scale',
            'prompt'       => $prompt,
            'left'         => $result['left'],
            'right'        => $result['right'],
            'blank_side'   => $result['blank_side'],
            'blank_kind'   => $answerKind,
            'blank_symbol' => $isMcResolved ? null : $result['blank_symbol'],
        ];

        return array_merge(
            ['question_text' => json_encode($questionData), 'hint_text' => $this->hint_text ?: null],
            $ansData
        );
    }

    public function generateCrossword(): array
    {
        $cfg  = $this->num_config ?? [];
        $rows = in_array((int)($cfg['rows'] ?? 2), [2, 3]) ? (int)$cfg['rows'] : 2;
        $cols = in_array((int)($cfg['cols'] ?? 2), [2, 3]) ? (int)$cfg['cols'] : 2;
        $result = \App\Services\CrosswordService::build(
            (int)  ($cfg['min_val']      ?? 1),
            (int)  ($cfg['max_val']      ?? 10),
            (array)($cfg['operators']    ?? ['+']),
            $rows,
            $cols,
            (int)  ($cfg['revealed_count'] ?? 0)
        );
        return array_merge($result, ['hint_text' => $this->hint_text ?: null]);
    }

    /**
     * Data-table analysis: an admin-authored rows×cols table (row labels,
     * column headers, min/max value range) gets freshly rolled numbers every
     * generation (see DataTableService::build(), which also retries to keep
     * every candidate's derived value distinct — two tied numbers would make
     * the "winner" look arbitrary). The child picks a ROW (e.g. "which club
     * has the most girls?") or, when $answerAxis is 'col', a COLUMN (e.g.
     * "which gender has more children, summed across both clubs?") — a
     * standard MC answer (a row label or column header), not a numeric one.
     * $analyzedIndices are indices along the OTHER axis, combined by
     * $analysisOp — sum/diff/max/min — into one derived value per row (or
     * column); "best" is highest by default, or lowest when $winnerMode is
     * 'min' (e.g. "which club has the FEWEST children?"). With a single
     * analyzed index, every op is equivalent to just reading that one value
     * directly. Distractor options are always OTHER REAL labels along the
     * answer axis (never fabricated) — up to 3, so fewer than 4 candidates
     * simply offers fewer options (minimum 2).
     */
    public function generateDataTable(): array
    {
        $cfg  = $this->num_config ?? [];
        $rows = max(2, min(8, (int) ($cfg['rows'] ?? 3)));
        $cols = max(1, min(6, (int) ($cfg['cols'] ?? 1)));

        $rowLabels = array_values((array) ($cfg['row_labels'] ?? []));
        for ($i = count($rowLabels); $i < $rows; $i++) $rowLabels[] = (string) ($i + 1);
        $rowLabels = array_slice($rowLabels, 0, $rows);

        $colHeaders = array_values((array) ($cfg['col_headers'] ?? []));
        for ($i = count($colHeaders); $i < $cols; $i++) $colHeaders[] = (string) ($i + 1);
        $colHeaders = array_slice($colHeaders, 0, $cols);

        $rawAxis = $cfg['answer_axis'] ?? 'row';
        $answerAxis = in_array($rawAxis, ['row', 'col'], true) ? $rawAxis : 'row';
        // A column-answer question needs 2+ columns to choose between — with
        // only 1, there's nothing to quiz on, so fall back to the always-valid
        // row axis (rows is already clamped to a minimum of 2, above).
        if ($answerAxis === 'col' && $cols < 2) $answerAxis = 'row';
        $isCol = $answerAxis === 'col';
        $otherAxisSize = $isCol ? $rows : $cols;

        // 'analyzed_indices' (new) is 1+ indices along the OTHER axis; for the
        // original row-answer axis, falls back to the older 'analyzed_cols'
        // (array) or 'analyzed_col_index' (single int) keys for any template
        // saved before this generalization — neither applies to the brand new
        // column-answer axis, which has no legacy data to be compatible with.
        $rawIndices = is_array($cfg['analyzed_indices'] ?? null) && count($cfg['analyzed_indices'])
            ? $cfg['analyzed_indices']
            : ((! $isCol && is_array($cfg['analyzed_cols'] ?? null) && count($cfg['analyzed_cols']))
                ? $cfg['analyzed_cols']
                : [$isCol ? 0 : ($cfg['analyzed_col_index'] ?? 0)]);
        $analyzedIndices = array_values(array_unique(array_map(fn ($i) => max(0, min($otherAxisSize - 1, (int) $i)), $rawIndices)));
        sort($analyzedIndices);
        if (! $analyzedIndices) $analyzedIndices = [0];

        $rawOp = $cfg['analysis_op'] ?? 'sum';
        $analysisOp = in_array($rawOp, ['sum', 'diff', 'max', 'min'], true) ? $rawOp : 'sum';

        $rawWinnerMode = $cfg['winner_mode'] ?? 'max';
        $winnerMode = in_array($rawWinnerMode, ['max', 'min'], true) ? $rawWinnerMode : 'max';

        $minVal = (int) ($cfg['min_val'] ?? 1);
        $maxVal = max($minVal, (int) ($cfg['max_val'] ?? 100));

        $result = \App\Services\DataTableService::build($rows, $cols, $rowLabels, $colHeaders, $answerAxis, $analyzedIndices, $analysisOp, $winnerMode, $minVal, $maxVal);

        $winnerIndex = $result['winner_index'];
        $labelPool = $isCol ? $colHeaders : $rowLabels;
        $correctLabel = $labelPool[$winnerIndex];

        $otherIndexes = array_values(array_diff(range(0, count($labelPool) - 1), [$winnerIndex]));
        shuffle($otherIndexes);
        $wrongLabels = array_map(fn ($i) => $labelPool[$i], array_slice($otherIndexes, 0, 3));

        $options = array_merge([$correctLabel], $wrongLabels);
        shuffle($options);

        $questionData = [
            'type'              => 'data_table',
            'prompt'            => $this->template_text,
            'row_labels'        => $rowLabels,
            'col_headers'       => $colHeaders,
            'data'              => $result['data'],
            'answer_axis'       => $answerAxis,
            'analyzed_indices'  => $analyzedIndices,
            'analysis_op'       => $analysisOp,
            'winner_mode'       => $winnerMode,
            'winner_index'      => $winnerIndex,
        ];

        return [
            'question_text'  => json_encode($questionData),
            'correct_answer' => $correctLabel,
            'options'        => array_values($options),
            'hint_text'      => $this->hint_text ?: null,
        ];
    }

    public function generateCode(): array
    {
        $cfg = $this->num_config ?? [];
        $result = \App\Services\CodeService::build(
            (int)  ($cfg['symbol_count']  ?? 3),
            (int)  ($cfg['min_val']       ?? 1),
            (int)  ($cfg['max_val']       ?? 9),
            (array)($cfg['operators']     ?? ['+']),
            (int)  ($cfg['vars_per_eq']   ?? 2),
            (bool) ($cfg['unique_values'] ?? false)
        );
        return array_merge($result, ['hint_text' => $this->hint_text ?: null]);
    }

    public function generatePyramid(): array
    {
        $cfg         = $this->num_config ?? [];
        $height      = max(3, (int) ($cfg['height']       ?? 3));
        $maxBase     = max(2, (int) ($cfg['max_base']     ?? 9));
        $hiddenCount = max(1, (int) ($cfg['hidden_count'] ?? 2));

        $result = \App\Services\PyramidService::build($height, $maxBase, $hiddenCount);

        return [
            'type'           => 'pyramid',
            'rows'           => $result['rows'],
            'solutions'      => $result['solutions'],
            'question_text'  => json_encode($result['rows']),
            'correct_answer' => json_encode($result['solutions']),
            'hint_text'      => $this->hint_text ?: null,
            'options'        => null,
        ];
    }

    /**
     * Text-answer templates can now also declare num_config variables (random,
     * derived, operator) the same way numeric ones do — so a question can compare
     * computed quantities and pick a THEME variable (a text answer) based on that
     * comparison. {{N1}}, {{X}}, etc. render in the text/hint exactly as the numeric
     * generator does (operator vars show their Georgian label); "correct_formula"
     * can then be either a plain variable name (existing behavior, unchanged) or a
     * conditional formula — see resolveTextFormula().
     */
    private function generateText(Theme $theme): array
    {
        $themeVars = $theme->resolveVariables();
        $themeVars['__ALL__']   = 'ყველა პასუხი სწორეა';
        $themeVars['__NONE__']  = 'არცერთი სწორი არ არის';
        $themeVars['__EQUAL__'] = 'თანაბარია';

        ['numVars' => $numVars, 'displayVars' => $displayNumVars] = $this->resolveNumConfigVars();
        $vars = array_merge($displayNumVars, $themeVars);

        $correct = $this->resolveTextFormula(trim((string) $this->correct_formula), $numVars, $themeVars);

        $dist = $this->distractors ?? [];
        $optionVarNames = $dist['vars'] ?? [];
        $wrongCount = max(1, (int) ($dist['count'] ?? 3));

        // A distractor "var name" is normally looked up directly, but it may
        // instead be a hand-typed template combining several vars into one
        // string (e.g. "{{N1}} და {{N2}}") — the admin form's chip picker can
        // only select a single existing variable's value, so this is the only
        // way to express a combined distractor like the correct answer often is.
        // A "{{*}}" slot (instead of a named var) is a WILDCARD — filled with a
        // random base variable's value each time the pattern is expanded below,
        // so one typed template auto-generates many distinct wrong answers
        // instead of the admin having to type out every combination by hand.
        $swappablePool = [];
        foreach (($this->num_config ?? []) as $key => $conf) {
            if (! is_array($conf) || str_starts_with((string) $key, '_')) continue;
            if (! empty($conf['operator']) || array_key_exists('derived', $conf) || array_key_exists('conditional', $conf)) continue;
            $swappablePool[] = $key;
        }
        // Each "{{*}}" slot in a SINGLE rendering must land on a DIFFERENT
        // variable — two slots independently picking the same one (e.g. both
        // landing on N1) would render as something like "2 და 2", which reads
        // as "delete two separate 2s" when only one position actually holds
        // that value. Shuffled once per call and consumed in order, so a
        // 2-slot pattern can never repeat a position within that rendering.
        $resolvePattern = function (string $tpl) use ($vars, $swappablePool) {
            $shuffledPool = $swappablePool;
            shuffle($shuffledPool);
            $idx = 0;
            return preg_replace_callback('/\{\{(\*|\w+)\}\}/', function ($m) use ($vars, $shuffledPool, &$idx) {
                if ($m[1] === '*') {
                    if (! $shuffledPool) return $m[0];
                    $pick = $shuffledPool[$idx % count($shuffledPool)];
                    $idx++;
                    return (string) ($vars[$pick] ?? '?');
                }
                return isset($vars[$m[1]]) ? (string) $vars[$m[1]] : $m[0];
            }, $tpl);
        };

        // Two wildcard-filled renderings that pick the SAME numbers in a
        // different order (e.g. "6 და 2" vs "2 და 6") are the same answer in
        // disguise when the slots are interchangeable — compared by their
        // sorted digit multiset rather than the literal string, so only one
        // ordering of any given pair ever shows up.
        $digitKey = function (string $s): string {
            preg_match_all('/\d+/', $s, $m);
            $nums = array_map('intval', $m[0]);
            sort($nums);
            return implode(',', $nums);
        };

        // __ALL__/__NONE__/__EQUAL__ (the SPEC-style special answers) are
        // PINNED — always included when selected, on top of $wrongCount —
        // while every plain variable and hand-typed template is the RANDOM
        // POOL that many are sampled from each generation, so an admin can
        // mark a wider set of plausible wrong answers without bloating every
        // question to more than 4 options.
        $seen = [$correct => true];
        $seenWildcardKeys = [$digitKey($correct) => true];
        $pinned = [];
        $pool = [];
        foreach ($optionVarNames as $varName) {
            if (str_contains($varName, '{{*}}')) {
                if (! $swappablePool) continue;
                for ($attempt = 0; $attempt < 30 && count($pool) < $wrongCount * 3; $attempt++) {
                    $val = $resolvePattern($varName);
                    $key = $digitKey($val);
                    if (isset($seen[$val]) || isset($seenWildcardKeys[$key])) continue;
                    $seen[$val] = true;
                    $seenWildcardKeys[$key] = true;
                    $pool[] = $val;
                }
                continue;
            }
            // ცვლადის სახელი არ არის → ტექსტი თვითონაა არასწორი პასუხი (მასწავლებლის ფიქსირებული ვარიანტი)
            $val = str_contains($varName, '{{') ? $resolvePattern($varName) : ($vars[$varName] ?? $varName);
            // A candidate that happens to resolve to the same text as the
            // correct answer this round would be a second "correct" option in
            // disguise, not a wrong one — drop it rather than show a
            // duplicate (or silently eating one of the wrong-answer slots).
            if (isset($seen[$val])) continue;
            $seen[$val] = true;
            in_array($varName, ['__ALL__', '__NONE__', '__EQUAL__'], true) ? $pinned[] = $val : $pool[] = $val;
        }
        shuffle($pool);
        $options = array_merge($pinned, array_slice($pool, 0, $wrongCount));
        array_unshift($options, $correct);
        shuffle($options);

        $text = self::joinWordSuffixes(preg_replace('/\{\{(\w+)\}(?!\})/', '{{$1}}', $this->template_text), $vars);
        foreach ($vars as $k => $v) {
            $text = str_replace("{{{$k}}}", (string) $v, $text);
        }
        $text = preg_replace('/\{\{\w+\}\}/', '?', $text);

        $hint = null;
        if ($this->hint_text) {
            $h = self::joinWordSuffixes(preg_replace('/\{\{(\w+)\}\}(?!\})/', '{{$1}}', $this->hint_text), $vars);
            foreach ($vars as $k => $v) {
                $h = str_replace("{{{$k}}}", (string) $v, $h);
            }
            $hint = trim(preg_replace('/\{\{\w+\}\}/', '?', $h)) ?: null;
        }

        return [
            'question_text'  => $text,
            'hint_text'      => $hint,
            'options'        => $options,
            'correct_answer' => $correct,
            'vars'           => $vars, // ახსნის ანიმაციისთვის (QuestionExplanation)
        ];
    }

    /**
     * derived ცვლადები დამოკიდებულების მიხედვით: ჯერ ის, რომელზეც სხვა დამოკიდებულია.
     * ბაზის JSON სვეტი გასაღებებს თავისით ალაგებს (მოკლე სახელები წინ — „A“ „Q“-ზე ადრე),
     * ამიტომ ჩაწერის რიგს ვერ ვენდობით: „A = kmin(Q, …)“ „Q“-მდე გამოითვლებოდა და 0 გამოდიოდა.
     */
    private static function orderDerived(array $derivedConf): array
    {
        $deps = [];
        foreach ($derivedConf as $k => $c) {
            preg_match_all('/[A-Za-z_][A-Za-z0-9_]*/', (string) ($c['derived'] ?? ''), $m);
            $deps[$k] = array_values(array_filter(array_unique($m[0]), fn ($t) => $t !== (string) $k && array_key_exists($t, $derivedConf)));
        }
        $ordered = [];
        while (count($ordered) < count($derivedConf)) {
            $progress = false;
            foreach ($derivedConf as $k => $c) {
                if (isset($ordered[$k])) continue;
                if (array_diff($deps[$k], array_keys($ordered))) continue;
                $ordered[$k] = $c;
                $progress = true;
            }
            if (! $progress) { // წრიული დამოკიდებულება — დარჩენილები ძველი რიგით
                foreach ($derivedConf as $k => $c) $ordered[$k] ??= $c;
            }
        }
        return $ordered;
    }

    /**
     * Rolls num_config's variables (random, derived, operator) up to 200 times,
     * retrying until `conditions` and (if set) uniqueness are satisfied — the same
     * variable-resolution rules generateNumeric() uses, factored out so text-answer
     * templates can use num_config too without duplicating a numeric correct_formula
     * check they don't need (there's no formula to validate here, just variables).
     */
    private function resolveNumConfigVars(): array
    {
        $numConf = $this->num_config ?? [];
        $uniqueVars = (bool) ($numConf['_unique'] ?? false);

        $randomConf      = [];
        $derivedConf     = [];
        $operatorConf    = [];
        $conditionalConf = [];
        foreach ($numConf as $key => $conf) {
            if (! is_array($conf) || str_starts_with((string) $key, '_')) continue;
            if (! empty($conf['operator'])) {
                $operatorConf[$key] = $conf;
            } elseif (array_key_exists('derived', $conf)) {
                $derivedConf[$key] = $conf;
            } elseif (array_key_exists('conditional', $conf)) {
                $conditionalConf[$key] = $conf;
            } else {
                $randomConf[$key] = $conf;
            }
        }

        $derivedConf = self::orderDerived($derivedConf);
        $conditions = $this->conditions ?? [];
        $numVars = [];

        // Operator variables are picked ONCE per outer attempt, then only the random
        // values are retried for a batch of inner attempts — see generateNumeric()'s
        // matching comment for why re-rolling the operator on every attempt would
        // skew its distribution toward whichever option is easier to satisfy.
        $outerAttempts = 10;
        $innerAttempts = 20;
        $solved = false;
        for ($opAttempt = 0; $opAttempt < $outerAttempts && ! $solved; $opAttempt++) {
            $opVars = [];
            foreach ($operatorConf as $key => $conf) {
                $options = array_values(array_filter((array) ($conf['options'] ?? []), fn ($o) => isset(self::OPERATOR_LABELS[$o])));
                if (! $options) $options = ['+'];
                $opVars[$key] = $options[array_rand($options)];
            }

            for ($attempt = 0; $attempt < $innerAttempts; $attempt++) {
                $numVars = $opVars;
                foreach ($randomConf as $key => $conf) {
                    $numVars[$key] = self::rollVar($conf);
                }
                foreach ($derivedConf as $key => $conf) {
                    $numVars[$key] = $this->evalExpr((string) ($conf['derived'] ?? '0'), $numVars);
                }
                foreach ($conditionalConf as $key => $conf) {
                    $numVars[$key] = $this->resolveTextFormula((string) ($conf['conditional'] ?? ''), $numVars, []);
                }

                if ($uniqueVars) {
                    $uniqueCheck = array_diff_key($numVars, $operatorConf, $conditionalConf);
                    if (count(array_unique($uniqueCheck)) !== count($uniqueCheck)) continue;
                }
                if ($this->conditionsMet($conditions, $numVars)) { $solved = true; break; }
            }
        }

        $displayVars = $numVars;
        foreach ($operatorConf as $key => $conf) {
            if (isset($displayVars[$key])) {
                $displayVars[$key] = self::opLabel($conf, $displayVars[$key]);
            }
        }

        return ['numVars' => $numVars, 'displayVars' => $displayVars];
    }

    /**
     * Resolves a text-answer "correct_formula". Three forms:
     *   - a plain variable name (existing behavior) — looked up directly;
     *   - a conditional formula "COND?IFTRUE:IFFALSE", where COND compares two
     *     num_config expressions (>,<,>=,<=,==,!=) and IFTRUE/IFFALSE are each
     *     either a variable name or, recursively, another conditional formula —
     *     so chains like "A>B?X:C>D?Y:Z" work without extra syntax. A branch that
     *     isn't itself conditional falls through to the same plain-variable lookup
     *     as the base case;
     *   - literal text containing one or more "{{VAR}}" tokens (e.g. "{{DEL1}},{{DEL2}}")
     *     — each token is substituted with that variable's value, so two otherwise-
     *     unrelated variables can be combined into one answer string. Final fallback
     *     if nothing matches: the branch text itself (lets an admin write a literal
     *     word directly).
     */
    private function resolveTextFormula(string $formula, array $numVars, array $themeVars): string
    {
        $formula = $this->stripWrappingParens(trim($formula));
        $vars = array_merge($numVars, $themeVars);
        $qPos = $this->findTopLevelChar($formula, '?');
        if ($qPos === null) {
            if (isset($vars[$formula])) return (string) $vars[$formula];
            if (str_contains($formula, '{{')) {
                return preg_replace_callback(
                    '/\{\{(\w+)\}\}/',
                    fn ($m) => isset($vars[$m[1]]) ? (string) $vars[$m[1]] : $m[0],
                    $formula
                );
            }
            return $formula !== '' ? $formula : '?';
        }

        $condStr = trim(substr($formula, 0, $qPos));
        $restStr = substr($formula, $qPos + 1);
        $cPos = $this->findTopLevelChar($restStr, ':');
        if ($cPos === null) return '?';

        $ifTrueStr  = trim(substr($restStr, 0, $cPos));
        $ifFalseStr = trim(substr($restStr, $cPos + 1));

        $parts = $this->splitConditionExpr($condStr);
        if ($parts === null) return '?';
        [$left, $op, $right] = $parts;
        $condTrue = $this->conditionsMet([['left' => $left, 'op' => $op, 'right' => $right]], $numVars);

        return $this->resolveTextFormula($condTrue ? $ifTrueStr : $ifFalseStr, $numVars, $themeVars);
    }

    /**
     * Strips a single outer paren pair that wraps the ENTIRE string (e.g.
     * "(A>B?X:Y)" -> "A>B?X:Y"), repeating for multiple layers. Without this,
     * a parenthesized ternary branch like "COND?(A>B?X:Y):Z" would have its
     * chosen branch "(A>B?X:Y)" returned unevaluated — the outer parens shift
     * every character one paren-depth deeper, so findTopLevelChar never finds
     * the inner "?" at depth 0. Does NOT strip "(A)+(B)"-style pairs that don't
     * wrap the whole string, since the first "(" there closes before the end.
     */
    private function stripWrappingParens(string $s): string
    {
        while (strlen($s) >= 2 && $s[0] === '(' && substr($s, -1) === ')') {
            $depth = 0;
            $wrapsWhole = true;
            for ($i = 0, $len = strlen($s); $i < $len; $i++) {
                if ($s[$i] === '(') $depth++;
                elseif ($s[$i] === ')') {
                    $depth--;
                    if ($depth === 0 && $i !== $len - 1) { $wrapsWhole = false; break; }
                }
            }
            if (! $wrapsWhole) break;
            $s = trim(substr($s, 1, -1));
        }
        return $s;
    }

    /** First top-level (paren-depth 0) index of $char in $str, or null. */
    private function findTopLevelChar(string $str, string $char): ?int
    {
        $depth = 0;
        for ($i = 0; $i < strlen($str); $i++) {
            $c = $str[$i];
            if ($c === '(') $depth++;
            elseif ($c === ')') $depth--;
            elseif ($depth === 0 && $c === $char) return $i;
        }
        return null;
    }

    /** Splits "LEFT op RIGHT" on the first comparison operator found (checking
     *  2-char operators before 1-char ones so ">=" isn't mis-split as ">"). */
    private function splitConditionExpr(string $cond): ?array
    {
        foreach (['>=', '<=', '==', '!='] as $op) {
            $pos = strpos($cond, $op);
            if ($pos !== false) return [trim(substr($cond, 0, $pos)), $op, trim(substr($cond, $pos + 2))];
        }
        foreach (['>', '<'] as $op) {
            $pos = strpos($cond, $op);
            if ($pos !== false) return [trim(substr($cond, 0, $pos)), $op, trim(substr($cond, $pos + 1))];
        }
        return null;
    }

    /**
     * Georgian labels for the "operator" variable type's underlying math symbol —
     * {{X}} in template_text/hint_text shows the label ("ით მეტი"); the symbol
     * itself ("+") is what gets substituted into correct_formula.
     */
    private const OPERATOR_LABELS = [
        '+' => 'ით მეტი',
        '-' => 'ით ნაკლები',
        '*' => 'ჯერ მეტი',
        '/' => 'ჯერ ნაკლები',
    ];

    /**
     * operator ცვლადის სიტყვა ტექსტში: თუ ცვლადს აქვს საკუთარი "labels"
     * (მაგ. {"+": "გაზარდა", "-": "შეამცირა"}) — ის, თორემ სტანდარტული („ით მეტი“…).
     * ფორმულაში ყოველთვის ნიშანი ჩაჯდება — ეს მხოლოდ ტექსტს ეხება.
     */
    private static function opLabel(array $conf, string $sym): string
    {
        $own = $conf['labels'][$sym] ?? null;
        return is_string($own) && trim($own) !== '' ? trim($own) : (self::OPERATOR_LABELS[$sym] ?? $sym);
    }

    /** ქართული ბრუნვის ნიშნები, რომლებიც სიტყვა-ცვლადს დეფისით ერთვის: {{NAME}}-მ, {{NAME}}-ს… */
    private const WORD_SUFFIXES = 'ისთვის|სთვის|ისგან|სგან|მდე|დან|თან|ით|ის|ზე|ში|მა|მ|ს';

    /**
     * {{NAME}}-მ → „სანდრომ“ (არა „სანდრო-მ“): სიტყვა-ცვლადს (სახელი, საგანი) ბრუნვის ნიშანი
     * დეფისის გარეშე ერთვის. მოთხრობითში თანხმოვანზე დაბოლოებულს „მა“ სჭირდება: დავით → დავითმა.
     * რიცხვებს ეს არ ეხება — „{{A}}-ით“ ისევ „14-ით“ რჩება.
     */
    /** გამოტოვებული რიცხვის ნიშანი ტოლობაში: □ + 14 = 30 */
    public const BLANK = '□';

    /**
     * ტოლობაში მდგარი „?“ → □ („? + 14 = 30“ → „□ + 14 = 30“, „?-ს მაგივრად“ → „□-ს მაგივრად“).
     * მხოლოდ ცალკე მდგომი „?“, რომლის გვერდითაც მოქმედება/რიცხვი/= დგას —
     * წინადადების ბოლოს კითხვის ნიშანი („რამდენი დარჩა?“) უცვლელი რჩება.
     */
    public static function markBlanks(string $text): string
    {
        $ops = '+-−×÷*/:=()□?0123456789';
        return preg_replace_callback('/(?<![^\s(])\?(?=[\s)\-]|$)/u', function ($m) use ($text, $ops) {
            $off = $m[0][1];
            $before = rtrim(substr($text, 0, $off));
            $after = ltrim(substr($text, $off + 1));
            $a = $before === '' ? '' : mb_substr($before, -1);
            $b = $after === '' ? '' : mb_substr($after, 0, 1);
            return (($a !== '' && str_contains($ops, $a)) || ($b !== '' && str_contains($ops, $b))) ? self::BLANK : '?';
        }, $text, -1, $count, PREG_OFFSET_CAPTURE) ?? $text;
    }

    public static function joinWordSuffixes(string $text, array $vars): string
    {
        if (! str_contains($text, '}}-')) return $text;
        foreach ($vars as $k => $v) {
            if (! is_string($v) || $v === '' || is_numeric($v) || ! str_contains($text, '{{' . $k . '}}-')) continue;
            $last = mb_substr(rtrim($v), -1);
            $vowelEnd = in_array($last, ['ა', 'ე', 'ი', 'ო', 'უ'], true);
            $text = preg_replace_callback(
                '/\{\{' . preg_quote($k, '/') . '\}\}-(' . self::WORD_SUFFIXES . ')(?![\x{10D0}-\x{10FF}])/u',
                function ($m) use ($v, $vowelEnd) {
                    $suf = $m[1];
                    if ($suf === 'მ' && ! $vowelEnd) $suf = 'მა';
                    if ($suf === 'მა' && $vowelEnd) $suf = 'მ';
                    return rtrim($v) . $suf;
                },
                $text
            );
        }
        return $text;
    }

    // The only function names evalExpr() (and correct_formula's own inline
    // evaluator in generateNumeric()) will call — every other bare word left
    // over after variable substitution is stripped before eval() ever sees
    // it, so a typo or a foreign identifier can never reach real PHP code
    // instead of just failing to resolve. Mirrored in form.blade.php's JS.
    private const MATH_FNS = \KS_MATH_FNS;

    /**
     * შემთხვევითი ცვლადის მნიშვნელობა: ან min..max (step-ით), ან — თუ "values"
     * სია აქვს — ერთ-ერთი ამ სიიდან (მაგ. მონეტები [1, 2, 5, 10, 20, 50]).
     */
    private static function rollVar(array $conf): int
    {
        $list = array_values(array_filter((array) ($conf['values'] ?? []), 'is_numeric'));
        if ($list) return (int) $list[array_rand($list)];
        $min  = (int) ($conf['min'] ?? 1);
        $max  = (int) ($conf['max'] ?? $min);
        $step = max(1, (int) ($conf['step'] ?? 1));
        $steps = max(0, intdiv($max - $min, $step));
        return $min + rand(0, $steps) * $step;
    }

    private function generateNumeric(Theme $theme): array
    {
        $numConf = $this->num_config ?? [];

        if (! empty($numConf['_auto']['enabled'])) {
            return $this->generateAutoArithmetic($theme);
        }

        $uniqueVars = (bool) ($numConf['_unique'] ?? false);
        $baseFormula = preg_replace('/\{\{(\w+)\}\}/', '$1', $this->correct_formula);

        // Variables split four ways: randomly-rolled, "derived" (computed from
        // other vars already resolved above it, same evalExpr() conditions use —
        // keeps a relation like "N2 is always N1+3" exact instead of relying on
        // random values happening to match it), "operator" (its value is one of
        // +-*/ , randomly chosen each attempt from the admin-checked subset — lets
        // a formula like "N1 X N2" literally change which operation runs), and
        // "conditional" (a text label picked via a comparison — e.g.
        // "TOTAL1>TOTAL2?ჯერ მეტი:ჯერ ნაკლები" — resolved with the same engine
        // the text-answer correct_formula uses, so a derived comparison's result
        // can be shown as a word instead of just driving which MC option is correct).
        $randomConf      = [];
        $derivedConf     = [];
        $operatorConf    = [];
        $conditionalConf = [];
        foreach ($numConf as $key => $conf) {
            if (! is_array($conf) || str_starts_with((string) $key, '_')) continue;
            if (! empty($conf['operator'])) {
                $operatorConf[$key] = $conf;
            } elseif (array_key_exists('derived', $conf)) {
                $derivedConf[$key] = $conf;
            } elseif (array_key_exists('conditional', $conf)) {
                $conditionalConf[$key] = $conf;
            } else {
                $randomConf[$key] = $conf;
            }
        }

        $derivedConf = self::orderDerived($derivedConf);
        $conditions = $this->conditions ?? [];
        $numVars = [];
        $correct = 0;

        // Operator variables are picked ONCE per outer attempt, then only the random
        // values are retried for a batch of inner attempts before giving up on that
        // operator combo and picking new ones. Re-rolling the operator on every single
        // attempt (as before) let whichever option is statistically easier to satisfy
        // (e.g. '+', almost always a valid positive whole result) win the "first
        // success" race far more often than a harder one (e.g. '-', which needs N1 >
        // N2, or '/', which needs clean division) — skewing the output even when both
        // were equally selected by the admin. Mirrors CodeService/CrosswordService's
        // outer/inner split.
        $outerAttempts = 10;
        $innerAttempts = 20;
        $solved = false;
        for ($opAttempt = 0; $opAttempt < $outerAttempts && ! $solved; $opAttempt++) {
            $opVars = [];
            foreach ($operatorConf as $key => $conf) {
                $options = array_values(array_filter((array) ($conf['options'] ?? []), fn ($o) => isset(self::OPERATOR_LABELS[$o])));
                if (! $options) $options = ['+'];
                $opVars[$key] = $options[array_rand($options)];
            }

            for ($attempt = 0; $attempt < $innerAttempts; $attempt++) {
                $numVars = $opVars;
                foreach ($randomConf as $key => $conf) {
                    $numVars[$key] = self::rollVar($conf);
                }
                foreach ($derivedConf as $key => $conf) {
                    $numVars[$key] = $this->evalExpr((string) ($conf['derived'] ?? '0'), $numVars);
                }
                foreach ($conditionalConf as $key => $conf) {
                    $numVars[$key] = $this->resolveTextFormula((string) ($conf['conditional'] ?? ''), $numVars, []);
                }

                // Uniqueness only makes sense among the actual numbers — an operator
                // symbol or a conditional label repeating isn't a "duplicate value"
                // in the sense this checkbox means.
                if ($uniqueVars) {
                    $uniqueCheck = array_diff_key($numVars, $operatorConf, $conditionalConf);
                    if (count(array_unique($uniqueCheck)) !== count($uniqueCheck)) continue;
                }

                $f = $baseFormula;
                foreach ($numVars as $k => $v) {
                    $f = str_replace($k, (string) $v, $f);
                }
                // Any bare word surviving substitution must be one of the
                // whitelisted math functions (see evalExpr()) — everything
                // else, including an unresolved variable reference (typo, or
                // one that depends on a row added after it), is dropped here
                // so eval() can never be handed a real PHP identifier to call.
                $f = preg_replace_callback('/[a-zA-Z_][a-zA-Z0-9_]*/', fn ($m) => in_array($m[0], self::MATH_FNS, true) ? $m[0] : '', $f);
                $f = preg_replace('/[^0-9a-zA-Z_+\-*\/(),\s%.]/', '', $f);
                // @ only suppresses warnings — malformed input makes eval() throw a
                // real ParseError/Error, which @ does NOT catch. Without this
                // try/catch, one bad formula crashes the whole request instead of
                // just being treated as an invalid attempt to retry.
                try {
                    $rawResult = @eval("return ({$f});");
                } catch (\Throwable $e) {
                    $rawResult = false;
                }
                if (is_numeric($rawResult) && ! is_finite((float) $rawResult)) $rawResult = false;
                // Reject non-whole results outright instead of silently truncating —
                // matters most for an operator variable landing on "/" where the
                // numbers don't happen to divide evenly this attempt.
                if ($rawResult === false || ! is_numeric($rawResult) || $rawResult <= 0) continue;
                if (floor($rawResult) != $rawResult) continue;
                $result = (int) $rawResult;
                if (!$this->conditionsMet($conditions, $numVars)) continue;
                $correct = $result;
                $solved = true;
                break;
            }
        }

        // A broken formula (typo, stale variable reference) must never silently
        // degrade to correct_answer=0 — that would hand a child a question with a
        // meaningless "correct" answer. Throw so the caller can skip this template
        // and pick another one instead of serving it.
        if (! $solved) {
            \Illuminate\Support\Facades\Log::warning('QuestionTemplate: correct_formula never resolved after 200 attempts', [
                'template_id' => $this->id,
                'correct_formula' => $baseFormula,
            ]);
            throw new \App\Exceptions\QuestionGenerationException(
                "Template #{$this->id}: correct_formula '{$baseFormula}' never resolved"
            );
        }

        // Display values for the question text/hint — an operator variable shows
        // its Georgian label here ("ით მეტი") instead of the raw symbol ("+") that
        // was substituted into correct_formula above.
        $displayVars = $numVars;
        foreach ($operatorConf as $key => $conf) {
            if (isset($displayVars[$key])) {
                $displayVars[$key] = self::opLabel($conf, $displayVars[$key]);
            }
        }

        $vars = array_merge($displayVars, $theme->resolveVariables());

        $text = self::joinWordSuffixes(preg_replace('/\{\{(\w+)\}(?!\})/', '{{$1}}', $this->template_text), $vars);
        foreach ($vars as $k => $v) {
            $text = str_replace("{{{$k}}}", (string) $v, $text);
        }
        $text = self::markBlanks(preg_replace('/\{\{\w+\}\}/', '?', $text));

        $hintRaw = self::joinWordSuffixes(preg_replace('/\{\{(\w+)\}\}(?!\})/', '{{$1}}', $this->hint_text ?? ''), $vars);
        foreach ($vars as $k => $v) {
            $hintRaw = str_replace("{{{$k}}}", (string) $v, $hintRaw);
        }
        $hint = trim(preg_replace('/\{\{\w+\}\}/', '?', $hintRaw)) ?: null;

        return array_merge(
            ['question_text' => $text, 'hint_text' => $hint, 'vars' => $vars], // vars — ახსნის ანიმაციისთვის
            $this->buildMcOptions($correct, $numVars)
        );
    }

    /**
     * Builds the multiple-choice options array (correct value + distractors,
     * or distractors + "none correct") from $this->distractors config.
     * Shared by the manual-formula and auto-built arithmetic generators.
     * For answer_type "numeric_input" there are no options at all — the child
     * types the number in directly — so distractor generation is skipped.
     *
     * $vars (this generation's own rolled numeric variables — the same map
     * correct_formula itself was substituted against) lets the admin's
     * optional distractor "formulas" produce wrong answers mathematically
     * related to the correct one (e.g. "N1*N2" as a common multiplication
     * slip), instead of only ever a random offset. They're evaluated first
     * and fill as many of the 3 slots as they validly can; the random range
     * below backfills whatever's left — an empty/absent formula list (every
     * template saved before this feature) reproduces the old behavior exactly.
     */
    private function buildMcOptions(int $correct, array $vars = []): array
    {
        if ($this->answer_type === 'numeric_input') {
            return ['options' => null, 'correct_answer' => (string) $correct];
        }

        $dist        = $this->distractors;
        $dMin        = max(1, (int) ($dist['min'] ?? 1));
        $dMax        = max($dMin, (int) ($dist['max'] ?? 10));
        $dStep       = max(1, (int) ($dist['step'] ?? 1));
        $noneCorrect = (bool) ($dist['none_correct'] ?? false);
        $formulas    = array_values(array_filter((array) ($dist['formulas'] ?? []), fn ($f) => trim((string) $f) !== ''));
        // strict: ფორმულით მიღებული არასწორი პასუხიც უნდა იყოს სწორიდან ±min…max ფარგლებში (JSON იმპორტი ასე ინახავს)
        $strict      = (bool) ($dist['strict'] ?? false);

        $wrong = [];

        // Not retried on a bad roll (result <= 0, matches the correct answer,
        // or duplicates another formula's result this round) — just skipped
        // and silently backfilled by the random range below, same
        // "never block generation" precedent the rest of this class sets.
        foreach ($formulas as $formula) {
            if (count($wrong) >= 3) break;
            $value = $this->evalExpr((string) $formula, $vars);
            if ($strict && (abs($value - $correct) < $dMin || abs($value - $correct) > $dMax)) continue;
            if ($value > 0 && $value !== $correct && ! in_array($value, $wrong, true)) {
                $wrong[] = $value;
            }
        }

        $dSteps = max(0, intdiv($dMax - $dMin, $dStep));

        $attempts = 0;
        $wrongCount = 3;
        while (count($wrong) < $wrongCount && $attempts < 100) {
            $attempts++;
            $delta     = $dMin + rand(0, $dSteps) * $dStep;
            $sign      = rand(0, 1) ? 1 : -1;
            $candidate = $correct + ($sign * $delta);
            if ($candidate > 0 && !in_array($candidate, $wrong) && $candidate !== $correct) {
                $wrong[] = $candidate;
            }
        }

        if ($noneCorrect) {
            $options = array_map('strval', $wrong);
            $options[] = 'არცერთი სწორი არ არის';
            shuffle($options);
            $correctAnswer = 'არცერთი სწორი არ არის';
        } else {
            $options = array_merge([$correct], $wrong);
            shuffle($options);
            $correctAnswer = (string) $correct;
        }

        return ['options' => array_map('strval', $options), 'correct_answer' => $correctAnswer];
    }

    /**
     * Auto-built arithmetic: $this->num_config holds per-variable ranges (N1, N2, ...)
     * the same way the manual-formula mode does, plus a reserved '_auto' key with
     * ['enabled'=>true, 'operators'=>['+','-',...], 'parens'=>bool]. Operators (and,
     * if enabled, a pair of adjacent terms to wrap in parentheses) are re-rolled on
     * every generation instead of being fixed in a stored template_text/correct_formula,
     * so one template produces visibly different-looking questions each time.
     */
    private function generateAutoArithmetic(Theme $theme): array
    {
        $numConf = $this->num_config ?? [];
        $auto      = $numConf['_auto'] ?? [];
        $operators = array_values(array_filter((array) ($auto['operators'] ?? ['+']), fn ($o) => in_array($o, ['+', '-', '×', '÷'], true)));
        if (! $operators) $operators = ['+'];
        $useParens   = (bool) ($auto['parens'] ?? false);
        $noNegSteps  = array_key_exists('no_negative_steps', $auto) ? (bool) $auto['no_negative_steps'] : true;
        // შუალედური მნიშვნელობის ზედა ზღვარი: ფრჩხილის, ×÷ ჯაჭვის და +/- გზის ყოველი
        // შუალედური შედეგი (საბოლოოს ჩათვლით) ამ რიცხვს არ უნდა აღემატებოდეს. null = ზღვრის გარეშე.
        $maxStep     = (isset($auto['max_step']) && is_numeric($auto['max_step']) && (int) $auto['max_step'] > 0) ? (int) $auto['max_step'] : null;
        $mixBlank    = array_key_exists('mix_blank', $auto) ? (bool) $auto['mix_blank'] : true;

        // mix_blank's "sometimes hide an operand instead of the result" relies on
        // {{EXPR}} to correctly render either "...= ?" or "...= <result>" depending
        // on which was hidden. If the admin wrote their own text without that token
        // (e.g. raw {{N1}}/{{N2}} placeholders with a hand-written "= ?" at the end),
        // force the classic result-hidden style so a hidden operand never collides
        // with a hardcoded, now-misleading "= ?".
        $customText   = trim((string) $this->template_text);
        $hasExprToken = str_contains($customText, '{{EXPR}}');
        $mixBlank     = $mixBlank && ($customText === '' || $hasExprToken);

        // Right-side rows (R1, R2, ...) are a separate, optional multi-term
        // expression on the other side of "=" — never carries the blank itself
        // (see attemptRightArithmetic()'s docblock), so it only activates
        // alongside a left-operand blank, same guard as mix_blank above.
        $varConfigs = [];
        $rightConfigs = [];
        foreach ($numConf as $key => $conf) {
            if (! is_array($conf) || str_starts_with((string) $key, '_')) continue;
            if (preg_match('/^R\d+$/', (string) $key)) {
                $rightConfigs[$key] = $conf;
            } else {
                $varConfigs[$key] = $conf;
            }
        }
        if (count($varConfigs) < 2) {
            $varConfigs = ['N1' => ['min' => 1, 'max' => 9, 'step' => 1], 'N2' => ['min' => 1, 'max' => 9, 'step' => 1]];
        }
        $varNames = array_keys($varConfigs);
        $n = count($varNames);

        $rightNames   = array_keys($rightConfigs);
        $useRightExpr = count($rightNames) >= 2 && ($customText === '' || $hasExprToken);
        $mixBlank     = $mixBlank || $useRightExpr;

        // Try with every constraint as configured first; if the ranges make that
        // combination impossible (e.g. only '-' with no room to stay non-negative),
        // relax the no-negative-intermediate check before giving up on the chosen
        // operators entirely — only fall back to a plain '+' chain as a last resort.
        // პირობები ავტომატურ კონსტრუქტორშიც მუშაობს: ცვლადების (N1, N2…) გარდა
        // ANS = ბავშვის პასუხი (რაც □-ის ადგილასაა) და RES = გამოსახულების შედეგი.
        // ANS-ის შემოწმებისას □-ის ადგილიც აქვე ირჩევა, რომ პასუხმა პირობა დააკმაყოფილოს.
        $conds = array_values(array_filter((array) ($this->conditions ?? []), 'is_array'));
        $condBlank = null;
        $accept = null;
        if ($conds) {
            $accept = function (array $values, int $result, ?int $parenStart) use ($conds, $varNames, $n, $mixBlank, &$condBlank): bool {
                $cands = [null];
                if ($mixBlank) {
                    $c = range(0, $n - 1);
                    if ($parenStart !== null) $c = array_values(array_diff($c, [$parenStart, $parenStart + 1]));
                    if ($c) $cands = $c;
                }
                shuffle($cands);
                foreach ($cands as $bp) {
                    $ans = $bp === null ? $result : (int) $values[$varNames[$bp]];
                    // RES/ANS პირველად — ჩანაცვლება სიის მიხედვით მიდის, მოკლე სახელმა გრძელი არ „გაჭრას“
                    if ($this->conditionsMet($conds, ['RES' => $result, 'ANS' => $ans] + $values)) { $condBlank = $bp; return true; }
                }
                return false;
            };
        }

        $found = null;
        if ($accept) {
            $found = $this->attemptArithmetic($varConfigs, $varNames, $n, $operators, $useParens, $noNegSteps, 2000, $accept, $maxStep);
            if ($found === null && $noNegSteps) {
                $found = $this->attemptArithmetic($varConfigs, $varNames, $n, $operators, $useParens, false, 2000, $accept, $maxStep);
            }
        }
        $condsApplied = $found !== null && $accept !== null;
        if ($found === null) {
            // პირობების გარეშე (ან პირობები ამ დიაპაზონებით შეუძლებელია) — ძველი გზა
            $found = $this->attemptArithmetic($varConfigs, $varNames, $n, $operators, $useParens, $noNegSteps, 400, null, $maxStep);
        }
        if ($found === null && $noNegSteps) {
            $found = $this->attemptArithmetic($varConfigs, $varNames, $n, $operators, $useParens, false, 400, null, $maxStep);
        }

        if ($found !== null) {
            ['values' => $values, 'ops' => $opsChosen, 'paren' => $parenStart, 'correct' => $correct] = $found;
        } else {
            // Exhausted attempts with the chosen operators under any setting —
            // fall back to a plain left-to-right '+' chain, which always resolves.
            $values = [];
            foreach ($varConfigs as $name => $conf) {
                $step  = max(1, (int) ($conf['step'] ?? 1));
                $min   = (int) ($conf['min'] ?? 1);
                $max   = (int) ($conf['max'] ?? 9);
                $steps = max(0, intdiv(max($min, $max) - $min, $step));
                $values[$name] = $min + rand(0, $steps) * $step;
            }
            $opsChosen = array_fill(0, $n - 1, '+');
            $parenStart = null;
            $correct = (int) array_sum($values);
        }

        $rightResult = $useRightExpr
            ? $this->attemptRightArithmetic($rightConfigs, $rightNames, $correct, $noNegSteps, 200, $maxStep)
            : null;

        // When $mixBlank is on, the hidden slot is always one of the operands
        // (never the result) — "4 + ? = 9" instead of "4 + 5 = ?". When it's off,
        // the result is always what's hidden (the classic style). Operand slots
        // inside the chosen paren pair are excluded from the random pick, since
        // solving for a blank a layer deep inside parens would need an extra
        // algebra step a child hasn't been shown.
        $blankPos = null;
        if ($condsApplied) {
            $blankPos = $condBlank; // პირობებმა უკვე აირჩია, რა დაიმალოს
        } elseif ($mixBlank) {
            $blankCandidates = range(0, $n - 1);
            if ($parenStart !== null) {
                $blankCandidates = array_values(array_diff($blankCandidates, [$parenStart, $parenStart + 1]));
            }
            if ($blankCandidates) {
                $blankPos = $blankCandidates[array_rand($blankCandidates)];
            }
        }

        if ($blankPos === null) {
            $equation = $this->buildArithmeticExpr($varNames, $values, $opsChosen, $parenStart) . ' = ' . self::BLANK;
            $answer = $correct;
        } else {
            $rightSide = $rightResult !== null
                ? $this->buildArithmeticExpr($rightNames, $rightResult['values'], $rightResult['ops'], null)
                : (string) $correct;
            $equation = $this->buildArithmeticExpr($varNames, $values, $opsChosen, $parenStart, $blankPos) . ' = ' . $rightSide;
            $answer = (int) $values[$varNames[$blankPos]];
        }

        // Admin can wrap the generated equation in their own instruction text (e.g.
        // "ამოხსენი: {{EXPR}}"). {{EXPR}} is replaced with the full equation; any
        // {{N1}}, {{N2}}... placeholder is also replaced with that variable's rolled
        // value (shown as "?" if it's the one hidden this round) — same {{var}}
        // syntax every other template type already uses. The equation is appended
        // at the end ONLY if the text references neither {{EXPR}} nor any variable
        // directly — otherwise the admin is already placing the numbers themselves
        // (e.g. "{{N1}} + {{N2}} = ?"), and appending it again would duplicate it.
        if ($customText === '') {
            $text = $equation;
        } else {
            $hasVarToken = false;
            foreach ($varNames as $vn) {
                if (str_contains($customText, "{{{$vn}}}")) { $hasVarToken = true; break; }
            }
            $displayValues = $values;
            if ($blankPos !== null) {
                $displayValues[$varNames[$blankPos]] = self::BLANK;
            }
            $text = $hasExprToken ? str_replace('{{EXPR}}', $equation, $customText) : $customText;
            foreach ($displayValues as $k => $v) {
                $text = str_replace("{{{$k}}}", (string) $v, $text);
            }
            $text = preg_replace('/\{\{\w+\}\}/', '?', $text);
            if (! $hasExprToken && ! $hasVarToken) {
                $text .= ' ' . $equation;
            }
        }

        $text = self::markBlanks($text); // ადმინის ტექსტში „?-ს მაგივრად“ → „□-ს მაგივრად“
        $hint = $this->hint_text ?: null;

        return array_merge(
            ['question_text' => $text, 'hint_text' => $hint, 'vars' => $values], // vars — ახსნის ანიმაციისთვის
            $this->buildMcOptions($answer, $values)
        );
    }

    /**
     * Picks an operator combo (and paren position), then retries only the random
     * VALUES against that fixed combo before giving up on it and picking a new one.
     * Operators are deliberately NOT re-rolled on every value attempt: if they were,
     * whichever operator is statistically easier to satisfy (e.g. '+', which is
     * always a valid positive result) would win the "first success" race far more
     * often than a harder one (e.g. '-', which needs the running total to stay
     * positive) — silently skewing the output even when both are equally selected
     * by the admin. Holding operators fixed for a batch of value attempts gives each
     * chosen combo a fair shot at succeeding on its own, so the actual distribution
     * of generated operators matches what was selected instead of what's "easiest".
     */
    private function attemptArithmetic(array $varConfigs, array $varNames, int $n, array $operators, bool $useParens, bool $noNegSteps, int $maxAttempts, ?callable $accept = null, ?int $maxStep = null): ?array
    {
        $outerAttempts = min(10, $maxAttempts);
        $innerAttempts = max(1, intdiv($maxAttempts, $outerAttempts));

        for ($opAttempt = 0; $opAttempt < $outerAttempts; $opAttempt++) {
            $opsChosen = [];
            for ($i = 0; $i < $n - 1; $i++) {
                $opsChosen[] = $operators[array_rand($operators)];
            }

            // If multiple operators were selected but every slot collapsed to the same
            // one by chance, force one slot to differ — otherwise a 3+ variable chain
            // could render as "N1 + N2 + N3" even though '-' was selected alongside '+'.
            if (count($operators) > 1 && count($opsChosen) > 1 && count(array_unique($opsChosen)) < 2) {
                $alt = $operators[array_rand($operators)];
                while ($alt === $opsChosen[0]) $alt = $operators[array_rand($operators)];
                $opsChosen[array_rand($opsChosen)] = $alt;
            }

            // Parentheses are always applied once the admin enables them — only
            // *where* they land (which adjacent pair) is randomized.
            $parenStart = ($useParens && $n >= 3) ? rand(0, $n - 2) : null;

            for ($valAttempt = 0; $valAttempt < $innerAttempts; $valAttempt++) {
                $values = [];
                foreach ($varConfigs as $name => $conf) {
                    $step  = max(1, (int) ($conf['step'] ?? 1));
                    $min   = (int) ($conf['min'] ?? 1);
                    $max   = (int) ($conf['max'] ?? 9);
                    $steps = max(0, intdiv(max($min, $max) - $min, $step));
                    $values[$name] = $min + rand(0, $steps) * $step;
                }

                $evaluated = $this->evalArithmeticSteps($varNames, $values, $opsChosen, $parenStart);
                if ($evaluated === null) continue;
                if ($evaluated['result'] <= 0 || floor($evaluated['result']) != $evaluated['result']) continue;
                if ($noNegSteps && ! $evaluated['no_negative']) continue;
                if ($maxStep !== null && $evaluated['peak'] > $maxStep) continue; // შუალედური მნიშვნელობის ზღვარი
                if ($accept && ! $accept($values, (int) $evaluated['result'], $parenStart)) continue; // ადმინის პირობები (ANS/RES/N…)

                return ['values' => $values, 'ops' => $opsChosen, 'paren' => $parenStart, 'correct' => (int) $evaluated['result']];
            }
        }

        return null;
    }

    /**
     * Right-side counterpart to attemptArithmetic(): the right expression never
     * carries the blank, so instead of free-rolling every value and checking the
     * result is merely well-formed, it must hit an EXACT pre-computed $target.
     * The first m-1 terms are rolled randomly within their own min/max/step,
     * randomly signed; the last is algebraically derived (target minus/plus the
     * running total) — only +/- invert this cleanly in one step, which is why
     * the right side never offers × or ÷. If the derived term doesn't fit its
     * own range/step within $maxAttempts, degrade to an always-resolving
     * fallback (derived term forced even if out of range) rather than ever
     * leaving the question unsolvable — same "never throw" precedent
     * generateAutoArithmetic()'s own left-chain '+'-fallback already sets.
     */
    private function attemptRightArithmetic(array $rightConfigs, array $rightNames, int $target, bool $noNegSteps, int $maxAttempts, ?int $maxStep = null): array
    {
        $m = count($rightNames);
        $lastName = $rightNames[$m - 1];
        $lastConf = $rightConfigs[$lastName];
        $lastStep = max(1, (int) ($lastConf['step'] ?? 1));
        $lastMin  = (int) ($lastConf['min'] ?? 1);
        $lastMax  = (int) ($lastConf['max'] ?? 9);

        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            [$values, $ops, $running] = $this->rollRightLeadingTerms($rightConfigs, $rightNames, $m);

            // '-' needing a negative derived value isn't representable as a plain
            // addend this engine renders — retry that case as '+' instead.
            $lastOp  = rand(0, 1) ? '+' : '-';
            $derived = $lastOp === '+' ? $target - $running : $running - $target;
            if ($lastOp === '-' && $derived < 0) {
                $lastOp  = '+';
                $derived = $target - $running;
            }

            if ($derived < $lastMin || $derived > $lastMax) continue;
            if (($derived - $lastMin) % $lastStep !== 0) continue;

            $values[$lastName] = $derived;
            $ops[] = $lastOp;

            if ($noNegSteps || $maxStep !== null) {
                $evaluated = $this->evalArithmeticSteps($rightNames, $values, $ops, null);
                if ($evaluated === null) continue;
                if ($noNegSteps && ! $evaluated['no_negative']) continue;
                if ($maxStep !== null && $evaluated['peak'] > $maxStep) continue;
            }

            return ['values' => $values, 'ops' => $ops];
        }

        // Exhausted attempts — an always-resolving fallback: roll every term but
        // the last fresh with all '+' joins, force the last to whatever closes
        // the gap exactly, even outside its own configured range. A visually odd
        // number here beats ever leaving the question unsolvable.
        [$values, $ops, $running] = $this->rollRightLeadingTerms($rightConfigs, $rightNames, $m, forcePlus: true);
        $values[$lastName] = $target - $running;
        $ops[] = '+';

        return ['values' => $values, 'ops' => $ops];
    }

    /**
     * Rolls the first m-1 right-side terms (random value within each one's own
     * min/max/step; random +/- join from the second term on, or always '+' when
     * $forcePlus — used by attemptRightArithmetic()'s fallback path) and folds
     * them left-to-right into a running total, for the caller to then derive the
     * final term from. Returns [$values, $ops, $running] — $values/$ops cover
     * only these leading terms; the caller appends the derived last term/op.
     */
    private function rollRightLeadingTerms(array $rightConfigs, array $rightNames, int $m, bool $forcePlus = false): array
    {
        $values = [];
        $ops = [];
        $running = 0;
        foreach ($rightNames as $i => $name) {
            if ($i === $m - 1) continue;
            $conf  = $rightConfigs[$name];
            $step  = max(1, (int) ($conf['step'] ?? 1));
            $min   = (int) ($conf['min'] ?? 1);
            $max   = (int) ($conf['max'] ?? 9);
            $steps = max(0, intdiv(max($min, $max) - $min, $step));
            $values[$name] = $min + rand(0, $steps) * $step;
            if ($i === 0) {
                $running = $values[$name];
            } else {
                $op = $forcePlus ? '+' : (rand(0, 1) ? '+' : '-');
                $ops[] = $op;
                $running = $op === '+' ? $running + $values[$name] : $running - $values[$name];
            }
        }
        return [$values, $ops, $running];
    }

    /**
     * Evaluates the N1 op N2 op N3 ... chain (with an optional parenthesized adjacent
     * pair) the way a child would solve it on paper: parens first, then × and ÷ left
     * to right collapsing each factor chain into one term, then the remaining +/- chain
     * left to right. Returns the final result plus whether every step of that final
     * +/- walk (including the very first term) stayed >= 0 — or null if a division
     * along the way didn't come out to a whole number (so it's not usable either way).
     */
    private function evalArithmeticSteps(array $varNames, array $values, array $opsChosen, ?int $parenStart): ?array
    {
        $terms = [];
        foreach ($varNames as $i => $name) {
            $terms[] = ['val' => (float) $values[$name], 'op' => $i === 0 ? null : $opsChosen[$i - 1]];
        }

        // Tracks whether ANY sub-step — inside the parens, inside a ×÷ chain, or in
        // the outer +/- walk — ever produced a negative value a child would have had
        // to compute along the way, even if it's later cancelled out by what follows.
        $noNegative = true;
        // ყველაზე დიდი შუალედური მნიშვნელობა (ფრჩხილი, ×÷ ჯაჭვი, +/- გზა, საბოლოო შედეგი)
        $peak = -INF;

        if ($parenStart !== null) {
            $a = $terms[$parenStart];
            $b = $terms[$parenStart + 1];
            $combined = $this->applyArithmeticOp($a['val'], $b['op'], $b['val']);
            if ($combined === null) return null;
            if ($combined < 0) $noNegative = false;
            $peak = max($peak, $combined);
            array_splice($terms, $parenStart, 2, [['val' => $combined, 'op' => $a['op']]]);
        }

        $reduced = [];
        foreach ($terms as $t) {
            if ($t['op'] === '×' || $t['op'] === '÷') {
                $prev = array_pop($reduced);
                $combined = $this->applyArithmeticOp($prev['val'], $t['op'], $t['val']);
                if ($combined === null) return null;
                if ($combined < 0) $noNegative = false;
                $peak = max($peak, $combined);
                $reduced[] = ['val' => $combined, 'op' => $prev['op']];
            } else {
                $reduced[] = $t;
            }
        }

        $running = $reduced[0]['val'];
        if ($running < 0) $noNegative = false;
        for ($i = 1; $i < count($reduced); $i++) {
            $running = $this->applyArithmeticOp($running, $reduced[$i]['op'], $reduced[$i]['val']);
            if ($running === null) return null;
            if ($running < 0) $noNegative = false;
            $peak = max($peak, $running);
        }
        $peak = max($peak, $running);

        return ['result' => $running, 'no_negative' => $noNegative, 'peak' => $peak];
    }

    private function applyArithmeticOp(float $a, string $op, float $b): ?float
    {
        return match ($op) {
            '+' => $a + $b,
            '-' => $a - $b,
            '×' => $a * $b,
            '÷' => ($b != 0 && fmod($a, $b) == 0) ? $a / $b : null,
            default => null,
        };
    }

    /**
     * Builds the display string (× ÷ shown as-is, for what the child actually sees)
     * from the same ordered variable names/values/operators used for evaluation.
     * $blankPos, if given, replaces that one operand's value with "?" instead of
     * showing it (used for the "4 + ? = 9" style, as opposed to the classic
     * "4 + 5 = ?" where the result itself is hidden).
     */
    private function buildArithmeticExpr(array $varNames, array $values, array $opsChosen, ?int $parenStart, ?int $blankPos = null): string
    {
        $n = count($varNames);
        $parts = [];
        for ($i = 0; $i < $n; $i++) {
            if ($parenStart !== null && $i === $parenStart) $parts[] = '(';
            $parts[] = $i === $blankPos ? self::BLANK : (string) $values[$varNames[$i]];
            if ($parenStart !== null && $i === $parenStart + 1) $parts[] = ')';
            if ($i < $n - 1) $parts[] = ' ' . $opsChosen[$i] . ' ';
        }
        return implode('', $parts);
    }
}
