<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\GameController;
use App\Models\GameSession;
use App\Models\GameSetting;
use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** თამაშების მართვა: ჩართვა/გათიშვა და რომელ კლასებს უჩანს */
class GameSettingController extends Controller
{
    public function index()
    {
        $settings = GameSetting::map();
        $plays = GameSession::selectRaw('game, count(*) c')->groupBy('game')->pluck('c', 'game');
        $games = collect(GameController::GAMES)->map(fn ($g, $slug) => $g + [
            'slug'      => $slug,
            'is_active' => $settings[$slug]->is_active ?? true,
            'grade_ids' => array_map('intval', (array) ($settings[$slug]->grade_ids ?? [])),
            'needs_test' => ! isset($settings[$slug]) || $settings[$slug]->needs_test === null || (bool) $settings[$slug]->needs_test,
            'players'   => (int) ($plays[$slug] ?? 0),
        ]);
        return view('admin.games.index', [
            'games'  => $games,
            'grades' => Grade::orderBy('number')->get(),
            'gateOn' => GameSetting::testGateOn($settings),
        ]);
    }

    public function update(Request $request, string $slug)
    {
        abort_unless(array_key_exists($slug, GameController::GAMES), 404);
        $data = $request->validate([
            'is_active'   => 'nullable|boolean',
            'needs_test'  => 'nullable|boolean',
            'grade_ids'   => 'nullable|array',
            'grade_ids.*' => ['integer', Rule::exists('grades', 'id')],
        ]);
        $ids = array_values(array_unique(array_map('intval', (array) ($data['grade_ids'] ?? []))));
        $vals = ['is_active' => $request->boolean('is_active'), 'grade_ids' => $ids ?: null];
        // სვეტი ემატება მიგრაციით — მანამდე უბრალოდ არ ვინახავთ
        if (\Illuminate\Support\Facades\Schema::hasColumn('game_settings', 'needs_test')) {
            $vals['needs_test'] = $request->boolean('needs_test');
        }
        GameSetting::updateOrCreate(['slug' => $slug], $vals);
        $msg = '„' . GameController::GAMES[$slug]['name'] . '“ — შენახულია.';
        return $request->expectsJson() ? response()->json(['ok' => true, 'message' => $msg]) : back()->with('success', $msg);
    }

    /** ზოგადი ჩამრთველი: თამაშები იხსნება მხოლოდ დღის ტესტის შემდეგ */
    public function gate(Request $request)
    {
        $on = $request->boolean('gate');
        GameSetting::updateOrCreate(['slug' => GameSetting::TEST_GATE], ['is_active' => $on, 'grade_ids' => null]);
        $msg = $on
            ? 'ჩართულია: მონიშნული თამაშები იხსნება დღის ტესტის დაწერის შემდეგ.'
            : 'გამორთულია: ყველა თამაში ხელმისაწვდომია დღის ტესტის გარეშეც.';
        return $request->expectsJson() ? response()->json(['ok' => true, 'message' => $msg, 'gate' => $on]) : back()->with('success', $msg);
    }
}
