document.addEventListener('DOMContentLoaded', function () {
    document.body.classList.add('is-loaded');

    var revealItems = document.querySelectorAll('[data-reveal]');
    if ('IntersectionObserver' in window && revealItems.length > 0) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('revealed');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.16 });

        revealItems.forEach(function (item) {
            observer.observe(item);
        });
    } else {
        revealItems.forEach(function (item) {
            item.classList.add('revealed');
        });
    }

    var links = document.querySelectorAll('a[href]');
    links.forEach(function (link) {
        var href = link.getAttribute('href') || '';
        if (
            href === '' ||
            href.startsWith('#') ||
            href.startsWith('mailto:') ||
            href.startsWith('tel:') ||
            link.target === '_blank' ||
            link.hasAttribute('download')
        ) {
            return;
        }

        link.addEventListener('click', function () {
            document.body.classList.add('is-transitioning');
        });
    });
});

window.addEventListener('pageshow', function () {
    document.body.classList.remove('is-transitioning');
});
