{{-- მასწავლებლის გარსი — მშობლის გარსის სტილით: მარცხნივ მენიუ (დესკტოპი), ქვემოთ ტაბები (მობილური).
     <nav> განზრახ არ არის: navigation.blade-ის სკრიპტი პირველ <nav>-ს ზომავს. --}}
@php
    $__tu = auth()->user();
    $__tCounts = \App\Models\QuestionTemplate::where('created_by', $__tu->id)
        ->selectRaw('review_status, count(*) c')->groupBy('review_status')->pluck('c', 'review_status');
    $__tTab = request()->routeIs('teacher.questions.index') ? (request('tab') ?: (($__tCounts['rejected'] ?? 0) ? 'rejected' : 'pending')) : null;
    $__tLinks = [
        ['rejected', 'bi-arrow-return-left', 'შესასწორებელი', 'warn'],
        ['pending',  'bi-hourglass-split',   'განხილვაზე',     ''],
        ['approved', 'bi-check2-circle',     'დადასტურებული',   ''],
    ];
    $__bView = request()->routeIs('teacher.bank.index') ? (request('view') ?: 'all') : (request()->routeIs('teacher.bank.show') ? 'all' : null);
    $__bMine = \App\Models\QuestionTemplate::where('flagged_by', $__tu->id)->where('review_status', \App\Models\QuestionTemplate::REVIEW_FLAGGED)->count();
    // დასახარისხებელი კლასის კითხვები (თუ ასეთი კლასი ადმინს აქვს მონიშნული)
    $__sortN = \Illuminate\Support\Facades\Schema::hasColumn('grades', 'is_sorting')
        ? \App\Models\QuestionTemplate::whereHas('topic.grade', fn ($g) => $g->where('is_sorting', true))->count() : 0;
    $__sortOn = request()->routeIs('teacher.sort.*');
