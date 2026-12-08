<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuestionTemplate;
use App\Services\TemplateDraftService;
use App\Services\TemplateImportService;
use Illuminate\Http\Request;

/**
 * კითხვების JSON იმპორტი: AI-სთვის ინსტრუქცია → JSON → შემოწმება → შენახვა.
 * ან „ტექსტიდან“: ჩასმული ამოცანები → TemplateDraftService (AI-ს გარეშე) → იგივე JSON → შემოწმება.
 * შემოწმებული კითხვები სესიაშია (ks_qimport), შენახვისას ხელახლა მოწმდება.
 */
class QuestionImportController extends Controller
{
    public function index(TemplateImportService $svc)
    {
        return view('admin.questions.import', [
            'prompt'  => $svc->buildPrompt(),
            'json'    => session('ks_qimport.json', ''),
            'text'    => session('ks_qimport.text', ''),
            'questions' => $this->sessionQuestions()[1],
            'result'  => session('ks_qimport.result'),
            'defaults'=> session('ks_qimport.defaults', []),
            'topics'  => \App\Models\Topic::ordered()->get(), // თემები საერთოა ყველა კლასისთვის
            'grades'  => \App\Models\Grade::orderBy('number')->get(),
            'themes'  => \App\Models\Theme::orderBy('name')->get(),
        ]);
    }

    public function check(Request $request, TemplateImportService $svc)
    {
        $request->validate([
            'json' => 'nullable|string|max:500000',
            'file' => 'nullable|file|max:2048',
            'default_grade_id' => 'nullable|integer|exists:grades,id',
            'default_topic_id' => 'nullable|integer|exists:topics,id',
            'default_theme_id' => 'nullable|integer|exists:themes,id',
        ]);
        $json = (string) $request->input('json', '');
        if ($request->hasFile('file')) $json = (string) file_get_contents($request->file('file')->getRealPath());
        if (trim($json) === '') return back()->withErrors(['json' => 'ჩასვი JSON ან ატვირთე ფაილი.']);

        $defaults = ['grade_id' => $request->input('default_grade_id'), 'topic_id' => $request->input('default_topic_id'), 'theme_id' => $request->input('default_theme_id')];
        $result = $svc->parse($json, $defaults);
        session(['ks_qimport.json' => $json, 'ks_qimport.result' => $result, 'ks_qimport.defaults' => $defaults]);

        return redirect()->route('admin.questions.import.index')->withFragment('results');
    }

    /** ტექსტიდან შაბლონები — უფასო ოსტატი, AI-ს გარეშე */
    public function draft(Request $request, TemplateDraftService $draft, TemplateImportService $svc)
    {
        $request->validate([
            'text'             => 'required|string|max:100000',
            'default_grade_id' => 'required|integer|exists:grades,id',
            'default_topic_id' => 'required|integer|exists:topics,id',
            'default_theme_id' => 'nullable|integer|exists:themes,id',
        ], [
            'text.required'             => 'ჩასვი ამოცანები.',
            'default_grade_id.required' => 'აირჩიე კლასი — ოსტატს კლასისა და თემის გარეშე კითხვის შენახვა არ შეუძლია.',
            'default_topic_id.required' => 'აირჩიე თემა — ოსტატს კლასისა და თემის გარეშე კითხვის შენახვა არ შეუძლია.',
        ]);
        $gradeId = (int) $request->input('default_grade_id');
        $topicId = (int) $request->input('default_topic_id');
        $themeId = $request->filled('default_theme_id') ? (int) $request->input('default_theme_id') : null;

        $data = $draft->draft((string) $request->input('text'), $topicId, $themeId, $gradeId);
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $defaults = ['grade_id' => $gradeId, 'topic_id' => $topicId, 'theme_id' => $themeId];
        $result = $data['questions']
            ? $svc->parse($json, $defaults)
            : ['items' => [], 'skipped' => $data['skipped'], 'fatal' => $data['skipped'] ? null : 'ამოცანები ვერ ამოვიცანი — თითოეული ცალკე აბზაცად ან „ამოცანა №1“ სათაურით ჩასვი.'];

        session([
            'ks_qimport.text' => (string) $request->input('text'),
            'ks_qimport.json' => $json,
            'ks_qimport.result' => $result,
            'ks_qimport.defaults' => $defaults,
        ]);
        return redirect()->route('admin.questions.import.index')->withFragment('results');
    }

