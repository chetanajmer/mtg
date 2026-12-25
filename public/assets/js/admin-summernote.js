/*
 * Starts each Summernote editor when it comes near the screen: ten of them at once held long forms up for seconds.
 * An editor that a script or the form needs earlier starts right then.
 */
(function ($) {
    var real = $.fn.summernote;
    if (!real || !window.IntersectionObserver) { return; }
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) { if (entry.isIntersecting) { start(entry.target); } });
    }, { rootMargin: '300px' });
    function start(element) {
        var options = $.data(element, 'summernoteWaiting');
        if (!options) { return; }
        observer.unobserve(element);
        $.removeData(element, 'summernoteWaiting');
        real.apply($(element), options);
    }
    $.fn.summernote = function (first) {
        if (typeof first === 'string') {
            this.each(function () { start(this); });
            return real.apply(this, arguments);
        }
        var options = Array.prototype.slice.call(arguments);
        return this.each(function () {
            if ($(this).data('summernote')) { return; }
            $.data(this, 'summernoteWaiting', options);
            observer.observe(this);
        });
    };
    $.extend($.fn.summernote, real);
    $(document).on('submit', 'form', function () { $(this).find('*').each(function () { start(this); }); });
})(jQuery);
