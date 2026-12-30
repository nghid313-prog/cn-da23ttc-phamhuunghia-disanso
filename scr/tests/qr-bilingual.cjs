// Local integration tests: temporary QA fixtures are removed in finally.
const fs = require('node:fs');
const path = require('node:path');
const {spawn, execFileSync} = require('node:child_process');
const assert = require('node:assert/strict');
const base = 'http://127.0.0.1:8082/du_an_van_hoa/';
const output = path.resolve('_private_backups/qr-bilingual-20261218/qa');
fs.mkdirSync(output, {recursive:true});
const pause = ms => new Promise(r=>setTimeout(r,ms));
const docker = args => execFileSync('docker',args,{encoding:'utf8',windowsHide:true});
const cli = action => docker(['exec','heritage-web','php','/tmp/qr-bilingual-fixtures.php',action]);
const report = {checks:[],realEnglish:{},realVietnamese:{},exceptions:[],screens:[]};
const check = name => report.checks.push(name);
let browser,ws,fixtures,evaluate;
(async()=>{
 docker(['cp',path.resolve('tests/qr-bilingual-fixtures.php'),'heritage-web:/tmp/qr-bilingual-fixtures.php']);
 cli('setup');
 docker(['cp','heritage-web:/tmp/qr-bilingual-fixtures.json',path.join(output,'fixtures-private.json')]);
 fixtures=JSON.parse(fs.readFileSync(path.join(output,'fixtures-private.json'),'utf8'));
 browser=spawn('C:/Program Files/Google/Chrome/Application/chrome.exe',['--headless=new','--disable-gpu','--no-first-run','--no-default-browser-check',
  '--autoplay-policy=no-user-gesture-required','--remote-debugging-port=9241','--user-data-dir='+path.join(output,'chrome-profile'),'about:blank'],{windowsHide:true,stdio:'ignore'});
 let target;
 for(let n=0;n<60;n++){try{target=await(await fetch('http://127.0.0.1:9241/json/new?about:blank',{method:'PUT',signal:AbortSignal.timeout(1000)})).json();break;}catch{await pause(250)}}
 assert(target,'Chrome unavailable');
 ws=new WebSocket(target.webSocketDebuggerUrl);
 await new Promise((ok,bad)=>{ws.addEventListener('open',ok,{once:true});ws.addEventListener('error',bad,{once:true})});
 let seq=0; const pending=new Map();
 ws.addEventListener('message',e=>{const m=JSON.parse(e.data);if(m.id&&pending.has(m.id)){const p=pending.get(m.id);pending.delete(m.id);m.error?p.reject(Error(m.error.message)):p.resolve(m.result)}
  if(m.method==='Runtime.exceptionThrown')report.exceptions.push(m.params.exceptionDetails.exception?.description||m.params.exceptionDetails.text)});
 const call=(method,params={})=>new Promise((resolve,reject)=>{const id=++seq;pending.set(id,{resolve,reject});ws.send(JSON.stringify({id,method,params}))});
 const ev=async expression=>{const r=await call('Runtime.evaluate',{expression,awaitPromise:true,returnByValue:true,userGesture:true});if(r.exceptionDetails)throw Error(r.exceptionDetails.exception?.description||r.exceptionDetails.text);return r.result.value};
 evaluate=ev;
 const until=async(expression,ms=10000)=>{for(let n=0;n<ms/100;n++){if(await ev(expression))return;await pause(100)}throw Error('Timeout: '+expression)};
 await Promise.all(['Page.enable','Runtime.enable','Network.enable'].map(x=>call(x)));
 await call('Network.clearBrowserCookies');
 const nav=async page=>{await call('Page.navigate',{url:base+page});await until(`location.href===${JSON.stringify(base+page)} && document.readyState==='complete'`,20000);await pause(250)};
 const click=selector=>ev(`document.querySelector(${JSON.stringify(selector)}).click()`);
 const lang=code=>click(`[data-qr-language="${code}"]`);
 const status=()=>ev(`document.querySelector('[data-narration-status]')?.textContent`);
 const qr=kind=>'tra-cuu-qr.php?token='+fixtures.items[kind].token;
 const stats=()=>JSON.parse(cli('stats'));
 const screen=async(name,width)=>{
  await call('Emulation.setDeviceMetricsOverride',{width,height:width<500?844:1000,deviceScaleFactor:1,mobile:width<500});
  await pause(350);
  assert(await ev(`document.documentElement.scrollWidth<=${width}+1`),'horizontal overflow');
  const shot=await call('Page.captureScreenshot',{format:'png'});
  fs.writeFileSync(path.join(output,name+'.png'),Buffer.from(shot.data,'base64')); report.screens.push(name+'.png');
 };
 await nav(qr('translated'));
 await ev(`localStorage.removeItem('heritage.qr.language')`);
 await nav(qr('translated'));
 assert.equal(await ev('document.documentElement.lang'),'vi'); check('First visit defaults to Vietnamese');
 const initial=stats(); const originalUrl=await ev('location.href');
 await ev(`window.savedImage=document.querySelector('#qr-main-image');window.savedVideos=[...document.querySelectorAll('#qr-videos a, #qr-videos video')];window.savedVideoURLs=savedVideos.map(e=>e.href||e.src)`);
 for(let i=0;i<3;i++){await lang('en');await lang('vi')}
 assert.deepEqual(stats(),initial); assert.equal(await ev('location.href'),originalUrl); check('Six language switches leave URL, scan count and scan log unchanged');
 await lang('en');
 assert.equal(await ev(`document.querySelector('#qr-content h1').textContent`),'QR test material');
 assert(await ev(`document.querySelector('#qr-description').textContent.includes('This is the English test content.')`));
 assert(await ev(`savedImage===document.querySelector('#qr-main-image') && savedVideos.every((e,i)=>e===[...document.querySelectorAll('#qr-videos a,#qr-videos video')][i] && (e.href||e.src)===savedVideoURLs[i])`));
 check('English text, title and controls; same image and video DOM/URLs');
 await nav(qr('translated'));assert.equal(await ev('document.documentElement.lang'),'en');check('Language preference survives the next scan');
 await pause(1500);
 report.realEnglish.voices=await ev(`speechSynthesis.getVoices().map(v=>({name:v.name,lang:v.lang,local:v.localService}))`);
 report.realEnglish.status=await status();
 // Real short English utterance, before attempting any long material.
 report.realEnglish.shortTest=await ev(`new Promise(resolve=>{
   const voice=speechSynthesis.getVoices().find(v=>/^en(?:[-_]|$)/i.test(v.lang));
   if(!voice){resolve({result:'unavailable'});return;}
   const u=new SpeechSynthesisUtterance('Hello. Welcome to Di Sản Số.');u.voice=voice;u.lang=voice.lang;
   let started=false;const timer=setTimeout(()=>{speechSynthesis.cancel();resolve({result:'timeout',started})},12000);
   u.onstart=()=>{started=true};u.onend=()=>{clearTimeout(timer);resolve({result:'completed',started,lang:voice.lang,name:voice.name})};
   u.onerror=e=>{clearTimeout(timer);resolve({result:'error',error:e.error,started})};speechSynthesis.speak(u);
 })`);
 if(report.realEnglish.shortTest.result==='completed'){
  await ev(`window.actualEnglish=[];window.actualSpeak=speechSynthesis.speak.bind(speechSynthesis);speechSynthesis.speak=u=>{actualEnglish.push({text:u.text,lang:u.lang,voice:u.voice?.name});actualSpeak(u)}`);
  await click('[data-narration-play]');await until(`document.querySelector('[data-narration-status]').textContent.includes('Finished reading')`,20000);
  report.realEnglish.content=await ev('actualEnglish');
  assert(report.realEnglish.content.some(x=>x.text.includes('This is the English test content.')));
  await click('[data-narration-replay]');await until(`speechSynthesis.speaking`,5000);await lang('vi');
  assert.equal(await ev('speechSynthesis.speaking'),false);await lang('en');
  report.realEnglish.replayedAndStoppedOnLanguageSwitch=true;
 }
 await nav(qr('missing'));assert.equal(await ev(`document.querySelector('#qr-translation-missing').hidden`),false);
 assert.equal(await ev(`document.querySelector('#qr-content').textContent`),'');
 await click('[data-qr-back]');assert.equal(await ev('document.documentElement.lang'),'vi');check('Missing translation has clear English notice, no Vietnamese fallback, working return button');
 for(const kind of ['draft','restricted','revoked']){
  const response=await fetch(base+qr(kind));assert.equal(response.status,kind==='restricted'?403:kind==='revoked'?410:404);
  const html=await response.text();assert(!html.includes('This is the English test content.'));assert(!html.includes('QR test material'));
  const audio=await fetch(base+'api/qr/narration.php?token='+fixtures.items[kind].token,{method:'HEAD'});
  assert.equal(audio.status,kind==='restricted'?403:404);
 }
 check('Draft, restricted and revoked QR deny text and Vietnamese audio');
 assert.equal((await fetch(base+'api/qr/narration.php?token='+fixtures.items.translated.token+'&lang=en')).status,422);
 check('English is never sent to a Viettel Vietnamese voice');
 // Inspect a real pre-existing QR and the retained Vietnamese cache.
 const original=JSON.parse(fs.readFileSync(path.resolve('_private_backups/qr-bilingual-20261218/baseline.json'),'utf8'));
 const legacy=original.qr.find(r=>r.tu_lieu_id===15);
 await nav('tra-cuu-qr.php?token='+legacy.ma_qr_token);
 await lang('vi');
 const viHead=await fetch(base+'api/qr/narration.php?token='+legacy.ma_qr_token,{method:'HEAD'});
 report.realVietnamese={status:viHead.status,cache:viHead.headers.get('x-narration-cache'),calls:viHead.headers.get('x-narration-calls')};
 if(viHead.status===200){
  await click('[data-narration-play]');await until(`document.querySelector('[data-narration-status]').textContent.includes('Đang phát')`,15000);
  report.realVietnamese.played=true;
  await click('[data-narration-replay]');await until(`document.querySelector('[data-narration-status]').textContent.includes('Đang phát')`,15000);
  report.realVietnamese.replayed=true;
  await lang('en');report.realVietnamese.switchedWhilePlaying=true;
 }
 await screen('qr-desktop-en',1440);await screen('qr-mobile-en',390);await lang('vi');await screen('qr-mobile-vi',390);
 check('Existing QR opens the correct published material on desktop and mobile emulation');
 const current=stats();
 for(const r of original.qr){const now=current.qr.find(q=>q.id===r.id);assert(now);for(const key of ['tu_lieu_id','ma_qr_token','duong_dan_dich'])assert.equal(now[key],r[key])}
 check('All pre-existing QR identities, tokens and stored URLs retained');
 // Exercise the actual admin form and API on a temporary record.
 await call('Network.setCookie',{name:'heritage_session',value:fixtures.auth,url:base,httpOnly:true,sameSite:'Lax'});
 // api.js uses its own storage key; inspect it without copying any user token.
 const apiSource=await(await fetch(base+'js/api.js')).text();
 const key=apiSource.match(/TOKEN_KEY\s*:\s*['"]([^'"]+)['"]/)[1];
 await ev(`localStorage.setItem(${JSON.stringify(key)},${JSON.stringify(fixtures.auth)})`);
 await ev(`localStorage.setItem('heritage_user_info',JSON.stringify({id:${fixtures.user},vai_tro:'admin',ho_ten:'Temporary QR QA',cap_fpic_duoc_phep:'level_3_sacred'}))`);
 await nav('admin/them-tu-lieu.php?id='+fixtures.items.translated.id);
 await until(`document.querySelector('[name="ten_tu_lieu_en"]')?.value==='QR test material'`,20000);
 await until(`window.HeritageGallery && !HeritageGallery.busy`,15000);
 await ev(`(()=>{const f=document.getElementById('heritage-entry-form');f.elements.ten_tu_lieu_en.value='Updated English QR title';f.elements.gioi_thieu_en.value='Updated English text. This change is saved in the database.';f.elements.qr_en_dc_coverage_spatial.value='Test location';f.requestSubmit()})()`);
 await until(`document.getElementById('archive-action-status').textContent.includes('thành công')`,15000);
 await nav(qr('translated'));await lang('en');
 assert.equal(await ev(`document.querySelector('#qr-content h1').textContent`),'Updated English QR title');
 assert(await ev(`document.querySelector('#qr-description').textContent.includes('Updated English text.')`));
 const updatedHash=await ev(`JSON.parse(document.getElementById('qr-language-data').textContent).en.textHash`);
 check('Admin form loads, edits and persists English title, text and metadata to DB; QR displays new content');
 await screen('qr-edited-mobile',390);
 // Deterministic audio tests use explicit browser mocks, separately from real voice tests above.
 const stub=`(()=>{
  const synth=new EventTarget();window.qaSpeech={spoken:[],cancelled:0};
  synth.getVoices=()=>[{lang:'vi-VN',name:'Vietnamese test voice',voiceURI:'vi',localService:true},{lang:'en-US',name:'English test voice',voiceURI:'en',localService:true}];
  synth.cancel=()=>qaSpeech.cancelled++;synth.pause=()=>{};synth.resume=()=>{};
  synth.speak=u=>{qaSpeech.spoken.push({text:u.text,lang:u.lang,voice:u.voice.lang});qaSpeech.last=u;u.onstart?.()};
  Object.defineProperty(window,'speechSynthesis',{value:synth,configurable:true});
  Object.defineProperty(window,'SpeechSynthesisUtterance',{value:class{constructor(text){this.text=text}},configurable:true});
 })();`;
 const injection=await call('Page.addScriptToEvaluateOnNewDocument',{source:stub});
 await nav(qr('translated'));await lang('en');await click('[data-narration-play]');
 assert.equal(await ev('qaSpeech.spoken.length'),1);assert.equal(await ev('qaSpeech.spoken[0].lang'),'en-US');
 await ev('qaSpeech.last.onend()');
 assert(await ev(`qaSpeech.spoken[1].text.includes('Updated English text.')`));
 await click('[data-narration-pause]');assert.equal(await ev(`document.querySelector('[data-narration-play]').textContent`),'Resume');
 await click('[data-narration-play]');await click('[data-narration-replay]');
 assert(await ev(`qaSpeech.spoken.at(-1).text.startsWith('Updated English QR title')`));
 const cancels=await ev('qaSpeech.cancelled');
 await ev('window.oldOnend=qaSpeech.last.onend');await lang('vi');const spoken=await ev('qaSpeech.spoken.length');
 await ev('oldOnend()');assert.equal(await ev('qaSpeech.spoken.length'),spoken);assert((await ev('qaSpeech.cancelled'))>cancels);
 check('Simulated English voice: short check precedes content; correct en voice, pause/resume, replay, cancellation and stale callbacks');
 await nav('tra-cuu-qr.php?token='+legacy.ma_qr_token);await lang('en');
 const longText=await ev(`JSON.parse(document.getElementById('qr-language-data').textContent).en.text.replace(/\\s+/gu,' ').trim()`);
 await click('[data-narration-play]');
 await ev(`(()=>{for(let i=0;i<200 && !document.querySelector('[data-narration-status]').textContent.includes('Finished');i++)qaSpeech.last.onend()})()`);
 const longChunks=await ev(`qaSpeech.spoken.slice(1)`);
 assert(longChunks.length>3);assert(longChunks.every(x=>x.lang.startsWith('en')&&x.voice.startsWith('en')));
 assert.equal(longChunks.map(x=>x.text).join(' '),longText);
 check('Simulated full published English article: every chunk uses en and preserves all words in order');
 await call('Page.removeScriptToEvaluateOnNewDocument',{identifier:injection.identifier});
 const noVoice=await call('Page.addScriptToEvaluateOnNewDocument',{source:stub+`speechSynthesis.getVoices=()=>[{lang:'vi-VN',voiceURI:'vi',localService:true}];`});
 await nav(qr('translated'));await lang('en');
 assert(await ev(`document.querySelector('[data-narration-play]').disabled`));assert((await status()).includes('not available'));
 assert(await ev(`document.querySelector('#qr-description').textContent.includes('Updated English text.')`));
 check('Simulated device without English voices: readable text, disabled audio and explicit message');
 await call('Page.removeScriptToEvaluateOnNewDocument',{identifier:noVoice.identifier});
 await nav(qr('translated'));await lang('en');
 assert.equal(await ev(`JSON.parse(document.getElementById('qr-language-data').textContent).en.textHash`),updatedHash);
 // All public translations are stored, complete, and have English titles.
 for(const r of original.qr.filter((v,i,a)=>v.tu_lieu_id!==3&&a.findIndex(x=>x.tu_lieu_id===v.tu_lieu_id)===i)){
  const html=await(await fetch(base+'tra-cuu-qr.php?token='+r.ma_qr_token)).text();
  const data=JSON.parse(html.match(/<script id="qr-language-data" type="application\/json">([\s\S]*?)<\/script>/)[1]);
  assert(data.en.available);assert(data.en.title);assert(data.en.text);assert.notEqual(data.en.text,data.vi.text);
 }
 check('All seven published materials have complete stored English translations');
 assert.deepEqual(report.exceptions,[]);
 await call('Browser.close');
 console.log(JSON.stringify(report,null,2));
})().catch(async e=>{report.failure=e.stack;console.error(e.stack);try{report.failurePage=await evaluate(`({url:location.pathname,status:document.getElementById('archive-action-status')?.textContent,admin:document.getElementById('admin-status')?.textContent,narration:document.querySelector('[data-narration-status]')?.textContent,invalid:[...document.querySelectorAll(':invalid')].map(e=>e.name)})`);console.error(JSON.stringify(report.failurePage))}catch{}process.exitCode=1}).finally(()=>{
 try{if(fixtures)cli('cleanup')}catch(e){report.cleanupError=e.message;process.exitCode=1}
 try{if(ws)ws.close();if(browser)browser.kill()}catch{}
 try{fs.unlinkSync(path.join(output,'fixtures-private.json'))}catch{}
 fs.writeFileSync(path.join(output,'report.json'),JSON.stringify(report,null,2));
});
