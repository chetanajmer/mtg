{{-- Hides links and forms this admin's role may not use, and says so when a button is refused.
     Only for convenience: the server checks every request (AdminPermission). --}}
@php($deniedUrls = \App\Services\AdminAccess::deniedUrls(session('admin_id')))
<script>
(function () {
    $(document).ajaxError(function (event, xhr) {
        if (xhr.status === 403 && xhr.responseJSON && xhr.responseJSON.message) {
            $.Notification.notify('error', 'top right', 'Not allowed ', xhr.responseJSON.message);
        }
    });

    var denied = @json($deniedUrls);
    if (!denied.GET.length && !denied.POST.length) { return; }
    var tests = {};
    Object.keys(denied).forEach(function (method) {
        tests[method] = denied[method].length ? new RegExp('^(?:' + denied[method].join('|') + ')$') : null;
    });
    function isDenied(method, address) {
        if (!tests[method] || !address) { return false; }
        var url;
        try { url = new URL(address, location.href); } catch (e) { return false; }
        return url.origin === location.origin && tests[method].test(decodeURI(url.pathname).replace(/^\/+|\/+$/g, ''));
    }
    function apply(root) {
        $(root).find('a[href]').addBack('a[href]').each(function () {
            var href = this.getAttribute('href');
            if (href.charAt(0) !== '#' && isDenied('GET', href)) { $(this).hide(); }
        });
        $(root).find('form').addBack('form').each(function () {
            var form = this;
            if (!form.hasAttribute('action') || !isDenied((form.getAttribute('method') || 'GET').toUpperCase(), form.getAttribute('action')) || form.hasAttribute('data-denied')) { return; }
            form.setAttribute('data-denied', '');
            // The page stays readable; only filling in and sending the form is taken away
            var fields = $(form).find('input:not([type=hidden]):not([type=submit]), select, textarea').prop('disabled', true);
            var buttons = $(form).find('button:not([type=button]), input[type=submit]').hide();
            if (fields.length) { $('<p class="text-muted" style="margin: 8px 0 0;">Your role can only view this.</p>').insertAfter(buttons.last()); }
            $(form).on('submit', function (e) { e.preventDefault(); });
        });
    }
    apply(document.body);
    new MutationObserver(function (changes) {
        changes.forEach(function (change) {
            change.addedNodes.forEach(function (node) { if (node.nodeType === 1) { apply(node); } });
        });
    }).observe(document.body, { childList: true, subtree: true });
})();
</script>
