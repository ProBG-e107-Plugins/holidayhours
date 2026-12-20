/* Accessible standalone modal; the endpoint, not cached page HTML, decides publication. */
(function (root, factory) {
    'use strict';
    if (typeof module === 'object' && module.exports) { module.exports = factory(); }
    else { factory().init(root); }
}(typeof window !== 'undefined' ? window : this, function () {
    'use strict';
    function eligible(payload, now) {
        var n = payload && payload.notice;
        return !!(n && payload.settings && payload.settings.enabled === 1 &&
            Number.isSafeInteger(n.id) && n.id > 0 && Number.isSafeInteger(n.revision) && n.revision > 0 &&
            Number.isSafeInteger(n.start) && Number.isSafeInteger(n.end) && n.start <= now && now < n.end &&
            typeof n.title === 'string' && Array.isArray(n.locations) &&
            (n.showHours === false || n.locations.length) && payload.labels);
    }
    function dismissalConfig(p) {
        return {id:p.notice.id,revision:p.notice.revision,end:p.notice.end,language:p.requestedLanguage,
            mode:p.settings.frequency,hours:p.settings.frequency_hours,perLanguage:p.settings.dismissal_per_language===1,
            reopenOnRevision:p.settings.reopen_on_revision===1};
    }
    function shouldOpen(p, now, cookie, policy, manual) {
        return eligible(p,now) && (manual || !policy.suppressed(dismissalConfig(p),cookie,now));
    }
    function languageCode(lang) { return {English:'en',Bulgarian:'bg'}[lang] || ''; }
    function dateLabel(date, lang) {
        var code=languageCode(lang);
        if (!code || !/^\d{4}-\d{2}-\d{2}$/.test(date)) { return date; }
        try { return new Intl.DateTimeFormat(code,{day:'2-digit',month:'2-digit',year:'numeric',timeZone:'UTC'}).format(new Date(date+'T00:00:00Z')); }
        catch(e) { return date; }
    }

    function init(w) {
        var doc=w.document, policy=w.ProBGHolidayHoursDismissal, cfg=w.ProBGHolidayHoursConfig;
        if (!doc || !cfg || !policy || typeof w.fetch!=='function' || w.__probgHolidayHoursStarted) { return; }
        w.__probgHolidayHoursStarted=true;
        var endpoint, sprite;
        try {
            endpoint=new URL(cfg.endpoint,w.location.href);
            sprite=new URL(cfg.sprite,w.location.href);
            if (endpoint.origin!==w.location.origin || sprite.origin!==w.location.origin) { return; }
            endpoint.searchParams.set('hh_language',cfg.language);
        } catch(e) { return; }
        var active=null, autoTimer=null, expiryTimer=null, generation=0, manuallyInvoked=false;
        function clock() { return w.performance && typeof w.performance.now==='function'?w.performance.now():Date.now(); }
        function now(p) { return p.serverNow+Math.floor(Math.max(0,clock()-p.receivedAt)/1000); }
        function cookie() { try { return doc.cookie; } catch(e) { return ''; } }
        function fetchCurrent() {
            var started=clock();
            return w.fetch(endpoint.href,{cache:'no-store',credentials:'same-origin',headers:{Accept:'application/json'}})
                .then(function(r){ return r.ok?r.json():null; })
                .then(function(p){
                    if (!p || p.requestedLanguage!==cfg.language || !Number.isSafeInteger(p.serverNow)) { return null; }
                    p.receivedAt=started;
                    return eligible(p,now(p))?p:null;
                }).catch(function(){ return null; });
        }
        function el(tag,cls,value) {
            var node=doc.createElement(tag);
            if(cls) { node.className=cls; }
            if(value!==undefined) { node.textContent=value; }
            return node;
        }
        function setTriggers(p) {
            var nodes=doc.querySelectorAll('[data-probg-hh-open]');
            for (var i=0;i<nodes.length;i++) {
                nodes[i].hidden=!p;
                nodes[i].textContent=p?p.labels.title:'';
                nodes[i].setAttribute('aria-haspopup','dialog');
            }
        }
        function endModal(remember) {
            if (!active) { return; }
            var state=active; active=null;
            w.clearTimeout(expiryTimer);
            if (remember) { policy.remember(dismissalConfig(state.payload),doc,now(state.payload),w.location.protocol==='https:'); }
            doc.removeEventListener('keydown',state.keydown,true);
            doc.removeEventListener('focusin',state.focusin,true);
            state.background.forEach(function(record){
                if(record.aria===null){record.node.removeAttribute('aria-hidden');}
                else{record.node.setAttribute('aria-hidden',record.aria);}
                if(record.inert===null){record.node.removeAttribute('inert');}
                else{record.node.setAttribute('inert',record.inert);}
            });
            doc.body.style.overflow=state.overflow;
            state.overlay.parentNode.removeChild(state.overlay);
            if (state.previous && doc.contains(state.previous) && !state.previous.hidden && state.previous.focus) { state.previous.focus(); }
        }
        function checkExpiry() {
            if (!active) { return; }
            var left=active.payload.notice.end-now(active.payload);
            if(left<=0){endModal(false);setTriggers(null);return;}
            expiryTimer=w.setTimeout(checkExpiry,Math.min(left*1000,2147483647));
        }
        function open(p,manual) {
            if (active || !shouldOpen(p,now(p),cookie(),policy,manual)) { return; }
            var n=p.notice,s=p.settings,labels=p.labels;
            var overlay=el('div','probg-hh-overlay');
            var panel=el('section','probg-hh-panel');
            panel.setAttribute('role','dialog');panel.setAttribute('aria-modal','true');
            panel.setAttribute('aria-labelledby','probg-hh-title');panel.tabIndex=-1;
            var lang=languageCode(n.language); if(lang){panel.lang=lang;}
            panel.style.setProperty('--hh-width',s.modal_width+'px');
            panel.style.setProperty('--hh-bg',s.modal_background);
            panel.style.setProperty('--hh-text',s.modal_text);
            panel.style.setProperty('--hh-button',s.button_background);
            panel.style.setProperty('--hh-button-text',s.button_text);
            var heading=el('div','probg-hh-heading');
            var title=el('h2','',n.title);title.id='probg-hh-title';
            var close=el('button','probg-hh-close');close.type='button';close.setAttribute('aria-label',labels.close);
            var svg=doc.createElementNS('http://www.w3.org/2000/svg','svg');
            svg.setAttribute('aria-hidden','true');svg.setAttribute('focusable','false');
            var use=doc.createElementNS('http://www.w3.org/2000/svg','use');use.setAttribute('href',sprite.href+'#close');
            use.setAttributeNS('http://www.w3.org/1999/xlink','xlink:href',sprite.href+'#close');
            svg.appendChild(use);close.appendChild(svg);heading.appendChild(title);heading.appendChild(close);panel.appendChild(heading);
            if(n.intro){panel.appendChild(el('p','probg-hh-intro',n.intro));}
            (n.showHours === false ? [] : n.locations).forEach(function(location){
                var section=el('section','probg-hh-location');
                section.appendChild(el('h3','',location.title));
                var days=el('ul','probg-hh-days');
                location.days.forEach(function(day){
                    var li=el('li','probg-hh-day'), time=el('time','',dateLabel(day.date,n.language));
                    time.dateTime=day.date;li.appendChild(time);
                    if(day.mode==='text'){li.appendChild(el('span','probg-hh-note',day.note));}
                    else {
                        var text=day.mode==='closed'?labels.closed:day.mode==='normal'?labels.normal:
                            day.intervals.map(function(range){return range.join(' – ');}).join(', ');
                        li.appendChild(el('span','',text));
                        if(day.note){li.appendChild(el('span','probg-hh-note',day.note));}
                    }
                    days.appendChild(li);
                });
                section.appendChild(days);panel.appendChild(section);
            });
            if(n.outro){panel.appendChild(el('p','probg-hh-outro',n.outro));}
            var confirm=el('button','probg-hh-confirm',n.button||labels.ok);confirm.type='button';panel.appendChild(confirm);
            overlay.appendChild(panel);
            function keydown(event){
                if(event.key==='Escape'){event.preventDefault();event.stopPropagation();endModal(true);}
                else if(event.key==='Tab'){
                    var first=close,last=confirm;
                    if(event.shiftKey && (doc.activeElement===first||doc.activeElement===panel||!panel.contains(doc.activeElement))){
                        event.preventDefault();last.focus();
                    }else if(!event.shiftKey && (doc.activeElement===last||!panel.contains(doc.activeElement))){
                        event.preventDefault();first.focus();
                    }
                }
            }
            function focusin(event){if(active && !panel.contains(event.target)){panel.focus();}}
            var previous=doc.activeElement, overflow=doc.body.style.overflow;
            active={payload:p,overlay:overlay,previous:previous,overflow:overflow,background:[],keydown:keydown,focusin:focusin};
            doc.body.appendChild(overlay);panel.focus();doc.body.style.overflow='hidden';
            for(var i=0;i<doc.body.children.length;i++){
                var child=doc.body.children[i];
                if(child===overlay||/^(SCRIPT|STYLE|LINK|NOSCRIPT)$/.test(child.tagName)){continue;}
                active.background.push({node:child,aria:child.getAttribute('aria-hidden'),inert:child.getAttribute('inert')});
                child.setAttribute('aria-hidden','true');child.setAttribute('inert','');
            }
            doc.addEventListener('keydown',keydown,true);doc.addEventListener('focusin',focusin,true);
            close.addEventListener('click',function(){endModal(true);});
            confirm.addEventListener('click',function(){endModal(true);});
            overlay.addEventListener('click',function(e){if(e.target===overlay){endModal(true);}});
            checkExpiry();
        }
        function manualOpen(e) {
            var target=e.target.closest && e.target.closest('[data-probg-hh-open]');
            if(!target||target.hidden||active){return;}
            e.preventDefault();manuallyInvoked=true;w.clearTimeout(autoTimer);
            var current=++generation;
            fetchCurrent().then(function(p){if(current!==generation){return;}setTriggers(p);if(p){open(p,true);}});
        }
        function load() {
            w.clearTimeout(autoTimer);
            var current=++generation;
            fetchCurrent().then(function(p){
                if(current!==generation){return;}
                setTriggers(p);
                if(!p||manuallyInvoked||!shouldOpen(p,now(p),cookie(),policy,false)){return;}
                // Re-fetch just before opening to respect edits, disabling and publication expiry.
                autoTimer=w.setTimeout(function(){
                    fetchCurrent().then(function(fresh){
                        if(current!==generation||manuallyInvoked){return;}
                        setTriggers(fresh);if(fresh){open(fresh,false);}
                    });
                },p.settings.delay_seconds*1000);
            });
        }
        function start() {
            doc.addEventListener('click',manualOpen);
            w.addEventListener('pageshow',function(event){
                if(event.persisted){endModal(false);manuallyInvoked=false;load();}
            });
            load();
        }
        if(doc.readyState==='loading'){doc.addEventListener('DOMContentLoaded',start);}
        else{start();}
    }
    return {eligible:eligible,dismissalConfig:dismissalConfig,shouldOpen:shouldOpen,dateLabel:dateLabel,init:init};
}));
