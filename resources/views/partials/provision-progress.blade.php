{{-- One bar per hosting still being created; it fills up and says how it ended, no refresh needed. --}}
@foreach($building as $sub)
<div class="cs-build" data-url="{{ route('subscription.progress', $sub) }}" data-id="{{ $sub->id }}">
    <div class="cs-build-head"><strong>{{ $sub->domain }}</strong><span class="cs-build-pct">0%</span></div>
    <div class="cs-build-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div class="cs-build-fill"></div></div>
    <p class="cs-build-text" role="status">{{ __('Starting…') }}</p>
</div>
@endforeach
@if(count($building))
<style>
    .cs-build { border: 1px solid rgba(128,128,128,.35); border-radius: 14px; padding: 16px 20px; margin-bottom: 20px; }
    .cs-build-head { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 10px; }
    .cs-build-track { height: 10px; border-radius: 999px; background: rgba(128,128,128,.25); overflow: hidden; }
    .cs-build-fill { height: 100%; width: 0; background: #2563eb; border-radius: 999px; transition: width .8s ease; }
    .cs-build-text { margin-top: 8px; font-size: 14px; opacity: .85; }
    .cs-build.done .cs-build-fill { background: #10b981; }
    .cs-build.warn .cs-build-fill { background: #f59e0b; }
    .cs-build.failed .cs-build-fill { background: #e11d48; }
    .cs-build a { color: #3b82f6; text-decoration: underline; }
</style>
<script>
document.querySelectorAll('.cs-build').forEach(function (box) {
    var fill = box.querySelector('.cs-build-fill'), pct = box.querySelector('.cs-build-pct'),
        text = box.querySelector('.cs-build-text'), track = box.querySelector('.cs-build-track'), shown = 0, last = null;
    function draw(n) {
        shown = Math.round(n);
        fill.style.width = shown + '%'; pct.textContent = shown + '%'; track.setAttribute('aria-valuenow', shown);
    }
    // between two real steps the bar keeps moving, but never reaches the next one
    var creep = setInterval(function () { if (last && shown < last.next - 1) draw(shown + 1); }, 1500);
    function ask() {
        fetch(box.dataset.url, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) throw 0; return r.json(); })
            .then(function (d) {
                last = d;
                if (d.percent > shown) draw(d.percent);
                text.textContent = d.text;
                if (d.state === 'running') return setTimeout(ask, 2500);
                clearInterval(creep);
                box.classList.add(d.state);
                if (d.url) {
                    var a = document.createElement('a');
                    a.href = d.url; a.target = '_blank'; a.rel = 'noopener'; a.textContent = d.url;
                    text.append(' ', a);
                }
                var badge = document.querySelector('[data-status="' + box.dataset.id + '"]');
                if (badge) badge.textContent = d.label;
            })
            .catch(function () { setTimeout(ask, 5000); });
    }
    ask();
});
</script>
@endif
