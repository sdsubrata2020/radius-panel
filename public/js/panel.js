(function () {
    'use strict';

    // ---- mobile drawer ----
    var sidebar = document.getElementById('sidebar');
    var backdrop = document.getElementById('sidebarBackdrop');
    function setMenu(open) {
        if (!sidebar) { return; }
        sidebar.classList.toggle('open', open);
        if (backdrop) { backdrop.classList.toggle('show', open); }
        document.body.classList.toggle('menu-open', open);
    }
    document.querySelectorAll('[data-menu-toggle]').forEach(function (b) {
        b.addEventListener('click', function () { setMenu(!sidebar.classList.contains('open')); });
    });
    if (backdrop) { backdrop.addEventListener('click', function () { setMenu(false); }); }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { setMenu(false); } });
    if (sidebar) {
        sidebar.addEventListener('click', function (e) {
            if (e.target.closest('a[href]:not([data-bs-toggle])')) { setMenu(false); }
        });
    }
    window.addEventListener('resize', function () { if (window.innerWidth >= 992) { setMenu(false); } });

    // keep the active sidebar item visible when the page loads
    var active = sidebar && sidebar.querySelector('.nav-link.active');
    if (active && sidebar.scrollHeight > sidebar.clientHeight) {
        sidebar.scrollTop = Math.max(0, active.offsetTop - sidebar.clientHeight / 2);
    }

    // ---- tables ----
    document.querySelectorAll('table.table').forEach(function (t) {
        // make every table horizontally scrollable instead of stretching the page
        if (!t.closest('.table-responsive')) {
            var wrap = document.createElement('div');
            wrap.className = 'table-responsive';
            t.parentNode.insertBefore(wrap, t);
            wrap.appendChild(t);
        }
        if (!t.classList.contains('stack-mobile')) { return; }

        // data-label for the stacked-card layout on phones
        var labels = [], hide = [];
        t.querySelectorAll('thead th').forEach(function (th) {
            labels.push((th.textContent || '').trim());
            hide.push(th.classList.contains('hide-stack'));
        });
        t.querySelectorAll('tbody tr').forEach(function (tr) {
            var col = 0;
            Array.prototype.forEach.call(tr.children, function (td) {
                var span = parseInt(td.getAttribute('colspan') || '1', 10);
                if (span === 1) {
                    td.setAttribute('data-label', labels[col] || '');
                    if (hide[col]) { td.classList.add('hide-stack'); }
                    if (td.querySelector('.btn, form') && !td.textContent.trim().length) { td.classList.add('actions'); }
                }
                col += span;
            });
        });
    });

    // ---- forms: prevent double submit ----
    document.querySelectorAll('form[method="post"], form[method="POST"]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            if (e.defaultPrevented) { return; }
            if (f.dataset.sent) { e.preventDefault(); return; }
            f.dataset.sent = '1';
            setTimeout(function () { delete f.dataset.sent; }, 4000);
        });
    });
})();
