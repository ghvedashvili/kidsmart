<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\User;
use App\Services\PlacementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** დონის დამდგენი ტესტი: ბავშვი წერს (თითო კითხვა), მშობელი თავიდან აწერინებს */
class PlacementController extends Controller
{
    public function __construct(private PlacementService $svc) {}

    public function show()
    {
        $child = auth()->user();
        abort_if($child->role !== 'child', 403);
        if (! PlacementService::needs($child)) return redirect()->route('dashboard');

        $cur = $this->svc->current($child);
        // „უკან“ ღილაკით ძველი (ქეშირებული) გვერდი არ უნდა დაბრუნდეს — ყოველთვის სერვერი წყვეტს
        return response()
            ->view('child.placement', ['answered' => (int) ($cur?->answered ?? 0), 'total' => PlacementService::TOTAL])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function question(): JsonResponse
    {
        $child = auth()->user();
        abort_if($child->role !== 'child', 403);
        if (! PlacementService::needs($child)) return response()->json(['error' => 'დონის დამდგენი ტესტი უკვე დაწერილია', 'redirect' => route('dashboard')], 409);

        $pt = $this->svc->current($child) ?? $this->svc->start($child);
        $q = $pt ? $this->svc->question($pt, $child) : null;
        if (! $q) return response()->json(['error' => 'კითხვები ვერ მოიძებნა — სცადე მოგვიანებით'], 404);
        return response()->json($q);
    }

    public function answer(Request $request): JsonResponse
    {
        $child = auth()->user();
        abort_if($child->role !== 'child', 403);
        $pt = PlacementService::needs($child) ? $this->svc->current($child) : null;
        if (! $pt) return response()->json(['error' => 'ტესტი ვერ მოიძებნა'], 404);

        $res = $this->svc->answer($pt, $child, (string) $request->input('answer', ''));
        return response()->json($res);
    }

    /** მშობელი: დონის თავიდან დადგენა (კლასის გასწორებაც შეუძლია) */
    public function retake(Request $request, User $child)
    {
        $me = auth()->user();
        abort_unless($me->isAdmin() || $me->children()->whereKey($child->id)->exists(), 403);
        abort_unless(PlacementService::ready(), 404);

        $data = $request->validate([
            'grade_id' => ['required', Rule::exists('grades', 'id')->where('is_active', true)],
        ]);
        if (Grade::whereKey($data['grade_id'])->value('is_sorting')) return back()->withErrors(['grade_id' => 'ეს კლასი ხელმისაწვდომი არ არის']);
        if (! $this->svc->canRetake($child)) {
            return back()->with('error', 'დონის თავიდან დადგენა ახლა ვერ მოხერხდება — დღეში ერთხელ შეიძლება და მხოლოდ მანამ, სანამ ბავშვი ჩვეულებრივ ტესტს დაწერს.');
        }
        $this->svc->retake($child, (int) $data['grade_id']);
        return back()->with('success', $child->name . ' დონის დამდგენ ტესტს თავიდან დაწერს — ' . Grade::find($data['grade_id'])->name . '-ის პირველი დონიდან.');
    }
}
