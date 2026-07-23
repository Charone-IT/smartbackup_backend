// Smart Backup showcase — self-contained interactions (no framework, no build step).
(function () {
    'use strict';

    // Sticky header shadow on scroll.
    var header = document.querySelector('[data-site-header]');
    if (header) {
        var sync = function () { header.classList.toggle('scrolled', window.scrollY > 8); };
        sync();
        window.addEventListener('scroll', sync, { passive: true });
    }

    // Mobile nav.
    var toggle = document.querySelector('[data-nav-toggle]');
    var nav = document.querySelector('[data-site-nav]');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', String(open));
        });
        nav.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                nav.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // FAQ: keep it a single-open accordion.
    var faq = document.querySelectorAll('[data-faq] details');
    faq.forEach(function (d) {
        d.addEventListener('toggle', function () {
            if (!d.open) return;
            faq.forEach(function (other) { if (other !== d) other.open = false; });
        });
    });

    // Animated backup console — replays a short "protection" sequence.
    var body = document.querySelector('[data-console-body]');
    var bar = document.querySelector('[data-console-bar]');
    var pct = document.querySelector('[data-console-pct]');
    if (body) {
        var lines = [
            ['arw', '$', ' smartbackup sync --auto'],
            ['ok', '✓', ' scanning device … 2,418 items found'],
            ['file', '→', ' Summer_trip_2026.jpg  encrypted'],
            ['file', '→', ' Project_brief_v4.pdf  versioned'],
            ['ok', '✓', ' AI index built · searchable by content'],
            ['ok', '✓', ' 148 files protected · 0 failed']
        ];

        var run = function () {
            body.innerHTML = '';
            if (bar) bar.style.width = '0';
            if (pct) pct.textContent = '0%';
            lines.forEach(function (l, i) {
                var row = document.createElement('div');
                row.className = 'log';
                row.innerHTML = '<span class="' + l[0] + '">' + l[1] + '</span><span class="file">' + l[2] + '</span>';
                body.appendChild(row);
                setTimeout(function () {
                    row.classList.add('show');
                    var progress = Math.round(((i + 1) / lines.length) * 100);
                    if (bar) bar.style.width = progress + '%';
                    if (pct) pct.textContent = progress + '%';
                }, 500 + i * 750);
            });
            setTimeout(run, 500 + lines.length * 750 + 3600);
        };

        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            lines.forEach(function (l) {
                var row = document.createElement('div');
                row.className = 'log show';
                row.innerHTML = '<span class="' + l[0] + '">' + l[1] + '</span><span class="file">' + l[2] + '</span>';
                body.appendChild(row);
            });
            if (bar) bar.style.width = '100%';
            if (pct) pct.textContent = '100%';
        } else {
            run();
        }
    }
})();
