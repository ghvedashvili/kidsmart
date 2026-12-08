<?php

namespace App\Services;

use App\Http\Controllers\PushController;
use App\Models\Grade;
use App\Models\PlacementTest;
use App\Models\QuestionTemplate;
use App\Models\Test;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * დონის დამდგენი ტესტი („კიბე“).
 *  - კიბე = აქტიური კლასების (არა „დასახარისხებელი“) წოდებები ზრდადობით, მშობლის კლასზე მაქს. ერთი კლასით მაღლა;
 *    მხოლოდ ის წოდებები, რომლებსაც ჩვეულებრივი (multiple choice / რიცხვის ჩაწერა) კითხვები აქვს.
 *  - იწყება მშობლის კლასის პირველი დონიდან. ბლოკი = იმავე წოდებაზე კითხვები:
 *    2 სწორი → ჩაბარდა, წოდება მაღლა; 2 არასწორი → ვერ ჩააბარა, წოდება დაბლა (2/2, 0/2, ან 2/3).
 *    სანამ პირველი საპირისპირო შედეგი არ იქნება, ნაბიჯი 2 წოდებაა; ჩაჭრილ წოდებაზე მეორე შანსი ერთხელ ეძლევა.
 *  - ყოველთვის TOTAL კითხვა. შედეგი = ყველაზე მაღალი ჩაბარებული წოდება (თუ არცერთი — სადაც დასრულდა).
 *  - მონეტები, მიღწევები, სტრიკი არ ითვლება; სწორია/არასწორია ბავშვს არ უჩანს.
 */
class PlacementService
{
    public const TOTAL = 10;

    /** მიგრაცია გაშვებულია? (მანამდე ყველაფერი ძველებურად მუშაობს) */
    public static function ready(): bool
    {
        static $ok = null;
        return $ok ??= Schema::hasTable('placement_tests') && Schema::hasColumn('child_settings', 'needs_placement');
    }

    public static function needs(?User $child): bool
    {
        return self::ready() && (bool) ($child?->childSetting?->needs_placement);
    }

    /** @return array<int, array{g:int, n:int, l:int}> */
    public function ladder(Grade $start): array
    {
        $grades = Grade::where('is_active', true)
            ->when(Schema::hasColumn('grades', 'is_sorting'), fn ($q) => $q->where('is_sorting', false))
            ->where('number', '<=', (int) $start->number + 1)
            ->orderBy('number')->get();

        $avail = QuestionTemplate::query()
            ->join('topics', 'topics.id', '=', 'question_templates.topic_id')
            ->where('question_templates.is_active', true)
            ->where('question_templates.is_olympiad', false)
            ->where('topics.is_active', true)
            ->where(fn ($q) => $q->whereNull('question_templates.question_type')->orWhere('question_templates.question_type', 'multiple_choice'))
            ->whereIn('question_templates.grade_id', $grades->pluck('id'))
            ->select('question_templates.grade_id', 'question_templates.difficulty')->distinct()->get()
            ->mapWithKeys(fn ($r) => [$r->grade_id . ':' . $r->difficulty => true]);

        $out = [];
        foreach ($grades as $g) {
            for ($l = 1; $l <= max(1, (int) $g->max_level); $l++) {
                if (isset($avail[$g->id . ':' . $l])) $out[] = ['g' => $g->id, 'n' => (int) $g->number, 'l' => $l];
            }
        }
        return $out;
    }

    public function current(User $child): ?PlacementTest
    {
        return PlacementTest::where('child_id', $child->id)->whereNull('completed_at')->latest('id')->first();
    }

    public function start(User $child): ?PlacementTest
    {
        $s = $child->childSetting;
        $start = Grade::find($s?->placement_grade_id ?: $s?->grade_id);
        if (! $start) return null;
        $ladder = $this->ladder($start);
        if (! $ladder) return null;

        $pos = count($ladder) - 1;
        foreach ($ladder as $i => $r) { if ($r['n'] >= $start->number) { $pos = $i; break; } }

        return PlacementTest::create([
            'child_id' => $child->id,
            'start_grade_id' => $start->id,
            'answered' => 0,
            'state' => ['ladder' => $ladder, 'pos' => $pos, 'block' => ['a' => 0, 'c' => 0], 'verdict' => [], 'fails' => [], 'used' => [], 'log' => [], 'current' => null],
        ]);
    }

