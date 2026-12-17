<!-- Top Loading Bar Halus -->
<div id="msa-progress-bar"
     style="position:fixed;top:0;left:0;height:3px;width:0;background:#2F8F64;z-index:9999;transition:width 0.25s ease,opacity 0.2s ease;opacity:0;pointer-events:none;">
</div>

<script>
(function () {
    const bar = document.getElementById('msa-progress-bar');
    if (!bar) return;
    const prefetched = new Set();

    // 1. Prefetch halaman internal otomatis saat kursor hover di link menu
    document.addEventListener('pointerenter', function (e) {
        const link = e.target instanceof Element ? e.target.closest('a[href]') : null;
        if (!link || link.target === '_blank' || link.origin !== location.origin) return;
        if (link.href.includes('logout') || link.href.includes('export') || prefetched.has(link.href)) return;

        prefetched.add(link.href);
        const hint = document.createElement('link');
        hint.rel = 'prefetch';
        hint.href = link.href;
        document.head.appendChild(hint);
    }, true);

    // 2. Animasi halus progress bar saat berpindah halaman
    document.addEventListener('click', function (e) {
        const link = e.target instanceof Element ? e.target.closest('a[href]') : null;
        if (!link || link.target === '_blank' || link.origin !== location.origin || link.href.startsWith('javascript:')) return;
        const hrefAttr = link.getAttribute('href') || '';
        if (hrefAttr.startsWith('#') || link.href.includes('export')) return;

        bar.style.opacity = '1';
        bar.style.width = '70%';
    });

    window.addEventListener('pageshow', function () {
        bar.style.width = '0';
        bar.style.opacity = '0';
    });
})();
</script>
