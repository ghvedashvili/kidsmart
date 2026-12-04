<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use Illuminate\Http\Request;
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
        ]);
        Grade::create($data);
        return back()->with('success', 'კლასი დაემატა');
    }

    public function update(Request $request, Grade $grade)
    {
        $data = $request->validate([
            'number'    => ['required', 'integer', 'min:1', 'max:12', Rule::unique('grades', 'number')->ignore($grade->id)],
            'name'      => 'required|string|max:100',
            'max_level' => 'required|integer|min:1|max:5',
        ]);
        $grade->update($data);
        return back()->with('success', 'კლასი განახლდა');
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
