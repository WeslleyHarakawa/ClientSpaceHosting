{{-- Imports what CloudPanel has and the panel does not, without blocking the page. --}}
<div id="cs-sync" class="mb-6 rounded-lg border border-blue-900 bg-blue-950/40 px-4 py-3 text-sm text-blue-300" role="status" hidden>
    <i class="fa-solid fa-rotate fa-spin mr-2"></i><span>{{ __('Synchronising with CloudPanel…') }}</span>
</div>
<script>
(function () {
    var box = document.getElementById('cs-sync');
    // reload only once: if something cannot be imported it must not reload for ever
    if (sessionStorage.getItem('csSynced')) { sessionStorage.removeItem('csSynced'); return; }
    var wait = setTimeout(function () { box.hidden = false; }, 600);
    fetch(@js(route('admin.subscriptions.sync.all')), { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
            clearTimeout(wait);
            box.hidden = true;
            if (d && d.count > 0) { sessionStorage.setItem('csSynced', '1'); location.reload(); }
        })
        .catch(function () { clearTimeout(wait); box.hidden = true; });
})();
</script>
