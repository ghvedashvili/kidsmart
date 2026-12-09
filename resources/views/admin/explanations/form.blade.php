@extends('layouts.app')
{{-- ადმინი: ახსნის შექმნა / რედაქტირება + გადახედვა რეალურ კითხვაზე --}}
@section('content')
@php $types = \App\Models\QuestionExplanation::TYPES; $__rt = request('type'); $cur = old('type', ($__rt && isset($types[$__rt])) ? $__rt : ($exp->type ?: 'equalize')); @endphp
<style>
    .xf { display: flex; flex-direction: column; gap: 14px; max-width: 860px; }
    .xf-card { background: #fff; border: 1.5px solid #ECE9E4; border-radius: 18px; padding: 16px; display: flex; flex-direction: column; gap: 12px; }
    .xf label { display: flex; flex-direction: column; gap: 4px; font-size: 13px; font-weight: 800; color: #4F473F; margin: 0; }
    .xf input[type=text], .xf select { border: 1.5px solid #ECE9E4; border-radius: 10px; padding: 8px 11px; font-family: inherit; font-size: 15px; background: #fff; color: #2B2622; }
    .xf small { font-weight: 600; color: #6B625A; font-size: 12px; }
    .xf-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 12px; }
    .xf-err { color: #B42318; font-size: 12.5px; font-weight: 700; }
    .xf-vars { display: flex; flex-wrap: wrap; gap: 6px; }
    .xf-vars button { border: 0; border-radius: 8px; background: #FFF3EA; color: #C24A0A; font-family: inherit; font-size: 12.5px; font-weight: 800; padding: 4px 9px; cursor: pointer; }
    .xf-q { font-size: 14px; color: #2B2622; background: #F7F4EF; border-radius: 12px; padding: 10px 12px; white-space: pre-line; }
</style>
<div class="xf">
    <div>
        <a href="{{ route('admin.explanations.index') }}" class="ks-muted" style="font-size:13px;text-decoration:none;">← ყველა ახსნა</a>
        <h1 class="ks-h1" style="margin:4px 0 0;">🦊 {{ $exp->exists ? 'ახსნის რედაქტირება' : 'ახალი ახსნა' }}</h1>
    </div>
    @if(session('success'))<div class="ks-card" style="background:#E8F7EE;color:#14532D;font-weight:700;">{{ session('success') }}</div>@endif

    <form method="POST" action="{{ $exp->exists ? route('admin.explanations.update', $exp) : route('admin.explanations.store') }}" class="xf" id="xfForm">
        @csrf
        @if($exp->exists) @method('PUT') @endif
        <div class="xf-card">
            <label>რომელ კითხვებს ებმის (id)
                <input type="text" name="template_ids" id="xfIds" value="{{ old('template_ids', $ids) }}" placeholder="60, 61">
                <small>კითხვის id (ან რამდენიმე, მძიმით — ტყუპი შაბლონებისთვის). ერთ კითხვას ერთი ახსნა აქვს: თუ სხვა ახსნაზე იყო მიბმული, აქ გადმოვა.</small>
                @error('template_ids')<span class="xf-err">{{ $message }}</span>@enderror
            </label>
            <div class="xf-grid">
                <label>ანიმაციის ტიპი
                    <select name="type" id="xfType">
                        @foreach($types as $k => $t)<option value="{{ $k }}" @selected($cur === $k)>{{ $t['label'] }}</option>@endforeach
                    </select>
                </label>
                <label>სახელი (ადმინისთვის, არასავალდებულო)
                    <input type="text" name="title" value="{{ old('title', $exp->title) }}" placeholder="ფორთოხლების გათანაბრება">
                </label>
            </div>
        </div>

        <div class="xf-card">
            <div style="font-weight:800;">ანიმაციის ველები</div>
            <small style="margin-top:-6px;">თითო ველში ჩაწერე ან კითხვის ცვლადი — <b>&#123;&#123;A&#125;&#125;</b> (ვარჯიშში ჩაისმება ის, რაც ბავშვს შეხვდა), ან პირდაპირ სიტყვა/რიცხვი. „გადახედვა“ გაჩვენებს, რა ცვლადები აქვს კითხვას — დააჭირე ცვლადს და ბოლოს მონიშნულ ველში ჩაიწერება.</small>
            <div class="xf-grid">
                @foreach($types[$cur]['fields'] as $k => [$label, $num, $ph])
                <label>{{ $label }}
                    <input type="text" name="params[{{ $k }}]" class="xfP" data-k="{{ $k }}" value="{{ old("params.$k", $exp->params[$k] ?? '') }}" placeholder="{{ $ph }}">
                    @error("params.$k")<span class="xf-err">{{ $message }}</span>@enderror
                </label>
                @endforeach
            </div>
            <label style="flex-direction:row;align-items:center;gap:8px;"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $exp->is_active ?? true))> ჩართულია (ბავშვს ვარჯიშში უჩანს)</label>
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <button type="submit" class="ks-btn ks-btn-primary">შენახვა</button>
            <button type="button" class="ks-btn" id="xfPrev">▶ გადახედვა რეალურ კითხვაზე</button>
        </div>
    </form>

    <div class="xf-card" id="xfOut" style="display:none;">
        <div style="font-weight:800;">გადახედვა <small>(პირველი კითხვა ახლიდან გენერირდება — ყოველ დაჭერაზე სხვა რიცხვები)</small></div>
        <div class="xf-q" id="xfQ"></div>
        <div><small>ამ კითხვის ცვლადები:</small><div class="xf-vars" id="xfVars" style="margin-top:6px;"></div></div>
        <div class="xf-err" id="xfErr"></div>
        <div id="xfAnim"></div>
    </div>
</div>

@include('partials.ks-explain')
<script>
(function () {
    const $ = id => document.getElementById(id);
    let lastField = document.querySelector('.xfP'), anim = null;
    document.querySelectorAll('.xfP').forEach(i => i.addEventListener('focus', () => lastField = i));
    $('xfType').addEventListener('change', () => { location.search = '?type=' + encodeURIComponent($('xfType').value) + '&template_id=' + encodeURIComponent($('xfIds').value); });
    $('xfPrev').addEventListener('click', async () => {
        const fd = new FormData($('xfForm')); fd.delete('_method');
        $('xfErr').textContent = ''; $('xfPrev').disabled = true;
        try {
            const r = await fetch(@json(route('admin.explanations.preview')), { method: 'POST', headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' }, body: fd });
            const d = await r.json();
            $('xfOut').style.display = 'flex';
            $('xfQ').textContent = d.question || '';
            $('xfVars').innerHTML = '';
            Object.entries(d.vars || {}).forEach(([k, v]) => {
                const b = document.createElement('button'); b.type = 'button'; b.textContent = '{' + '{' + k + '}' + '} = ' + v;
                b.onclick = () => { if (lastField) { lastField.value = '{' + '{' + k + '}' + '}'; lastField.focus(); } };
                $('xfVars').appendChild(b);
            });
            $('xfErr').textContent = d.error || '';
            if (anim) anim.destroy();
            $('xfAnim').innerHTML = '';
            if (d.explain) anim = KSExplain.run($('xfAnim'), Object.assign({ question: d.question }, d.explain));
        } catch (e) { $('xfOut').style.display = 'flex'; $('xfErr').textContent = 'ვერ ჩაიტვირთა — სცადე თავიდან'; }
        $('xfPrev').disabled = false;
    });
})();
</script>
@endsection
