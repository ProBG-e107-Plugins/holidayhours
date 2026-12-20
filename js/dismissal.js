/* Write a dismissal only after the visitor closes the modal. */
(function (root, factory) {
    'use strict';
    if (typeof module === 'object' && module.exports) { module.exports = factory(); }
    else { root.ProBGHolidayHoursDismissal = factory(root); }
}(typeof window !== 'undefined' ? window : this, function (browser) {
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
    function matches(c, stored, now) {
        var value = String(stored || '').split('.');
        if (value.length !== 3 || !/^\d+$/.test(value[0]) || !/^\d+$/.test(value[1])) { return false; }
        return Number(value[0]) === revision(c) && now < Number(value[1]) && value[2] === c.mode;
    }
    function suppressed(c, cookie, now) {
        if (!config(c) || c.mode === 'always' || now >= c.end) { return false; }
        if (browser && c.mode === 'session') {
            try {
                if (matches(c, browser.sessionStorage.getItem(key(c)), now)) { return true; }
            } catch (e) { /* Session storage may be unavailable. Still check the cookie. */ }
        }
        var name = key(c) + '=';
        return String(cookie || '').split(';').some(function (entry) {
            entry = entry.trim();
            return entry.indexOf(name) === 0 && matches(c, entry.slice(name.length), now);
        });
    }
    function token(c, expires) { return revision(c) + '.' + expires + '.' + c.mode; }
    function build(c, now, secure) {
        if (!config(c) || c.mode === 'always' || !Number.isSafeInteger(now) || now >= c.end) { return null; }
        var seconds = c.mode === 'day' ? 86400 : c.mode === 'week' ? 604800 : c.mode === 'custom' ? c.hours * 3600 : c.end - now;
        var expires = Math.min(c.end, now + seconds);
        var cookie = key(c) + '=' + token(c, expires) + '; Path=/; SameSite=Lax';
        if (c.mode !== 'session') { cookie += '; Max-Age=' + (expires - now); }
        return cookie + (secure ? '; Secure' : '');
    }
    function remember(c, doc, now, secure) {
        var cookie = build(c, now, secure);
        if (!cookie) { return false; }
        // A session cookie shares the preference across tabs. Keep the current
        // tab working even if the cookie disappears during the next navigation.
        if (browser && c.mode === 'session') {
            try { browser.sessionStorage.setItem(key(c), token(c, c.end)); }
            catch (e) { /* Storage access or quota can fail independently of cookies. */ }
        }
        var cookies = '';
        try { doc.cookie = cookie; cookies = doc.cookie; }
        catch (e) { /* The tab's preference may still be available. */ }
        return suppressed(c, cookies, now);
    }
    return { build: build, suppressed: suppressed, remember: remember };
}));
