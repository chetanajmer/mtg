/*
 * Website confirm box in the site's own style, used in place of the browser's confirm().
 *
 *   mtgConfirm('Remove this product?', { title: 'Remove product', ok: 'Remove', danger: true })
 *     .then(function (yes) { if (yes) { ... } });
 *
 * Enter / OK button = yes. Esc, Cancel, the X or a click outside = no.
 */
(function () {
  var css = ''
    + '.mtg-dlg{position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(17,17,17,.55);opacity:0;transition:opacity .18s ease}'
    + '.mtg-dlg.show{opacity:1}'
    + '.mtg-dlg-box{position:relative;width:100%;max-width:420px;background:#fff;border-radius:14px;box-shadow:0 24px 60px rgba(0,0,0,.25);padding:28px 26px 22px;text-align:center;font-family:"Nunito Sans",Arial,Helvetica,sans-serif;color:#15171a;transform:translateY(12px) scale(.97);transition:transform .18s ease}'
    + '.mtg-dlg.show .mtg-dlg-box{transform:none}'
    + '.mtg-dlg-icon{width:58px;height:58px;margin:0 auto 14px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:26px;background:#eff0f1;color:#15171a}'
    + '.mtg-dlg.danger .mtg-dlg-icon{background:#f1f1f1;color:#15171a}'
    + '.mtg-dlg-title{margin:0 0 8px;font-family:"Playfair Display",Georgia,serif;font-size:21px;font-weight:700}'
    + '.mtg-dlg-text{margin:0 0 22px;font-size:15px;line-height:1.55;color:#5f5f5f}'
    + '.mtg-dlg-actions{display:flex;gap:10px;justify-content:center}'
    + '.mtg-dlg-actions button{flex:1;max-width:170px;padding:11px 16px;border-radius:8px;font:600 15px/1.2 "Nunito Sans",Arial,sans-serif;cursor:pointer;transition:background .15s,border-color .15s}'
    + '.mtg-dlg-cancel{background:#fff;border:1px solid #d8d8d8;color:#15171a}'
    + '.mtg-dlg-cancel:hover{border-color:#15171a}'
    + '.mtg-dlg-ok{background:#15171a;border:1px solid #15171a;color:#fff}'
    + '.mtg-dlg-ok:hover{background:#000}'
    + '.mtg-dlg.danger .mtg-dlg-ok{background:#15171a;border-color:#15171a}'
    + '.mtg-dlg.danger .mtg-dlg-ok:hover{background:#15171a}'
    + '.mtg-dlg-x{position:absolute;top:10px;right:12px;width:32px;height:32px;border:0;background:none;font-size:22px;line-height:1;color:#8e8e8e;cursor:pointer;border-radius:50%}'
    + '.mtg-dlg-x:hover{background:#f2f3f5;color:#15171a}'
    + '@media (prefers-reduced-motion:reduce){.mtg-dlg,.mtg-dlg-box{transition:none}}';
  var style = document.createElement('style');
  style.textContent = css;
  document.head.appendChild(style);

  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  window.mtgConfirm = function (message, opts) {
    opts = opts || {};
    return new Promise(function (resolve) {
      var before = document.activeElement;
      var wrap = document.createElement('div');
      wrap.className = 'mtg-dlg' + (opts.danger ? ' danger' : '');
      wrap.innerHTML = '<div class="mtg-dlg-box" role="alertdialog" aria-modal="true" aria-labelledby="mtgDlgTitle" aria-describedby="mtgDlgText">'
        + '<button type="button" class="mtg-dlg-x" aria-label="Close">&times;</button>'
        + '<div class="mtg-dlg-icon" aria-hidden="true"><i class="bi ' + esc(opts.icon || (opts.danger ? 'bi-trash3' : 'bi-question-lg')) + '"></i></div>'
        + '<h2 class="mtg-dlg-title" id="mtgDlgTitle">' + esc(opts.title || 'Are you sure?') + '</h2>'
        + '<p class="mtg-dlg-text" id="mtgDlgText">' + esc(message) + '</p>'
        + '<div class="mtg-dlg-actions">'
        + '<button type="button" class="mtg-dlg-cancel">' + esc(opts.cancel || 'Cancel') + '</button>'
        + '<button type="button" class="mtg-dlg-ok">' + esc(opts.ok || 'OK') + '</button>'
        + '</div></div>';
      document.body.appendChild(wrap);
      var ok = wrap.querySelector('.mtg-dlg-ok');
      var cancel = wrap.querySelector('.mtg-dlg-cancel');
      requestAnimationFrame(function () { wrap.classList.add('show'); });
      ok.focus();

      function close(answer) {
        document.removeEventListener('keydown', onKey, true);
        wrap.classList.remove('show');
        setTimeout(function () { wrap.remove(); }, 180);
        if (before && before.focus) { try { before.focus(); } catch (e) {} }
        resolve(answer);
      }
      function onKey(e) {
        if (e.key === 'Escape') { e.preventDefault(); close(false); }
        else if (e.key === 'Tab') { // keep focus inside the box
          e.preventDefault();
          (document.activeElement === ok ? cancel : ok).focus();
        }
      }
      document.addEventListener('keydown', onKey, true);
      ok.addEventListener('click', function () { close(true); });
      cancel.addEventListener('click', function () { close(false); });
      wrap.querySelector('.mtg-dlg-x').addEventListener('click', function () { close(false); });
      wrap.addEventListener('click', function (e) { if (e.target === wrap) { close(false); } });
    });
  };
})();

/* Customer portal on phones: its menu is a row that slides sideways, so bring the open page's button into view */
(function () {
  var active = document.querySelector('.dashboard-wrapper .sidebar nav a.active');
  var row = active && active.parentElement;
  if (row && row.scrollWidth > row.clientWidth) {
    row.scrollLeft += active.getBoundingClientRect().left - row.getBoundingClientRect().left - (row.clientWidth - active.offsetWidth) / 2;
  }
})();
