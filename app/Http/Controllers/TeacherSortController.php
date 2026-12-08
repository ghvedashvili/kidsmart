<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\QuestionTemplate;
use App\Models\Theme;
use App\Models\Topic;
use App\Services\TeacherQuestionBuilder;
use Illuminate\Http\Request;

/**
 * დასახარისხებელი: ადმინის მიერ „დასახარისხებლად“ მონიშნული კლასის კითხვები.
 * მასწავლებელი თითოეულს უთითებს სწორ კლასს / თემას / დონეს და კითხვა იქ გადადის.
 */
class TeacherSortController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(in_array(auth()->user()?->role, ['teacher', 'admin'], true), 403, 'ეს გვერდი მასწავლებლებისთვისაა.');
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $sortGrades = Grade::where('is_sorting', true)->orderBy('number')->get();

        $questions = QuestionTemplate::whereIn('grade_id', $sortGrades->pluck('id'))
            ->with('topic', 'grade', 'theme')
            ->when($search !== '', function ($q) use ($search) {
                if (preg_match('/^#\s*(\d+)$/u', $search, $m)) return $q->where('id', (int) $m[1]);
                return $q->where(fn ($w) => $w->where('template_text', 'like', "%{$search}%")->orWhere('title', 'like', "%{$search}%")
                    ->when(ctype_digit($search), fn ($x) => $x->orWhere('id', (int) $search)));
            })
            ->orderBy('id')
            ->paginate(20)->withQueryString();

        $preview = [];
        foreach ($questions as $q) $preview[$q->id] = $this->sampleText($q);

        // გადასატანი ადგილები: ყველა კლასი, გარდა დასახარისხებლისა (გამორთულიც — წარწერით); თემები საერთოა
        $targets = Grade::where('is_sorting', false)->orderByDesc('is_active')->orderBy('number')->get();
        $topics  = Topic::orderByDesc('is_active')->ordered()->get();

        return view('teacher.sort.index', compact('questions', 'preview', 'targets', 'topics', 'sortGrades', 'search'));
    }

    public function move(Request $request, QuestionTemplate $question)
    {
        abort_unless((bool) $question->grade?->is_sorting, 422, 'ეს კითხვა უკვე დახარისხებულია.');
        $data = $request->validate([
            'grade_id'   => 'required|integer|exists:grades,id',
            'topic_id'   => 'nullable|integer|exists:topics,id',
            'difficulty' => 'required|integer|min:1|max:5',
            'note'       => 'nullable|string|max:1000',
        ], ['grade_id.required' => 'აირჩიე კლასი.', 'difficulty.required' => 'აირჩიე დონე.']);

        // თემები საერთოა — მასწავლებელი ირჩევს კლასსა და დონეს (თემის შეცვლა არასავალდებულოა)
        $grade = Grade::findOrFail($data['grade_id']);
        abort_if((bool) $grade->is_sorting, 422, 'აირჩიე სხვა კლასი.');
        $topic = ! empty($data['topic_id']) ? Topic::findOrFail($data['topic_id']) : $question->topic;
        $max = (int) ($grade->max_level ?: Grade::DEFAULT_MAX_LEVEL);
        $difficulty = min((int) $data['difficulty'], $max);

        $from = trim(($question->grade?->name ?? '') . ' · ' . ($question->topic?->name ?? ''), ' ·');
        $to   = "{$grade->name} · {$topic?->name} · დონე {$difficulty}";
        $note = trim((string) ($data['note'] ?? ''));

        $td = (array) ($question->teacher_data ?? []);
        $td['sorted'] = ['by' => auth()->id(), 'name' => auth()->user()->name, 'at' => now()->toDateTimeString(), 'from' => $from, 'to' => $to,
            // ადმინმა თუ უარყო — კითხვა აქ ბრუნდება (QuestionReviewController::reject)
            'from_grade_id' => $question->grade_id, 'from_topic_id' => $question->topic_id, 'from_difficulty' => $question->difficulty,
            'from_status' => $question->review_status, 'from_active' => (bool) $question->is_active];
        if ($note !== '') $td['teacher_comment'] = $note;
        $td['history'] = $this->pushHistory($td, 'sorted', "{$from} → {$to}" . ($note !== '' ? "\n" . $note : ''));

        // გადატანილი კითხვა ადმინის დადასტურებას ელოდება — მანამდე ბავშვებს არ უჩანთ
        $question->forceFill([
            'grade_id'      => $grade->id,
            'topic_id'      => $topic?->id ?? $question->topic_id,
            'difficulty'    => $difficulty,
            'review_status' => QuestionTemplate::REVIEW_PENDING,
            'submitted_at'  => now(),
            'is_active'     => false,
            'teacher_data'  => $td,
        ])->save();
        $question->withdrawFromOpenTests();

        $msg = "#{$question->id} გაიგზავნა ადმინთან დასადასტურებლად: {$to}";
        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => $msg])
            : back()->with('success', $msg);
    }

    /** შენიშვნა / რეკომენდაცია ადმინისთვის — გადატანის გარეშე (ისტორიაში ჩაიწერება, ადმინი განხილვისას ნახავს) */
    public function note(Request $request, QuestionTemplate $question)
    {
        abort_unless((bool) $question->grade?->is_sorting, 422, 'ეს კითხვა უკვე დახარისხებულია.');
        $text = trim($request->validate(['note' => 'required|string|max:1000'], ['note.required' => 'ჩაწერე შენიშვნა.'])['note']);
        $td = (array) ($question->teacher_data ?? []);
        $td['history'] = $this->pushHistory($td, 'comment', $text);
        $question->forceFill(['teacher_data' => $td])->saveQuietly();

        $row = ['name' => auth()->user()->name, 'at' => now()->format('d.m.Y H:i'), 'text' => $text];
        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => 'შენიშვნა დაემატა.', 'row' => $row])
            : back()->with('success', 'შენიშვნა დაემატა.');
    }

    private function pushHistory(array $td, string $event, ?string $text): array
    {
        return array_slice(array_merge((array) ($td['history'] ?? []), [[
            'by' => 'teacher', 'name' => auth()->user()->name, 'at' => now()->toDateTimeString(), 'event' => $event, 'text' => $text,
        ]]), -30);
    }

    private function sampleText(QuestionTemplate $q): array
    {
        if ($label = TeacherQuestionBuilder::INTERACTIVE[$q->question_type ?? ''] ?? null) {
            return ['text' => $q->title ?: $label, 'answer' => null];
        }
        try {
            $g = $q->generate($q->theme ?? Theme::first());
            return ['text' => (string) ($g['question_text'] ?? ''), 'answer' => (string) ($g['correct_answer'] ?? '')];
        } catch (\Throwable $e) {
            return ['text' => (string) $q->template_text, 'answer' => null];
        }
    }
}
