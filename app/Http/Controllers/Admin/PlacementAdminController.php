<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChildGradeHistory;
use App\Models\PlacementTest;
use App\Services\PlacementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/** ადმინი: დონის დამდგენი ტესტები — ვინ, როდის, რა შედეგით; დეტალებში კითხვები და კლასების ისტორია */
class PlacementAdminController extends Controller
{
    public function __construct()
    {
        // მხოლოდ ადმინი (მასწავლებელს ადმინის რეჟიმი არ აქვს)
        $this->middleware(fn ($r, $next) => auth()->user()?->role === 'admin' ? $next($r) : abort(403));
    }

    public function index(Request $request)
    {
        abort_unless(PlacementService::ready(), 404, 'ჯერ გაუშვი php artisan migrate');
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status', 'done');

        $list = PlacementTest::with(['child.parents', 'startGrade', 'resultGrade'])
            ->when($status === 'done', fn ($x) => $x->whereNotNull('completed_at'))
            ->when($status === 'open', fn ($x) => $x->whereNull('completed_at'))
            ->when($q !== '', fn ($x) => $x->whereHas('child', fn ($c) => $c->where('name', 'like', "%{$q}%")->orWhere('child_code', $q)))
            ->orderByRaw('completed_at IS NULL, completed_at DESC')->orderByDesc('id')
            ->paginate(30)->withQueryString();

        // რამდენჯერ დაწერა თითოეულმა ბავშვმა (თავიდან დაწერის ნიშნისთვის)
        $counts = PlacementTest::whereIn('child_id', $list->pluck('child_id'))->whereNotNull('completed_at')
            ->selectRaw('child_id, COUNT(*) n')->groupBy('child_id')->pluck('n', 'child_id');

        return view('admin.placements.index', compact('list', 'q', 'status', 'counts'));
    }

    public function show(PlacementTest $placement)
    {
        $placement->load('child.parents', 'startGrade', 'resultGrade');
        $history = ChildGradeHistory::with('grade')->where('user_id', $placement->child_id)->orderBy('created_at')->get();
        $others = PlacementTest::with('resultGrade')->where('child_id', $placement->child_id)->whereNotNull('completed_at')->orderBy('completed_at')->get();
        $hasReason = Schema::hasColumn('child_grade_history', 'reason');

        return view('admin.placements.show', compact('placement', 'history', 'others', 'hasReason'));
    }
}
