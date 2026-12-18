(function () {
    'use strict';
    function start() {
        var root = document.querySelector('.hh-admin');
        if (!root) { return; }
        function when(select, name, match, required) {
            var control = root.querySelector('#hh-' + select);
            var row = root.querySelector('[data-hh-field="' + name + '"]');
            if (!control || !row) { return; }
            var input = row.querySelector('input, textarea');
            function refresh() {
                var visible = control.value === match;
                row.hidden = !visible;
                if (required) {
                    input.disabled = !visible;
                    input.required = visible;
                    root.querySelector('#hh-note').required = control.value === 'text';
                }
            }
            control.addEventListener('change', refresh);
            refresh();
        }
        when('day_mode', 'intervals', 'custom', true);
        when('frequency', 'frequency_hours', 'custom', false);
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); }
    else { start(); }
}());
