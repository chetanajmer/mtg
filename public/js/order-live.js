/*
 * Live order page (customer /orders/{id} and admin /admin/orders/{id}).
 *
 * Polls a small JSON endpoint for the order's version. When it changes, the
 * page itself is fetched again and only the changed [data-live] regions are
 * swapped in. Whatever the user is typing (text, ticks, chosen files, focus)
 * is carried over. Polling pauses while the tab is hidden and after 30
 * minutes without any mouse or keyboard use, so an idle tab does not keep
 * the session alive forever.
 *
 * Markup: <div data-order-live="{version url}" data-live-page="{page url}" data-order-version="{v}">
 *           ... <section data-live="name"> ... </section> ...
 *         Elements with data-live-flash (success/error messages) are ignored when comparing.
 */
(function () {
    'use strict';

    var root = document.querySelector('[data-order-live]');
    if (!root || !window.fetch || !window.DOMParser) {
        return;
    }

    var versionUrl = root.getAttribute('data-order-live');
    var pageUrl = root.getAttribute('data-live-page') || window.location.href;
    var version = root.getAttribute('data-order-version');
    var EVERY = 6000;
    var IDLE_AFTER = 30 * 60 * 1000;
    var lastActive = Date.now();
    var timer = null;
    var busy = false;
    var stopped = false;
    var seen = {}; // region name -> server HTML last put on the page

    function isIdle() { return Date.now() - lastActive > IDLE_AFTER; }

    function schedule(ms) {
        clearTimeout(timer);
        if (stopped || document.hidden || isIdle()) {
            return;
        }
        timer = setTimeout(check, ms);
    }

    ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach(function (type) {
        window.addEventListener(type, function () {
            var wasIdle = isIdle();
            lastActive = Date.now();
            if (wasIdle) {
                schedule(0);
            }
        }, { passive: true });
    });

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            clearTimeout(timer);
        } else {
            schedule(300); // catch up straight away when the tab comes back
        }
    });

    function check() {
        if (busy) {
            return;
        }
        busy = true;
        fetch(versionUrl, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            if ([401, 403, 404, 419].indexOf(res.status) !== -1) {
                stopped = true; // logged out or no longer allowed: stop quietly
                return null;
            }
            return res.ok ? res.json() : null;
        }).then(function (data) {
            if (data && data.version && data.version !== version) {
                return refresh();
            }
        }).catch(function () {
            // Network blip or server restart: try again next round
        }).then(function () {
            busy = false;
            schedule(EVERY);
        });
    }

    function refresh() {
        return fetch(pageUrl, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Accept': 'text/html', 'X-Order-Live': '1' }
        }).then(function (res) {
            return res.ok ? res.text() : null;
        }).then(function (html) {
            if (!html) {
                return;
            }
            var doc = new DOMParser().parseFromString(html, 'text/html');
            var newRoot = doc.querySelector('[data-order-live]');
            if (!newRoot) {
                stopped = true; // e.g. redirected to the login page
                return;
            }
            var changed = 0;
            doc.querySelectorAll('[data-live]').forEach(function (fresh) {
                var name = fresh.getAttribute('data-live');
                var here = root.querySelector('[data-live="' + name + '"]');
                if (!here) {
                    return;
                }
                var freshHtml = clean(fresh);
                var before = Object.prototype.hasOwnProperty.call(seen, name) ? seen[name] : clean(here);
                if (freshHtml !== before) {
                    swap(here, fresh);
                    changed++;
                }
                seen[name] = freshHtml;
            });
            version = newRoot.getAttribute('data-order-version') || version;
            root.setAttribute('data-order-version', version);
            if (changed) {
                showNote();
            }
        });
    }

    /** Region HTML without flash messages and the CSRF token, for comparing. */
    function clean(el) {
        var copy = el.cloneNode(true);
        copy.querySelectorAll('[data-live-flash]').forEach(function (n) { n.remove(); });
        return copy.innerHTML.replace(/name="_token" value="[^"]*"/g, '').replace(/\s+/g, ' ').trim();
    }

    function fieldKey(el) {
        var form = el.form ? (el.form.getAttribute('action') || '') : '';
        var key = form + '#' + (el.id || el.name || '');
        if (el.type === 'checkbox' || el.type === 'radio') {
            key += '=' + el.value;
        }
        return key;
    }

    function fields(scope) {
        return scope.querySelectorAll('input:not([type=hidden]):not([type=submit]):not([type=button]), textarea, select');
    }

    /** Replace a region with its fresh copy, keeping what the user has typed or picked. */
    function swap(here, fresh) {
        var dirty = {};
        fields(here).forEach(function (el) {
            var k = fieldKey(el);
            if (el.type === 'file') {
                if (el.files && el.files.length) { dirty[k] = { node: el }; }
            } else if (el.type === 'checkbox' || el.type === 'radio') {
                if (el.checked !== el.defaultChecked) { dirty[k] = { checked: el.checked }; }
            } else if (el.tagName === 'SELECT') {
                var changedSel = Array.prototype.some.call(el.options, function (o) { return o.selected !== o.defaultSelected; });
                if (changedSel) { dirty[k] = { value: el.value }; }
            } else if (el.value !== el.defaultValue) {
                dirty[k] = { value: el.value };
            }
        });

        var active = document.activeElement;
        var focus = active && here.contains(active) && active.matches('input, textarea, select') ? {
            key: fieldKey(active),
            start: typeof active.selectionStart === 'number' ? active.selectionStart : null,
            end: typeof active.selectionEnd === 'number' ? active.selectionEnd : null
        } : null;

        // Keep this page's own flash messages (they are not in the fetched copy)
        var flashes = Array.prototype.slice.call(here.querySelectorAll('[data-live-flash]'));

        var incoming = document.importNode(fresh, true);
        here.replaceChildren.apply(here, Array.prototype.slice.call(incoming.childNodes));
        flashes.forEach(function (f) {
            var spot = f.getAttribute('data-live-flash');
            var target = spot ? here.querySelector('[data-live-flash-spot="' + spot + '"]') : null;
            if (target) { target.appendChild(f); }
        });

        fields(here).forEach(function (el) {
            var saved = dirty[fieldKey(el)];
            if (!saved) {
                return;
            }
            if (saved.node) {
                el.replaceWith(saved.node);
            } else if ('checked' in saved) {
                el.checked = saved.checked;
            } else {
                el.value = saved.value;
            }
        });

        if (focus) {
            var again = null;
            fields(here).forEach(function (el) { if (!again && fieldKey(el) === focus.key) { again = el; } });
            if (again) {
                again.focus({ preventScroll: true });
                if (focus.start !== null && again.setSelectionRange) {
                    try { again.setSelectionRange(focus.start, focus.end); } catch (e) { /* not a text field */ }
                }
            }
        }

        here.classList.remove('order-live-flash');
        void here.offsetWidth; // restart the highlight animation
        here.classList.add('order-live-flash');
    }

    var note = null;
    var noteTimer = null;

    function showNote() {
        if (!note) {
            var css = document.createElement('style');
            css.textContent =
                '.order-live-note{position:fixed;left:50%;bottom:22px;transform:translate(-50%,12px);z-index:9999;' +
                'display:flex;align-items:center;gap:8px;padding:8px 16px;border-radius:999px;background:#15171a;color:#fff;' +
                'font:500 13px/1.2 "Segoe UI",Roboto,Arial,sans-serif;box-shadow:0 6px 20px rgba(0,0,0,.18);opacity:0;' +
                'pointer-events:none;transition:opacity .25s,transform .25s}' +
                '.order-live-note.on{opacity:1;transform:translate(-50%,0)}' +
                '.order-live-note:before{content:"";width:8px;height:8px;border-radius:50%;background:#c78113}' +
                '@keyframes orderLiveFlash{from{box-shadow:0 0 0 3px rgba(199,129,19,.55)}to{box-shadow:0 0 0 3px rgba(199,129,19,0)}}' +
                '.order-live-flash{animation:orderLiveFlash 1.6s ease-out}' +
                '@media (prefers-reduced-motion:reduce){.order-live-note,.order-live-flash{transition:none;animation:none}}';
            document.head.appendChild(css);
            note = document.createElement('div');
            note.className = 'order-live-note';
            note.setAttribute('role', 'status');
            note.setAttribute('aria-live', 'polite');
            document.body.appendChild(note);
        }
        note.textContent = 'Updated just now';
        note.classList.add('on');
        clearTimeout(noteTimer);
        noteTimer = setTimeout(function () { note.classList.remove('on'); }, 5000);
    }

    schedule(EVERY);
})();
