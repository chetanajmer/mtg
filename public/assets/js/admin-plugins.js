/*
 * Loads a plugin of the admin panel at the moment a page uses it, when the page didn't already link it.
 * window.adminPlugins is the list from App\Support\AdminAssets (see config/admin_assets.php).
 * Until then a plugin's function does nothing on an empty selection, like the real one.
 */
(function ($, groups) {
    function run(text, url) {
        var script = document.createElement('script');
        script.text = text + '\n//# sourceURL=' + url;
        document.head.appendChild(script).parentNode.removeChild(script);
    }

    function load(group, texts) {
        if (group.loaded) { return; }
        group.loaded = true;
        // The stand-ins go away first, so the plugin defines its own names
        group.fn.forEach(function (name) { if ($.fn[name] && $.fn[name].standIn) { delete $.fn[name]; } });
        group.globals.forEach(function (name) {
            var property = Object.getOwnPropertyDescriptor(window, name);
            if (property && property.get && property.get.standIn) { delete window[name]; }
        });
        group.urls.forEach(function (url, i) {
            if (texts) { run(texts[i], url); return; }
            // Waits for the file: the code that asked needs it on its next line
            var request = new XMLHttpRequest();
            request.open('GET', url, false);
            request.send();
            if (request.status !== 200) { return; }
            run(request.responseText, url);
        });
    }

    // Runs work(element) with those plugins when the element comes on the screen; the files don't hold the page up
    $.whenNear = function (selector, names, work) {
        var element = $(selector)[0];
        if (!element) { return; }
        function go() {
            Promise.all(groups.filter(function (group) { return names.indexOf(group.name) !== -1; }).map(function (group) {
                group.texts = group.texts || Promise.all(group.urls.map(function (url) {
                    return fetch(url).then(function (answer) { if (!answer.ok) { throw new Error(url); } return answer.text(); });
                }));
                return group.texts.then(function (texts) { load(group, texts); });
            })).then(function () { setTimeout(function () { work(element); }); });
        }
        if (!window.IntersectionObserver) { go(); return; }
        new IntersectionObserver(function (entries, observer) {
            if (entries.some(function (entry) { return entry.isIntersecting; })) { observer.disconnect(); go(); }
        }).observe(element);
    };

    groups.forEach(function (group) {
        group.fn.forEach(function (name) {
            if ($.fn[name]) { return; }
            $.fn[name] = function () {
                if (!this.length) { return this; }
                load(group);
                return $.fn[name].apply(this, arguments);
            };
            $.fn[name].standIn = true;
        });
        group.globals.forEach(function (name) {
            if (name in window) { return; }
            var get = function () { load(group); return window[name]; };
            get.standIn = true;
            Object.defineProperty(window, name, {
                configurable: true,
                get: get,
                set: function (value) { Object.defineProperty(window, name, { configurable: true, enumerable: true, writable: true, value: value }); }
            });
        });
    });
})(jQuery, window.adminPlugins || []);
