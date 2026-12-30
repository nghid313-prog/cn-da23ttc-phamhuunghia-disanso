// Chrome DevTools browser check without extra npm packages.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const {spawn, execFileSync} = require('node:child_process');
const {randomBytes} = require('node:crypto');

const chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const origin = 'http://localhost:8082/du_an_van_hoa/';
const email = `codex.browser.${randomBytes(7).toString('hex')}@example.test`;
const missingEmail = email.replace('codex.browser.', 'codex.absent.');
const password = `Browser9!${randomBytes(16).toString('hex')}`;
const dir = path.join(os.tmpdir(), 'heritage-browser-check-20261023');
fs.mkdirSync(dir, {recursive:true});
let userId, chrome, ws, nextId=1;
const pending = new Map();

function db(php, ...args) {
  const encoded = Buffer.from('require "/var/www/html/du_an_van_hoa/api/config/database.php"; ' + php).toString('base64');
  return execFileSync('docker', ['compose','exec','-T','web','php','-r','eval(base64_decode($argv[1]));',encoded,...args.map(String)], {encoding:'utf8'}).trim();
}
async function api(pathname, body) {
  const r = await fetch(origin + pathname, {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  return {status:r.status, data:await r.json()};
}
function send(method, params={}) {
  const id=nextId++;
  return new Promise((resolve,reject) => {
    pending.set(id,{resolve,reject});
    ws.send(JSON.stringify({id,method,params}));
    setTimeout(() => {if(pending.has(id)){pending.delete(id);reject(new Error('CDP timeout: '+method));}},10000);
  });
}
async function evalJs(expression) {
  const r = await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});
  if(r.exceptionDetails) throw new Error(r.exceptionDetails.text);
  return r.result.value;
}
async function navigate(url) {
  await send('Page.navigate',{url});
  await new Promise(resolve=>setTimeout(resolve,1000));
}
async function viewport(width,height,mobile) {
  await send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile});
}
async function shot(name) {
  const r=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});
  fs.writeFileSync(path.join(dir,name+'.png'),Buffer.from(r.data,'base64'));
}
async function main() {
  try {
    const reg=await api('api/auth/register',{email,mat_khau:password,ho_ten:'Codex Browser Test'});
    assert.equal(reg.status,201); userId=reg.data.id;
    db('getDB()->prepare("UPDATE nguoi_dung SET trang_thai = ? WHERE id = ?")->execute(["active",(int)$argv[2]]);',userId);
    chrome=spawn(chromePath,['--headless=new','--disable-gpu','--no-first-run','--remote-debugging-port=9237','--user-data-dir='+path.join(dir,'profile-'+randomBytes(4).toString('hex')),'about:blank'],{windowsHide:true,stdio:'ignore'});
    let target;
    for(let i=0;i<50;i++) {
      try {const pages=await (await fetch('http://127.0.0.1:9237/json')).json(); target=pages.find(p=>p.type==='page'); if(target) break;} catch {}
      await new Promise(resolve=>setTimeout(resolve,200));
    }
    assert.ok(target,'Chrome DevTools target');
    ws=new WebSocket(target.webSocketDebuggerUrl);
    await new Promise((resolve,reject)=>{ws.onopen=resolve;ws.onerror=reject;});
    ws.onmessage=event=>{const m=JSON.parse(event.data); if(m.id && pending.has(m.id)){const p=pending.get(m.id);pending.delete(m.id);m.error?p.reject(new Error(m.error.message)):p.resolve(m.result);}};
    await send('Page.enable'); await send('Runtime.enable');
    await viewport(390,844,true);
    await navigate(origin+'quen-mat-khau.php');
    const mobile=await evalJs('({viewport:innerWidth,scroll:document.documentElement.scrollWidth,form:!!document.getElementById("forgot-form")})');
    await shot('reset-mobile');
    assert.ok(mobile.form && mobile.scroll <= mobile.viewport,'reset page fits phone');
    await evalJs(`document.getElementById('email').value=${JSON.stringify(missingEmail)}; document.getElementById('forgot-form').requestSubmit();`);
    await new Promise(resolve=>setTimeout(resolve,700));
    assert.ok((await evalJs('document.getElementById("status").textContent')).includes('Nếu email'),'browser forgot form submits');
    await navigate(origin+'dang-nhap.php');
    const loginLayout=await evalJs('({viewport:innerWidth,scroll:document.documentElement.scrollWidth,form:!!document.getElementById("login-id")})');
    await shot('login-mobile');
    assert.ok(loginLayout.form,'login form present');
    await evalJs(`document.getElementById('login-id').value=${JSON.stringify(email)}; document.getElementById('login-pw').value='bad-password'; document.querySelector('#pane-login form').requestSubmit();`);
    await new Promise(resolve=>setTimeout(resolve,800));
    assert.ok((await evalJs('location.pathname')).endsWith('/dang-nhap.php'),'wrong password stays on login');
    await evalJs(`document.getElementById('login-pw').value=${JSON.stringify(password)}; document.querySelector('#pane-login form').requestSubmit();`);
    await new Promise(resolve=>setTimeout(resolve,1600));
    assert.ok((await evalJs('location.pathname')).endsWith('/ho-so.php'),'browser login navigates to profile');
    await viewport(1365,900,false);
    await navigate(origin+'quen-mat-khau.php');
    const desktop=await evalJs('({viewport:innerWidth,scroll:document.documentElement.scrollWidth})');
    await shot('reset-desktop');
    assert.ok(desktop.scroll <= desktop.viewport,'reset page fits laptop');
    console.log('PASS: browser wrong/correct login; reset page fits phone and laptop; login mobile width='+loginLayout.scroll+'/'+loginLayout.viewport);
    console.log('Screenshots: '+dir);
  } finally {
    if(ws) ws.close();
    if(chrome) chrome.kill();
    if(userId) db('getDB()->prepare("DELETE FROM nguoi_dung WHERE id = ?")->execute([(int)$argv[2]]);',userId);
    db('getDB()->prepare("DELETE FROM password_reset_requests WHERE email_hash = ?")->execute([hash_hmac("sha256", $argv[2], getenv("HERITAGE_DB_PASSWORD"))]);',missingEmail);
  }
}
main().catch(error=>{console.error('FAIL:',error.stack);process.exitCode=1;});
