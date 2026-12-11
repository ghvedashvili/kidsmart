<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\QuestionGroup;
use App\Models\QuestionTemplate;
use App\Models\Theme;
use App\Models\ThemeVarGroup;
use App\Models\ThemeVariable;
use App\Models\Topic;
use Illuminate\Http\Request;

class QuestionTemplateController extends Controller
{
    /** Upper bound for one "export all filtered" PDF — generating is per-row work. */
    public const PDF_MAX = 1000;

    /** სიის ფილტრები სესიაში — რედაქტირებიდან დაბრუნებისას იგივე ფილტრი/გვერდი დაგხვდეს */
    private const LIST_QUERY_KEY = 'admin.questions.list_query';

    public function index(Request $request)
    {
        if ($request->boolean('clear')) {
            session()->forget(self::LIST_QUERY_KEY);
            return redirect()->route('admin.questions.index');
        }
        $qs = array_filter($request->query(), fn ($v) => $v !== null && $v !== '');
        if (! $qs && ($saved = session(self::LIST_QUERY_KEY))) {
            // ცარიელი მისამართი (მენიუდან, „← კითხვები“, შენახვის შემდეგ) — ბოლო ფილტრი აღდგება
            return redirect()->to(route('admin.questions.index') . '?' . http_build_query($saved));
        }
        // „წაშლილები“/„ძველი სია“ არ ვინახავთ — მათი გამორთვის ბმული ცარიელ მისამართზე მიდის და უკან არ უნდა დაგვაბრუნოს
        session([self::LIST_QUERY_KEY => \Illuminate\Support\Arr::except($qs, ['trashed', 'flat'])]);

        $showTrashed = $request->boolean('trashed');

        $query = $this->filteredQuery($request, $showTrashed)->with('topic', 'grade', 'theme', 'group');

        // Grouped by topic (grade, then the topic's admin-assigned `sequence`,
        // then name) so the view can render collapsible topic sections instead
        // of one long flat list — makes browsing/scanning for a specific
        // question far easier than the old `latest()` order, which scattered
        // every topic's questions randomly throughout the pages.
        $query->join('topics', 'topics.id', '=', 'question_templates.topic_id')
            ->orderBy('question_templates.grade_id')
            ->orderByRaw('topics.sequence IS NULL, topics.sequence')
            ->orderBy('topics.name')
            ->orderBy('question_templates.id', 'desc')
            ->select('question_templates.*');

        $templates = $query->paginate(40);
        // სიაში კითხვა ნამდვილი გენერატორით ჩანს (იგივე, რასაც ბავშვი იღებს) —
        // ნედლი შაბლონი ({{EXPR}}, {{N1}}...) ადმინს არაფერს ეუბნება.
        $fallbackTheme = Theme::first();
        $samples = [];
        foreach ($templates->getCollection() as $t) {
            $samples[$t->id] = self::listSample($t, $fallbackTheme);
        }

        return view('admin.questions.index', [
            'templates'   => $templates,
            'samples'     => $samples,
            'grades'      => Grade::orderBy('number')->get(),
            'topics'      => Topic::ordered()->get(), // თემები საერთოა ყველა კლასისთვის
            'themes'      => Theme::orderBy('name')->get(),
            'filters'     => $request->only('grade_id', 'topic_id', 'theme_id', 'difficulty', 'search'),
            'facets'      => $this->facetCounts($request, $showTrashed),
            'showTrashed' => $showTrashed,
            // "ძველი სია" — bypasses group-card clustering entirely, every
            // template (grouped or not) renders as its own row like before
            // groups existed, for admins who'd rather filter the old way.
            'flatView'    => $request->boolean('flat'),
        ]);
    }

    /**
     * ფასეტური ფილტრი: თითო ფილტრისთვის — რამდენი კითხვა დარჩება თითო ვარიანტზე,
     * დანარჩენი (ამ ერთის გარდა) ფილტრების გათვალისწინებით. ასე ფილტრის ღილაკზე
     * ჩანს რაოდენობა, ცარიელი ვარიანტები კი იმალება.
     *
     * @return array{grade: array<int,int>, topic: array<int,int>, theme: array<int,int>, level: array<string,int>, total: array<string,int>}
     */
    private function facetCounts(Request $request, bool $trashed): array
    {
        $without = function (string $key) use ($request): Request {
            $r = $request->duplicate(\Illuminate\Support\Arr::except($request->query(), [$key]));
            return $r;
        };
        $countBy = function (string $key, string $column) use ($without, $trashed): array {
            return $this->filteredQuery($without($key), $trashed)
                ->selectRaw("question_templates.$column as k, count(*) as c")
                ->groupBy("question_templates.$column")
                ->pluck('c', 'k')
                ->map(fn ($c) => (int) $c)
                ->all();
        };

        $levelRows = $this->filteredQuery($without('difficulty'), $trashed)
            ->selectRaw('question_templates.is_olympiad as o, question_templates.difficulty as d, count(*) as c')
            ->groupBy('question_templates.is_olympiad', 'question_templates.difficulty')
            ->get();
        $level = [];
        foreach ($levelRows as $row) {
            $k = $row->o ? 'olympiad' : (string) $row->d;
            $level[$k] = ($level[$k] ?? 0) + (int) $row->c;
        }
        ksort($level, SORT_NATURAL);

        $grade = $countBy('grade_id', 'grade_id');
        $topic = $countBy('topic_id', 'topic_id');
        $theme = $countBy('theme_id', 'theme_id');

        return [
            'grade' => $grade,
            'topic' => $topic,
            'theme' => $theme,
            'level' => $level,
            // „ყველა“ ღილაკის რიცხვი — ამ ფილტრის მოხსნის შემთხვევაში
            'total' => [
                'grade' => array_sum($grade),
                'topic' => array_sum($topic),
                'theme' => array_sum($theme),
                'level' => array_sum($level),
            ],
        ];
    }

