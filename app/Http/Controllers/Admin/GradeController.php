<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class GradeController extends Controller
{
    public function index()
    {
        return view('admin.grades.index', ['grades' => Grade::orderBy('number')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'number'    => 'required|integer|min:1|max:12|unique:grades,number',
            'name'      => 'required|string|max:100',
            'max_level' => 'required|integer|min:1|max:5',
            'level_names'   => 'nullable|array',
            'level_names.*' => 'nullable|string|max:40',
            'level_icons'   => 'nullable|array',
            'level_icons.*' => 'nullable|string|max:16',
        ]);
        Grade::create($this->withNames($data));
        return back()->with('success', 'კლასი დაემატა');
    }

    public function update(Request $request, Grade $grade)
    {
        $data = $request->validate([
            'number'    => ['required', 'integer', 'min:1', 'max:12', Rule::unique('grades', 'number')->ignore($grade->id)],
            'name'      => 'required|string|max:100',
            'max_level' => 'required|integer|min:1|max:5',
            'level_names'   => 'nullable|array',
            'level_names.*' => 'nullable|string|max:40',
            'level_icons'   => 'nullable|array',
            'level_icons.*' => 'nullable|string|max:16',
        ]);
        $grade->update($this->withNames($data));
        return back()->with('success', 'კლასი განახლდა');
    }

    /** წოდებების სახელები — მხოლოდ 1..max_level, ცარიელები ამოიღება (მიგრაციამდე ველი არ ინახება) */
    private function withNames(array $data): array
    {
        $names = [];
        $icons = (array) ($data['level_icons'] ?? []);
        for ($lvl = 1; $lvl <= (int) $data['max_level']; $lvl++) {
            $name = trim((string) ($data['level_names'][$lvl] ?? ''));
            $icon = trim((string) ($icons[$lvl] ?? ''));
            if ($name !== '' || $icon !== '') $names[(string) $lvl] = array_filter(['name' => $name, 'icon' => $icon], fn ($v) => $v !== '');
        }
        unset($data['level_names'], $data['level_icons']);
        if (Schema::hasColumn('grades', 'level_names')) $data['level_names'] = $names ?: null;
        return $data;
    }

    public function toggleActive(Grade $grade)
    {
        $grade->update(['is_active' => ! $grade->is_active]);
        return back()->with('success', $grade->name . ($grade->is_active ? ' გააქტიურდა' : ' გაითიშა'));
    }

    /** „დასახარისხებელი“ — ამ კლასის კითხვები მასწავლებელს ცალკე გვერდზე უჩანს გადასატანად */
    public function toggleSorting(Grade $grade)
    {
        $grade->update(['is_sorting' => ! $grade->is_sorting]);
        return back()->with('success', $grade->name . ($grade->is_sorting ? ' — დასახარისხებელი (მასწავლებლებს უჩანთ გადასატანად)' : ' — აღარ არის დასახარისხებელი'));
    }

    public function destroy(Grade $grade)
    {
        $grade->delete();
        return back()->with('success', 'წაიშალა');
    }
}
