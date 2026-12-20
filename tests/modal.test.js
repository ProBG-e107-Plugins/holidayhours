'use strict';
const assert=require('node:assert/strict');
const modal=require('../js/modal');
const policy=require('../js/dismissal');
const payload={
    notice:{id:5,revision:3,start:100,end:200,language:'English',title:'Holiday hours',locations:[{}]},
    requestedLanguage:'Bulgarian',settings:{enabled:1,frequency:'session',frequency_hours:24,dismissal_per_language:1,reopen_on_revision:1},
    labels:{title:'Holiday hours'}
};
assert.ok(modal.eligible(payload,100));
const plain={...payload,notice:{...payload.notice,showHours:false,locations:[]}};
assert.ok(modal.eligible(plain,100));
assert.ok(!modal.eligible({...plain,notice:{...plain.notice,showHours:true}},100));
assert.ok(!modal.eligible({...plain,notice:{...plain.notice,showHours:0}},100));
assert.ok(!modal.eligible(plain,200));
assert.ok(!modal.eligible(payload,99));
assert.ok(!modal.eligible(payload,200));
assert.ok(!modal.eligible({...payload,settings:{...payload.settings,enabled:0}},150));
const config=modal.dismissalConfig(payload);
assert.equal(config.language,'Bulgarian','Requested language controls cookie scope, including fallback');
const cookie=policy.build(config,150,true);
assert.ok(!modal.shouldOpen(payload,150,cookie,policy,false));
assert.ok(modal.shouldOpen(payload,150,cookie,policy,true));
assert.ok(!modal.shouldOpen(payload,200,cookie,policy,true));
assert.ok(modal.shouldOpen({...payload,notice:{...payload.notice,revision:4}},150,cookie,policy,false));
assert.match(modal.dateLabel('2026-12-24','Bulgarian'),/^24\.12\.2026/);
console.log('Modal policy checks passed');