    /** ერთი კითხვის ფორმულის ხელით შესწორება → პირობები/არასწორი პასუხები თავიდან → ხელახალი შემოწმება */
    public function formula(Request $request, TemplateDraftService $draft, TemplateImportService $svc)
    {
        $data = $request->validate([
            'index'   => 'required|integer|min:0',
            'formula' => 'required|string|max:300',
        ], ['formula.required' => 'ჩაწერე ფორმულა.']);
        $i = (int) $data['index'];
        $result = session('ks_qimport.result');
        [$decoded, $list] = $this->sessionQuestions();
        if (! $result || ! isset($list[$i]) || ! isset($result['items'][$i])) {
            return redirect()->route('admin.questions.import.index')->withErrors(['json' => 'შემოწმების შედეგი ვადაგასულია — თავიდან შეამოწმე.']);
        }
        if (($result['items'][$i]['status'] ?? null) === 'removed') {
            return redirect()->route('admin.questions.import.index')->withErrors(['json' => 'ეს კითხვა სიიდან ამოღებულია.']);
        }
        if (($result['items'][$i]['status'] ?? null) === 'saved') {
            return redirect()->route('admin.questions.import.index')->withErrors(['json' => 'ეს კითხვა უკვე შენახულია — ფორმულა მის რედაქტირების გვერდზე შეცვალე.']);
        }

        $list[$i] = $draft->refit(is_array($list[$i]) ? $list[$i] : [], $data['formula']);
        if (is_array($decoded) && isset($decoded['questions'])) $decoded['questions'] = $list; else $decoded = $list;
        $json = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $result['items'][$i] = $svc->check($list[$i], $i, session('ks_qimport.defaults', []));
        session(['ks_qimport.json' => $json, 'ks_qimport.result' => $result]);

        return redirect()->route('admin.questions.import.index')->withFragment('qi-item-' . $i);
    }

    /** ერთი კითხვის JSON-ის ჩასწორება იქვე (შეცდომიანი კითხვისთვის) და ხელახლა შემოწმება */
    public function item(Request $request, TemplateImportService $svc)
    {
        $data = $request->validate(['index' => 'required|integer|min:0', 'item_json' => 'required|string|max:100000']);
        $i = (int) $data['index'];
        $result = session('ks_qimport.result');
        [$decoded, $list] = $this->sessionQuestions();
        if (! $result || ! isset($list[$i]) || ! isset($result['items'][$i]) || in_array($result['items'][$i]['status'] ?? null, ['saved', 'removed'], true)) {
            return redirect()->route('admin.questions.import.index')->withErrors(['json' => 'შემოწმების შედეგი ვადაგასულია — თავიდან შეამოწმე.']);
        }
        $raw = preg_replace('/^```(?:json)?\s*|\s*```$/u', '', trim($data['item_json']));
        $q = json_decode($raw, true);
        if (! is_array($q) || array_is_list($q)) {
            return redirect()->route('admin.questions.import.index')->withErrors(['json' => 'კითხვის JSON ვერ წაიკითხა: ' . (json_last_error() ? json_last_error_msg() : 'საჭიროა ერთი ობიექტი { ... }') . '.'])->withFragment('qi-item-' . $i);
        }
        $list[$i] = $q;
        if (is_array($decoded) && isset($decoded['questions'])) $decoded['questions'] = $list; else $decoded = $list;
        $result['items'][$i] = $svc->check($q, $i, []);
        session(['ks_qimport.json' => json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 'ks_qimport.result' => $result]);

        return redirect()->route('admin.questions.import.index')->withFragment('qi-item-' . $i);
    }

