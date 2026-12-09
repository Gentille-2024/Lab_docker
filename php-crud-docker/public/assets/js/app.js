// Student Management System - small UI helpers (no external libraries)
(function () {
    'use strict';

    // Close flash messages (and auto-hide success messages)
    document.querySelectorAll('.alert').forEach(function (alert) {
        var close = alert.querySelector('.alert-close');
        if (close) close.addEventListener('click', function () { alert.remove(); });
        if (alert.classList.contains('alert-success')) {
            setTimeout(function () { alert.style.transition = 'opacity .4s'; alert.style.opacity = '0'; setTimeout(function () { alert.remove(); }, 400); }, 4000);
        }
    });

    // Mobile sidebar toggle
    var toggle = document.querySelector('[data-toggle="sidebar"]');
    var sidebar = document.getElementById('sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () { sidebar.classList.toggle('open'); });
        document.addEventListener('click', function (e) {
            if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && e.target !== toggle) {
                sidebar.classList.remove('open');
            }
        });
    }

    // Auto-submit filter dropdowns
    document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form.submit(); });
    });

    // Show / hide password
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-toggle-password'));
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? (btn.dataset.hide || 'Hide') : (btn.dataset.show || 'Show');
        });
    });

    // Sign-in: show progress on the button while signing in
    document.querySelectorAll('form[data-signin]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('[data-busy]');
            if (btn) { btn.disabled = true; btn.textContent = btn.getAttribute('data-busy'); }
        });
    });

    // QR codes (ID card, result slip), drawn as sharp SVG by the bundled qrcode.js library.
    // Shows the link as text if the library is missing.
    document.querySelectorAll('[data-qr]').forEach(function (el) {
        var text = el.getAttribute('data-qr');
        var size = parseInt(el.getAttribute('data-size') || '96', 10);
        if (typeof window.qrcode === 'function') {
            var qr = window.qrcode(0, 'M');
            qr.addData(text);
            qr.make();
            el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
            el.style.width = size + 'px';
            el.style.height = size + 'px';
            el.setAttribute('title', text);
        } else {
            el.textContent = text;
            el.classList.add('qr-fallback');
        }
    });

    // Light / dark theme (remembered in this browser)
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var root = document.documentElement;
            var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            try { localStorage.setItem('theme', next); } catch (e) {}
        });
    });

    // Photo preview before upload
    document.querySelectorAll('[data-photo-input]').forEach(function (input) {
        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            var preview = document.getElementById('photo-preview');
            var label = document.querySelector('[data-photo-name]');
            if (!file || !preview) return;
            if (label) label.textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
            var reader = new FileReader();
            reader.onload = function (e) {
                preview.innerHTML = '<img class="avatar avatar-xl avatar-img" alt="">';
                preview.firstChild.src = e.target.result;
            };
            reader.readAsDataURL(file);
        });
    });

    // Mark sheet: show the grade while typing
    function grade(m) {
        if (m >= 70) return ['A', 'success'];
        if (m >= 60) return ['B', 'info'];
        if (m >= 50) return ['C', 'warning'];
        return ['F', 'danger'];
    }
    document.querySelectorAll('[data-grade-input]').forEach(function (input) {
        input.addEventListener('input', function () {
            var out = input.closest('tr').querySelector('[data-grade-out]');
            var v = parseFloat(input.value.replace(',', '.'));
            if (input.value === '' || isNaN(v)) { out.innerHTML = '<span class="muted">—</span>'; return; }
            if (v < 0 || v > 100) { out.innerHTML = '<span class="badge badge-danger">0–100</span>'; return; }
            var g = grade(v);
            out.innerHTML = '<span class="badge badge-' + g[1] + '">' + g[0] + '</span>';
        });
    });

    // Confirmation modal for delete forms
    var modal = document.getElementById('confirm-modal');
    var pending = null;
    if (modal) {
        var text = document.getElementById('confirm-text');
        var close = function () { modal.classList.remove('open'); pending = null; };

        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                if (form.dataset.confirmed) return;
                e.preventDefault();
                pending = form;
                text.textContent = form.getAttribute('data-confirm');
                modal.classList.add('open');
                modal.querySelector('[data-modal-cancel]').focus();
            });
        });

        modal.querySelector('[data-modal-cancel]').addEventListener('click', close);
        modal.querySelector('[data-modal-ok]').addEventListener('click', function () {
            if (pending) { pending.dataset.confirmed = '1'; pending.submit(); }
        });
        modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    }
})();
