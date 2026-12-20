'use strict';
const assert = require('node:assert/strict');
const d = require('../js/dismissal');
const now=1000, c={id:1,revision:2,language:'Bulgarian',end:now+1000000,mode:'session'};
let s=d.build(c,now,true);
assert.match(s,/^probg_holidayhours_1_lang_bulgarian=2\./);
assert.ok(!s.includes('Max-Age'));
assert.ok(s.includes('Secure') && s.includes('SameSite=Lax'));
assert.ok(d.suppressed(c,s,now));
assert.ok(!d.suppressed({...c,revision:3},s,now));
assert.ok(!d.suppressed({...c,language:'English'},s,now));
assert.ok(!d.suppressed(c,s,c.end));
assert.equal(d.build({...c,mode:'always'},now,false),null);
assert.match(d.build({...c,mode:'day'},now,false),/Max-Age=86400/);
assert.match(d.build({...c,mode:'week'},now,false),/Max-Age=604800/);
assert.match(d.build({...c,mode:'custom',hours:2,end:now+300},now,false),/Max-Age=300/);
assert.match(d.build({...c,mode:'notice'},now,false),/Max-Age=1000000/);
let stable={...c,reopenOnRevision:false,perLanguage:false};
assert.ok(d.suppressed({...stable,revision:3,language:'English'},d.build(stable,now,false),now));
assert.equal(d.build({...c,mode:'custom',hours:0},now,false),null);
assert.equal(d.build({...c,language:'bad;name'},now,false),null);
assert.ok(!d.suppressed(c,'probg_holidayhours_1_lang_bulgarian=2.invalid.session',now));
assert.ok(!d.remember(c,{set cookie(v){throw Error('blocked');}},now,false));

// Exercise the browser export with the same tab store across script reloads.
const script = require('node:fs').readFileSync(require.resolve('../js/dismissal'), 'utf8');
function loadPolicy(window) {
    require('node:vm').runInNewContext(script,{window});
    return window.ProBGHolidayHoursDismissal;
}
const values = new Map();
const tab = {sessionStorage:{
    getItem:k=>values.get(k) || null,
    setItem:(k,v)=>values.set(k,v)
}};
const blocked = {set cookie(v){throw Error('unavailable');}};
assert.equal(loadPolicy(tab).suppressed(c,'',now),false);
assert.equal(values.size,0);
assert.ok(loadPolicy(tab).remember(c,blocked,now,true));
const afterReload = loadPolicy(tab);
assert.ok(afterReload.suppressed(c,'',now+1));
for (const change of [{revision:3},{id:2},{language:'English'},{mode:'always'},{mode:'day'}]) {
    assert.ok(!afterReload.suppressed({...c,...change},'',now+1));
}
assert.ok(!afterReload.suppressed(c,'',c.end));
assert.ok(!afterReload.suppressed({...c,end:c.end+500},'',c.end));
assert.ok(!afterReload.remember({...c,mode:'always'},blocked,now,true));
assert.ok(!afterReload.remember({...c,mode:'week'},blocked,now,true));
assert.equal(values.size,1);
assert.ok(afterReload.remember(stable,blocked,now,true));
assert.ok(afterReload.suppressed({...stable,revision:8,language:'English'},'',now+5));
const limited = loadPolicy({get sessionStorage(){throw Error('unavailable');}});
assert.ok(limited.remember(c,{},now,true));
assert.ok(limited.suppressed(c,s,now+1));
assert.ok(!limited.remember(c,blocked,now,true));
assert.ok(!loadPolicy({sessionStorage:{getItem:()=>null}}).suppressed(c,'',now+1));
console.log('Dismissal policy checks passed');
