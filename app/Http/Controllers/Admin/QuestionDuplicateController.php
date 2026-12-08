<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\QuestionTemplate;
use App\Services\TemplateImportService;
use Illuminate\Http\Request;

/**
 * არსებულ კითხვებში დუბლიკატების ძებნა: იდენტური (ტექსტის „ჩონჩხი“ + ფორმულა ერთნაირია)
 * და ძალიან მსგავსი (სიტყვების / ასო-წყვილების დამთხვევა ≥ ზღვარი).
 * იგივე შედარება, რასაც JSON იმპორტი იყენებს (TemplateImportService::fingerprint/similarity).
 */
class QuestionDuplicateController extends Controller
{
    private const MAX_GROUPS = 300;

    public function index(Request $request)
    {
        $f = $request->validate([
            'threshold' => 'nullable|integer|min:50|max:100',
            'scope'     => 'nullable|in:all,grade,topic',
            'grade_id'  => 'nullable|integer|exists:grades,id',
            'inactive'  => 'nullable|boolean',
        ]);
        $threshold = (int) ($f['threshold'] ?? 70);
        $scope     = $f['scope'] ?? 'grade';
        $withOff   = (bool) ($f['inactive'] ?? true);

        $rows = QuestionTemplate::with('grade:id,name,number', 'topic')
            ->when(! $withOff, fn ($q) => $q->where('is_active', true))
            ->when(! empty($f['grade_id']), fn ($q) => $q->where('grade_id', $f['grade_id']))
            ->whereNotNull('template_text')
            ->get(['id', 'grade_id', 'topic_id', 'title', 'template_text', 'correct_formula', 'difficulty', 'is_active', 'is_olympiad']);

        // ანაბეჭდები + სიტყვების ინდექსი (რომ ყველა წყვილი არ შევადაროთ)
        $fp = [];
        $index = [];
        foreach ($rows as $r) {
            $p = TemplateImportService::fingerprint((string) $r->template_text, $r->correct_formula);
            if ($p['sig'] === '') continue;
            $fp[$r->id] = $p;
            foreach (array_keys($p['words']) as $w) $index[$w][] = $r->id;
        }
        $byId = $rows->keyBy('id');

        // ძალიან გავრცელებული სიტყვები (ყველგანაა) კანდიდატების ძებნაში არ გვეხმარება
        $tooCommon = max(60, (int) (count($fp) * 0.25));

        $pairs = [];   // [a, b, pct, sameFormula]
        $parent = [];
        $find = function ($x) use (&$parent, &$find) { return ($parent[$x] ?? $x) === $x ? $x : ($parent[$x] = $find($parent[$x])); };

        foreach ($fp as $id => $p) {
            $cand = [];
            foreach (array_keys($p['words']) as $w) {
                if (count($index[$w]) > $tooCommon) continue;
                foreach ($index[$w] as $o) if ($o > $id) $cand[$o] = true;
            }
            if (! $cand && count($p['words']) <= 2) { // ძალიან მოკლე ტექსტი — მხოლოდ ზუსტი დამთხვევა
                foreach ($fp as $o => $q) if ($o > $id && $q['sig'] === $p['sig']) $cand[$o] = true;
            }
            foreach (array_keys($cand) as $o) {
                $ta = $byId[$id]->topic; $tb = $byId[$o]->topic;
                // „თემა“ = იგივე კლასი და იგივე თემა (თემები საერთოა)
                if ($scope === 'topic' && ($ta?->id !== $tb?->id || $byId[$id]->grade_id !== $byId[$o]->grade_id)) continue;
                if ($scope === 'grade' && $byId[$id]->grade_id !== $byId[$o]->grade_id) continue;
                $pct = TemplateImportService::similarity($p, $fp[$o]);
                if ($pct < $threshold) continue;
                $pairs[] = [$id, $o, $pct, $p['fx'] === $fp[$o]['fx']];
                $parent[$find($o)] = $find($id);
            }
        }

        // ჯგუფები (კავშირიანი კომპონენტები), ყველაზე მსგავსი ზემოთ
        $groups = [];
        foreach ($pairs as [$a, $b, $pct, $same]) {
            $root = $find($a);
            $g = &$groups[$root];
            $g['ids'][$a] = true; $g['ids'][$b] = true;
            $g['max'] = max($g['max'] ?? 0, $pct);
            $g['identical'] = ($g['identical'] ?? false) || ($pct >= 100 && $same);
            $g['pairs'][] = compact('a', 'b', 'pct', 'same');
            unset($g);
        }
        $groups = collect($groups)->map(function ($g) use ($byId) {
            $g['items'] = collect(array_keys($g['ids']))->sort()->map(fn ($id) => $byId[$id])->values();
            return $g;
        })->sortByDesc(fn ($g) => [$g['identical'] ? 1 : 0, $g['max']])->values();

        $total = $groups->count();

        return view('admin.questions.duplicates', [
            'groups'    => $groups->take(self::MAX_GROUPS),
            'total'     => $total,
            'checked'   => count($fp),
            'threshold' => $threshold,
            'scope'     => $scope,
            'withOff'   => $withOff,
            'gradeId'   => $f['grade_id'] ?? null,
            'grades'    => Grade::orderBy('number')->get(['id', 'name', 'is_active']),
            'maxGroups' => self::MAX_GROUPS,
        ]);
    }
}
