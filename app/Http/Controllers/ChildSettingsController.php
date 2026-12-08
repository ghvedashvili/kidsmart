<?php

namespace App\Http\Controllers;

use App\Models\ChildGradeHistory;
use App\Models\ChildSetting;
use App\Models\MarketPurchase;
use App\Models\PracticeAnswerLog;
use App\Models\QuestionTemplate;
use App\Models\Test;
use App\Models\Theme;
use App\Models\User;
use App\Services\AchievementService;
use App\Services\OlympiadService;
use Illuminate\Http\Request;

class ChildSettingsController extends Controller
{
    private function authorizeChild(User $child): void
    {
        abort_if($child->role !== 'child', 403);
        abort_if(! $child->parents()->where('users.id', auth()->id())->exists(), 403);
    }

    public function hub(User $child)
    {
        $this->authorizeChild($child);

        // redesign-kidsmart v3: ანალიტიკა გაერთიანდა მშობლის მთავარ გვერდზე (D3)
        session()->reflash();
        return redirect()->route('dashboard', ['kid' => $child->id]);

        $s = $child->childSetting;

        $pendingMarket        = MarketPurchase::where('child_id', $child->id)->where('status', 'pending')->count();
        $coins                = $s?->coins ?? 0;
        $achCount             = $child->achievements()->count();
        $totalTestsCount      = $child->tests()->whereNotNull('completed_at')->where('is_olympiad', false)->count();
        $olympiadCount        = $child->tests()->whereNotNull('completed_at')->where('is_olympiad', true)->count();
        $practiceAnsweredCount = PracticeAnswerLog::where('child_id', $child->id)->count();
        $practiceTodayCount    = PracticeAnswerLog::where('child_id', $child->id)->whereDate('created_at', today())->count();
        $olympiadStatus       = (new OlympiadService())->statusFor($child);

        return view('parent.child-hub', compact(
            'child', 'pendingMarket', 'coins', 'achCount', 'totalTestsCount',
            'olympiadCount', 'practiceAnsweredCount', 'practiceTodayCount', 'olympiadStatus'
        ));
    }

