{{-- ტოლობის □ (გამოტოვებული რიცხვი) → დიდი, კარგად შესამჩნევი უჯრა. ტექსტში რჩება „□“, ეკრანზე უჯრად იხატება. --}}
<style>
    .ks-blank { display: inline-block; width: 1.55em; height: 1.35em; margin: 0 .12em; vertical-align: -.32em; box-sizing: border-box;
        border: 2.5px solid {{ ($print ?? false) ? '#2B2622' : '#E2590F' }}; border-radius: .3em; background: {{ ($print ?? false) ? '#fff' : '#FFF3EA' }}; }
</style>
<script>
(function () {
    var CH = '□', SKIP = /^(SCRIPT|STYLE|TEXTAREA|INPUT|SELECT|OPTION|CODE|PRE|TITLE|NOSCRIPT)$/;
    function ok(n) {
        if (n.nodeValue.indexOf(CH) < 0) return false;
        for (var p = n.parentNode; p && p.nodeType === 1; p = p.parentNode) {
            if (SKIP.test(p.nodeName) || p.isContentEditable || p.classList.contains('ks-blank')) return false;
        }
        return true;
    }
    function swap(n) {
        var f = document.createDocumentFragment();
        n.nodeValue.split(CH).forEach(function (part, i) {
            if (i) { var s = document.createElement('span'); s.className = 'ks-blank'; s.setAttribute('role', 'img'); s.setAttribute('aria-label', 'გამოტოვებული რიცხვი'); f.appendChild(s); }
            if (part) f.appendChild(document.createTextNode(part));
        });
        n.parentNode.replaceChild(f, n);
    }
    function scan(root) {
        if (!root) return;
        if (root.nodeType === 3) { if (root.parentNode && ok(root)) swap(root); return; }
        if (root.nodeType !== 1 && root.nodeType !== 9) return;
        var w = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null), list = [];
        while (w.nextNode()) if (ok(w.currentNode)) list.push(w.currentNode);
        list.forEach(swap);
    }
    function start() {
        scan(document.body);
        // JS-ით ჩასმული კითხვები (ვარჯიში, გადახედვა) — ახალი ტექსტიც უჯრად იქცევა
        new MutationObserver(function (ms) {
            ms.forEach(function (m) {
                if (m.type === 'characterData') scan(m.target);
                else m.addedNodes.forEach(scan);
            });
        }).observe(document.body, { childList: true, subtree: true, characterData: true });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
</script>
