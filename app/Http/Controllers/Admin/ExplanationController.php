<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuestionExplanation;
use App\Models\QuestionTemplate;
use App\Models\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** ადმინი: კითხვების ახსნები (მელას ანიმაცია) — რომელ კითხვას (id) რომელი ახსნა ებმის */
class ExplanationController extends Controller
{
    public function __construct()
    {
        // მხოლოდ ადმინი (მასწავლებელს ადმინის რეჟიმი არ აქვს)
        $this->middleware(fn ($r, $next) => auth()->user()?->role === 'admin' ? $next($r) : abort(403));
    }

    public function index()
    {
        $list = QuestionExplanation::with('templates:id,title,grade_id,difficulty')->latest('id')->get();
        return view('admin.explanations.index', compact('list'));
    }

    public function create()
    {
        $exp = new QuestionExplanation(['type' => 'equalize', 'is_active' => true, 'params' => []]);
        return view('admin.explanations.form', ['exp' => $exp, 'ids' => request('template_id', '')]);
    }

    public function edit(QuestionExplanation $explanation)
    {
        return view('admin.explanations.form', ['exp' => $explanation, 'ids' => $explanation->templates()->pluck('question_templates.id')->implode(', ')]);
    }

    public function store(Request $request)
    {
        $exp = new QuestionExplanation();
        return $this->save($request, $exp);
    }

    public function update(Request $request, QuestionExplanation $explanation)
    {
        return $this->save($request, $explanation);
    }

    public function destroy(QuestionExplanation $explanation)
    {
        $explanation->delete();
        return redirect()->route('admin.explanations.index')->with('success', 'ახსნა წაიშალა');
    }

    public function toggle(QuestionExplanation $explanation)
    {
        $explanation->update(['is_active' => ! $explanation->is_active]);
        return back();
    }

    /** გადახედვა: პირველი მიბმული კითხვა რეალურად გენერირდება და ცვლადები ჩაისმება */
    public function preview(Request $request)
    {
        [$ids, $bad] = $this->parseIds((string) $request->input('template_ids'));
        if (! $ids) return response()->json(['error' => 'ჩაწერე კითხვის id'], 422);
        $tpl = QuestionTemplate::with('theme')->find($ids[0]);
        if (! $tpl) return response()->json(['error' => "კითხვა #{$ids[0]} არ მოიძებნა"], 422);

        $exp = new QuestionExplanation(['type' => $request->input('type', 'equalize'), 'params' => (array) $request->input('params', [])]);
        try {
            $gen = $tpl->generate($tpl->theme ?? Theme::first());
        } catch (\Throwable $e) {
            return response()->json(['error' => 'კითხვა ვერ დაგენერირდა: ' . $e->getMessage()], 422);
        }
        $vars = $gen['vars'] ?? [];
        $res  = $exp->resolve($vars);
        return response()->json([
            'question' => is_string($gen['question_text'] ?? null) ? $gen['question_text'] : '',
            'vars'     => array_map('strval', $vars),
            'explain'  => $res,
            'error'    => $res ? null : 'ველები ვერ შეივსო — შეამოწმე, რომ ცვლადების სახელები ({{A}} …) ამ კითხვაში არსებობს და რაოდენობები რიცხვებია.',
        ]);
    }

    private function save(Request $request, QuestionExplanation $exp)
    {
        $type = $request->input('type');
        abort_unless(isset(QuestionExplanation::TYPES[$type]), 422);
        $request->validate([
            'template_ids' => 'required|string|max:2000',
            'title'        => 'nullable|string|max:255',
            'params'       => 'array',
        ], ['template_ids.required' => 'ჩაწერე მინიმუმ ერთი კითხვის id']);

        [$ids, $bad] = $this->parseIds($request->input('template_ids'));
        if ($bad) return back()->withInput()->withErrors(['template_ids' => 'ასეთი კითხვა არ არსებობს: #' . implode(', #', $bad)]);
        if (! $ids) return back()->withInput()->withErrors(['template_ids' => 'ჩაწერე მინიმუმ ერთი კითხვის id']);

        $params = [];
        foreach (QuestionExplanation::TYPES[$type]['fields'] as $key => [$label]) {
            $v = trim((string) $request->input("params.$key", ''));
            if ($v === '') return back()->withInput()->withErrors(["params.$key" => "შეავსე: $label"]);
            $params[$key] = $v;
        }

        $moved = [];
        DB::transaction(function () use ($exp, $type, $params, $request, $ids, &$moved) {
            $exp->fill(['type' => $type, 'title' => $request->input('title'), 'params' => $params, 'is_active' => $request->boolean('is_active')])->save();
            // ერთ კითხვას ერთი ახსნა: სხვა ახსნიდან გადმოგვაქვს
            $moved = DB::table('question_explanation_template')->whereIn('question_template_id', $ids)
                ->where('question_explanation_id', '!=', $exp->id)->pluck('question_template_id')->all();
            DB::table('question_explanation_template')->whereIn('question_template_id', $moved)->delete();
            $exp->templates()->sync($ids);
        });

        $msg = 'ახსნა შენახულია';
        if ($moved) $msg .= ' · სხვა ახსნიდან გადმოვიდა: #' . implode(', #', $moved);
        return redirect()->route('admin.explanations.edit', $exp)->with('success', $msg);
    }

    /** „60, 61 52“ → [[60, 61, 52], [არარსებული]] */
    private function parseIds(string $s): array
    {
        preg_match_all('/\d+/', $s, $m);
        $ids = array_values(array_unique(array_map('intval', $m[0])));
        if (! $ids) return [[], []];
        $found = QuestionTemplate::whereIn('id', $ids)->pluck('id')->all();
        return [array_values(array_intersect($ids, $found)), array_values(array_diff($ids, $found))];
    }
}
