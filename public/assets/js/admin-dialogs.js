/*
 * Admin panel dialogs: replaces the browser's own confirm() and alert()
 * popups with a styled modal on every admin page (loaded from
 * resources/views/layouts/app.blade.php).
 *
 * Existing code such as onclick="return confirm('Delete?')" keeps working
 * unchanged: the first call shows the modal and cancels the action; if the
 * admin presses Confirm, the same click/submit/change is replayed and this
 * time confirm() answers "yes".
 */
(function () {
  'use strict';

  var css = ''
    + '.adlg-backdrop{position:fixed;inset:0;background:rgba(17,24,39,.45);backdrop-filter:blur(2px);display:flex;align-items:center;justify-content:center;padding:16px;z-index:100000;opacity:0;transition:opacity .15s ease}'
    + '.adlg-backdrop.adlg-in{opacity:1}'
    + '.adlg-box{background:#fff;border-radius:14px;box-shadow:0 24px 60px rgba(0,0,0,.25);width:100%;max-width:420px;padding:28px 26px 22px;text-align:center;font-family:inherit;transform:translateY(8px) scale(.98);transition:transform .15s ease}'
    + '.adlg-in .adlg-box{transform:none}'
    + '.adlg-icon{width:58px;height:58px;border-radius:50%;margin:0 auto 14px;display:flex;align-items:center;justify-content:center}'
    + '.adlg-icon svg{width:28px;height:28px}'
    + '.adlg-danger .adlg-icon{background:#fdecec;color:#dc3545}'
    + '.adlg-warn .adlg-icon{background:#fff4e0;color:#d98a00}'
    + '.adlg-info .adlg-icon{background:#e8f0fe;color:#3b6fd8}'
    + '.adlg-title{font-size:19px;font-weight:600;color:#1f2937;margin:0 0 6px}'
    + '.adlg-msg{font-size:14px;line-height:1.55;color:#6b7280;margin:0 0 22px;white-space:pre-line;word-wrap:break-word}'
    + '.adlg-actions{display:flex;gap:10px;justify-content:center}'
    + '.adlg-btn{min-width:120px;height:40px;padding:0 18px;border-radius:8px;font-size:14px;font-weight:500;cursor:pointer;border:1px solid transparent;transition:background .15s,box-shadow .15s}'
    + '.adlg-btn:focus{outline:none;box-shadow:0 0 0 3px rgba(74,118,253,.3)}'
    + '.adlg-cancel{background:#f3f4f6;color:#374151;border-color:#e5e7eb}'
    + '.adlg-cancel:hover{background:#e5e7eb}'
    + '.adlg-ok{background:#4a76fd;color:#fff}'
    + '.adlg-ok:hover{background:#3a63e0}'
    + '.adlg-danger .adlg-ok{background:#dc3545}'
    + '.adlg-danger .adlg-ok:hover{background:#bb2d3b}'
    + '.adlg-danger .adlg-ok:focus{box-shadow:0 0 0 3px rgba(220,53,69,.3)}'
    + '@media (max-width:420px){.adlg-actions{flex-direction:column-reverse}.adlg-btn{width:100%}}';

  var ICONS = {
    danger: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>',
    warn: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>',
    info: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>'
  };

  function addStyle() {
    if (document.getElementById('adlg-style')) return;
    var s = document.createElement('style');
    s.id = 'adlg-style';
    s.textContent = css;
    (document.head || document.documentElement).appendChild(s);
  }

  function isDanger(msg) {
    return /\b(delete|remove|discard|erase|clear|cancel|reject|deactivat|permanent)/i.test(msg);
  }

  /** Shows the modal; resolves true (Confirm/OK) or false (Cancel/Esc/backdrop). */
  function showDialog(message, opts) {
    opts = opts || {};
    addStyle();
    var text = message == null ? '' : String(message);
    var tone = opts.confirm ? (isDanger(text) ? 'danger' : 'warn') : 'info';
    var lastFocus = document.activeElement;

    return new Promise(function (resolve) {
      var backdrop = document.createElement('div');
      backdrop.className = 'adlg-backdrop adlg-' + tone;
      backdrop.setAttribute('role', opts.confirm ? 'alertdialog' : 'dialog');
      backdrop.setAttribute('aria-modal', 'true');

      var box = document.createElement('div');
      box.className = 'adlg-box';
      box.innerHTML = '<div class="adlg-icon">' + ICONS[tone] + '</div>'
        + '<h3 class="adlg-title"></h3><p class="adlg-msg"></p><div class="adlg-actions"></div>';
      box.querySelector('.adlg-title').textContent = opts.title || (opts.confirm ? 'Are you sure?' : 'Notice');
      box.querySelector('.adlg-msg').textContent = text;

      var actions = box.querySelector('.adlg-actions');
      var ok = document.createElement('button');
      ok.type = 'button';
      ok.className = 'adlg-btn adlg-ok';
      ok.textContent = opts.confirm ? (tone === 'danger' ? 'Yes, continue' : 'Confirm') : 'OK';
      if (opts.confirm) {
        var cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'adlg-btn adlg-cancel';
        cancel.textContent = 'Cancel';
        cancel.addEventListener('click', function () { close(false); });
        actions.appendChild(cancel);
      }
      ok.addEventListener('click', function () { close(true); });
      actions.appendChild(ok);
      backdrop.appendChild(box);
      backdrop.addEventListener('click', function (e) { if (e.target === backdrop) close(false); });

      function onKey(e) {
        if (e.key === 'Escape') { e.preventDefault(); close(false); }
        else if (e.key === 'Tab') { // keep focus inside the dialog
          var btns = actions.querySelectorAll('button');
          var first = btns[0], last = btns[btns.length - 1];
          if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
          else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
      }

      var done = false;
      function close(result) {
        if (done) return;
        done = true;
        document.removeEventListener('keydown', onKey, true);
        backdrop.classList.remove('adlg-in');
        setTimeout(function () { backdrop.remove(); }, 150);
        if (lastFocus && lastFocus.focus) { try { lastFocus.focus(); } catch (e) {} }
        resolve(result);
      }

      document.addEventListener('keydown', onKey, true);
      document.body.appendChild(backdrop);
      requestAnimationFrame(function () { backdrop.classList.add('adlg-in'); });
      ok.focus();
    });
  }

  // Remember the user action that is running, so a confirmed one can be replayed.
  var current = null;
  ['click', 'submit', 'change'].forEach(function (type) {
    document.addEventListener(type, function (e) {
      current = { type: type, target: e.target, submitter: e.submitter || null };
      setTimeout(function () { current = null; }, 0); // only valid while this event runs
    }, true);
  });

  var approved = 0;
  function replay(action) {
    var el = action.target;
    if (!el || !el.isConnected) return;
    approved = 1;
    try {
      if (action.type === 'submit') {
        if (el.requestSubmit) {
          el.requestSubmit(action.submitter && action.submitter.form === el ? action.submitter : undefined);
        } else {
          el.submit();
        }
      } else if (action.type === 'change') {
        el.dispatchEvent(new Event('change', { bubbles: true }));
      } else {
        // A submit button (or the icon inside it): submit its form straight away
        var btn = el.closest ? el.closest('button, input[type="submit"], input[type="image"]') : null;
        var form = btn && btn.form;
        var isSubmit = btn && (btn.tagName !== 'BUTTON' || (btn.getAttribute('type') || 'submit').toLowerCase() === 'submit');
        if (form && isSubmit) {
          // requestSubmit does not run the button's onclick again; a confirm() in the form's onsubmit still gets "yes"
          if (form.requestSubmit) {
            form.requestSubmit(btn);
          } else {
            form.submit();
          }
        } else {
          el.click();
        }
      }
    } finally {
      approved = 0;
    }
  }

  var nativeConfirm = window.confirm.bind(window);
  window.confirm = function (message) {
    if (approved > 0) { approved--; return true; } // the replayed, already approved action
    var action = current;
    if (!action || !document.body) {
      return nativeConfirm(message); // not tied to a click/submit/change we can replay
    }
    showDialog(message, { confirm: true }).then(function (yes) { if (yes) replay(action); });
    return false;
  };

  window.alert = function (message) {
    if (!document.body) { return; }
    showDialog(message, { confirm: false });
  };

  // For new code: adminConfirm('Delete this?').then(function (yes) { ... })
  window.adminConfirm = function (message, title) { return showDialog(message, { confirm: true, title: title }); };
  window.adminAlert = function (message, title) { return showDialog(message, { confirm: false, title: title }); };
})();
