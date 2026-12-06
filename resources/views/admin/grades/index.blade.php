@extends('layouts.app')
{{-- redesign-kidsmart: კლასები (დიზაინი A9) --}}
@section('content')
@include('admin.partials.settings-tabs', ['active' => 'grades'])

@php $__gBg = ['#FFE3CC', '#FFF3EA', '#FFF3EA', '#DFF5E3', '#FFF1C2', '#FFF3EA']; @endphp

<div style="display:flex;flex-wrap:wrap;gap:16px;align-items:flex-start;">
    <div style="flex:3 1 420px;display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;">
        @forelse($grades as $grade)
        <div style="border-radius:20px;padding:16px;display:flex;flex-direction:column;gap:8px;background:{{ $__gBg[$loop->index % count($__gBg)] }};{{ $grade->is_active ? '' : 'opacity:.6;' }}">
            {{-- ნახვის რეჟიმი --}}
            <div id="gd{{ $grade->id }}" style="display:flex;flex-direction:column;gap:6px;">
                <span style="font-size:40px;line-height:1;font-weight:900;font-stretch:68%;">{{ $grade->number }}</span>
                <span style="font-size:15px;font-weight:800;">{{ $grade->name }}</span>
                <span style="font-size:13px;color:var(--ks-ink-2);">მაქს. დონე: <b>{{ $grade->max_level }}</b></span>
                <div style="display:flex;flex-wrap:wrap;gap:6px;" aria-label="წოდებები">
                    @for($__l = 1; $__l <= max(1, (int) $grade->max_level); $__l++)
                    @php $__rk = $grade->rank($__l); @endphp
                    <span title="დონე {{ $__l }}" style="display:inline-flex;align-items:center;gap:5px;background:#fff;border-radius:99px;padding:3px 10px;font-size:12px;font-weight:800;"><span style="font-size:15px;">{{ $__rk['icon'] }}</span>@if($__rk['name']){{ $__rk['name'] }}@else<span style="color:#A12626;" title="სახელი არ აქვს — ბავშვს რიცხვი უჩანს">{{ $__rk['number'] }} · სახელი არ აქვს</span>@endif</span>
                    @endfor
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <form method="POST" action="{{ route('admin.grades.toggle', $grade) }}" style="display:flex;align-items:center;gap:8px;">
                        @csrf @method('PATCH')
                        <button type="submit" class="ks-switch" role="switch" aria-checked="{{ $grade->is_active ? 'true' : 'false' }}" aria-label="{{ $grade->name }} — აქტიური"></button>
                        <span style="font-size:12px;font-weight:700;">{{ $grade->is_active ? 'აქტიური' : 'გათიშული' }}</span>
                    </form>
                    <form method="POST" action="{{ route('admin.grades.sorting', $grade) }}" style="display:flex;align-items:center;gap:8px;" title="ჩართვისას ამ კლასის კითხვები მასწავლებლებს „დასახარისხებელში“ უჩანთ, რომ სწორ კლასში გადაიტანონ">
                        @csrf @method('PATCH')
                        <button type="submit" class="ks-switch" role="switch" aria-checked="{{ $grade->is_sorting ? 'true' : 'false' }}" aria-label="{{ $grade->name }} — დასახარისხებელი"></button>
                        <span style="font-size:12px;font-weight:700;">დასახარისხებელი</span>
                    </form>
                    <span style="flex-grow:1;"></span>
                    <button type="button" class="ks-btn ks-btn-ghost ks-btn-sm" onclick="gradeEdit({{ $grade->id }})">რედ.</button>
                    <form method="POST" action="{{ route('admin.grades.destroy', $grade) }}" style="display:inline;">
                        @csrf @method('DELETE')
                        <button type="submit" class="ks-btn ks-btn-danger ks-btn-sm" onclick="return confirm('წაიშალოს?')" aria-label="წაშლა">×</button>
                    </form>
                </div>
            </div>
            {{-- რედაქტირების რეჟიმი --}}
            <form id="ge{{ $grade->id }}" method="POST" action="{{ route('admin.grades.update', $grade) }}" style="display:none;flex-direction:column;gap:8px;">
                @csrf @method('PUT')
                <div class="ks-field"><label class="ks-label" for="gn{{ $grade->id }}">№</label><input type="number" id="gn{{ $grade->id }}" name="number" class="ks-input" value="{{ $grade->number }}" min="1" max="12" required></div>
                <div class="ks-field"><label class="ks-label" for="gm{{ $grade->id }}">სახელი</label><input type="text" id="gm{{ $grade->id }}" name="name" class="ks-input" value="{{ $grade->name }}" required></div>
                <div class="ks-field"><label class="ks-label" for="gl{{ $grade->id }}">მაქს. დონე</label><input type="number" id="gl{{ $grade->id }}" name="max_level" class="ks-input" value="{{ $grade->max_level }}" min="1" max="5" required data-rank-max></div>
                <div class="ks-field" data-rank-names data-grade-number="{{ $grade->number }}" data-names='@json((object) ($grade->level_names ?? []))'><span class="ks-label">წოდებების სახელები <small style="font-weight:600;">(არასავალდებულო)</small></span></div>
                <div style="display:flex;gap:8px;">
                    <button type="submit" class="ks-btn ks-btn-primary ks-btn-sm">შენახვა</button>
                    <button type="button" class="ks-btn ks-btn-ghost ks-btn-sm" onclick="gradeCancel({{ $grade->id }})">გაუქმება</button>
                </div>
            </form>
        </div>
        @empty
        <div class="ks-card ks-muted">კლასი ჯერ არ არის დამატებული</div>
        @endforelse
    </div>

    <form method="POST" action="{{ route('admin.grades.store') }}" class="ks-card" style="flex:1 1 260px;display:flex;flex-direction:column;gap:10px;">
        @csrf
        <h2 class="ks-h2">კლასის დამატება</h2>
        <div class="ks-field"><label class="ks-label" for="gNum">ნომერი (1–12)</label><input type="number" id="gNum" name="number" class="ks-input" min="1" max="12" value="{{ old('number') }}" required></div>
        <div class="ks-field"><label class="ks-label" for="gName">სახელი</label><input type="text" id="gName" name="name" class="ks-input" placeholder="მაგ: VI კლასი" value="{{ old('name') }}" required></div>
        <div class="ks-field"><label class="ks-label" for="gMax">მაქსიმალური დონე (1–5)</label><input type="number" id="gMax" name="max_level" class="ks-input" min="1" max="5" value="{{ old('max_level', \App\Models\Grade::DEFAULT_MAX_LEVEL) }}" required data-rank-max></div>
        <div class="ks-field" data-rank-names data-grade-number="" data-names='@json((object) old('level_names', []))'><span class="ks-label">წოდებების სახელები <small style="font-weight:600;">(არასავალდებულო)</small></span></div>
        <button type="submit" class="ks-btn ks-btn-primary">+ დამატება</button>
        @error('number')<span class="ks-chip ks-chip-red">{{ $message }}</span>@enderror
        @error('max_level')<span class="ks-chip ks-chip-red">{{ $message }}</span>@enderror
        <span class="ks-muted" style="font-size:12px;line-height:1.5;">მაქს. დონე განსაზღვრავს, რამდენ სირთულემდე ავა ბავშვი ამ კლასში და რამდენი დონე გამოჩნდება კითხვის კონსტრუქტორში.</span>
        <span class="ks-muted" style="font-size:12px;line-height:1.5;">⭐ ბავშვი კლასს და დონეს არ ხედავს — ხედავს წოდებას: იკონს და სახელს (მაგ. 🦊 მკვლევარი). თითო დონეს დაარქვი სახელი და აირჩიე იკონი (emoji); სანამ სახელი არ აქვს, ბავშვს რიცხვი უჩანს (კლასი × 10 + დონე, მაგ. 23).</span>
    </form>
