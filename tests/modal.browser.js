'use strict';
// Test the actual browser controller against a disposable local HTTP fixture.
const assert=require('node:assert/strict');
const http=require('node:http');
const fs=require('node:fs');
const path=require('node:path');
const {chromium}=require('playwright');
const root=path.resolve(__dirname,'..');
const baseNow=()=>Math.floor(Date.now()/1000);
const sample=()=>({
    notice:{id:5,revision:1,start:baseNow()-60,end:baseNow()+3600,language:'Bulgarian',
        title:'Празнично работно време',intro:'<img src=x onerror=alert(1)>',outro:'Весели празници!',button:'Разбрах',
        locations:[{title:'Магазин София',days:[{date:'2026-12-24',mode:'custom',note:'',intervals:[['09:00','12:00'],['13:00','18:00']]},{date:'2026-12-25',mode:'closed',note:'',intervals:[]}]}]},
    requestedLanguage:'Bulgarian',serverNow:baseNow(),settings:{enabled:1,frequency:'session',frequency_hours:24,dismissal_per_language:1,reopen_on_revision:1,delay_seconds:0,modal_width:640,modal_background:'#ffffff',modal_text:'#1f2937',button_background:'#1d4ed8',button_text:'#ffffff'},
    labels:{title:'Празнично работно време',close:'Затвори',ok:'Разбрах',closed:'Неработен ден',normal:'Стандартно работно време'}
});
let payload=sample(), calls=0;
const assets={'/modal.js':'js/modal.js','/dismissal.js':'js/dismissal.js','/modal.css':'css/modal.css','/icons.svg':'images/icons.svg'};
const server=http.createServer((req,res)=>{
    const u=new URL(req.url,'http://localhost');
    if(u.pathname==='/public.php'){
        calls++;
        assert.equal(u.searchParams.get('hh_language'),'Bulgarian');
        res.writeHead(200,{'Content-Type':'application/json','Cache-Control':'no-store'});
        res.end(JSON.stringify({...payload,serverNow:baseNow()}));return;
    }
    if(assets[u.pathname]){
        const type=u.pathname.endsWith('.js')?'application/javascript':u.pathname.endsWith('.css')?'text/css':'image/svg+xml';
        res.writeHead(200,{'Content-Type':type});res.end(fs.readFileSync(path.join(root,assets[u.pathname])));return;
    }
    res.writeHead(200,{'Content-Type':'text/html; charset=utf-8'});
    res.end('<!doctype html><html lang="bg"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="/modal.css"><main><button id="outside">Друг бутон</button><button data-probg-hh-open hidden></button></main><script>window.ProBGHolidayHoursConfig={endpoint:"/public.php",sprite:"/icons.svg",language:"Bulgarian"}</script><script src="/dismissal.js"></script><script src="/modal.js"></script></html>');
});
(async()=>{
    await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
    const url='http://127.0.0.1:'+server.address().port;
    let browser;
    try {
        browser=await chromium.launch(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH,args:['--no-sandbox']}: {});
        const context=await browser.newContext({viewport:{width:390,height:844},isMobile:true,hasTouch:true});
        const page=await context.newPage();
        const errors=[];page.on('pageerror',e=>errors.push(e.message));
        await page.goto(url);
        const dialog=page.getByRole('dialog');
        await dialog.waitFor();
        async function checkPanelFocus(panel) {
            assert.ok(await panel.evaluate(el=>document.activeElement===el),'Focus starts on the dialog');
            assert.equal(await panel.evaluate(el=>getComputedStyle(el).outlineStyle),'none','No outer focus ring');
        }
        await checkPanelFocus(dialog);
        assert.equal(await dialog.getByRole('heading',{name:'Празнично работно време'}).count(),1);
        assert.equal(await dialog.locator('img').count(),0,'Text input never becomes HTML');
        assert.equal(await dialog.locator('time').count(),2);
        assert.ok(await dialog.getByText('09:00 – 12:00, 13:00 – 18:00').isVisible());
        assert.equal(await page.locator('main').getAttribute('inert'),'');
        const bounds=await dialog.boundingBox();
        assert.ok(bounds.width<=390&&bounds.x>=0&&bounds.y>=0,'Modal fits mobile viewport');
        assert.equal((await context.cookies()).length,0,'No cookie before dismissal');
        assert.equal(await page.evaluate(()=>sessionStorage.length),0,'Opening alone does not save a preference');
        await page.keyboard.press('Shift+Tab');
        assert.equal(await page.evaluate(()=>document.activeElement.textContent),'Разбрах');
        assert.equal(await page.evaluate(()=>getComputedStyle(document.activeElement).outlineStyle),'solid');
        await page.keyboard.press('Tab');
        assert.equal(await page.evaluate(()=>document.activeElement.getAttribute('aria-label')),'Затвори');
        assert.equal(await page.evaluate(()=>getComputedStyle(document.activeElement).outlineStyle),'solid');
        // A cookie banner may be injected after the modal opens and sit above it.
        await page.evaluate(()=>{
            const accept=document.createElement('button');
            accept.id='cookie-accept';accept.textContent='Приемам бисквитките';
            accept.style.cssText='position:fixed;top:0;left:0;z-index:20001';
            accept.addEventListener('click',()=>{
                document.cookie='fixture_cookie_consent=accepted; Path=/';
                accept.remove();
            });
            document.body.appendChild(accept);
        });
        await page.locator('#cookie-accept').click();
        assert.ok((await context.cookies()).some(c=>c.name==='fixture_cookie_consent'),'Cookie banner actually accepted');
        assert.ok(await dialog.isVisible(),'Accepting cookies must not close the announcement');
        // Clicking the dimmed backdrop must not dismiss the announcement either.
        await page.locator('.probg-hh-overlay').click({position:{x:2,y:2}});
        assert.ok(await dialog.isVisible(),'Backdrop click must not close the announcement');
        await page.keyboard.press('Escape');
        assert.ok(await dialog.isVisible(),'Escape must not close the announcement');
        assert.ok(!(await context.cookies()).some(c=>c.name.startsWith('probg_holidayhours_')),'Outside interactions must not store a dismissal cookie');
        assert.equal(await page.evaluate(()=>sessionStorage.length),0,'Outside interactions must not store a session dismissal');
        await page.reload();await dialog.waitFor();
        await context.clearCookies();
        // Keyboard activation of an explicit close button remains accessible.
        await dialog.getByRole('button',{name:'Затвори'}).focus();
        await page.keyboard.press('Enter');
        await dialog.waitFor({state:'detached'});
        assert.equal(await page.locator('main').getAttribute('inert'),null);
        const saved=(await context.cookies()).find(c=>c.name==='probg_holidayhours_5_lang_bulgarian');
        assert.ok(saved&&saved.expires===-1&&saved.sameSite==='Lax'&&saved.path==='/'&&!saved.httpOnly,'Session dismissal cookie');
        async function expectSuppressed(target, message) {
            const before=calls;
            await target.reload();
            await target.locator('[data-probg-hh-open]').waitFor();
            await target.waitForLoadState('networkidle');
            assert.equal(calls-before,1,'No automatic second request after dismissal');
            assert.equal(await target.getByRole('dialog').count(),0,message);
        }
        await expectSuppressed(page,'Automatic opening suppressed');
        const other=await context.newPage();
        await other.goto(url,{waitUntil:'networkidle'});
        assert.equal(await other.getByRole('dialog').count(),0,'Session cookie also covers an independent tab');
        await other.close();
        await context.clearCookies();
        await expectSuppressed(page,'Close button remains effective when cookies disappear');
        await page.locator('[data-probg-hh-open]').click();await dialog.waitFor();
        await dialog.getByRole('button',{name:'Разбрах'}).click();await dialog.waitFor({state:'detached'});
        assert.equal(await page.evaluate(()=>document.activeElement.hasAttribute('data-probg-hh-open')),true,'Restores manual trigger focus');
        await context.clearCookies();
        await expectSuppressed(page,'Confirmation remains effective after reload');
        payload.notice.revision=2;
        await page.reload();await dialog.waitFor();
        await dialog.getByRole('button',{name:'Затвори'}).click();await dialog.waitFor({state:'detached'});
        await context.clearCookies();
        await expectSuppressed(page,'Close button remembers the updated revision');
        const fresh=await browser.newContext();
        const visitor=await fresh.newPage();
        await visitor.goto(url);await visitor.getByRole('dialog').waitFor();
        await checkPanelFocus(visitor.getByRole('dialog'));
        await fresh.close();
        payload.settings.frequency='always';
        await page.reload();await dialog.waitFor();
        await dialog.getByRole('button',{name:'Затвори'}).click();await dialog.waitFor({state:'detached'});
        assert.equal((await context.cookies()).length,0,'Always mode creates no cookie');
        payload.notice.showHours=false;
        payload.notice.locations=[];
        await page.reload();await dialog.waitFor();
        assert.equal(await dialog.locator('.probg-hh-location,time').count(),0,'Text-only has no calendar');
        assert.equal(await dialog.locator('.probg-hh-intro').textContent(),payload.notice.intro);
        assert.equal(await dialog.locator('.probg-hh-outro').textContent(),payload.notice.outro);
        await dialog.getByRole('button',{name:'Разбрах'}).click();await dialog.waitFor({state:'detached'});
        await page.locator('[data-probg-hh-open]').click();await dialog.waitFor();
        assert.equal(await dialog.locator('time').count(),0);
        await dialog.getByRole('button',{name:'Разбрах'}).click();await dialog.waitFor({state:'detached'});
        // Change eligibility between the initial load and the delayed open.
        payload=sample();payload.settings.delay_seconds=1;
        await page.reload();await page.locator('[data-probg-hh-open]').waitFor();
        payload={notice:null};
        await page.locator('[data-probg-hh-open]').waitFor({state:'hidden',timeout:4000});
        assert.equal(await dialog.count(),0,'Fresh endpoint response prevents stale modal');
        assert.ok(calls>=10);
        assert.deepEqual(errors,[]);
        console.log('Chromium modal checks passed');
        const views = JSON.parse(require('node:child_process').execFileSync('php',[path.join(root,'tests/admin.php'),'--json'],{encoding:'utf8'}));
        const admin = await context.newPage();
        admin.on('pageerror', e => errors.push(e.message));
        await admin.route('**/admin_config.php', route => route.fulfill({contentType:'text/html',body:'<!doctype html>'}));
        await admin.goto(url + '/admin_config.php');
        await admin.route('**/public.php?hh_check=1&hh_language=Bulgarian', route =>
            route.fulfill({json:{checks:[{reason:'location',id:5,language:'Bulgarian'}],serverUTC:'2026-12-20 10:00:00'}}));
        for (const viewport of [{width:390,height:844},{width:1366,height:768}]) {
            await admin.setViewportSize(viewport);
            for (const key of ['main/list','main/create','main/edit','locations/list','schedule/list','schedule/edit','settings/prefs']) {
                await admin.setContent('<!doctype html><meta name="viewport" content="width=device-width, initial-scale=1">'+views[key]);
                await admin.addStyleTag({path:path.join(root,'css/admin.css')});
                await admin.addScriptTag({path:path.join(root,'js/admin.js')});
                if(key==='main/list') {
                    await admin.locator('[data-hh-check]').click();
                    await admin.getByText('Няма активен обект за това съобщение.', {exact:false}).waitFor();
                    assert.ok((await admin.locator('[data-hh-result]').textContent()).includes('#5 Bulgarian'));
                }
                if(key==='main/edit'||key==='main/create') {
                    const locations=admin.locator('[data-hh-locations]');
                    assert.ok(await locations.isVisible());
                    await admin.selectOption('#hh-show_hours','0');
                    assert.ok(await locations.isHidden());
                    if(key==='main/create') assert.equal(await admin.locator('[data-hh-save]').textContent(),'Запазване на съобщението');
                    await admin.selectOption('#hh-show_hours','1');
                    assert.ok(await locations.isVisible());
                    if(key==='main/edit') assert.equal(await locations.locator('input:checked').count(),2);
                }
                if(key==='schedule/edit') {
                    const hours=admin.locator('#hh-intervals');
                    assert.ok(await hours.isVisible());
                    await admin.selectOption('#hh-day_mode','text');
                    assert.ok(await hours.isHidden() && await hours.isDisabled());
                    assert.ok(await admin.locator('#hh-note').evaluate(el=>el.required));
                    await admin.selectOption('#hh-day_mode','custom');
                    assert.equal(await hours.inputValue(),'09:00-18:00');
                }
                if(key==='settings/prefs') {
                    assert.ok(await admin.locator('#hh-frequency_hours').isHidden());
                    await admin.selectOption('#hh-frequency','custom');
                    assert.ok(await admin.locator('#hh-frequency_hours').isVisible());
                }
                assert.ok(await admin.evaluate(()=>document.documentElement.scrollWidth <= innerWidth+1),key+' fits '+viewport.width);
            }
        }
        assert.deepEqual(errors,[]);
        console.log('Admin screen browser checks passed');
    } finally { if(browser){await browser.close();}server.close(); }
})().catch(e=>{console.error(e);process.exitCode=1;});
