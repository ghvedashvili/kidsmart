<?php

namespace App\Http\Controllers;

use App\Models\Test;
use App\Models\TestAnswer;
use App\Services\AchievementService;
use App\Services\TestGeneratorService;
use App\Http\Controllers\PushController;
use Illuminate\Http\Request;

class TestController extends Controller
{
    public function start(TestGeneratorService $generator)
    {
        $child = auth()->user();

        $existing = Test::where('child_id', $child->id)
            ->where('is_olympiad', false)
            ->whereNull('completed_at')
            ->latest()
            ->first();

        if ($existing) {
            return redirect()->route('test.show', $existing);
        }

        // ჯერ დონის დამდგენი ტესტი
        if (\App\Services\PlacementService::needs($child)) {
            return redirect()->route('placement.show');
        }

        $setting  = $child->childSetting;
        $required = $setting?->tests_per_week ?? 0;

        if ($required > 0 && ! $setting?->unlimited_tests) {
            $todayCount = Test::where('child_id', $child->id)
                ->where('is_olympiad', false)
                ->whereNotNull('completed_at')
                ->whereDate('completed_at', today())
                ->count();

            if ($todayCount >= $required) {
                return redirect()->route('dashboard')
                    ->with('test_done', 'დღეს ' . $required . ' ტესტი შეასრულე! ✓');
            }
        }

        $result = $generator->generate($child);

        if (isset($result['error'])) {
            return redirect()->route('dashboard')->with('test_error', $result['error']);
        }

        return redirect()->route('test.show', $result['test']);
    }

    public function show(Test $test)
    {
        abort_if($test->child_id !== auth()->id(), 403);

        if ($test->isCompleted()) {
            return redirect()->route('test.result', $test);
        }

        $questions = $test->questions()->get();

        if ($questions->isEmpty()) {
            $test->delete();
            return redirect()->route('dashboard')->with('test_error', 'ტესტი ვერ ჩაიტვირთა — სცადე თავიდან');
        }

        return view('child.test', [
            'test'      => $test->load('theme'),
            'questions' => $questions,
        ]);
    }

    public function submit(Request $request, Test $test)
    {
        $child = auth()->user();
        abort_if($test->child_id !== $child->id, 403);

        if ($test->isCompleted()) {
            return redirect()->route('test.result', $test);
        }

        $answers  = $request->input('answers', []);
        $correct  = 0;
        $questions = $test->questions()->get();

        foreach ($questions as $q) {
            $qType = $q->question_type ?? 'multiple_choice';

            if ($qType === 'pyramid') {
                $solutions = json_decode($q->correct_answer, true) ?? [];
                $userCells = $request->input("pyramid_answers.{$q->id}", []);
                $allOk     = ! empty($solutions);
                foreach ($solutions as $pos => $val) {
                    if ((int) ($userCells[$pos] ?? PHP_INT_MIN) !== $val) { $allOk = false; break; }
                }
                $isCorrect = $allOk;
                $selected  = json_encode($userCells);
            } elseif ($qType === 'code') {
                $userInputs = $request->input("code_answers.{$q->id}", []);
                $result     = \App\Services\CodeService::check($q->correct_answer, $userInputs);
                $isCorrect  = $result['ok'];
                $selected   = json_encode($userInputs);
            } elseif ($qType === 'crossword') {
                $userInputs = $request->input("crossword_answers.{$q->id}", []);
                $result     = \App\Services\CrosswordService::check($q->correct_answer, $userInputs);
                $isCorrect  = $result['ok'];
                $selected   = json_encode($userInputs);
            } elseif (empty($q->options)) {
                // "numeric_input" (⌨️ child types the number) — no MC options were
                // generated, so compare numerically (trimmed, leading zeros / "8.0"
                // vs "8" all count as a match) rather than requiring an exact string.
                $raw      = $answers[$q->id] ?? null;
                $selected = $raw !== null ? trim((string) $raw) : null;
                $isCorrect = $selected !== null && $selected !== '' && is_numeric($selected) && is_numeric($q->correct_answer)
                    ? (float) $selected === (float) $q->correct_answer
                    : $selected === $q->correct_answer;
            } else {
                $selected  = $answers[$q->id] ?? null;
                $isCorrect = $selected !== null && $selected === $q->correct_answer;
            }

            if ($isCorrect) $correct++;

            TestAnswer::create([
                'test_id'          => $test->id,
                'test_question_id' => $q->id,
                'selected_answer'  => $selected,
                'is_correct'       => $isCorrect,
                'answered_at'      => now(),
            ]);
        }

        $test->update([
            'completed_at'  => now(),
            'correct_count' => $correct,
        ]);

        $result = (new AchievementService)->handleTestCompletion($test, $child);

        // Push შეტყობინებები მშობლებს — მშობლის პარამეტრების მიხედვით (child_settings.parent_notify)
        $prefs   = $child->childSetting;
        $pctTxt  = round($correct / max($test->total_questions, 1) * 100) . '%';
        $notes   = [];
        $doneKey = $test->is_olympiad ? 'olympiad_done' : 'test_done';
        if (! $prefs || $prefs->wantsParentNotify($doneKey)) {
            $notes[] = [
                ($test->is_olympiad ? '🏆 ' . $child->name . '-მა ოლიმპიადა დაასრულა' : '📊 ' . $child->name . '-მა ტესტი შეასრულა'),
                $correct . '/' . $test->total_questions . ' სწორი პასუხი · ' . $pctTxt,
            ];
        }
        $newAch = $result['new_achievements'] ?? [];
        if (count($newAch) && (! $prefs || $prefs->wantsParentNotify('new_medal'))) {
            $notes[] = ['🏅 ' . $child->name . '-მა ახალი მედალი მოიპოვა', collect($newAch)->pluck('name')->filter()->implode(', ')];
        }
        if (! empty($result['level_change']) && (! $prefs || $prefs->wantsParentNotify('level_change'))) {
            $notes[] = [
                match ($result['level_change']) {
                    'grade_up' => '🎓 ' . $child->name . ' შემდეგ კლასზე გადავიდა',
                    'up'       => '🚀 ' . $child->name . '-ის დონე აიწია',
                    default    => '📶 ' . $child->name . '-ის დონე შეიცვალა',
                },
                ($result['level_change'] === 'grade_up'
                    ? 'ახალი კლასი: ' . ($result['grade_name'] ?? '') . ' · დონე 1'
                    : 'ახალი დონე: ' . ($result['difficulty'] ?? ''))
                    . (! empty($result['rank']) ? ' · წოდება ' . $result['rank']['label'] : ''),
            ];
        }
        foreach ($child->parents as $parent) {
            foreach ($notes as [$title, $body]) {
                PushController::sendToUser($parent->id, $title, $body, route('dashboard'));
            }
        }

        return redirect()->route('test.result', $test)->with('achievement_result', $result);
    }

    public function result(Test $test)
    {
        $child = auth()->user();
        abort_if($test->child_id !== $child->id, 403);
        abort_if(! $test->isCompleted(), 403);

        // coins_earned is null when AchievementService didn't run (e.g. first submit errored)
        $achievementResult = session('achievement_result');
        if ($test->coins_earned === null && $child->childSetting) {
            $achievementResult = (new AchievementService)->handleTestCompletion($test, $child);
        }

        $questions = $test->questions()->get();
        $answers   = $test->answers()->get()->keyBy('test_question_id');

        return view('child.result', [
            'test'               => $test->load('theme'),
            'questions'          => $questions,
            'answers'            => $answers,
            'achievement_result' => $achievementResult,
        ]);
    }
}