</div>

<script>
function gradeEdit(id) {
    document.getElementById('gd' + id).style.display = 'none';
    const f = document.getElementById('ge' + id);
    f.style.display = 'flex';
    f.querySelector('input[name="name"]').focus();
}
// წოდებების სახელების ველები — იმდენი, რამდენი დონეცაა (მაქს. დონის შეცვლისას ახლდება, აკრეფილი არ იკარგება)
document.querySelectorAll('[data-rank-names]').forEach(function (box) {
    var form = box.closest('form'), max = form.querySelector('[data-rank-max]'), num = form.querySelector('input[name="number"]');
    var names = {};
    try { names = JSON.parse(box.dataset.names || '{}') || {}; } catch (e) {}
    // ძველი ფორმატი („სახელი“) → {name}
    Object.keys(names).forEach(function (k) { if (typeof names[k] === 'string') names[k] = { name: names[k] }; });
    function draw() {
        box.querySelectorAll('.rk-row').forEach(function (r) {
            var l = r.dataset.l;
            names[l] = { name: r.querySelector('.rk-n').value, icon: r.querySelector('.rk-i').value };
            r.remove();
        });
        var n = Math.max(1, Math.min(5, parseInt(max.value, 10) || 1)), g = parseInt(num.value, 10) || 0;
        for (var l = 1; l <= n; l++) {
            var row = document.createElement('div');
            row.className = 'rk-row'; row.dataset.l = l;
            row.style.cssText = 'display:flex;align-items:center;gap:8px;margin-top:6px;';
            var b = document.createElement('b');
            b.style.cssText = 'min-width:52px;font-size:12px;color:#6B625A;';
            b.textContent = 'დონე ' + l;
            var ic = document.createElement('input');
            ic.type = 'text'; ic.className = 'ks-input rk-i'; ic.maxLength = 16;
            ic.name = 'level_icons[' + l + ']'; ic.placeholder = '⭐'; ic.title = 'იკონი (emoji)';
            ic.style.cssText = 'width:58px;flex:0 0 58px;text-align:center;font-size:20px;padding:0 4px;';
            ic.value = (names[l] && names[l].icon) || '';
            var inp = document.createElement('input');
            inp.type = 'text'; inp.className = 'ks-input rk-n'; inp.maxLength = 40;
            inp.name = 'level_names[' + l + ']';
            inp.placeholder = 'წოდების სახელი' + (g ? ' (ახლა: ' + (g * 10 + l) + ')' : '');
            inp.value = (names[l] && names[l].name) || '';
            row.appendChild(b); row.appendChild(ic); row.appendChild(inp); box.appendChild(row);
        }
    }
    max.addEventListener('input', draw);
    num.addEventListener('input', draw);
    draw();
});
function gradeCancel(id) {
    document.getElementById('gd' + id).style.display = 'flex';
    document.getElementById('ge' + id).style.display = 'none';
}
</script>
@endsection