@endphp
<div class="ks-child-shell">
    <aside class="ks-pside" role="navigation" aria-label="მასწავლებლის მენიუ">
        <a href="{{ route('teacher.questions.index') }}" class="ks-cbrand">
            <span class="ks-pbrand-t"><img src="{{ asset('img/logo.png') }}" alt="KidSmart" class="ks-logo"><small>მასწავლებლის გვერდი</small></span>
        </a>
        <a href="{{ route('teacher.questions.create') }}" class="tq-new {{ request()->routeIs('teacher.questions.create') ? 'on' : '' }}"><i class="bi bi-plus-lg"></i>ახალი კითხვა</a>
        <div class="ks-pnav">
            <div class="ks-pnav-lbl">ჩემი კითხვები</div>
            @foreach($__tLinks as [$__k, $__i, $__l, $__cls])
            <a href="{{ route('teacher.questions.index', ['tab' => $__k]) }}" class="{{ $__tTab === $__k ? 'on' : '' }}" @if($__tTab === $__k) aria-current="page" @endif>
                <i class="bi {{ $__i }}"></i>{{ $__l }}
                @if(($__tCounts[$__k] ?? 0) > 0)<span class="ks-pnav-badge{{ $__cls === 'warn' ? '' : ' tq-badge-soft' }}">{{ $__tCounts[$__k] }}</span>@endif
            </a>
            @endforeach
            <div class="ks-pnav-lbl" style="margin-top:12px;">კითხვების ბანკი</div>
            <a href="{{ route('teacher.bank.index') }}" class="{{ $__bView === 'all' ? 'on' : '' }}" @if($__bView === 'all') aria-current="page" @endif><i class="bi bi-collection"></i>ყველა კითხვა</a>
            <a href="{{ route('teacher.bank.index', ['view' => 'mine']) }}" class="{{ $__bView === 'mine' ? 'on' : '' }}" @if($__bView === 'mine') aria-current="page" @endif>
                <i class="bi bi-flag"></i>ჩემი შეტყობინებები
                @if($__bMine)<span class="ks-pnav-badge tq-badge-soft">{{ $__bMine }}</span>@endif
            </a>
            <a href="{{ route('teacher.bank.index', ['view' => 'flagged']) }}" class="{{ $__bView === 'flagged' ? 'on' : '' }}" @if($__bView === 'flagged') aria-current="page" @endif><i class="bi bi-slash-circle"></i>გამორთული</a>
            @if($__sortN || $__sortOn)
            <a href="{{ route('teacher.sort.index') }}" class="{{ $__sortOn ? 'on' : '' }}" @if($__sortOn) aria-current="page" @endif>
                <i class="bi bi-inboxes"></i>დასახარისხებელი
                @if($__sortN)<span class="ks-pnav-badge">{{ $__sortN }}</span>@endif
            </a>
            @endif
        </div>
        @if($__tu->isAdmin())
        {{-- მხოლოდ ადმინს აქვს რეჟიმებს შორის გადართვა --}}
        <a href="{{ route('admin.panel') }}" class="ks-padmin"><i class="bi bi-shield-lock"></i><span>ადმინ რეჟიმი</span><i class="bi bi-arrow-right"></i></a>
        <a href="{{ route('dashboard') }}" class="ks-padmin"><i class="bi bi-people"></i><span>მშობლის რეჟიმი</span><i class="bi bi-arrow-right"></i></a>
        @endif
        <div class="ks-cside-foot">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="ks-clogout"><i class="bi bi-box-arrow-left"></i>გასვლა</button>
            </form>
        </div>
    </aside>

    <main class="ks-cmain">
        <header class="ks-ctop ks-ctop-bar">
            <a href="{{ route('teacher.questions.index') }}" class="ks-cbrand">
                <img src="{{ asset('img/logo.png') }}" alt="KidSmart" class="ks-logo">
            </a>
            <div class="ks-ctop-r">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="ks-clogout-top"><i class="bi bi-box-arrow-right"></i><span>გასვლა</span></button>
                </form>
            </div>
        </header>
        @yield('content')
    </main>

    {{-- მობილურის ტაბები: მოკლე სახელები; თუ მაინც არ ეტევა — წერტილებით მთავრდება და მეზობელს არ ფარავს --}}
    <style>
        .ks-ptabs.tq-ptabs a { min-width: 0; padding-left: 2px; padding-right: 2px; }
        .ks-ptabs.tq-ptabs a > span:not(.ks-pnav-badge) { display: block; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    </style>
    <div class="ks-ptabs tq-ptabs" role="navigation" aria-label="მასწავლებლის მენიუ">
        <a href="{{ route('teacher.questions.create') }}" class="{{ request()->routeIs('teacher.questions.create') ? 'on' : '' }}" title="ახალი კითხვა"><i class="bi bi-plus-circle"></i><span>ახალი</span></a>
        <a href="{{ route('teacher.questions.index', ['tab' => 'rejected']) }}" class="{{ $__tTab === 'rejected' ? 'on' : '' }}" title="შესასწორებელი"><i class="bi bi-arrow-return-left"></i><span>შესწორება</span>@if($__tCounts['rejected'] ?? 0)<span class="ks-pnav-badge">{{ $__tCounts['rejected'] }}</span>@endif</a>
        <a href="{{ route('teacher.questions.index', ['tab' => 'pending']) }}" class="{{ $__tTab === 'pending' ? 'on' : '' }}" title="განხილვაზე"><i class="bi bi-hourglass-split"></i><span>განხილვა</span></a>
        <a href="{{ route('teacher.questions.index', ['tab' => 'approved']) }}" class="{{ $__tTab === 'approved' ? 'on' : '' }}" title="დადასტურებული"><i class="bi bi-check2-circle"></i><span>დადასტ.</span></a>
        <a href="{{ route('teacher.bank.index') }}" class="{{ $__bView ? 'on' : '' }}" title="კითხვების ბანკი"><i class="bi bi-collection"></i><span>ბანკი</span></a>
    </div>
</div>