    /** მიმდინარე კითხვა (გვერდის განახლებისას იგივე ბრუნდება) */
    public function question(PlacementTest $pt, User $child): ?array
    {
        $st = $pt->state;
        if (empty($st['current'])) {
            $st['current'] = $this->makeQuestion($st, $child);
            if (! $st['current']) return null;
            $pt->state = $st;
            $pt->save();
        }
        $c = $st['current'];
        return [
            'index'    => $pt->answered + 1,
            'total'    => self::TOTAL,
            'type'     => $c['opts'] ? 'mc' : 'input',
            'question' => $c['q'],
            'options'  => $c['opts'],
        ];
    }

    private function makeQuestion(array $st, User $child): ?array
    {
        $rank = $st['ladder'][$st['pos']] ?? null;
        if (! $rank) return null;
        $themeIds = $child->themes()->pluck('themes.id')->all();

        $base = fn () => QuestionTemplate::query()
            ->where('grade_id', $rank['g'])
            ->whereHas('topic', fn ($q) => $q->where('is_active', true))
            ->where('difficulty', $rank['l'])
            ->where('is_active', true)
            ->where('is_olympiad', false)
            ->where(fn ($q) => $q->whereNull('question_type')->orWhere('question_type', 'multiple_choice'));

        // ჯერ — ბავშვის თემატიკით და ჯერ არნახული; მერე თანდათან ვარბილებთ
        $pools = [
            fn () => $base()->whereNotIn('id', $st['used'])->when($themeIds, fn ($q) => $q->whereIn('theme_id', $themeIds)),
            fn () => $base()->whereNotIn('id', $st['used']),
            fn () => $base(),
        ];
        foreach ($pools as $pool) {
            foreach ($pool()->with('theme')->inRandomOrder()->limit(5)->get() as $t) {
                try {
                    $g = $t->generate($t->theme ?? Theme::first());
                } catch (\Throwable $e) {
                    Log::warning('Placement: broken template', ['template_id' => $t->id, 'error' => $e->getMessage()]);
                    continue;
                }
                if (! is_string($g['question_text'] ?? null) || ! isset($g['correct_answer'])) continue;
                return ['tid' => $t->id, 'pos' => $st['pos'], 'q' => $g['question_text'], 'opts' => $g['options'] ? array_values(array_map('strval', $g['options'])) : null, 'ans' => (string) $g['correct_answer']];
            }
        }
        return null;
    }

    /** პასუხი → ['done' => bool, 'rank' => ?array] */
    public function answer(PlacementTest $pt, User $child, string $given): array
    {
        $st = $pt->state;
        $c = $st['current'] ?? null;
        if (! $c) return ['done' => false];

        $given = trim($given);
        $ok = $c['opts']
            ? $given === $c['ans']
            : ($given !== '' && is_numeric($given) && is_numeric($c['ans']) ? (float) $given === (float) $c['ans'] : $given === $c['ans']);

        $rk = $st['ladder'][$c['pos']] ?? null;
        // მშობლის ისტორიისთვის: კითხვა, პასუხები და რომელ წოდებაზე იყო
        $st['log'][] = ['tid' => $c['tid'], 'pos' => $c['pos'], 'ok' => $ok, 'given' => $given, 'q' => $c['q'], 'ans' => $c['ans'], 'opts' => $c['opts'], 'rank' => $rk ? $rk['n'] * 10 + $rk['l'] : null];
        $st['used'][] = $c['tid'];
        $st['current'] = null;
        $pt->answered++;

        // ბლოკის შეფასება
        $pos = $st['pos'];
        $st['block']['a']++;
        if ($ok) $st['block']['c']++;
        // სწრაფი დასაწყისი: სანამ პირველი საპირისპირო შედეგი არ იქნება, ნაბიჯი 2 წოდებაა (შორეულ დონემდე 10 კითხვაში მიაღწევს)
        $fails = $st['fails'] ?? [];
        if ($st['block']['c'] >= 2) {
            $st['verdict'][$pos] = 'pass';
            $st['block'] = ['a' => 0, 'c' => 0];
            $next = min(count($st['ladder']) - 1, $pos + (empty($fails) ? 2 : 1));
            while ($next > $pos && ($fails[$next] ?? 0) >= 2) $next--;   // ჩაჭრილზე მეორე შანსი — მხოლოდ ერთხელ
            $st['pos'] = $next;
        } elseif ($st['block']['a'] - $st['block']['c'] >= 2) {
            $hadPass = in_array('pass', $st['verdict'] ?? [], true);
            $st['verdict'][$pos] = 'fail';
            $st['fails'][$pos] = ($fails[$pos] ?? 0) + 1;
            $st['block'] = ['a' => 0, 'c' => 0];
            $st['pos'] = max(0, $pos - ($hadPass ? 1 : 2));
        }

        $pt->state = $st;
        if ($pt->answered >= self::TOTAL) return ['done' => true, 'rank' => $this->finish($pt, $child)];
        $pt->save();
        return ['done' => false];
    }