    /** თემა / თემატიკა / დონე — იქვე, კითხვაზე არჩევით (JSON-ში თუ არ წერია ან შესაცვლელია) */
    public function meta(Request $request, TemplateImportService $svc)
    {
        $data = $request->validate([
            'index'      => 'required|integer|min:0',
            'grade_id'   => 'nullable|integer|exists:grades,id',
            'topic_id'   => 'nullable|integer|exists:topics,id',
            'theme_id'   => 'nullable|integer|exists:themes,id',
            'difficulty' => 'nullable|integer|min:1|max:5',
        ]);
        $i = (int) $data['index'];
        $result = session('ks_qimport.result');
        [$decoded, $list] = $this->sessionQuestions();
        if (! $result || ! isset($list[$i]) || ! isset($result['items'][$i]) || in_array($result['items'][$i]['status'] ?? null, ['saved', 'removed'], true)) {
            return redirect()->route('admin.questions.import.index')->withErrors(['json' => 'შემოწმების შედეგი ვადაგასულია — თავიდან შეამოწმე.']);
        }

        $q = is_array($list[$i]) ? $list[$i] : [];
        // კლასი და თემა ცალ-ცალკე (თემები საერთოა)
        if (! empty($data['grade_id'])) { $q['grade_id'] = (int) $data['grade_id']; unset($q['grade']); }
        else { unset($q['grade_id'], $q['grade']); }
        if (! empty($data['topic_id'])) { $q['topic_id'] = (int) $data['topic_id']; unset($q['topic']); }
        else { unset($q['topic_id'], $q['topic']); }
        if (! empty($data['theme_id'])) { $q['theme_id'] = (int) $data['theme_id']; unset($q['theme']); }
        else { unset($q['theme_id'], $q['theme']); }
        if (! empty($data['difficulty'])) $q['difficulty'] = (int) $data['difficulty'];
        else unset($q['difficulty']);
        $list[$i] = $q;

        if (is_array($decoded) && isset($decoded['questions'])) $decoded['questions'] = $list; else $decoded = $list;
        $json = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $result['items'][$i] = $svc->check($list[$i], $i, []);
        session(['ks_qimport.json' => $json, 'ks_qimport.result' => $result]);

        return redirect()->route('admin.questions.import.index')->withFragment('qi-item-' . $i);
    }

    /** @return array{0: mixed, 1: array} სესიის JSON (გაშიფრული) და კითხვების სია */
    private function sessionQuestions(): array
    {
        $raw = trim((string) session('ks_qimport.json', ''));
        $raw = preg_replace('/^`{3}(?:json)?\s*|\s*`{3}$/u', '', $raw);
        $d = json_decode($raw, true);
        if (! is_array($d)) return [null, []];
        $list = isset($d['questions']) && is_array($d['questions']) ? array_values($d['questions']) : (array_is_list($d) ? $d : [$d]);
        return [$d, $list];
    }

    public function save(Request $request, TemplateImportService $svc)
    {
        $data = $request->validate([
            'pick'     => 'required|array|min:1',
            'pick.*'   => 'integer|min:0',
            'activate' => 'nullable|boolean',
            'edit'     => 'nullable|integer|min:0',
        ]);
        $result = session('ks_qimport.result');
        if (! $result || empty($result['items'])) {
            return redirect()->route('admin.questions.import.index')->withErrors(['json' => 'შემოწმების შედეგი ვადაგასულია — თავიდან შეამოწმე JSON.']);
        }

        $saved = [];
        $skipped = 0;
        $replaced = 0;
        $activate = $request->boolean('activate', true);
        foreach (array_unique($data['pick']) as $i) {
            $item = $result['items'][$i] ?? null;
            if (! $item || in_array($item['status'], ['error', 'saved', 'removed'], true)) { $skipped++; continue; }
            $attrs = $item['attrs'];
            // "id"-იანი (ექსპორტიდან დაბრუნებული) — არსებულს ვანაცვლებთ, აქტიურობა რჩება როგორც იყო
            if (! empty($item['replace_id']) && ($ex = QuestionTemplate::find($item['replace_id']))) {
                unset($attrs['is_active']);
                $ex->update($attrs);
                $saved[$i] = $ex->id;
                $replaced++;
                continue;
            }
            $attrs['is_active'] = $activate && ! isset($data['edit']);
            $saved[$i] = QuestionTemplate::create($attrs)->id;
        }

        // შენახულები სესიიდან ამოვიღოთ, რომ ორჯერ არ შეინახოს
        foreach (array_keys($saved) as $i) {
            $result['items'][$i]['status'] = 'saved';
            $result['items'][$i]['saved_id'] = $saved[$i];
        }
        session(['ks_qimport.result' => $result]);

        if (isset($data['edit']) && isset($saved[$data['edit']])) {
            return redirect()->route('admin.questions.edit', $saved[$data['edit']])
                ->with('success', 'კითხვა შეინახა (არააქტიური) — გადახედე და გაააქტიურე.');
        }

        $new = count($saved) - $replaced;
        $msg = ($new ? "{$new} ახალი კითხვა შეინახა" : '') . ($new && $replaced ? ' · ' : '') . ($replaced ? "{$replaced} არსებული განახლდა" : '') . (! $new && ! $replaced ? 'არაფერი შეინახა' : '')
            . ($skipped ? " · {$skipped} გამოტოვდა შეცდომის გამო" : '');
        return redirect()->route('admin.questions.import.index')->with('success', $msg)->withFragment('results');
    }

