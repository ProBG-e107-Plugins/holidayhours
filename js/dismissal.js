/* Pure cookie policy. No cookie is written until the modal close handler calls remember. */
(function (root, factory) {
    'use strict';
    if (typeof module === 'object' && module.exports) { module.exports = factory(); }
    else { root.ProBGHolidayHoursDismissal = factory(); }
}(typeof window !== 'undefined' ? window : this, function () {
    'use strict';
    function config(c) {
        return c && Number.isSafeInteger(c.id) && c.id > 0 &&
            Number.isSafeInteger(c.revision) && c.revision > 0 &&
            typeof c.language === 'string' && /^[A-Za-z][A-Za-z0-9_]{0,62}$/.test(c.language) &&
            Number.isSafeInteger(c.end) && c.end > 0 &&
            ['always','session','day','week','custom','notice'].indexOf(c.mode) !== -1 &&
            (c.mode !== 'custom' || (Number.isSafeInteger(c.hours) && c.hours >= 1 && c.hours <= 8760));
    }
    function key(c) {
        return 'probg_holidayhours_' + c.id + '_' + (c.perLanguage === false ? 'all' : 'lang_' + c.language.toLowerCase());
    }
    function revision(c) { return c.reopenOnRevision === false ? 0 : c.revision; }
    function suppressed(c, cookie, now) {
        if (!config(c) || c.mode === 'always' || now >= c.end) { return false; }
        var name = key(c) + '=';
        return String(cookie || '').split(';').some(function (entry) {
            entry = entry.trim();
            if (entry.indexOf(name) !== 0) { return false; }
            var value = entry.slice(name.length).split('.');
            if (value.length !== 3 || !/^\d+$/.test(value[0]) || !/^\d+$/.test(value[1])) { return false; }
            return Number(value[0]) === revision(c) && now < Number(value[1]) && value[2] === c.mode;
        });
    }
    function build(c, now, secure) {
        if (!config(c) || c.mode === 'always' || !Number.isSafeInteger(now) || now >= c.end) { return null; }
        var seconds = c.mode === 'day' ? 86400 : c.mode === 'week' ? 604800 : c.mode === 'custom' ? c.hours * 3600 : c.end - now;
        var expires = Math.min(c.end, now + seconds);
        var cookie = key(c) + '=' + revision(c) + '.' + expires + '.' + c.mode + '; Path=/; SameSite=Lax';
        if (c.mode !== 'session') { cookie += '; Max-Age=' + (expires - now); }
        return cookie + (secure ? '; Secure' : '');
    }
    function remember(c, doc, now, secure) {
        var cookie = build(c, now, secure);
        if (!cookie) { return false; }
        try { doc.cookie = cookie; return suppressed(c, doc.cookie, now); }
        catch (e) { return false; }
    }
    return { build: build, suppressed: suppressed, remember: remember };
}));
