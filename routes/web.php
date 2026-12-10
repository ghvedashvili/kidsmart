<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\PushController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Admin\GradeController;
use App\Http\Controllers\Admin\ThemeController;
use App\Models\ThemeVarGroup;
use App\Http\Controllers\Admin\TopicController;
use App\Http\Controllers\Admin\TopicVideoController;
use App\Http\Controllers\Admin\QuestionTemplateController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\TestQuestionCountController;
use App\Http\Controllers\Admin\LevelUpRuleController;
use App\Http\Controllers\Admin\OlympiadRuleController;
use App\Http\Controllers\Admin\PointRuleController;
use App\Http\Controllers\Admin\AchievementController as AdminAchievementController;
use App\Http\Controllers\OlympiadController;
use App\Http\Controllers\AchievementController;
use App\Http\Controllers\MarketController;
use App\Http\Controllers\PracticeController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\ChildController;
use App\Http\Controllers\ChildSettingsController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\TestPreviewController;
use App\Models\Grade;
use App\Models\Theme;
use App\Models\Topic;
use App\Models\User;

Route::get('/', function () {
    if (auth()->check()) return redirect()->route('dashboard');
    return view('welcome');
});

Route::post('/logout', function () {
    \Illuminate\Support\Facades\Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout');

// Google auth (მშობელი)
Route::get('/auth/google', [GoogleController::class, 'redirectToGoogle'])->name('google.login');
Route::get('/auth/google/callback', [GoogleController::class, 'handleGoogleCallback']);

// ბავშვის login
Route::post('/child-login', function (Request $request) {
    $request->validate([
        'child_code' => 'required|string',
    ]);

    $child = User::where('child_code', strtoupper(trim($request->child_code)))
                 ->where('role', 'child')
                 ->first();

    if (! $child) {
        return back()->withErrors(['child_code' => 'კოდი არასწორია'])->withInput();
    }

    if (! $child->is_active) {
        return back()->withErrors(['child_code' => 'ანგარიში გათიშულია — მშობლის გეგმა არ მოიცავს ამ ბავშვს'])->withInput();
    }

    \Illuminate\Support\Facades\Auth::login($child, true);

    if (! $child->first_login_at) {
        $child->update(['first_login_at' => now()]);
        session()->flash('just_registered', true);
    }

    return redirect()->route('dashboard');
})->name('child-login');

// ბავშვის პირდაპირი შესვლის ბმული (გასაზიარებელი) — იგივე ნდობის მოდელი, რაც ზემოთა ფორმას (კოდის ცოდნა = შესვლა)
Route::get('/child-login/{code}', function (string $code) {
    $child = User::where('child_code', strtoupper(trim($code)))
                 ->where('role', 'child')
                 ->first();

    if (! $child || ! $child->is_active) {
        return redirect('/')->with('login_error', ! $child
            ? 'ბმული არასწორია — კოდი ვერ მოიძებნა'
            : 'ანგარიში გათიშულია — მშობლის გეგმა არ მოიცავს ამ ბავშვს');
    }

    \Illuminate\Support\Facades\Auth::login($child, true);

    if (! $child->first_login_at) {
        $child->update(['first_login_at' => now()]);
        session()->flash('just_registered', true);
    }

    return redirect()->route('dashboard');
})->name('child.magic-login');

Route::middleware(['auth'])->post('/children', [ChildController::class, 'store'])->name('child.store');
Route::middleware(['auth'])->post('/children/link', [ChildController::class, 'link'])->name('child.link');

// ადმინი (მშობლად) → საკუთარი შვილის რეჟიმი; სესიაში ვინახავთ, ვინ შევიდა, რომ უკან დაბრუნდეს
Route::middleware(['auth'])->post('/children/{child}/as-child', function (User $child) {
    $me = auth()->user();
    abort_unless($me->isAdmin(), 403);
    abort_unless($child->role === 'child' && $me->children()->where('users.id', $child->id)->exists(), 403);

    \Illuminate\Support\Facades\Auth::login($child);
    session()->regenerate();
    session(['ks_impersonator' => $me->id]);

    return redirect()->route('dashboard');
})->name('child.as-child');

// ბავშვის რეჟიმიდან დაბრუნება: to=parent (მშობლის მთავარი) ან to=admin (ადმინ პანელი)
Route::middleware(['auth'])->post('/as-child/leave', function (Request $request) {
    $back = User::find(session('ks_impersonator'));
    abort_unless($back, 403);
    $childId = auth()->id();

    session()->forget('ks_impersonator');
    \Illuminate\Support\Facades\Auth::login($back);
    session()->regenerate();

    return $request->input('to') === 'admin' && $back->isAdmin()
        ? redirect()->route('admin.panel')
        : redirect()->route('dashboard', ['kid' => $childId]);
})->name('child.as-child.leave');

Route::middleware(['auth', 'role.permission'])->group(function () {
    Route::get('/dashboard', function () {
        // მასწავლებლის მთავარი — მისი კითხვები
        if (auth()->user()->role === 'teacher') return redirect()->route('teacher.questions.index');
        return view('dashboard', [
            'grades'         => Grade::where('is_active', true)->orderBy('number')->get(),
            'themes'         => Theme::all(),
            'topics'         => Topic::with('grade')->orderBy('grade_id')->get(),
            // Falls back to the first active theme by id if none is literally
            // named "სტანდარტი" (e.g. renamed in admin) — the add/edit child
            // forms pre-select this theme, so a null here would silently leave
            // nothing checked instead of a reasonable default.
            'defaultThemeId' => Theme::where('name', 'სტანდარტი')->value('id')
                ?? Theme::where('is_active', true)->orderBy('id')->value('id'),
        ]);
    })->name('dashboard');

    Route::post('/push/subscribe',        [PushController::class, 'subscribe'])->name('push.subscribe');
    Route::post('/push/unsubscribe',      [PushController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::post('/push/remind/{child}',   [PushController::class, 'remind'])->name('push.remind');

    // შვილის პარამეტრები (მხოლოდ მშობელი)
    Route::get('/children/{child}/hub',                   [ChildSettingsController::class, 'hub'])->name('child.hub');
    Route::get('/children/{child}/practice-stats',         [ChildSettingsController::class, 'practiceStats'])->name('child.practice-stats');
    Route::get('/children/{child}/stats',                [ChildSettingsController::class, 'stats'])->name('child.stats');
    Route::get('/children/{child}/olympiad-stats',        [ChildSettingsController::class, 'olympiadStats'])->name('child.olympiad-stats');
    Route::get('/children/{child}/achievements',          [ChildSettingsController::class, 'achievements'])->name('child.achievements');
    Route::get('/children/{child}/tests/{test}',         [ChildSettingsController::class, 'showTest'])->name('child.test.show');
    Route::get('/children/{child}/placements/{placement}', [ChildSettingsController::class, 'showPlacement'])->name('child.placement.detail');
    Route::put('/children/{child}/settings',    [ChildSettingsController::class, 'update'])->name('child.settings.update');
    Route::put('/children/{child}/avatar',      [ChildSettingsController::class, 'updateAvatar'])->name('child.avatar.update');
    Route::delete('/children/{child}',          [ChildSettingsController::class, 'destroy'])->name('child.destroy');

    // მიღწევები
    Route::get('/achievements', [AchievementController::class, 'index'])->name('achievements');

    // სავარჯიშოები (ბავშვი)
    Route::get('/practice',                              [PracticeController::class, 'topics'])->name('practice.topics');
    Route::get('/practice/{slug}',                       [PracticeController::class, 'show'])->name('practice.show');
    Route::get('/practice/{slug}/question',              [PracticeController::class, 'question'])->name('practice.question');
    Route::post('/practice/{slug}/answer',               [PracticeController::class, 'answer'])->name('practice.answer');

    // ვიდეოთეკა + ისტორია (ბავშვი)
    Route::get('/videos', [VideoController::class, 'library'])->name('videos.library');
    Route::get('/my/tests', [VideoController::class, 'myHistory'])->name('my.tests');
    Route::get('/my/tests/{test}', [VideoController::class, 'myTest'])->name('my.test.show');

    // თამაშები (ბავშვი)
    Route::get('/games', [GameController::class, 'index'])->name('games.index');
    Route::get('/games/rock-paper-scissors', [GameController::class, 'rps'])->name('games.rps');
    Route::post('/games/rock-paper-scissors/round', [GameController::class, 'round'])->name('games.rps.round');

    Route::get('/games/wolves-hare', [GameController::class, 'wolvesHare'])->name('games.wolves-hare');
    Route::post('/games/wolves-hare/state', [GameController::class, 'wolvesHareState'])->name('games.wolves-hare.state');
    Route::post('/games/wolves-hare/finish', [GameController::class, 'wolvesHareFinish'])->name('games.wolves-hare.finish');

    Route::get('/games/memory', [GameController::class, 'memory'])->name('games.memory');
    Route::post('/games/memory/finish', [GameController::class, 'memoryFinish'])->name('games.memory.finish');
    Route::get('/games/memory/leaderboard', [GameController::class, 'memoryLeaderboard'])->name('games.memory.leaderboard');

    // მათემატიკური თავსატეხები
    Route::get('/games/numbers', [GameController::class, 'mathNumbers'])->name('games.math-numbers');
    Route::get('/games/signs',   [GameController::class, 'mathSigns'])->name('games.math-signs');
    Route::get('/games/chain',   [GameController::class, 'mathChain'])->name('games.math-chain');
    Route::post('/games/math/finish', [GameController::class, 'mathFinish'])->name('games.math.finish');
    Route::get('/games/move',         [GameController::class, 'mathMove'])->name('games.math-move');
    Route::post('/games/move/finish', [GameController::class, 'mathMoveFinish'])->name('games.math-move.finish');
    Route::get('/games/rain',         [GameController::class, 'mathRain'])->name('games.math-rain');
    Route::post('/games/rain/finish', [GameController::class, 'mathRainFinish'])->name('games.math-rain.finish');
    Route::get('/games/munchers',         [GameController::class, 'munchers'])->name('games.munchers');
    Route::post('/games/munchers/finish', [GameController::class, 'munchersFinish'])->name('games.munchers.finish');
    Route::get('/games/code-breaker',       [GameController::class, 'codeBreaker'])->name('games.code-breaker');
    Route::post('/games/code-breaker/save', [GameController::class, 'codeBreakerSave'])->name('games.code-breaker.save');
    Route::post('/games/code-breaker/hint', [GameController::class, 'codeBreakerHint'])->name('games.code-breaker.hint');

    Route::get('/games/tic-tac-eat',         [GameController::class, 'ticTacEat'])->name('games.tic-tac-eat');
    Route::post('/games/tic-tac-eat/finish', [GameController::class, 'ticTacEatFinish'])->name('games.tic-tac-eat.finish');

    Route::get('/games/quoridor', [GameController::class, 'quoridor'])->name('games.quoridor');
    Route::post('/games/quoridor/state', [GameController::class, 'quoridorState'])->name('games.quoridor.state');
    Route::post('/games/quoridor/finish', [GameController::class, 'quoridorFinish'])->name('games.quoridor.finish');

    // მარკეტი — parent manages
    Route::get('/children/{child}/market',              [MarketController::class, 'index'])->name('market.index');
    Route::post('/children/{child}/market/items',       [MarketController::class, 'store'])->name('market.store');
    Route::delete('/market/items/{item}',               [MarketController::class, 'destroy'])->name('market.item.destroy');
    Route::patch('/market/items/{item}/toggle',         [MarketController::class, 'toggleItem'])->name('market.item.toggle');
    // მარკეტი — parent approves/cancels
    Route::patch('/market/purchases/{purchase}/approve', [MarketController::class, 'approve'])->name('market.approve');
    Route::patch('/market/purchases/{purchase}/cancel',  [MarketController::class, 'cancel'])->name('market.cancel');
    // მარკეტი — child views
    Route::get('/market',                                [MarketController::class, 'childIndex'])->name('market.child');
    // მარკეტი — child buys
    Route::post('/market/items/{item}/buy',              [MarketController::class, 'buy'])->name('market.buy');

    // დონის დამდგენი ტესტი (ბავშვი) + თავიდან დაწერა (მშობელი)
    Route::get('/placement',            [\App\Http\Controllers\PlacementController::class, 'show'])->name('placement.show');
    Route::get('/placement/question',   [\App\Http\Controllers\PlacementController::class, 'question'])->name('placement.question');
    Route::post('/placement/answer',    [\App\Http\Controllers\PlacementController::class, 'answer'])->name('placement.answer');
    Route::post('/children/{child}/placement/retake', [\App\Http\Controllers\PlacementController::class, 'retake'])->name('child.placement.retake');

    // ტესტი
    Route::get('/test/start',           [TestController::class, 'start'])->name('test.start');
    Route::get('/test/{test}',          [TestController::class, 'show'])->name('test.show');
    Route::post('/test/{test}/submit',  [TestController::class, 'submit'])->name('test.submit');
    Route::get('/test/{test}/result',   [TestController::class, 'result'])->name('test.result');

    Route::get('/test-preview', [TestPreviewController::class, 'show'])->name('test.preview');

    // ოლიმპიადა
    Route::get('/olympiad',        [OlympiadController::class, 'index'])->name('olympiad.index');
    Route::post('/olympiad/start', [OlympiadController::class, 'start'])->name('olympiad.start');
});

// გიდი (მელა): მშობლისა და ბავშვის ტურის პროგრესი
Route::middleware(['auth'])->post('/guide', [\App\Http\Controllers\GuideController::class, 'save'])->name('guide.save');

// მასწავლებლის კითხვები (შექმნა → ადმინის განხილვა) — წვდომას კონტროლერი ამოწმებს (teacher/admin)
Route::middleware(['auth'])->prefix('teacher')->name('teacher.')->group(function () {
    Route::get('/', fn () => redirect()->route('teacher.questions.index'))->name('home');
    Route::get('/questions',                    [\App\Http\Controllers\TeacherQuestionController::class, 'index'])->name('questions.index');
    Route::get('/questions/create',             [\App\Http\Controllers\TeacherQuestionController::class, 'create'])->name('questions.create');
    Route::post('/questions/preview',           [\App\Http\Controllers\TeacherQuestionController::class, 'preview'])->name('questions.preview');
    Route::post('/questions',                   [\App\Http\Controllers\TeacherQuestionController::class, 'store'])->name('questions.store');
    Route::get('/questions/{question}',         [\App\Http\Controllers\TeacherQuestionController::class, 'show'])->name('questions.show');
    Route::get('/questions/{question}/edit',    [\App\Http\Controllers\TeacherQuestionController::class, 'edit'])->name('questions.edit');
    Route::put('/questions/{question}',         [\App\Http\Controllers\TeacherQuestionController::class, 'update'])->name('questions.update');
    Route::delete('/questions/{question}',      [\App\Http\Controllers\TeacherQuestionController::class, 'destroy'])->name('questions.destroy');
    // ახალი თემა კითხვის ფორმიდან (თუ საჭირო თემა ჯერ არ არსებობს)
    Route::post('/topics',                      [\App\Http\Controllers\TeacherQuestionController::class, 'storeTopic'])->name('topics.store');
    // კითხვების ბანკი: ყველა კითხვის ნახვა ბავშვის თვალით + შეცდომის შეტყობინება (კითხვა ითიშება ადმინის გასწორებამდე)
    Route::get('/bank',                         [\App\Http\Controllers\TeacherBankController::class, 'index'])->name('bank.index');
    Route::post('/bank/pdf',                    [\App\Http\Controllers\TeacherBankController::class, 'pdf'])->name('bank.pdf');
    Route::get('/bank/{question}',              [\App\Http\Controllers\TeacherBankController::class, 'show'])->name('bank.show');
    Route::post('/bank/{question}/flag',        [\App\Http\Controllers\TeacherBankController::class, 'flag'])->name('bank.flag');
    Route::post('/bank/{question}/comment',     [\App\Http\Controllers\TeacherBankController::class, 'comment'])->name('bank.comment');
    // დასახარისხებელი: „დასახარისხებელი“ კლასის კითხვების გადატანა სწორ კლასში / თემაში / დონეზე
    Route::get('/sort',                         [\App\Http\Controllers\TeacherSortController::class, 'index'])->name('sort.index');
    Route::post('/sort/{question}',             [\App\Http\Controllers\TeacherSortController::class, 'move'])->name('sort.move');
    Route::post('/sort/{question}/note',        [\App\Http\Controllers\TeacherSortController::class, 'note'])->name('sort.note');
});

// /admin entry-point — ნებისმიერი admin-permissioned user შედის (per-page check არ არის)
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.panel');
});

// დანარჩენი ადმინ-route-ები — role.permission ამოწმებს კონკრეტულ გვერდს
Route::middleware(['auth', 'admin', 'role.permission'])->group(function () {
    Route::post('/push/send',                  [PushController::class, 'send'])->name('push.send');

    Route::get('/admin/users',                    [UserController::class, 'index'])->name('admin.users.index');
    Route::get('/admin/users/search',             [UserController::class, 'searchUsers'])->name('admin.users.search');
    Route::post('/admin/users/{user}/role',       [UserController::class, 'updateRole'])->name('admin.updateRole');
    Route::patch('/admin/users/{child}/child-settings', [UserController::class, 'updateChildSettings'])->name('admin.users.child-settings');
    Route::post('/admin/users/{child}/reset-progress',  [UserController::class, 'resetChildProgress'])->name('admin.users.reset-progress');
    Route::post('/admin/users/{user}/relations',  [UserController::class, 'manageRelation'])->name('admin.users.relations');
    Route::delete('/admin/users/{user}',          [UserController::class, 'destroy'])->name('admin.users.destroy');
    // სარეზერვო ასლები (მხოლოდ ადმინი)
    Route::get('/admin/placements',               [\App\Http\Controllers\Admin\PlacementAdminController::class, 'index'])->name('admin.placements.index');
    Route::get('/admin/placements/{placement}',   [\App\Http\Controllers\Admin\PlacementAdminController::class, 'show'])->name('admin.placements.show');
    // კითხვების ახსნები (მელას ანიმაცია) — მხოლოდ ადმინი
    Route::get('/admin/explanations',                         [\App\Http\Controllers\Admin\ExplanationController::class, 'index'])->name('admin.explanations.index');
    Route::get('/admin/explanations/create',                  [\App\Http\Controllers\Admin\ExplanationController::class, 'create'])->name('admin.explanations.create');
    Route::post('/admin/explanations',                        [\App\Http\Controllers\Admin\ExplanationController::class, 'store'])->name('admin.explanations.store');
    Route::post('/admin/explanations/preview',                [\App\Http\Controllers\Admin\ExplanationController::class, 'preview'])->name('admin.explanations.preview');
    Route::get('/admin/explanations/{explanation}/edit',      [\App\Http\Controllers\Admin\ExplanationController::class, 'edit'])->name('admin.explanations.edit');
    Route::put('/admin/explanations/{explanation}',           [\App\Http\Controllers\Admin\ExplanationController::class, 'update'])->name('admin.explanations.update');
    Route::patch('/admin/explanations/{explanation}/toggle',  [\App\Http\Controllers\Admin\ExplanationController::class, 'toggle'])->name('admin.explanations.toggle');
    Route::delete('/admin/explanations/{explanation}',        [\App\Http\Controllers\Admin\ExplanationController::class, 'destroy'])->name('admin.explanations.destroy');
    Route::get('/admin/backups',                  [\App\Http\Controllers\Admin\BackupController::class, 'index'])->name('admin.backups.index');
    Route::post('/admin/backups',                 [\App\Http\Controllers\Admin\BackupController::class, 'store'])->name('admin.backups.store');
    Route::get('/admin/backups/{file}',           [\App\Http\Controllers\Admin\BackupController::class, 'download'])->name('admin.backups.download')->where('file', '[A-Za-z0-9_.-]+');
    Route::delete('/admin/backups/{file}',        [\App\Http\Controllers\Admin\BackupController::class, 'destroy'])->name('admin.backups.destroy')->where('file', '[A-Za-z0-9_.-]+');
    Route::get('/admin/permissions',              [RolePermissionController::class, 'index'])->name('admin.permissions.index');
    Route::post('/admin/permissions',             [RolePermissionController::class, 'update'])->name('admin.permissions.update');

    // პაკეტები
    Route::get('/admin/packages',                 [PackageController::class, 'index'])->name('admin.packages.index');
    Route::post('/admin/packages',                [PackageController::class, 'store'])->name('admin.packages.store');
    Route::put('/admin/packages/{package}',       [PackageController::class, 'update'])->name('admin.packages.update');
    Route::delete('/admin/packages/{package}',    [PackageController::class, 'destroy'])->name('admin.packages.destroy');

    // გამოწერები
    Route::post('/admin/users/{user}/subscribe',  [SubscriptionController::class, 'assign'])->name('admin.subscriptions.assign');
    Route::get('/admin/users/{user}/subscriptions', [SubscriptionController::class, 'history'])->name('admin.subscriptions.history');

    // კლასები
    Route::get('/admin/games',                     [\App\Http\Controllers\Admin\GameSettingController::class, 'index'])->name('admin.games.index');
    Route::put('/admin/games-gate',                [\App\Http\Controllers\Admin\GameSettingController::class, 'gate'])->name('admin.games.gate');
    Route::put('/admin/games/{slug}',              [\App\Http\Controllers\Admin\GameSettingController::class, 'update'])->name('admin.games.update');
    Route::get('/admin/grades',                    [GradeController::class, 'index'])->name('admin.grades.index');
    Route::post('/admin/grades',                   [GradeController::class, 'store'])->name('admin.grades.store');
    Route::put('/admin/grades/{grade}',             [GradeController::class, 'update'])->name('admin.grades.update');
    Route::patch('/admin/grades/{grade}/toggle',   [GradeController::class, 'toggleActive'])->name('admin.grades.toggle');
    Route::delete('/admin/grades/{grade}',         [GradeController::class, 'destroy'])->name('admin.grades.destroy');
    Route::patch('/admin/grades/{grade}/sorting',  [GradeController::class, 'toggleSorting'])->name('admin.grades.sorting');

    // თემები
    Route::get('/admin/themes',                      [ThemeController::class, 'index'])->name('admin.themes.index');
    Route::post('/admin/themes',                     [ThemeController::class, 'store'])->name('admin.themes.store');
    Route::patch('/admin/themes/{theme}/toggle',     [ThemeController::class, 'toggleActive'])->name('admin.themes.toggle');
    Route::delete('/admin/themes/{theme}',           [ThemeController::class, 'destroy'])->name('admin.themes.destroy');
    Route::get('/admin/themes/{theme}/vars',        [ThemeController::class, 'showVariables'])->name('admin.themes.variables');
    Route::post('/admin/themes/{theme}/vars',       [ThemeController::class, 'storeVariable'])->name('admin.themes.variables.store');
    Route::post('/admin/themes/{theme}/groups',     [ThemeController::class, 'storeGroup'])->name('admin.themes.groups.store');
    Route::put('/admin/var-groups/{group}',         [ThemeController::class, 'updateGroup'])->name('admin.themes.groups.update');
    Route::post('/admin/var-groups/{group}/slots',  [ThemeController::class, 'addSlot'])->name('admin.themes.groups.addSlot');
    Route::put('/admin/vars/{variable}',            [ThemeController::class, 'updateVariable'])->name('admin.themes.variables.update');
    Route::delete('/admin/vars/{variable}',         [ThemeController::class, 'destroyVariable'])->name('admin.themes.variables.destroy');
    Route::delete('/admin/var-groups/{group}',      [ThemeController::class, 'destroyGroup'])->name('admin.themes.groups.destroy');

    // თოპიქ-ვიდეოები
    Route::post('/admin/topics/{topic}/videos',   [TopicVideoController::class, 'store'])->name('admin.topic.videos.store');
    Route::delete('/admin/topic-videos/{video}',  [TopicVideoController::class, 'destroy'])->name('admin.topic.videos.destroy');

    // თოპიქები
    Route::get('/admin/topics',               [TopicController::class, 'index'])->name('admin.topics.index');
    Route::post('/admin/topics',              [TopicController::class, 'store'])->name('admin.topics.store');
    Route::post('/admin/topics/move',         [TopicController::class, 'moveToGrade'])->name('admin.topics.move');
    Route::put('/admin/topics/{topic}',       [TopicController::class, 'update'])->name('admin.topics.update');
    Route::delete('/admin/topics/{topic}',    [TopicController::class, 'destroy'])->name('admin.topics.destroy');
    Route::patch('/admin/topics/{topic}/toggle-active', [TopicController::class, 'toggleActive'])->name('admin.topics.toggle-active');

    // კითხვების შაბლონები
    // კითხვების JSON იმპორტი (AI-ით შედგენილი შაბლონები)
    Route::get('/admin/questions/import',              [\App\Http\Controllers\Admin\QuestionImportController::class, 'index'])->name('admin.questions.import.index');
    Route::post('/admin/questions/import/check',       [\App\Http\Controllers\Admin\QuestionImportController::class, 'check'])->name('admin.questions.import.check');
    Route::post('/admin/questions/import/formula',     [\App\Http\Controllers\Admin\QuestionImportController::class, 'formula'])->name('admin.questions.import.formula');
    Route::post('/admin/questions/import/draft',       [\App\Http\Controllers\Admin\QuestionImportController::class, 'draft'])->name('admin.questions.import.draft');
    Route::post('/admin/questions/import/save',        [\App\Http\Controllers\Admin\QuestionImportController::class, 'save'])->name('admin.questions.import.save');
    Route::get('/admin/questions/import/edit/{index}', [\App\Http\Controllers\Admin\QuestionImportController::class, 'edit'])->whereNumber('index')->name('admin.questions.import.edit');
    Route::post('/admin/questions/import/item',        [\App\Http\Controllers\Admin\QuestionImportController::class, 'item'])->name('admin.questions.import.item');
    Route::post('/admin/questions/import/meta',        [\App\Http\Controllers\Admin\QuestionImportController::class, 'meta'])->name('admin.questions.import.meta');
    Route::post('/admin/questions/import/remove/{index}', [\App\Http\Controllers\Admin\QuestionImportController::class, 'remove'])->whereNumber('index')->name('admin.questions.import.remove');
    Route::get('/admin/questions/duplicates',          [\App\Http\Controllers\Admin\QuestionDuplicateController::class, 'index'])->name('admin.questions.duplicates');
    Route::get('/admin/questions/import/clear',        [\App\Http\Controllers\Admin\QuestionImportController::class, 'clear'])->name('admin.questions.import.clear');
    // ადმინის პირადი ჩანაწერები (მხოლოდ ადმინი — კონტროლერი ამოწმებს)
    Route::post('/admin/notes',        [\App\Http\Controllers\Admin\AdminNoteController::class, 'save'])->name('admin.notes.save');
    Route::post('/admin/notes/toggle', [\App\Http\Controllers\Admin\AdminNoteController::class, 'toggle'])->name('admin.notes.toggle');

    // მასწავლებლების კითხვების განხილვა (მხოლოდ ადმინი — კონტროლერი ამოწმებს)
    Route::get('/admin/questions/review',              [\App\Http\Controllers\Admin\QuestionReviewController::class, 'index'])->name('admin.questions.review.index');
    Route::post('/admin/questions/{question}/approve', [\App\Http\Controllers\Admin\QuestionReviewController::class, 'approve'])->name('admin.questions.review.approve');
    Route::post('/admin/questions/{question}/reject',  [\App\Http\Controllers\Admin\QuestionReviewController::class, 'reject'])->name('admin.questions.review.reject');
    Route::post('/admin/questions/{question}/resolve', [\App\Http\Controllers\Admin\QuestionReviewController::class, 'resolve'])->name('admin.questions.review.resolve');
    Route::get('/admin/questions',                     [QuestionTemplateController::class, 'index'])->name('admin.questions.index');
    Route::get('/admin/questions/create',              [QuestionTemplateController::class, 'create'])->name('admin.questions.create');
    Route::get('/admin/questions/{question}/data',     [QuestionTemplateController::class, 'data'])->name('admin.questions.data');
    Route::get('/admin/questions/{question}/preview',  [QuestionTemplateController::class, 'preview'])->name('admin.questions.preview');
    Route::get('/admin/questions/{question}/sample',   [QuestionTemplateController::class, 'sample'])->name('admin.questions.sample');
    Route::post('/admin/questions',                    [QuestionTemplateController::class, 'store'])->name('admin.questions.store');
    Route::post('/admin/questions/pdf',                [QuestionTemplateController::class, 'exportPdf'])->name('admin.questions.pdf');
    Route::match(['get', 'post'], '/admin/questions/export', [QuestionTemplateController::class, 'exportJson'])->name('admin.questions.export');
    Route::get('/admin/questions/{question}/edit',     [QuestionTemplateController::class, 'edit'])->name('admin.questions.edit');
    Route::put('/admin/questions/{question}',          [QuestionTemplateController::class, 'update'])->name('admin.questions.update');
    Route::delete('/admin/questions/{question}',       [QuestionTemplateController::class, 'destroy'])->name('admin.questions.destroy');
    Route::post('/admin/questions/{id}/restore',       [QuestionTemplateController::class, 'restore'])->name('admin.questions.restore');
    Route::patch('/admin/questions/{question}/toggle-active', [QuestionTemplateController::class, 'toggleActive'])->name('admin.questions.toggle-active');
    Route::patch('/admin/questions/{question}/sequence',      [QuestionTemplateController::class, 'updateSequence'])->name('admin.questions.update-sequence');
    Route::patch('/admin/questions/{question}/reassign',      [QuestionTemplateController::class, 'reassign'])->name('admin.questions.reassign');
    Route::post('/admin/questions/{question}/duplicate',      [QuestionTemplateController::class, 'duplicate'])->name('admin.questions.duplicate');
    Route::post('/admin/questions/merge',                     [QuestionTemplateController::class, 'merge'])->name('admin.questions.merge');
    Route::patch('/admin/questions/{question}/ungroup',       [QuestionTemplateController::class, 'ungroup'])->name('admin.questions.ungroup');

    Route::get('/admin/question-counts',                       [TestQuestionCountController::class, 'index'])->name('admin.question-counts.index');
    Route::post('/admin/question-counts',                      [TestQuestionCountController::class, 'store'])->name('admin.question-counts.store');
    Route::put('/admin/question-counts/{testQuestionCount}',   [TestQuestionCountController::class, 'update'])->name('admin.question-counts.update');
    Route::delete('/admin/question-counts/{testQuestionCount}', [TestQuestionCountController::class, 'destroy'])->name('admin.question-counts.destroy');

    Route::get('/admin/level-rules',                     [LevelUpRuleController::class, 'index'])->name('admin.level-rules.index');
    Route::post('/admin/level-rules',                    [LevelUpRuleController::class, 'store'])->name('admin.level-rules.store');
    Route::put('/admin/level-rules/{levelUpRule}',        [LevelUpRuleController::class, 'update'])->name('admin.level-rules.update');
    Route::delete('/admin/level-rules/{levelUpRule}',     [LevelUpRuleController::class, 'destroy'])->name('admin.level-rules.destroy');

    Route::get('/admin/olympiad-rules',                      [OlympiadRuleController::class, 'index'])->name('admin.olympiad-rules.index');
    Route::put('/admin/olympiad-rules/global',                [OlympiadRuleController::class, 'updateGlobal'])->name('admin.olympiad-rules.global');
    Route::post('/admin/olympiad-rules',                      [OlympiadRuleController::class, 'store'])->name('admin.olympiad-rules.store');
    Route::put('/admin/olympiad-rules/{olympiadRule}',        [OlympiadRuleController::class, 'update'])->name('admin.olympiad-rules.update');
    Route::delete('/admin/olympiad-rules/{olympiadRule}',     [OlympiadRuleController::class, 'destroy'])->name('admin.olympiad-rules.destroy');

    Route::get('/admin/point-rules',                     [PointRuleController::class, 'index'])->name('admin.point-rules.index');
    Route::post('/admin/point-rules',                    [PointRuleController::class, 'store'])->name('admin.point-rules.store');
    Route::put('/admin/point-rules/{pointRule}',          [PointRuleController::class, 'update'])->name('admin.point-rules.update');
    Route::delete('/admin/point-rules/{pointRule}',       [PointRuleController::class, 'destroy'])->name('admin.point-rules.destroy');

    Route::get('/admin/achievements',                          [AdminAchievementController::class, 'index'])->name('admin.achievements.index');
    Route::get('/admin/achievements/create',                   [AdminAchievementController::class, 'create'])->name('admin.achievements.create');
    Route::post('/admin/achievements',                         [AdminAchievementController::class, 'store'])->name('admin.achievements.store');
    Route::get('/admin/achievements/{achievement}/edit',       [AdminAchievementController::class, 'edit'])->name('admin.achievements.edit');
    Route::put('/admin/achievements/{achievement}',            [AdminAchievementController::class, 'update'])->name('admin.achievements.update');
    Route::patch('/admin/achievements/{achievement}/toggle',   [AdminAchievementController::class, 'toggleActive'])->name('admin.achievements.toggle');
    Route::delete('/admin/achievements/{achievement}',         [AdminAchievementController::class, 'destroy'])->name('admin.achievements.destroy');
});