    /**
     * The admin list's filters (grade / topic / theme / level / search), shared
     * by index() and the "export every filtered question" PDF path so both
     * always agree on what "the filtered set" means.
     */
    private function filteredQuery(Request $request, bool $trashed = false)
    {
        $query = $trashed ? QuestionTemplate::onlyTrashed() : QuestionTemplate::query();

        if ($request->filled('grade_id')) {
            $query->where('question_templates.grade_id', $request->grade_id);
        }
        if ($request->filled('topic_id')) {
            $query->where('question_templates.topic_id', $request->topic_id);
        }
        if ($request->filled('theme_id')) {
            $query->where('question_templates.theme_id', $request->theme_id);
        }
        if ($request->filled('difficulty')) {
            if ($request->difficulty === 'olympiad') {
                $query->where('question_templates.is_olympiad', true);
            } else {
                $query->where('question_templates.difficulty', $request->difficulty)->where('question_templates.is_olympiad', false);
            }
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            // „#123“ — მხოლოდ ID; „123“ — ID ან ტექსტი
            if (preg_match('/^#\s*(\d+)$/u', $search, $m)) {
                $query->where('question_templates.id', (int) $m[1]);
            } else $query->where(function ($q) use ($search) {
                if (ctype_digit($search)) $q->orWhere('question_templates.id', (int) $search);
                $q->orWhere('template_text', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('hint_text', 'like', "%{$search}%")
                    ->orWhere('correct_formula', 'like', "%{$search}%");
            });
        }


        return $query;
    }

    public function create(Request $request)
    {
        $group = null;
        $baseTemplate = null;
        $takenDifficulties = [];
        if ($request->filled('group_id')) {
            $group = QuestionGroup::with('templates')->find($request->input('group_id'));
            if ($group) {
                $takenDifficulties = $group->templates->pluck('difficulty')->all();
            }
        } elseif ($request->filled('base_id')) {
            // "+" on a standalone (ungrouped) question's card — no group exists
            // yet, store() creates one (with an admin-given name) on save.
            $baseTemplate = QuestionTemplate::find($request->input('base_id'));
            if ($baseTemplate && ! $baseTemplate->question_group_id) {
                $takenDifficulties = [$baseTemplate->difficulty];
            } else {
                $baseTemplate = null;
            }
        }

        return view('admin.questions.form', [
            'template'       => null,
            'grades'         => Grade::orderBy('number')->get(),
            'topics'         => Topic::ordered()->get(), // თემები საერთოა ყველა კლასისთვის
            'themes'         => Theme::orderBy('name')->get(),
            'themeVarMap'    => $this->themeVarMap(),
            'allThemesData'  => $this->allThemesData(),
            'defaultThemeId' => Theme::where('name', 'სტანდარტი')->value('id'),
            'loadableTemplates' => QuestionTemplate::with('topic', 'grade')
                ->orderBy('topic_id')->orderBy('id')
                ->get(['id', 'topic_id', 'question_type', 'title', 'template_text']),
            'group'             => $group,
            'baseTemplate'      => $baseTemplate,
            'takenDifficulties' => $takenDifficulties,
        ]);
    }

    /**
     * Full data for one template, used by the create page's "load an existing
     * template as a starting point" picker (fetched on demand, not embedded for
     * every row, since only the short label is needed until one is picked).
     */
    public function data(QuestionTemplate $question)
    {
        return response()->json($question->only([
            'grade_id', 'topic_id', 'theme_id', 'difficulty', 'is_olympiad', 'is_active', 'sequence',
            'question_type', 'answer_type', 'title', 'template_text', 'hint_text', 'correct_formula',
            'num_config', 'distractors', 'conditions',
        ]));
    }

    /**
     * Live-preview button on the questions list ("👁") — runs the REAL generator
     * (the same one a child's test uses), not a JS re-implementation, so this can
     * never drift out of sync with what actually gets served.
     */
    /** სპეციალური ტიპები — მათი question_text JSON-ია, სიაში მხოლოდ იარლიყი ჩანს */
    private const SPECIAL_TYPE_LABELS = [
        'pyramid'    => '🔺 პირამიდა',
        'code'       => '🔐 კოდის ამოხსნა',
        'crossword'  => '✏️ კროსვორდი',
        'scale'      => '⚖️ სასწორი',
        'data_table' => '📊 ცხრილი',
    ];

    /**
     * ერთი ნიმუში კითხვების სიისთვის: ['text', 'answer'] ან ['special' => იარლიყი]
     * ან ['error' => ...]. იგივე generate(), რასაც 👁 და ბავშვის ტესტი იყენებს.
     */
    public static function listSample(QuestionTemplate $t, ?Theme $fallbackTheme = null): array
    {
        $type = $t->question_type ?? 'multiple_choice';
        if (isset(self::SPECIAL_TYPE_LABELS[$type])) {
            $raw = trim((string) $t->template_text);
            return [
                'special' => self::SPECIAL_TYPE_LABELS[$type],
                'text'    => ($raw !== '' && ! str_contains($raw, '{{')) ? $raw : null,
            ];
        }
        try {
            $data = $t->generate($t->theme ?? $fallbackTheme ?? Theme::first());
        } catch (\Throwable $e) {
            return ['error' => $e instanceof \App\Exceptions\QuestionGenerationException ? $e->getMessage() : 'გენერაცია ვერ მოხერხდა'];
        }
        $answer = $data['correct_answer'] ?? null;
        return [
            'text'   => (string) ($data['question_text'] ?? ''),
            'answer' => is_scalar($answer) ? (string) $answer : null,
        ];
    }

    /** ↺ სიაში — ერთი ახალი ნიმუში იმავე ფორმატით, რაც სიას აქვს */
    public function sample(QuestionTemplate $question)
    {
        return response()->json(self::listSample($question));
    }

    public function preview(QuestionTemplate $question)
    {
        try {
            $data = $question->generate($question->theme ?? \App\Models\Theme::first());
        } catch (\App\Exceptions\QuestionGenerationException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok'             => true,
            'question_type'  => $question->question_type ?? 'multiple_choice',
            'question_text'  => $data['question_text'] ?? null,
            'hint_text'      => $data['hint_text'] ?? null,
            'options'        => $data['options'] ?? null,
            'correct_answer' => $data['correct_answer'] ?? null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        // Set via the "+ დონე" / "+" buttons on the questions list
        // (QuestionTemplateController::create()) — not part of validated()'s
        // big per-type branching since it's orthogonal to question_type and
        // only ever applies on creation, never on edit/update.
        if ($request->filled('question_group_id')) {
            // Adding another level to a group that already exists.
            $group = QuestionGroup::findOrFail($request->input('question_group_id'));
            if ($group->templates()->where('difficulty', $data['difficulty'])->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'difficulty' => 'ამ ჯგუფში ეს დონე უკვე დაკავებულია',
                ]);
            }
            $data['question_group_id'] = $group->id;
        } elseif ($request->filled('base_template_id')) {
            // "+" from a previously-standalone question — forms a brand new
            // group out of it and this new one, named by the admin here.
            $base = QuestionTemplate::findOrFail($request->input('base_template_id'));
            if ($base->question_group_id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'difficulty' => 'ეს კითხვა უკვე ჯგუფშია',
                ]);
            }
            if ($base->difficulty === $data['difficulty']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'difficulty' => 'ეს დონე უკვე დაკავებულია ამ კითხვის მიერ',
                ]);
            }
            $name = trim((string) $request->input('question_group_name'));
            if ($name === '') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'question_group_name' => 'საჭიროა ჯგუფის სახელი',
                ]);
            }
            $group = QuestionGroup::create(['name' => $name]);
            $base->update(['question_group_id' => $group->id]);
            $data['question_group_id'] = $group->id;
        }

        $created = QuestionTemplate::create($data);

        // JSON იმპორტიდან „რედაქტირებით“ გახსნილი კითხვა — იმპორტის სიაში „შენახულია“ ეწეროს და იქ დავბრუნდეთ
        if ($request->filled('import_index')) {
            $i = (int) $request->input('import_index');
            $result = session('ks_qimport.result');
            if (isset($result['items'][$i])) {
                $result['items'][$i]['status']   = 'saved';
                $result['items'][$i]['saved_id'] = $created->id;
                session(['ks_qimport.result' => $result]);
                return redirect()->route('admin.questions.import.index')
                    ->with('success', "კითხვა შეინახა (#{$created->id})")->withFragment('qi-item-' . $i);
            }
        }

        return redirect()->route('admin.questions.index')->with('success', 'შაბლონი დაემატა');
    }

    public function edit(QuestionTemplate $question)
    {
        return view('admin.questions.form', [
            'template'       => $question->load('topic'),
            'grades'         => Grade::orderBy('number')->get(),
            'topics'         => Topic::ordered()->get(), // თემები საერთოა ყველა კლასისთვის
            'themes'         => Theme::orderBy('name')->get(),
            'themeVarMap'    => $this->themeVarMap(),
            'allThemesData'  => $this->allThemesData(),
            'defaultThemeId' => null,
            'group'             => null,
            'baseTemplate'      => null,
            'takenDifficulties' => [],
        ]);
    }

    public function update(Request $request, QuestionTemplate $question)
    {
        $question->update($this->validated($request));
        // სიაში ბოლო ფილტრით ვბრუნდებით და რედაქტირებულ კითხვასთან ვჩერდებით
        return redirect()->route('admin.questions.index')->with('success', "განახლდა (#{$question->id})")->withFragment('q-' . $question->id);
    }

    public function exportPdf(Request $request)
    {
        // Either an explicit set of ids (checked boxes on the current page), or
        // all=1 + the list's filters — "select every filtered question", which
        // spans every page, not just the 40 rows currently rendered.
        if ($request->boolean('all')) {
            $templates = $this->filteredQuery($request)
                ->with('topic', 'grade', 'theme')
                ->join('topics', 'topics.id', '=', 'question_templates.topic_id')
                ->orderBy('question_templates.grade_id')
                ->orderByRaw('topics.sequence IS NULL, topics.sequence')
                ->orderBy('topics.name')
                ->orderBy('question_templates.is_olympiad')
                ->orderBy('question_templates.difficulty')
                ->orderBy('question_templates.id')
                ->select('question_templates.*')
                ->limit(self::PDF_MAX)
                ->get();
        } else {
            $ids = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer|exists:question_templates,id'])['ids'];

            $templates = QuestionTemplate::with('topic', 'grade', 'theme')
                ->whereIn('id', $ids)
                ->orderBy('topic_id')->orderBy('difficulty')
                ->get();
        }

        $questions = self::pdfRows($templates);

        return view('admin.questions.pdf', compact('questions'));
    }

    /** JSON ექსპორტის ზედა ზღვარი ერთ ფაილში */
    public const EXPORT_MAX = 5000;

    /**
     * კითხვების ამოღება JSON-ად — იმავე ფორმატით, რასაც „AI იმპორტი“ იღებს.
     * ფაილი შეიძლება მიეცეს სხვა AI-ს (დახვეწა / მსგავსი კითხვები) და უკან შემოვიტანოთ:
     * "id"-იანი კითხვა იმპორტისას არსებულს ჩაანაცვლებს, "id"-ის გარეშე — ახალი შეიქმნება.
     */
    public function exportJson(Request $request)
    {
        if ($request->boolean('all')) {
            $templates = $this->filteredQuery($request)
                ->with('topic', 'grade', 'theme')
                ->join('topics', 'topics.id', '=', 'question_templates.topic_id')
                ->orderBy('question_templates.grade_id')
                ->orderByRaw('topics.sequence IS NULL, topics.sequence')
                ->orderBy('topics.name')
                ->orderBy('question_templates.is_olympiad')
                ->orderBy('question_templates.difficulty')
                ->orderBy('question_templates.id')
                ->select('question_templates.*')
                ->limit(self::EXPORT_MAX)
                ->get();
        } else {
            $ids = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer|exists:question_templates,id'])['ids'];
            $templates = QuestionTemplate::with('topic', 'grade', 'theme')->whereIn('id', $ids)->orderBy('topic_id')->orderBy('difficulty')->orderBy('id')->get();
        }

        // ერთი გენერირებული მაგალითი თითო კითხვაზე — AI-ს უადვილდება შაბლონის გაგება
        $theme = new Theme();
        $theme->setRelation('variables', ThemeVariable::all());

        $questions = $templates->map(function (QuestionTemplate $t) use ($theme) {
            $type = $t->question_type ?: 'multiple_choice';
            $nc = (array) ($t->num_config ?? []);
            $q = [
                'id'              => $t->id,
                'grade'           => $t->grade?->number,
                'topic'           => $t->topic?->name,
                'topic_id'        => $t->topic_id,
                'theme'           => $t->theme?->name,
                'difficulty'      => (int) $t->difficulty,
                'is_olympiad'     => (bool) $t->is_olympiad,
                'is_active'       => (bool) $t->is_active,
            ];
            if ($type !== 'multiple_choice') {
                // პირამიდა/კოდი/კროსვორდი/სასწორი/ცხრილი — იმპორტით არ შემოდის, მხოლოდ საცნობაროდ
                $q['question_type'] = $type;
                $q['note'] = 'ეს სპეციალური ტიპის კითხვაა — JSON იმპორტით ვერ შემოვა, მხოლოდ საცნობაროა.';
            }
            $q += [
                'answer_type'     => $t->answer_type ?: 'numeric',
                'title'           => $t->title,
                'template_text'   => $t->template_text,
                'hint_text'       => $t->hint_text,
                'correct_formula' => $t->correct_formula,
            ];
            if ($type === 'multiple_choice') {
                $vars = array_filter($nc, fn ($v, $k) => is_array($v) && ! str_starts_with((string) $k, '_'), ARRAY_FILTER_USE_BOTH);
                $q['variables'] = $vars ?: new \stdClass();
                if (! empty($nc['_unique'])) $q['unique'] = true;
                // ავტომატური კონსტრუქტორის პარამეტრები (მოქმედებები, ფრჩხილები, დამალვა, ზღვარი) — იმპორტი მათ აღადგენს
                if (! empty($nc['_auto']) && is_array($nc['_auto'])) $q['auto'] = $nc['_auto'];
                if ($t->distractors) $q['distractors'] = $t->distractors;
                if ($t->conditions) $q['conditions'] = $t->conditions;
            } else {
                $q['num_config'] = $nc;
            }
            try {
                $g = $t->generate($theme);
                $q['example'] = ['text' => is_string($g['question_text'] ?? null) ? $g['question_text'] : null, 'answer' => (string) ($g['correct_answer'] ?? '')];
                if ($q['example']['text'] === null) unset($q['example']['text']);
            } catch (\Throwable $e) {
                $q['example'] = ['error' => 'ვერ დააგენერირდა — ფორმულა შესამოწმებელია'];
            }
            return array_filter($q, fn ($v) => $v !== null && $v !== '');
        })->values();

        $payload = [
            'source'      => 'KidSmart',
            'exported_at' => now()->format('Y-m-d H:i'),
            'count'       => $questions->count(),
            'info'        => 'კითხვები იმპორტის ფორმატშია. "id"-იანი კითხვა იმპორტისას არსებულს ჩაანაცვლებს (დახვეწა); ახალ/მსგავს კითხვას "id" არ უნდა ჰქონდეს. "example" და "is_active" მხოლოდ საცნობაროა — იმპორტი მათ არ იყენებს. "auto" — ავტომატური კონსტრუქტორის პარამეტრები; იმპორტი მათ ინახავს.',
            'questions'   => $questions,
        ];

        $name = 'kidsmart-questions-' . now()->format('Y-m-d-Hi') . '.json';
        return response(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type'        => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }

    /**
     * PDF-ის რიგები შაბლონებიდან — ადმინის და მასწავლებლის PDF-ს საერთო ლოგიკა
     * (ერთი და იგივე admin.questions.pdf ხედი იყენებს).
     */
    public static function pdfRows($templates)
    {
        // Build a universal theme from all ThemeVariables so every placeholder gets a value
        $theme = new \App\Models\Theme();
        $theme->setRelation('variables', \App\Models\ThemeVariable::all());

        return $templates->map(function ($tpl, $i) use ($theme) {
            // A broken template (formula never resolves) shouldn't take down the
            // whole PDF export — note it instead of silently dropping or crashing,
            // since the admin explicitly picked this exact set of templates.
            $broken = false;
            try {
                $generated = $tpl->generate($theme);
                $text   = $generated['question_text'];
                $answer = $generated['correct_answer'];
                $hint   = $generated['hint_text'] ?? null;
            } catch (\App\Exceptions\QuestionGenerationException $e) {
                \Illuminate\Support\Facades\Log::error('QuestionTemplateController::exportPdf: broken template', ['template_id' => $tpl->id, 'error' => $e->getMessage()]);
                $text   = "⚠ შაბლონი #{$tpl->id} ვერ დააგენერირდა — შეამოწმეთ ფორმულა";
                $answer = '—';
                $hint   = null;
                $broken = true;
            }
            return [
                'num'           => $i + 1,
                'id'            => $tpl->id,
                'text'          => $text,
                'answer'        => $answer,
                'hint_text'     => $hint,
                // raw generate() output — pyramid/code/crossword/scale need this
                // as JSON (not the plain-text $text above) to render visually,
                // same shape ScaleService::renderPansHtml()/test-preview.blade.php
                // already consume, so the PDF matches what the child actually sees.
                'question_type' => $tpl->question_type ?? 'multiple_choice',
                'broken'        => $broken,
                'grade'         => $tpl->grade?->name,
                'topic'         => $tpl->topic->name,
                'difficulty'    => $tpl->difficulty,
                'is_olympiad'   => (bool) $tpl->is_olympiad,
                'theme'         => $tpl->theme?->name,
            ];
        });
    }

    public function destroy(QuestionTemplate $question)
    {
        $question->delete();
        return back()->with('success', 'წაიშალა (აღდგენა შესაძლებელია "წაშლილების" სიიდან)');
    }

    public function restore(int $id)
    {
        $question = QuestionTemplate::onlyTrashed()->findOrFail($id);
        $question->restore();
        return back()->with('success', 'აღდგენილია');
    }

    public function toggleActive(QuestionTemplate $question)
    {
        $question->update(['is_active' => ! $question->is_active]);
        return back();
    }

    /**
     * Sets (or clears) a template's priority within its topic's rotation — used
     * from the topics page's expandable template list. Called via fetch(), so it
     * responds with JSON rather than redirecting.
     */
    public function updateSequence(Request $request, QuestionTemplate $question)
    {
        $data = $request->validate([
            'sequence' => 'nullable|integer|min:1',
        ]);
        // "nullable" only skips the other rules for an empty string — it does not
        // turn it into an actual null, so a cleared input would otherwise try to
        // save '' into this integer column and fail at the DB layer.
        $sequence = $data['sequence'] ?? null;
        $question->update(['sequence' => $sequence === '' ? null : $sequence]);
        return response()->json(['success' => true, 'sequence' => $question->sequence]);
    }

    /**
     * Quick "move" action from the questions list — lets an admin re-home a
     * question to a different grade, topic, theme, or difficulty without
     * opening the full edit form. Topics are shared by every grade; the grade
     * is the question's own column.
     */
    public function reassign(Request $request, QuestionTemplate $question)
    {
        $data = $request->validate([
            'grade_id'   => 'nullable|exists:grades,id',
            'topic_id'   => 'required|exists:topics,id',
            'theme_id'   => 'nullable|exists:themes,id',
            'difficulty' => 'required|integer|min:1|max:5',
        ]);
        $data['grade_id'] = (int) ($data['grade_id'] ?? $question->grade_id);

        $grade = Grade::find($data['grade_id']);
        if (! $question->is_olympiad && $grade && $data['difficulty'] > $grade->max_level) {
            return response()->json(['error' => "ამ კლასს მაქსიმუმ {$grade->max_level} დონე აქვს"], 422);
        }

        // pyramid/code/crossword/scale never use a theme — keep that invariant
        // regardless of what the modal happened to send.
        if (in_array($question->question_type, ['pyramid', 'code', 'crossword', 'scale', 'data_table'], true)) {
            $data['theme_id'] = null;
        }

        $question->update($data);

        return response()->json(['success' => true]);
    }

    /**
     * Clones this template into a different grade (via topic)/topic/theme/
     * difficulty, leaving the original exactly where it was — for reusing a
     * question across topics/grades instead of retyping it.
     */
    public function duplicate(Request $request, QuestionTemplate $question)
    {
        $data = $request->validate([
            'grade_id'   => 'nullable|exists:grades,id',
            'topic_id'   => 'required|exists:topics,id',
            'theme_id'   => 'nullable|exists:themes,id',
            'difficulty' => 'required|integer|min:1|max:5',
        ]);
        $data['grade_id'] = (int) ($data['grade_id'] ?? $question->grade_id);

        $grade = Grade::find($data['grade_id']);
        if (! $question->is_olympiad && $grade && $data['difficulty'] > $grade->max_level) {
            return response()->json(['error' => "ამ კლასს მაქსიმუმ {$grade->max_level} დონე აქვს"], 422);
        }

        if (in_array($question->question_type, ['pyramid', 'code', 'crossword', 'scale', 'data_table'], true)) {
            $data['theme_id'] = null;
        }

        $copy = $question->replicate();
        $copy->grade_id   = $data['grade_id'];
        $copy->topic_id   = $data['topic_id'];
        $copy->theme_id   = $data['theme_id'];
        $copy->difficulty = $data['difficulty'];
        $copy->sequence   = null;
        $copy->save();

        return response()->json(['success' => true, 'id' => $copy->id]);
    }

    /**
     * Clusters >=2 existing templates into one named QuestionGroup (list view's
     * multi-select "🔗 დააჯგუფე" bulk action) — the list then renders every
     * member under one card with difficulty tabs instead of separate rows. If
     * one (and only one) existing group is already represented among the
     * selected templates, the rest are folded into that group instead of
     * creating a new one, and no name is required.
     */
    public function merge(Request $request)
    {
        $data = $request->validate([
            'ids'   => 'required|array|min:2',
            'ids.*' => 'integer|exists:question_templates,id',
            'name'  => 'nullable|string|max:150',
        ]);

        $templates = QuestionTemplate::whereIn('id', $data['ids'])->get();

        $difficulties = $templates->pluck('difficulty');
        if ($difficulties->count() !== $difficulties->unique()->count()) {
            return response()->json(['error' => 'არჩეულებს შორის ერთი და იგივე დონე მეორდება'], 422);
        }

        $existingGroupIds = $templates->pluck('question_group_id')->filter()->unique();
        if ($existingGroupIds->count() > 1) {
            return response()->json(['error' => 'არჩეული შაბლონები სხვადასხვა ჯგუფს ეკუთვნის — ჯერ ერთში გააერთიანეთ'], 422);
        }

        if ($existingGroupIds->count() === 1) {
            $group = QuestionGroup::findOrFail($existingGroupIds->first());
            $otherDiffs = $group->templates()->whereNotIn('id', $data['ids'])->pluck('difficulty');
            if ($otherDiffs->intersect($difficulties)->isNotEmpty()) {
                return response()->json(['error' => 'ამ ჯგუფში ეს დონე უკვე დაკავებულია'], 422);
            }
        } else {
            $name = trim((string) ($data['name'] ?? ''));
            if ($name === '') {
                return response()->json(['error' => 'საჭიროა ჯგუფის სახელი'], 422);
            }
            $group = QuestionGroup::create(['name' => $name]);
        }

        QuestionTemplate::whereIn('id', $data['ids'])->update(['question_group_id' => $group->id]);

        return response()->json(['success' => true, 'group_id' => $group->id, 'name' => $group->name]);
    }

    /**
     * Removes one template from its group — if that leaves <=1 member, the
     * group is dissolved entirely (a "group" of one template makes no sense
     * as a merged card) rather than left behind as an orphaned single-tab row.
     */
    public function ungroup(QuestionTemplate $question)
    {
        $groupId = $question->question_group_id;
        $question->update(['question_group_id' => null]);

        if ($groupId && QuestionGroup::find($groupId)?->templates()->count() <= 1) {
            QuestionTemplate::where('question_group_id', $groupId)->update(['question_group_id' => null]);
            QuestionGroup::destroy($groupId);
        }

        return response()->json(['success' => true]);
    }

    private function allThemesData(): array
    {
        $themes = Theme::with(['varGroups.variables', 'variables' => fn($q) => $q->whereNull('group_id')])->get();
        $result = [];
        foreach ($themes as $theme) {
            $groups = [];
            $varMap = [];
            foreach ($theme->varGroups as $g) {
                $slots = $g->variables->pluck('variable_name')->all();
                $groups[] = ['name' => $g->name, 'pool' => $g->values ?? [], 'slots' => $slots];
                foreach ($slots as $slot) {
                    $varMap[$slot] = $g->values ?? [];
                }
            }
            $standalone = $theme->variables->pluck('variable_name')->sort()->values()->all();
            foreach ($theme->variables as $v) {
                $varMap[$v->variable_name] = $v->values ?? [];
            }
            $result[$theme->id] = ['groups' => $groups, 'standalone' => $standalone, 'varMap' => $varMap];
        }
        return $result;
    }

    private function themeVarNames(): array
    {
        return ThemeVariable::distinct()->pluck('variable_name')->sort()->values()->all();
    }

    private function themeVarMap(): array
    {
        $map = [];
        ThemeVariable::with('group')->get()->each(function ($tv) use (&$map) {
            $values = ($tv->group_id && $tv->group) ? ($tv->group->values ?? []) : ($tv->values ?? []);
            $map[$tv->variable_name] = array_unique(array_merge($map[$tv->variable_name] ?? [], $values));
        });
        return $map;
    }

    private function themeVarGroups(): array
    {
        $byName = [];
        ThemeVarGroup::with('variables')->get()->each(function ($g) use (&$byName) {
            $name = $g->name;
            if (!isset($byName[$name])) {
                $byName[$name] = ['name' => $name, 'pool' => $g->values ?? [], 'slots' => []];
            } else {
                $byName[$name]['pool'] = array_unique(array_merge($byName[$name]['pool'], $g->values ?? []));
            }
            foreach ($g->variables as $v) {
                if (!in_array($v->variable_name, $byName[$name]['slots'])) {
                    $byName[$name]['slots'][] = $v->variable_name;
                }
            }
        });
        return array_values($byName);
    }

    private function themeVarStandalone(): array
    {
        return ThemeVariable::whereNull('group_id')->distinct()
            ->pluck('variable_name')->sort()->values()->all();
    }

    private function validated(Request $request): array
    {
        $qType       = $request->input('question_type');
        $isPyramid   = $qType === 'pyramid';
        $isCode      = $qType === 'code';
        $isCrossword = $qType === 'crossword';
        $isScale     = $qType === 'scale';
        $isDataTable = $qType === 'data_table';
        $isSpecial   = $isPyramid || $isCode || $isCrossword || $isScale || $isDataTable;

        $raw = $request->validate([
            'grade_id'        => 'required|exists:grades,id',
            'topic_id'        => 'required|exists:topics,id',
            'theme_id'        => 'nullable|exists:themes,id',
            'difficulty'      => 'required|integer|min:1|max:5',
            'is_olympiad'     => 'nullable|boolean',
            'is_active'       => 'nullable|boolean',
            'sequence'        => 'nullable|integer|min:1',
            'question_type'   => 'required|in:multiple_choice,pyramid,code,crossword,scale,data_table',
            'answer_type'     => $isScale ? 'required|in:numeric,numeric_input' : ($isSpecial ? 'nullable' : 'required|in:numeric,text,numeric_input'),
            'title'           => 'nullable|string|max:150',
            'template_text'   => ($isSpecial && ! $isDataTable) ? 'nullable|string' : 'required|string',
            'hint_text'       => 'nullable|string',
            'correct_formula' => $isSpecial ? 'nullable|string' : 'required|string|max:200',
            'num_config'      => 'required|string',
            'distractors'     => 'nullable|string',
            'conditions'      => 'nullable|string',
        ]);

        $numConfig = json_decode($raw['num_config'], true);
        if (! is_array($numConfig)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'num_config' => 'JSON ფორმატი არასწორია',
            ]);
        }

        $isOlympiad = $request->boolean('is_olympiad');
        $isActive   = $request->boolean('is_active', true);
        $sequence   = $raw['sequence'] ?? null;

        $grade = Grade::find($raw['grade_id']);
        if (! $isOlympiad && $grade && $raw['difficulty'] > $grade->max_level) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'difficulty' => "ამ კლასს მაქსიმუმ {$grade->max_level} დონე აქვს",
            ]);
        }

        if ($isPyramid) {
            $pyrHeight = max(3, (int) ($numConfig['height']       ?? 3));
            $pyrMax    = max(2, (int) ($numConfig['max_base']     ?? 9));
            $pyrHide   = max(1, (int) ($numConfig['hidden_count'] ?? 2));
            return [
                'grade_id'        => $raw['grade_id'],
                'topic_id'        => $raw['topic_id'],
                'theme_id'        => null,
                'difficulty'      => $raw['difficulty'],
                'is_olympiad'     => $isOlympiad,
                'is_active'       => $isActive,
                'sequence'        => $sequence,
                'question_type'   => 'pyramid',
                'answer_type'     => 'numeric',
                'title'           => $raw['title'] ?? null,
                'template_text'   => "პირამიდა {$pyrHeight}-ძირი · {$pyrHide} ცარიელი",
                'hint_text'       => $raw['hint_text'] ?? null,
                'correct_formula' => '',
                'num_config'      => ['height' => $pyrHeight, 'max_base' => $pyrMax, 'hidden_count' => $pyrHide],
                'distractors'     => null,
                'conditions'      => null,
            ];
        }

        if ($isCrossword) {
            $minVal  = max(1,           (int) ($numConfig['min_val']   ?? 1));
            $maxVal  = max($minVal + 1, (int) ($numConfig['max_val']   ?? 10));
            $ops     = (array) ($numConfig['operators'] ?? ['+']);
            if (empty($ops)) $ops = ['+'];
            $rows          = in_array((int)($numConfig['rows'] ?? 2), [2,3]) ? (int)$numConfig['rows'] : 2;
            $cols          = in_array((int)($numConfig['cols'] ?? 2), [2,3]) ? (int)$numConfig['cols'] : 2;
            $revealedCount = max(0, min($rows * $cols - 1, (int)($numConfig['revealed_count'] ?? 0)));
            $opsStr  = implode('', $ops);
            return [
                'grade_id'        => $raw['grade_id'],
                'topic_id'        => $raw['topic_id'],
                'theme_id'        => null,
                'difficulty'      => $raw['difficulty'],
                'is_olympiad'     => $isOlympiad,
                'is_active'       => $isActive,
                'sequence'        => $sequence,
                'question_type'   => 'crossword',
                'answer_type'     => 'numeric',
                'title'           => $raw['title'] ?? null,
                'template_text'   => "კროსვორდი {$rows}×{$cols} {$minVal}-{$maxVal} {$opsStr}" . ($revealedCount ? " ({$revealedCount}✓)" : ''),
                'hint_text'       => $raw['hint_text'] ?? null,
                'correct_formula' => '',
                'num_config'      => ['min_val' => $minVal, 'max_val' => $maxVal, 'operators' => $ops, 'rows' => $rows, 'cols' => $cols, 'revealed_count' => $revealedCount],
                'distractors'     => null,
                'conditions'      => null,
            ];
        }

        if ($isDataTable) {
            $rows = max(2, min(8, (int) ($numConfig['rows'] ?? 3)));
            $cols = max(1, min(6, (int) ($numConfig['cols'] ?? 1)));

            $rowLabels = array_values(array_map('strval', (array) ($numConfig['row_labels'] ?? [])));
            $rowLabels = array_slice(array_pad($rowLabels, $rows, ''), 0, $rows);

            $colHeaders = array_values(array_map('strval', (array) ($numConfig['col_headers'] ?? [])));
            $colHeaders = array_slice(array_pad($colHeaders, $cols, ''), 0, $cols);

            if (in_array('', $rowLabels, true) || in_array('', $colHeaders, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'num_config' => 'ყველა მწკრივს და სვეტს უნდა ჰქონდეს სახელი',
                ]);
            }

            // Two rows (or columns) sharing the same label would make two
            // DIFFERENT MC options read identically — confusing or outright
            // ambiguous for the child, whichever axis ends up being the answer.
            if (count($rowLabels) !== count(array_unique($rowLabels)) || count($colHeaders) !== count(array_unique($colHeaders))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'num_config' => 'მწკრივების სახელები (და ასევე სვეტების სათაურები) ერთმანეთს არ უნდა იმეორებდეს',
                ]);
            }

            if (trim((string) ($raw['template_text'] ?? '')) === '') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'template_text' => 'საჭიროა კითხვის ტექსტი',
                ]);
            }

            // 'answer_axis' picks whether the child chooses a ROW or a COLUMN;
            // 'analyzed_indices' is 1+ indices along the OTHER axis, combined
            // (when >1) by 'analysis_op' into one derived value per candidate
            // — see QuestionTemplate::generateDataTable()'s doc comment. A
            // column-answer question needs 2+ columns to choose between.
            $rawAxis = $numConfig['answer_axis'] ?? 'row';
            $answerAxis = in_array($rawAxis, ['row', 'col'], true) ? $rawAxis : 'row';
            if ($answerAxis === 'col' && $cols < 2) $answerAxis = 'row';
            $isCol = $answerAxis === 'col';
            $otherAxisSize = $isCol ? $rows : $cols;

            $rawIndices = is_array($numConfig['analyzed_indices'] ?? null) && count($numConfig['analyzed_indices'])
                ? $numConfig['analyzed_indices']
                : ((! $isCol && is_array($numConfig['analyzed_cols'] ?? null) && count($numConfig['analyzed_cols']))
                    ? $numConfig['analyzed_cols']
                    : [$isCol ? 0 : ($numConfig['analyzed_col_index'] ?? 0)]);
            $analyzedIndices = array_values(array_unique(array_map(fn ($i) => max(0, min($otherAxisSize - 1, (int) $i)), $rawIndices)));
            sort($analyzedIndices);
            if (! $analyzedIndices) $analyzedIndices = [0];
            $rawAnalysisOp = $numConfig['analysis_op'] ?? 'sum';
            $analysisOp = in_array($rawAnalysisOp, ['sum', 'diff', 'max', 'min'], true) ? $rawAnalysisOp : 'sum';

            $rawWinnerMode = $numConfig['winner_mode'] ?? 'max';
            $winnerMode = in_array($rawWinnerMode, ['max', 'min'], true) ? $rawWinnerMode : 'max';

            $minVal = (int) ($numConfig['min_val'] ?? 1);
            $maxVal = max($minVal + 1, (int) ($numConfig['max_val'] ?? 100));

            return [
                'grade_id'        => $raw['grade_id'],
                'topic_id'        => $raw['topic_id'],
                'theme_id'        => null,
                'difficulty'      => $raw['difficulty'],
                'is_olympiad'     => $isOlympiad,
                'is_active'       => $isActive,
                'sequence'        => $sequence,
                'question_type'   => 'data_table',
                'answer_type'     => 'text',
                'title'           => $raw['title'] ?? null,
                'template_text'   => $raw['template_text'],
                'hint_text'       => $raw['hint_text'] ?? null,
                'correct_formula' => '',
                'num_config'      => [
                    'rows'           => $rows,
                    'cols'           => $cols,
                    'row_labels'     => $rowLabels,
                    'col_headers'    => $colHeaders,
                    'answer_axis'      => $answerAxis,
                    'analyzed_indices' => $analyzedIndices,
                    'analysis_op'      => $analysisOp,
                    'winner_mode'      => $winnerMode,
                    'min_val'          => $minVal,
                    'max_val'          => $maxVal,
                ],
                'distractors'     => null,
                'conditions'      => null,
            ];
        }

        if ($isCode) {
            $symCount    = max(2, min(5,  (int)  ($numConfig['symbol_count']  ?? 3)));
            $minVal      = max(1,          (int)  ($numConfig['min_val']       ?? 1));
            $maxVal      = max($minVal + 1,(int)  ($numConfig['max_val']       ?? 9));
            $ops         = (array) ($numConfig['operators'] ?? ['+']);
            if (empty($ops)) $ops = ['+'];
            $varsPerEq   = in_array((int)($numConfig['vars_per_eq'] ?? 2), [2, 3]) ? (int)($numConfig['vars_per_eq'] ?? 2) : 2;
            $uniqueVals  = !empty($numConfig['unique_values']);
            $opsStr      = implode('', $ops);
            $descParts   = [
                "კოდი {$symCount} სიმ",
                "{$minVal}-{$maxVal}",
                $opsStr,
                "{$varsPerEq}-ცვ",
                $uniqueVals ? 'განსხ' : 'გამეორ',
            ];
            return [
                'grade_id'        => $raw['grade_id'],
                'topic_id'        => $raw['topic_id'],
                'theme_id'        => null,
                'difficulty'      => $raw['difficulty'],
                'is_olympiad'     => $isOlympiad,
                'is_active'       => $isActive,
                'sequence'        => $sequence,
                'question_type'   => 'code',
                'answer_type'     => 'numeric',
                'title'           => $raw['title'] ?? null,
                'template_text'   => implode(' · ', $descParts),
                'hint_text'       => $raw['hint_text'] ?? null,
                'correct_formula' => '',
                'num_config'      => [
                    'symbol_count'  => $symCount,
                    'min_val'       => $minVal,
                    'max_val'       => $maxVal,
                    'operators'     => $ops,
                    'vars_per_eq'   => $varsPerEq,
                    'unique_values' => $uniqueVals,
                ],
                'distractors'     => null,
                'conditions'      => null,
            ];
        }

        if ($isScale) {
            $symbols = is_array($numConfig['symbols'] ?? null) ? $numConfig['symbols'] : [];
            $left    = is_array($numConfig['left']    ?? null) ? $numConfig['left']    : [];
            $right   = is_array($numConfig['right']   ?? null) ? $numConfig['right']   : [];
            $countMin = max(1, (int) ($numConfig['count_min'] ?? 1));
            $countMax = max($countMin, (int) ($numConfig['count_max'] ?? 6));
            $hasCustomPrompt = trim((string) ($raw['template_text'] ?? '')) !== '';

            // The answer symbol is chosen automatically at generation time from
            // ANY defined symbol, on a pan or not (see ScaleService::build()) —
            // not admin-picked. An emoji-kind candidate is only eligible when
            // the admin has written a custom template_text (its weight is never
            // shown directly, so without a hand-written relationship there'd be
            // no way for a child to determine it).
            $eligible = array_filter(array_keys($symbols), function ($key) use ($symbols, $hasCustomPrompt) {
                $kind = $symbols[$key]['kind'] ?? 'emoji';
                return $kind === 'weight' || $hasCustomPrompt;
            });
            if (! $eligible) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'num_config' => 'საჭიროა მინიმუმ 1 წონა-ტიპის სიმბოლო, ან დაწერეთ კითხვის ტექსტი, რომ ემოჯი-ტიპის სიმბოლოც დასაშვები გახდეს პასუხად',
                ]);
            }

            // Distractors: only meaningful for a weight-kind answer in MC mode
            // (an emoji-kind MC answer builds its own "{count} {emoji}" wrong
            // options instead — see ScaleService::buildEmojiOptions()).
            $scaleDistractors = null;
            if (! empty($raw['distractors'])) {
                $scaleDistractors = json_decode($raw['distractors'], true);
                if (! is_array($scaleDistractors)) $scaleDistractors = null;
            }

            // Conditions constrain how the symbols' rolled weights relate to each
            // other (by their display letter — A, B, C... in save order), reusing
            // the same conditions engine/evaluator the plain MC templates use.
            $scaleConditions = null;
            if (! empty($raw['conditions'])) {
                $scaleConditions = json_decode($raw['conditions'], true);
                if (! is_array($scaleConditions)) $scaleConditions = null;
            }

            return [
                'grade_id'        => $raw['grade_id'],
                'topic_id'        => $raw['topic_id'],
                'theme_id'        => null,
                'difficulty'      => $raw['difficulty'],
                'is_olympiad'     => $isOlympiad,
                'is_active'       => $isActive,
                'sequence'        => $sequence,
                'question_type'   => 'scale',
                'answer_type'     => $raw['answer_type'],
                'title'           => $raw['title'] ?? null,
                'template_text'   => $raw['template_text'] ?? '',
                'hint_text'       => $raw['hint_text'] ?? null,
                'correct_formula' => '',
                'num_config'      => [
                    'symbols'   => $symbols,
                    'left'      => $left,
                    'right'     => $right,
                    'count_min' => $countMin,
                    'count_max' => $countMax,
                ],
                'distractors'     => $scaleDistractors,
                'conditions'      => $scaleConditions,
            ];
        }

        $distractors = null;
        if (! empty($raw['distractors'])) {
            $distractors = json_decode($raw['distractors'], true);
        }

        $conditions = null;
        if (! empty($raw['conditions'])) {
            $conditions = json_decode($raw['conditions'], true);
            if (! is_array($conditions)) $conditions = null;
        }

        return [
            'grade_id'        => $raw['grade_id'],
            'topic_id'        => $raw['topic_id'],
            'theme_id'        => $raw['theme_id'] ?? null,
            'difficulty'      => $raw['difficulty'],
            'is_olympiad'     => $isOlympiad,
            'is_active'       => $isActive,
            'sequence'        => $sequence,
            'question_type'   => 'multiple_choice',
            'answer_type'     => $raw['answer_type'],
            'title'           => $raw['title'] ?? null,
            'template_text'   => $raw['template_text'],
            'hint_text'       => $raw['hint_text'] ?? null,
            'correct_formula' => $raw['correct_formula'],
            'num_config'      => $numConfig,
            'distractors'     => $distractors,
            'conditions'      => $conditions,
        ];
    }
}
