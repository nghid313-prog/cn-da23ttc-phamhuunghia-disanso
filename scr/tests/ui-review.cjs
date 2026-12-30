// Browser regression check for the public reading experience. No records are created or edited.
const fs = require('node:fs');
const path = require('node:path');
const {spawn} = require('node:child_process');
const assert = require('node:assert/strict');
const base = 'http://127.0.0.1:8082/du_an_van_hoa/';
const before = process.argv.includes('--before');
const copyOnly = process.argv.includes('--copy-only');
const output = path.resolve('_private_backups/ui-review', copyOnly ? 'copy-check' : before ? 'before' : 'after');
fs.mkdirSync(output, {recursive:true});
const pause = ms => new Promise(r=>setTimeout(r,ms));
(async()=>{
 const browser = spawn('C:/Program Files/Google/Chrome/Application/chrome.exe', ['--headless=new','--mute-audio','--disable-gpu','--no-first-run','--no-default-browser-check','--remote-debugging-port=9237', '--user-data-dir='+path.resolve('_private_backups/ui-review/chrome-profile'),'about:blank'], {windowsHide:true,stdio:'ignore'});
 let ws;
 const report = {mode:copyOnly?'copy-check':before?'before':'after',screens:[],checks:[],exceptions:[]};
 try {
  let target;
  for(let n=0;n<60;n++) {try {target=await (await fetch('http://127.0.0.1:9237/json/new?about:blank',{method:'PUT',signal:AbortSignal.timeout(1000)})).json();break} catch {await pause(250)}}
  assert(target,'Chrome debugging endpoint unavailable');
  ws = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((ok,bad)=>{ws.addEventListener('open',ok,{once:true});ws.addEventListener('error',bad,{once:true})});
  let id=0;const pending=new Map();
  ws.addEventListener('message',e=>{const m=JSON.parse(e.data);if(m.id&&pending.has(m.id)){const p=pending.get(m.id);pending.delete(m.id);m.error?p.reject(Error(m.error.message)):p.resolve(m.result)}if(m.method==='Runtime.exceptionThrown')report.exceptions.push(m.params.exceptionDetails.exception?.description||m.params.exceptionDetails.text)});
  const call=(method,params={})=>new Promise((resolve,reject)=>{const key=++id;pending.set(key,{resolve,reject});ws.send(JSON.stringify({id:key,method,params}))});
  const ev=async expression=>{const r=await call('Runtime.evaluate',{expression,awaitPromise:true,returnByValue:true});if(r.exceptionDetails)throw Error(r.exceptionDetails.exception?.description||r.exceptionDetails.text);return r.result.value};
  const until=async expression=>{for(let n=0;n<100;n++){if(await ev(expression).catch(()=>false))return;await pause(100)}throw Error('Timeout: '+expression)};
  await Promise.all(['Page.enable','Runtime.enable','Network.enable'].map(x=>call(x)));
  await call('Network.setCacheDisabled',{cacheDisabled:true});
  const nav=async page=>{await call('Page.navigate',{url:base+page});await until(`location.href===${JSON.stringify(base+page)} && document.readyState !== "loading"`);await pause(1200)};
  const screen=async(page,width,name)=>{
   await call('Emulation.setDeviceMetricsOverride',{width,height:width<500?844:900,deviceScaleFactor:1,mobile:width<500});
   await call('Emulation.setPageScaleFactor',{pageScaleFactor:1});
   await nav(page);
   await ev('Promise.race([document.fonts.ready.then(()=>true),new Promise(r=>setTimeout(r,5000))])');
   const shot=await call('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});
   fs.writeFileSync(path.join(output,name+'.png'),Buffer.from(shot.data,'base64'));
   const info=await ev(`({viewport:innerWidth,scrollWidth:document.documentElement.scrollWidth,zoom:visualViewport.scale,bodyFont:getComputedStyle(document.body).fontSize,brokenImages:[...document.images].filter(i=>i.complete&&!i.naturalWidth).map(i=>i.src),navWrapped:[...document.querySelectorAll('header nav:first-of-type a')].filter(a=>getComputedStyle(a.parentElement).display!=='none'&&a.getBoundingClientRect().height>52).map(a=>a.textContent),cards:document.querySelectorAll('.archive-card').length})`);
   report.screens.push({page,width,file:name+'.png',...info});
   if(!before){assert(info.scrollWidth<=width+1,`Overflow on ${page} at ${width}`);assert.equal(info.brokenImages.length,0);assert.equal(info.navWrapped.length,0)}
  };
  if(copyOnly){
   for(const [p,n] of [['dan-toc.php','ethnics'],['dang-nhap.php','login'],['dang-ky.php','register']])for(const w of [390,1440])await screen(p,w,n+'-'+w);
   assert.equal(report.exceptions.length,0);console.log(JSON.stringify(report,null,2));await call('Browser.close');return;
  }
  for(const [p,n] of [['index.php','home'],['kho-tu-lieu.php','archive'],['chi-tiet-tu-lieu.php?id=15','detail']])for(const w of [1440,390])await screen(p,w,n+'-'+w);
  if(!before){
   for(const [p,n] of [['index.php','home'],['kho-tu-lieu.php','archive']])for(const w of [320,768,1024,1280])await screen(p,w,n+'-'+w);
   for(const [p,n] of [['dan-toc.php','ethnics'],['chu-de.php','topics'],['gioi-thieu.php','about'],['dang-nhap.php','login']])for(const w of [390,1440])await screen(p,w,n+'-'+w);
   await call('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
   await nav('index.php');await until('document.querySelectorAll("#featuredArchivesGrid .archive-card").length>0');
   await until('document.querySelectorAll("#homeFilterPills button").length>1');await ev('document.querySelectorAll("#homeFilterPills button")[1].click()');await until('!document.querySelector("#featuredArchivesGrid").textContent.includes("Đang tải")');
   assert.equal(await ev('document.querySelectorAll("#homeFilterPills button")[1].getAttribute("aria-pressed")'),'true');await ev('document.querySelector("#homeFilterPills button").click()');await until('document.querySelectorAll("#featuredArchivesGrid .archive-card").length>0');report.checks.push('Homepage topic filter and reset');
   assert.equal(await ev('document.querySelector("#home-query").name'),'q');
   await ev(`document.querySelector('#home-query').value='Rô-băm';document.querySelector('#home-search').requestSubmit()`);
   await until('location.pathname.endsWith("tim-kiem.php") && document.querySelectorAll("#archive-results .archive-card").length>0');
   assert.match(await ev('document.querySelector("#archive-results").textContent'),/Rô-băm/);report.checks.push('Homepage search submits to real results');
   await nav('kho-tu-lieu.php');await until('document.querySelectorAll("#archive-ethnic option").length>1');
   const ethnicId=await ev(`(async()=>{let r=await HeritageAPI.apiGet('/tu-lieu/',{id:15});return String(r.data.dan_toc_id)})()`);
   await ev(`document.querySelector('#archive-ethnic').value=${JSON.stringify(ethnicId)};document.querySelector('#archive-ethnic').dispatchEvent(new Event('change'))`);
   await until('document.querySelectorAll("#archive-results .archive-card").length>0 && location.search.includes("dan_toc_id")');
   assert.match(await ev('document.querySelector("#archive-results").textContent'),/Khmer/);report.checks.push('Ethnic filter');
   const topic=await ev(`(async()=>{let r=await HeritageAPI.apiGet('/tu-lieu/',{id:15});return String(r.data.chu_de_id)})()`);
   await ev(`document.querySelector('#archive-topic').value=${JSON.stringify(topic)};document.querySelector('#archive-topic').dispatchEvent(new Event('change'))`);
   await until('document.querySelectorAll("#archive-results .archive-card").length>0 && location.search.includes("chu_de_id")');report.checks.push('Combined topic and ethnic filters');
   await ev(`document.querySelector('#archive-sort').value='name';document.querySelector('#archive-sort').dispatchEvent(new Event('change'))`);
   await until('location.search.includes("sort=name") && document.querySelectorAll("#archive-results .archive-card").length>0');
   await call('Page.reload');await until('document.querySelector("#archive-sort")?.value==="name"');report.checks.push('Sort persists after reload');
   await until('document.querySelector(".archive-card__image-link")');await ev('document.querySelector(".archive-card__image-link").click()');await until('document.querySelector("#archive-detail h1")');report.checks.push('Image opens detail');
   await nav('kho-tu-lieu.php');await until('document.querySelector(".archive-card__title a")');await ev('document.querySelector(".archive-card__title a").focus()');
   await call('Input.dispatchKeyEvent',{type:'keyDown',key:'Enter',code:'Enter',windowsVirtualKeyCode:13});await call('Input.dispatchKeyEvent',{type:'keyUp',key:'Enter',code:'Enter',windowsVirtualKeyCode:13});await until('document.querySelector("#archive-detail h1")');report.checks.push('Title opens detail with keyboard Enter');
   await nav('chi-tiet-tu-lieu.php?id=2');await until('document.querySelector("#archive-detail h1")');
   await until('!document.querySelector("#related-archives") || document.querySelector("#related-archives .archive-card")');
   assert(await ev('!!document.querySelector("#related-archives .archive-card")'));report.checks.push('Related archives from matching ethnic/topic');
   await nav('chi-tiet-tu-lieu.php?id=15');await until('!!document.querySelector("#archive-audio audio:not([hidden])")');
   const audio=await ev('({ready:document.querySelector("audio").readyState,duration:document.querySelector("audio").duration,src:document.querySelector("audio").currentSrc})');assert(audio.duration>0);report.checks.push({audioMetadata:audio});
   await ev('document.querySelector(".detail-audio").scrollIntoView({block:"center"})');const audioShot=await call('Page.captureScreenshot',{format:'png'});fs.writeFileSync(path.join(output,'detail-audio-390.png'),Buffer.from(audioShot.data,'base64'));
   await call('Runtime.evaluate',{expression:'document.querySelector("audio").play()',awaitPromise:true,userGesture:true});await pause(700);assert(await ev('document.querySelector("audio").currentTime>0'));await ev('document.querySelector("audio").pause();document.querySelector("audio").currentTime=5');await until('document.querySelector("audio").currentTime>=5');report.checks.push('MP3 playback, pause and seek');
   const media=await ev(`(async()=>{let r=await HeritageAPI.apiGet('/tu-lieu/',{id:15});const i=r.data;const image=await fetch(HeritageAPI.resolveImageUrl(i.anh_chinh));const mp3=await fetch(i.audio_preview,{headers:{Range:'bytes=0-1'}});return {image:image.status,mp3:mp3.status,token:i.qr_codes[0]?.ma_qr_token}})()`);
   assert.equal(media.image,200);assert([200,206].includes(media.mp3));assert(media.token);report.checks.push({mediaHTTP:media});
   await nav('tra-cuu-qr.php?token='+encodeURIComponent(media.token));assert(await ev('!!document.querySelector("#qr-result")'));assert.match(await ev('document.querySelector("#detail-link").href'),/id=15/);report.checks.push('Existing QR opens correct record');
   await nav('tra-cuu-qr.php?token=invalid');assert(await ev('!!document.querySelector("#qr-error")'));report.checks.push('Invalid QR handled');
   await nav('chi-tiet-tu-lieu.php?id=999999');await until('document.querySelector("#archive-detail")?.textContent.includes("Không tìm thấy")');report.checks.push('Missing detail handled');
   await nav('tim-kiem.php?q=zzzzzzzzzzzzzz');await until('document.querySelector("#archive-count")?.textContent.includes("0 tư liệu")');report.checks.push('Empty search handled');
   await nav('dang-nhap.php');await until('!!document.querySelector("#login-id")');
   // Use the existing local audit fixture; never print or change credentials.
   const fixture=fs.readFileSync('_final_flow_check.js','utf8');
   const email=fixture.match(/getElementById\('login-id'\)\.value='([^']+)'/)[1];
   const password=fixture.match(/getElementById\('login-pw'\)\.value='([^']+)'/)[1];
   await ev(`document.getElementById('login-id').value=${JSON.stringify(email)};document.getElementById('login-pw').value=${JSON.stringify(password)};document.getElementById('login-pw').form.requestSubmit()`);
   await until('location.pathname.endsWith("/admin/index.php")');report.checks.push('Existing login redirects to admin');
   await nav('index.php');await ev('document.querySelector(".site-menu-button").click()');
   assert.match(await ev('document.querySelector("#site-mobile-menu").textContent'),/Đăng xuất/);report.checks.push('Mobile logged-in menu');
   await call('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});assert.equal(await ev('document.querySelector(".site-menu-button").getAttribute("aria-expanded")'),'false');
   await ev('HeritageAPI.handleLogout()');report.checks.push('Logout');
   assert.equal(report.exceptions.length,0,'JavaScript exceptions');
  }
  fs.writeFileSync(path.join(output,'report.json'),JSON.stringify(report,null,2));
  console.log(JSON.stringify(report,null,2));
  await call('Browser.close');
 }finally{fs.writeFileSync(path.join(output,'report.json'),JSON.stringify(report,null,2));ws?.close();browser.kill()}
})().catch(e=>{console.error(e);process.exitCode=1});
