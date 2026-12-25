/*
 * Admin panel: gives icon-only buttons, links, pictures and fields a name for screen readers, taken from their
 * icon, tooltip or the text beside them. Also for things that plugins add later.
 */
(function ($) {
    var icons = [
        [/edit|pencil|create/, 'Edit'], [/delete|trash|remove|close|times|cancel/, 'Delete'], [/eye|visibility|view|search/, 'View'],
        [/print/, 'Print'], [/download/, 'Download'], [/upload/, 'Upload'], [/plus|add/, 'Add'], [/up$/, 'Up'], [/down$/, 'Down'],
        [/copy/, 'Copy'], [/mail|envelope/, 'Email'], [/setting|cog|gear/, 'Settings'], [/refresh|reload|sync/, 'Refresh'], [/check|done/, 'Done'],
        [/left$/, 'Previous'], [/right$/, 'Next'], [/link/, 'Link']
    ];
    function text(node) { return node ? $.trim(node.textContent).replace(/\s+/g, ' ').slice(0, 80) : ''; }
    // The first words in the same table row: "Edit Steel Bottle" instead of thirty times "Edit"
    function row(node) {
        var found = '';
        $(node).closest('tr').children('td, th').each(function () {
            var words = text(this);
            if (!found && /[^\d\s.,#-]/.test(words) && !this.contains(node)) { found = words; }
        });
        return found;
    }
    function named(node) {
        return node.getAttribute('aria-label') || node.getAttribute('aria-labelledby') || node.title || text(node) || node.querySelector('img[alt]:not([alt=""]), img[aria-label]');
    }
    function fromIcon(node) {
        var icon = node.querySelector('i, span[class], svg'), names = ((icon && icon.getAttribute('class')) || '') + ' ' + (node.getAttribute('class') || ''), found = '';
        names.split(/\s+/).forEach(function (name) {
            if (/^(btn|table-action|waves|pull|text)/.test(name)) { return; }
            icons.forEach(function (pair) { if (!found && pair[0].test(name)) { found = pair[1]; } });
        });
        return found;
    }
    function heading(node) {
        var box = $(node).closest('.form-group, .row, td, .panel, .card-box');
        var words = text($(node).prevAll('label, p, strong, b, span').get(0)) || text($(node).closest('.form-group').find('label').get(0));
        if (!words && $(node).closest('td').length) {
            words = text($(node).closest('table').find('thead th').get($(node).closest('td').index())) || text($(node).closest('td').prevAll('td, th').get(0));
        }
        words = words || text($(node).parent().prevAll().filter('label, p, div').get(0)) || text(box.find('label').get(0));
        return words || (node.name || node.id || 'Field').replace(/[\[\]_-]+/g, ' ').replace(/^\s+|\s+$/g, '');
    }
    // Works in short turns, so long lists don't hold the page up
    var jobs = [], busy = false;
    function turn() {
        var until = Date.now() + 10;
        while (jobs.length && Date.now() < until) {
            var job = jobs[0];
            if (job.at < job.nodes.length) { job.work(job.nodes[job.at++]); } else { jobs.shift(); }
        }
        busy = jobs.length > 0;
        if (busy) { setTimeout(turn); }
    }
    function each(root, selector, work) {
        var nodes = Array.prototype.slice.call(root.querySelectorAll(selector));
        if (root.matches && root.matches(selector)) { nodes.unshift(root); }
        if (!nodes.length) { return; }
        jobs.push({ nodes: nodes, work: work, at: 0 });
        if (!busy) { busy = true; setTimeout(turn); }
    }
    function apply(root) {
        // Not as alt: a picture whose file is missing would then show as a line of text and move its table
        each(root, 'img:not([alt]):not([aria-label])', function (image) { image.setAttribute('aria-label', row(image) || 'Picture'); });
        // Links without an address that act when clicked: reachable and named like buttons
        each(root, 'a:not([href]):not([role])', function (node) {
            if (node.hasAttribute('onclick') || node.querySelector('[onclick]')) { node.setAttribute('role', 'button'); node.tabIndex = 0; }
        });
        // The closed menu and, on phones, tabs show only icons: their words are hidden
        each(root, '#sidebar-menu > ul > li > a:not([aria-label]), .nav-tabs > li > a:not([aria-label]), .nav-pills > li > a:not([aria-label])', function (node) { if (text(node)) { node.setAttribute('aria-label', text(node)); } });
        // Empty frames that charts add to follow their size
        each(root, 'iframe:not([title]):not([aria-label])', function (frame) {
            if (/hidden-iframe/.test(frame.className)) { frame.tabIndex = -1; frame.setAttribute('aria-hidden', 'true'); }
            frame.title = /hidden-iframe/.test(frame.className) ? 'Chart size' : 'Embedded page';
        });
        each(root, 'a, button, [role=button]', function (node) {
            if (node.tagName === 'A' && !node.hasAttribute('href') && !node.hasAttribute('role')) { return; }
            var href = node.getAttribute('href');
            if (node.tagName === 'A' && !node.hasAttribute('role') && (href === '' || /^javascript:/i.test(href || ''))) { node.setAttribute('role', 'button'); }
            if (named(node)) { return; }
            var name = node.getAttribute('data-original-title') || fromIcon(node) || (node.tagName === 'A' ? 'Open' : 'Button'), of = row(node);
            node.setAttribute('aria-label', of ? name + ' ' + of : name);
        });
        each(root, 'input:not([type=hidden]):not([type=submit]):not([type=button]), select, textarea', function (field) {
            if (field.title || field.getAttribute('aria-label') || field.getAttribute('aria-labelledby')) { return; }
            if (field.labels && Array.prototype.some.call(field.labels, function (label) { return text(label); })) { return; }
            field.setAttribute('aria-label', field.placeholder || heading(field));
        });
        // Select2 boxes point to their chosen value, which is empty until something is chosen
        each(root, '.select2-selection[role=combobox]:not([aria-label])', function (node) {
            var field = $(node).closest('.select2-container').prevAll('select').get(0);
            if (!field) { return; }
            var label = field.labels && Array.prototype.filter.call(field.labels, text)[0];
            node.setAttribute('aria-label', field.getAttribute('aria-label') || text(label) || heading(field));
        });
    }
    apply(document.body);
    var waiting = [];
    new MutationObserver(function (changes) {
        changes.forEach(function (change) {
            Array.prototype.forEach.call(change.addedNodes, function (node) { if (node.nodeType === 1) { waiting.push(node); } });
        });
        if (waiting.length) { var nodes = waiting; waiting = []; nodes.forEach(function (node) { if (node.isConnected) { apply(node); } }); }
    }).observe(document.body, { childList: true, subtree: true });
    // Links that work as buttons answer the keyboard like one
    $(document).on('keydown', 'a[role=button]', function (event) {
        if (event.key === ' ' || (event.key === 'Enter' && !this.hasAttribute('href'))) {
            event.preventDefault();
            (this.hasAttribute('onclick') || this.hasAttribute('href') ? this : this.querySelector('[onclick]') || this).click();
        }
    });
})(jQuery);
