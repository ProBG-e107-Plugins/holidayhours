(function () {
    'use strict';
    function start() {
        var root = document.querySelector('.hh-admin');
        if (!root) { return; }
        var check = root.querySelector('[data-hh-check]');
        var output = root.querySelector('[data-hh-result]');
        if (check && output && window.fetch) {
            var messages = JSON.parse(check.getAttribute('data-hh-check'));
            check.addEventListener('click', function (event) {
                event.preventDefault();
                if (output.getAttribute('aria-busy') === 'true') { return; }
                output.setAttribute('aria-busy', 'true');
                output.textContent = '…';
                window.fetch(check.href, {credentials:'same-origin', cache:'no-store'})
                    .then(function (response) { return response.json(); })
                    .then(function (data) {
                        if (!Array.isArray(data.checks) || !data.checks.length) { throw new Error(); }
                        var lines = data.checks.map(function (item) {
                            return (item.id ? '#' + item.id + ' ' + item.language + ' · ' : '') +
                                (messages[item.reason] || messages.failed);
                        });
                        output.className = data.checks.some(function (item) { return item.reason === 'ready'; }) ?
                            'alert alert-success' : 'alert alert-warning';
                        output.textContent = lines.join(' / ') + ' (' + data.serverUTC + ' UTC)';
                    })
                    .catch(function () {
                        output.className = 'alert alert-danger';
                        output.textContent = messages.failed;
                    })
                    .then(function () { output.removeAttribute('aria-busy'); });
            });
        }
        var hours = root.querySelector('#hh-show_hours');
        var locations = root.querySelector('[data-hh-locations]');
        var save = root.querySelector('[data-hh-save]');
        function displayHours() {
            var show = hours.value === '1';
            locations.hidden = !show;
            locations.disabled = !show;
            if (save) { save.textContent = save.getAttribute(show ? 'data-hh-schedule' : 'data-hh-save'); }
        }
        if (hours && locations) {
            hours.addEventListener('change', displayHours);
            displayHours();
        }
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