    private function finish(PlacementTest $pt, User $child): array
    {
        $st = $pt->state;
        $passed = array_keys(array_filter($st['verdict'] ?? [], fn ($v) => $v === 'pass'));
        $idx = $passed ? max(array_map('intval', $passed)) : (int) $st['pos'];
        $rank = $st['ladder'][$idx];
        $grade = Grade::find($rank['g']);

        $pt->result_grade_id = $rank['g'];
        $pt->result_level = $rank['l'];
        $pt->completed_at = now();
        $pt->save();

        // კლასების ისტორიაში: „დონის დამდგენი ტესტი“ (ძველი კლასების ლოგიკა ამ ჩანაწერს არ ითვლის — ChildGradeHistory::real)
        if (\Illuminate\Support\Facades\Schema::hasColumn('child_grade_history', 'reason')) {
            \App\Models\ChildGradeHistory::create(['user_id' => $child->id, 'grade_id' => $rank['g'], 'difficulty' => $rank['l'], 'tests_completed' => 0, 'reason' => 'placement']);
        }

        $s = $child->childSetting;
        $s->update([
            'grade_id' => $rank['g'],
            'difficulty' => $rank['l'],
            'needs_placement' => false,
            'tests_since_level_review' => 0,
            'difficulty_streak' => 0,
        ]);

        // თემები საერთოა — არჩეული თემებიდან ვტოვებთ მხოლოდ იმას, რომელშიც ახალ კლასში კითხვა არის; თემატიკა თუ ახალ კლასში არ არის — სტანდარტული
        $child->topics()->sync($child->topics()->forGrade($rank['g'])->pluck('topics.id')->all());
        $themeIds = $child->themes()->pluck('themes.id')->all();
        if ($themeIds && ! QuestionTemplate::whereIn('theme_id', $themeIds)->where('grade_id', $rank['g'])->exists()) {
            $def = Theme::where('name', 'სტანდარტი')->value('id');
            $child->themes()->sync($def ? [$def] : []);
        }

        $r = $grade->rank($rank['l']);
        if ($s->wantsParentNotify('level_change')) {
            foreach ($child->parents as $parent) {
                PushController::sendToUser($parent->id, '🧭 ' . $child->name . '-მა დონის დამდგენი ტესტი დაასრულა',
                    $grade->name . ' · დონე ' . $rank['l'] . ' · წოდება ' . $r['label'], route('dashboard'));
            }
        }
        return $r;
    }

    /**
     * მშობელს შეუძლია დონის თავიდან დადგენა? (კლასსაც მხოლოდ ამ დროს ირჩევს)
     *  - სანამ ბავშვი პირველ დამდგენ ტესტს დაიწყებს — კი (კლასის გასწორება);
     *  - დასრულების შემდეგ — თუ ჯერ ჩვეულებრივი ტესტი არ დაუწერია და დღეს უკვე არ გადაუწერია.
     */
    public function canRetake(User $child): bool
    {
        if (! self::ready() || ! ($s = $child->childSetting)) return false;
        if ($s->needs_placement) {
            $cur = $this->current($child);
            return ! $cur || $cur->answered === 0;
        }
        $done = PlacementTest::where('child_id', $child->id)->whereNotNull('completed_at')->orderBy('completed_at')->get();
        if ($done->isEmpty()) return false;
        $last = $done->last();
        $wroteTest = Test::where('child_id', $child->id)->where('is_olympiad', false)
            ->whereNotNull('completed_at')->where('completed_at', '>', $last->completed_at)->exists();
        if ($wroteTest) return false;
        $retakesToday = $done->filter(fn ($p) => $p->completed_at->isToday())->count() - ($done->first()->completed_at->isToday() ? 1 : 0);
        return $retakesToday < 1;
    }

    public function retake(User $child, int $gradeId): void
    {
        PlacementTest::where('child_id', $child->id)->whereNull('completed_at')->delete();
        $child->childSetting->update(['needs_placement' => true, 'placement_grade_id' => $gradeId]);
    }

    /** მშობლის ბარათისთვის */
    public function parentStatus(User $child): array
    {
        if (! self::ready()) return ['pending' => false, 'can_retake' => false, 'last' => null];
        return [
            'pending'    => (bool) $child->childSetting?->needs_placement,
            'can_retake' => $this->canRetake($child),
            'last'       => PlacementTest::where('child_id', $child->id)->whereNotNull('completed_at')->latest('completed_at')->first(),
        ];
    }
}
