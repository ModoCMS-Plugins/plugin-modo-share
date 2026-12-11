(function () {
    'use strict';

    function flash(button, text) {
        var node = button.querySelector('.modo-share__text');
        var original = node ? node.textContent : '';
        if (node) {
            node.textContent = text;
            window.setTimeout(function () {
                node.textContent = original;
            }, 1600);
        } else {
            button.setAttribute('title', text);
            window.setTimeout(function () {
                button.removeAttribute('title');
            }, 1600);
        }
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-modo-share-copy]');
        if (!button) {
            return;
        }
        event.preventDefault();
        var url = button.getAttribute('data-modo-share-copy') || '';
        if (!url) {
            return;
        }
        var text = button.getAttribute('aria-label') || 'Copy link';
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(function () {
                flash(button, text);
            }).catch(function () {});
            return;
        }
        var temporary = document.createElement('textarea');
        temporary.value = url;
        temporary.setAttribute('readonly', '');
        temporary.style.position = 'fixed';
        temporary.style.opacity = '0';
        document.body.appendChild(temporary);
        temporary.select();
        try {
            document.execCommand('copy');
            flash(button, text);
        } catch (error) {
            // Ignore; the URL is still visible in the page.
        }
        document.body.removeChild(temporary);
    });
})();