    public function practiceStats(User $child)
    {
        $this->authorizeChild($child);

        // პერიოდის ფილტრი: სულ / დღეს / ამ კვირაში / ამ თვეში
        $period = in_array(request('p'), ['today', 'week', 'month'], true) ? request('p') : 'all';
        $from   = match ($period) {
            'today' => today(),
            'week'  => now()->startOfWeek(),
            'month' => now()->startOfMonth(),
            default => null,
        };
        $base = fn () => PracticeAnswerLog::where('child_id', $child->id)
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from));

        $totalAnswered = $base()->count();
        $totalWrong    = $base()->where('is_correct', false)->count();

        // თემების ქარდები: რამდენი ივარჯიშა, რამდენი სწორი, %
        $byTopic = $base()
            ->selectRaw('topic_id, COUNT(*) as n, SUM(CASE WHEN is_correct THEN 1 ELSE 0 END) as ok')
            ->groupBy('topic_id')
            ->with('topic:id,name')
            ->get()
            ->map(fn ($r) => (object) [
                'key'  => $r->topic_id ? (string) $r->topic_id : 'other',
                'name' => $r->topic?->name ?? '🔺 პირამიდა და სხვა',
                'n'    => (int) $r->n,
                'ok'   => (int) $r->ok,
                'pct'  => $r->n > 0 ? (int) round($r->ok / $r->n * 100) : 0,
            ])
            ->sortByDesc('n')->values();

        // გახსნილი ქარდი: 'errors' — ყველა შეცდომა, თემის id ან 'other' — ამ თემის ვარჯიშები
        $show  = request('show');
        $logs  = null;
        $title = null;
        if ($show === 'errors') {
            $title = 'შეცდომები';
            $logs  = $base()->where('is_correct', false);
        } elseif ($show === 'other') {
            $title = '🔺 პირამიდა და სხვა';
            $logs  = $base()->whereNull('topic_id');
        } elseif ($show !== null && ctype_digit((string) $show)) {
            $title = \App\Models\Topic::whereKey((int) $show)->value('name') ?? 'თემა';
            $logs  = $base()->where('topic_id', (int) $show);
        }
        if ($logs) {
            $logs = $logs->with('topic:id,name')->latest()->paginate(20)->withQueryString();
        }

        return view('parent.child-practice-stats', compact(
            'child', 'period', 'totalAnswered', 'totalWrong', 'byTopic', 'show', 'logs', 'title'
        ));
    }

    public function stats(User $child)
    {
        $this->authorizeChild($child);

        $currentGradeId = $child->childSetting?->grade_id;

        // Test history / topic breakdown below reflect the CURRENT grade only —
        // anything from a grade the child has since left surfaces in the
        // "ძველი კლასები" accordion instead (built further down).
        $tests = $child->tests()
            ->with('theme')
            ->where('is_olympiad', false)
            ->when($currentGradeId, fn ($q) => $q->where('grade_id', $currentGradeId))
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->get();

        // დონის დამდგენი ტესტები — ისტორიაში ცალკე ჩანაწერად (საშუალოში არ ითვლება)
        $placements = \App\Services\PlacementService::ready()
            ? \App\Models\PlacementTest::with(['resultGrade', 'startGrade'])->where('child_id', $child->id)->whereNotNull('completed_at')->latest('completed_at')->get()
            : collect();

        $totalTests  = $tests->count();
        $avgScore    = $totalTests > 0
            ? round($tests->avg(fn($t) => $t->correct_count / max($t->total_questions, 1) * 100))
            : null;
        $todayCount  = $tests->filter(fn($t) => $t->completed_at->isToday())->count();
        $required    = $child->childSetting?->tests_per_week ?? 0;

        $topicStats = \App\Models\TestAnswer::query()
            ->join('test_questions', 'test_answers.test_question_id', '=', 'test_questions.id')
            ->join('tests', 'test_answers.test_id', '=', 'tests.id')
            ->join('question_templates', 'test_questions.template_id', '=', 'question_templates.id')
            ->join('topics', 'question_templates.topic_id', '=', 'topics.id')
            ->where('tests.child_id', $child->id)
            ->where('tests.is_olympiad', false)
            ->when($currentGradeId, fn ($q) => $q->where('tests.grade_id', $currentGradeId))
            ->whereNotNull('tests.completed_at')
            ->selectRaw('topics.id as topic_id, topics.name as topic_name, question_templates.difficulty as difficulty, SUM(test_answers.is_correct) as correct, COUNT(*) as total')
            ->groupBy('topics.id', 'topics.name', 'question_templates.difficulty')
            ->orderBy('topics.name')
            ->orderBy('question_templates.difficulty')
            ->get()
            ->map(fn ($r) => (object) [
                'topic_id'   => $r->topic_id,
                'topic_name' => $r->topic_name,
                'difficulty' => $r->difficulty,
                'correct'    => $r->correct,
                'total'      => $r->total,
                'pct'        => $r->total > 0 ? round($r->correct / $r->total * 100) : 0,
            ])
            ->groupBy('topic_name');

        // Old grades: every grade this child has test/history data for, other than
        // the current one — one expandable card per grade in the view.
        $oldGradeIds = collect()
            ->merge($child->tests()->whereNotNull('grade_id')->pluck('grade_id'))
            ->merge(ChildGradeHistory::real()->where('user_id', $child->id)->pluck('grade_id'))
            ->filter()
            ->unique()
            ->reject(fn ($id) => $currentGradeId && $id == $currentGradeId);

        $oldGrades = \App\Models\Grade::whereIn('id', $oldGradeIds)->orderBy('number')->get();

        $oldGradeTests = $child->tests()
            ->with('theme')
            ->where('is_olympiad', false)
            ->whereIn('grade_id', $oldGrades->pluck('id'))
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->get()
            ->groupBy('grade_id');

        $gradeHistory = ChildGradeHistory::real()->where('user_id', $child->id)->orderBy('created_at')->get()->keyBy('grade_id');

        return view('parent.child-stats', compact(
            'child', 'tests', 'placements', 'totalTests', 'avgScore', 'todayCount', 'required', 'topicStats',
            'oldGrades', 'oldGradeTests', 'gradeHistory'
        ));
    }

    public function olympiadStats(User $child)
    {
        $this->authorizeChild($child);

        $currentGradeId = $child->childSetting?->grade_id;

        $olympiadTests = $child->tests()
            ->with('theme')
            ->where('is_olympiad', true)
            ->when($currentGradeId, fn ($q) => $q->where('grade_id', $currentGradeId))
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->get();

        $totalOlympiad = $olympiadTests->count();
        $avgScore      = $totalOlympiad > 0
            ? round($olympiadTests->avg(fn($t) => $t->correct_count / max($t->total_questions, 1) * 100))
            : null;

        $oldGradeIds = $child->tests()->where('is_olympiad', true)->whereNotNull('grade_id')->pluck('grade_id')
            ->filter()
            ->unique()
            ->reject(fn ($id) => $currentGradeId && $id == $currentGradeId);

        $oldGrades = \App\Models\Grade::whereIn('id', $oldGradeIds)->orderBy('number')->get();

        $oldGradeOlympiadTests = $child->tests()
            ->with('theme')
            ->where('is_olympiad', true)
            ->whereIn('grade_id', $oldGrades->pluck('id'))
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->get()
            ->groupBy('grade_id');

        return view('parent.child-olympiad-stats', compact(
            'child', 'olympiadTests', 'totalOlympiad', 'avgScore', 'oldGrades', 'oldGradeOlympiadTests'
        ));
    }

    public function achievements(User $child, AchievementService $service)
    {
        $this->authorizeChild($child);

        return view('parent.child-achievements', ['child' => $child] + $service->wallFor($child));
    }

    /** დონის დამდგენი ტესტის დეტალები (მშობელი) */
    public function showPlacement(User $child, \App\Models\PlacementTest $placement)
    {
        $this->authorizeChild($child);
        abort_if($placement->child_id !== $child->id || ! $placement->completed_at, 404);

        return view('parent.child-placement', ['child' => $child, 'placement' => $placement->load('resultGrade', 'startGrade')]);
    }

    public function showTest(User $child, Test $test)
    {
        $this->authorizeChild($child);
        abort_if($test->child_id !== $child->id, 404);

        $questions = $test->questions()->with(['template.topic.videos'])->get();
        $answers   = $test->answers()->get()->keyBy('test_question_id');

        return view('parent.child-test', compact('child', 'test', 'questions', 'answers'));
    }

    public function updateAvatar(Request $request, User $child)
    {
        $this->authorizeChild($child);

        $data = $request->validate([
            'avatar'     => 'required|in:boy,girl',
            'avatar_img' => 'nullable|string|max:40',
        ]);

        $img = $data['avatar_img'] ?? null;
        if ($img && ! in_array($img, User::avatarChoices($data['avatar']), true)) {
            $img = null;
        }

        $child->update(['avatar' => $data['avatar'], 'avatar_img' => $img]);

        return redirect()->route('dashboard', ['kid' => $child->id]);
    }

    public function destroy(User $child)
    {
        $parent = auth()->user();
        abort_if(! $parent->children()->where('users.id', $child->id)->exists(), 403);

        $parent->children()->detach($child->id);

        if ($child->parents()->count() === 0) {
            $child->delete();
            return redirect()->route('dashboard')->with('success', $child->name . '-ის პროფილი სრულად წაიშალა');
        }

        return redirect()->route('dashboard')->with('success', $child->name . ' შენს სიაში წაიშალა');
    }

    public function update(Request $request, User $child)
    {
        $this->authorizeChild($child);

        $data = $request->validate([
            'name'          => 'nullable|string|max:50',
            'grade_id'      => 'nullable|exists:grades,id',
            'difficulty'    => 'required|integer|min:1|max:5',
            'tests_per_week'=> 'required|integer|min:1|max:7',
            'theme_ids'     => 'nullable|array',
            'theme_ids.*'   => 'exists:themes,id',
            'topic_ids'     => 'nullable|array',
            'topic_ids.*'   => 'exists:topics,id',
            'avatar'        => 'nullable|in:boy,girl',
            'notify'        => 'nullable|array',
        ]);

        if (!empty($data['avatar'])) {
            // სქესი შეიცვალა → სხვა სქესის სურათი აღარ ერგება
            $keepImg = $child->avatar_img && in_array($child->avatar_img, User::avatarChoices($data['avatar']), true);
            $child->update(['avatar' => $data['avatar'], 'avatar_img' => $keepImg ? $child->avatar_img : null]);
        }

        if (!empty($data['name'])) {
            $child->update(['name' => trim($data['name'])]);
        }

        $oldSetting   = ChildSetting::where('user_id', $child->id)->first();
        // კლასს მშობელი აღარ ცვლის — მას დონის დამდგენი ტესტი ადგენს (თავიდან დაწერისას შეიძლება კლასის გასწორება)
        if ($oldSetting?->grade_id && \App\Services\PlacementService::ready()) {
            $data['grade_id']   = $oldSetting->grade_id;
            $data['difficulty'] = $oldSetting->difficulty;
        }
        $gradeChanged = $oldSetting && $oldSetting->grade_id && $oldSetting->grade_id != ($data['grade_id'] ?? null);
        $warnings     = [];

        if ($gradeChanged) {
            ChildGradeHistory::create([
                'user_id'         => $child->id,
                'grade_id'        => $oldSetting->grade_id,
                'difficulty'      => $oldSetting->difficulty,
                'tests_completed' => Test::where('child_id', $child->id)
                    ->where('grade_id', $oldSetting->grade_id)
                    ->where('is_olympiad', false)
                    ->whereNotNull('completed_at')
                    ->count(),
            ]);
            $warnings[] = 'დონე დაუბრუნდა თავიდან და ტესტების მთვლელი განულდა — ძველი კლასის ნამუშევრები სტატისტიკაში შენარჩუნებულია.';
        }

        $themeIds = $data['theme_ids'] ?? [];
        if ($gradeChanged && !empty($themeIds) && !empty($data['grade_id'])) {
            $hasTemplates = QuestionTemplate::whereIn('theme_id', $themeIds)
                ->where('grade_id', $data['grade_id'])
                ->exists();
            if (! $hasTemplates) {
                $oldNames = Theme::whereIn('id', $themeIds)->pluck('name')->implode(', ');
                $defaultThemeId = Theme::where('name', 'სტანდარტი')->value('id');
                $themeIds = $defaultThemeId ? [$defaultThemeId] : [];
                $warnings[] = "თემატიკა („{$oldNames}“) ახალ კლასში ხელმისაწვდომი არ არის — გადართულია სტანდარტულზე.";
            }
        }

        ChildSetting::updateOrCreate(
            ['user_id' => $child->id],
            [
                'grade_id'       => $data['grade_id'] ?? null,
                'difficulty'     => $gradeChanged ? 1 : $data['difficulty'],
                'tests_per_week' => $data['tests_per_week'],
                ...($request->has('notify_form') ? ['parent_notify' => collect(array_keys(ChildSetting::PARENT_NOTIFY))
                    ->mapWithKeys(fn ($k) => [$k => (bool) ($data['notify'][$k] ?? false)])->all()] : []),
                ...($gradeChanged ? ['tests_since_level_review' => 0] : []),
            ]
        );

        $child->themes()->sync($themeIds);
        $child->topics()->sync($data['topic_ids'] ?? []);

        return redirect()->route('dashboard')
            ->with('success', $child->name . '-ის პარამეტრები შეინახა')
            ->with('grade_change_notice', $warnings);
    }
}