    /**
     * „რედაქტირება“ — იმპორტირებული კითხვა იხსნება სრულ ფორმაში შეუნახავად (ბაზაში ჯერ არაფერი იწერება).
     * შენახვისას (store) import_index-ით იმპორტის სიაშიც „შენახულია“ ეწერება.
     */
    public function edit(Request $request, int $index)
    {
        $result = session('ks_qimport.result');
        $item   = $result['items'][$index] ?? null;
        if (! $item || $item['status'] === 'removed') {
            return redirect()->route('admin.questions.import.index')->withErrors(['json' => 'შემოწმების შედეგი ვადაგასულია — თავიდან შეამოწმე JSON.']);
        }
        if ($item['status'] === 'saved') {
            return redirect()->route('admin.questions.edit', $item['saved_id']);
        }

        // ჩამნაცვლებელი — არსებული კითხვის ფორმა იხსნება ახალი მონაცემებით (შენახვამდე ბაზა არ იცვლება)
        if (! empty($item['replace_id']) && ($ex = QuestionTemplate::find($item['replace_id']))) {
            $attrs = $item['attrs'];
            unset($attrs['is_active']);
            return app(QuestionTemplateController::class)->edit($ex->fill($attrs));
        }

        $draft = new QuestionTemplate($item['attrs']); // არ ინახება — მხოლოდ ფორმის შესავსებად

        return app(QuestionTemplateController::class)->create($request)
            ->with('template', $draft)
            ->with('importIndex', $index);
    }

    /**
     * „წაშლა“ იმპორტის სიიდან: შეუნახავი — უბრალოდ ქრება სიიდან (არ შეინახება);
     * უკვე შენახული — ბაზიდანაც იშლება (soft delete — აღდგენა „წაშლილებიდან“).
     */
    public function remove(Request $request, int $index)
    {
        $result = session('ks_qimport.result');
        if (! isset($result['items'][$index])) {
            return redirect()->route('admin.questions.import.index')->withErrors(['json' => 'შემოწმების შედეგი ვადაგასულია — თავიდან შეამოწმე JSON.']);
        }
        $item = $result['items'][$index];
        $msg  = 'კითხვა ამოღებულია სიიდან.';
        if ($item['status'] === 'saved' && ! empty($item['saved_id'])) {
            QuestionTemplate::find($item['saved_id'])?->delete();
            $msg = "კითხვა #{$item['saved_id']} წაიშალა (აღდგენა შესაძლებელია „წაშლილების“ სიიდან).";
        }
        $result['items'][$index]['status'] = 'removed';
        session(['ks_qimport.result' => $result]);

        return redirect()->route('admin.questions.import.index')->with('success', $msg)->withFragment('results');
    }

    public function clear()
    {
        session()->forget(['ks_qimport.json', 'ks_qimport.text', 'ks_qimport.result', 'ks_qimport.defaults']);
        return redirect()->route('admin.questions.import.index');
    }
}
