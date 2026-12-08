<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\Topic;
use Illuminate\Http\Request;

class TopicController extends Controller
{
    public function index()
    {
        // თემები საერთოა ყველა კლასისთვის — ერთი სია, ერთი რიგი; კლასი კითხვას აქვს
        $topics = Topic::with([
            'videos',
            'questionTemplates' => fn ($q) => $q->orderBy('grade_id')->orderByRaw('sequence IS NULL, sequence')->orderBy('id'),
            'questionTemplates.theme', 'questionTemplates.grade',
        ])->withCount('questionTemplates')->ordered()->get();
        $grades = Grade::orderBy('number')->get();

        return view('admin.topics.index', compact('topics', 'grades'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'sequence' => 'nullable|integer|min:1',
        ]);
        if ($this->nameTaken($data['name'])) return back()->withErrors(['name' => 'ასეთი თემა უკვე არსებობს.'])->withInput();
        Topic::create($data + ['is_active' => true]);
        return back()->with('success', 'თემა დაემატა');
    }

    public function update(Request $request, Topic $topic)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'sequence' => 'nullable|integer|min:1',
        ]);
        if ($this->nameTaken($data['name'], $topic->id)) return back()->withErrors(['name' => 'ასეთი თემა უკვე არსებობს.']);
        $topic->update($data);
        return back()->with('success', '«' . $topic->name . '» განახლდა');
    }

    /** თემის სახელი ერთხელ — ყველა კლასისთვის საერთოა */
    private function nameTaken(string $name, ?int $exceptId = null): bool
    {
        $n = mb_strtolower(trim($name));
        return Topic::when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->get(['id', 'name'])
            ->contains(fn ($t) => mb_strtolower(trim($t->name)) === $n);
    }

    public function destroy(Topic $topic)
    {
        $topic->delete();
        return back()->with('success', 'წაიშალა');
    }

    /**
     * Pauses/resumes a topic — an inactive topic is excluded from everything a
     * child receives NEW questions from (TestGeneratorService's real-test,
     * practice, and olympiad selection all filter on topics.is_active), while
     * existing history (Test/TestQuestion/PracticeAnswerLog rows already
     * reference topic_id directly) and admin question-authoring for this topic
     * are both untouched.
     */
    public function toggleActive(Topic $topic)
    {
        $topic->update(['is_active' => ! $topic->is_active]);
        return back();
    }

    /** ძველი „სხვა კლასში კოპირება“ — თემები ახლა საერთოა, კოპირება აღარ სჭირდება */
    public function moveToGrade(Request $request)
    {
        return back()->with('success', 'თემები ახლა ყველა კლასისთვის საერთოა — კითხვის კლასს კითხვაზე ცვლი (⇄ ან ⎘).');
    }
}
