(function () {
    'use strict';

    function parts(control) {
        var field = control.closest('[data-aiboost-image]');
        return field === null ? null : {
            input: field.querySelector('input'),
            remove: field.querySelector('[data-aiboost-image-remove]'),
            preview: field.querySelector('[data-aiboost-image-preview]')
        };
    }

    function show(field, address) {
        field.input.value = address;
        field.input.dispatchEvent(new Event('change', { bubbles: true }));
        field.preview.src = address;
        field.preview.hidden = address === '';
        field.remove.hidden = address === '';
        field.remove.style.display = address === '' ? 'none' : '';
    }

    document.addEventListener('click', function (event) {
        var select = event.target.closest('[data-aiboost-image-select]');
        var remove = event.target.closest('[data-aiboost-image-remove]');
        var field = parts(select || remove || event.target);
        if (field === null || (select === null && remove === null)) {
            return;
        }
        event.preventDefault();
        if (remove !== null) {
            show(field, '');
            return;
        }
        if (!window.wp || !window.wp.media) {
            return;
        }
        var frame = window.wp.media({
            title: select.getAttribute('data-title'),
            button: { text: select.getAttribute('data-title') },
            library: { type: 'image' },
            multiple: false
        });
        frame.on('select', function () {
            var chosen = frame.state().get('selection').first();
            if (chosen) {
                show(field, String(chosen.get('url') || ''));
            }
        });
        frame.open();
    });
}());
