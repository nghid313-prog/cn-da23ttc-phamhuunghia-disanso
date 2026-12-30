// Sends one live password reset to a unique Gmail plus alias, checks Inbox/Spam
// by read-only IMAP, opens the emailed URL, then removes only its test account.
// Never prints the recipient, credentials, password, token, URL, or message.
const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {randomBytes} = require('node:crypto');

const base = 'http://localhost:8082/du_an_van_hoa/';
const suffix = randomBytes(7).toString('hex');
const password = 'Test9!' + randomBytes(16).toString('hex');
let userId, recipient;

function php(code, ...args) {
  const b64 = Buffer.from(code).toString('base64');
  return execFileSync('docker', ['compose','exec','-T','web','php','-r','eval(base64_decode($argv[1]));',b64,...args.map(String)], {encoding:'utf8'}).trim();
}
function db(code, ...args) {
  return php('require "/var/www/html/du_an_van_hoa/api/config/database.php"; '+code,...args);
}
async function mailpitCount() {
  const r=await fetch('http://localhost:8025/api/v1/messages');
  return (await r.json()).messages_count;
}
async function main() {
  try {
    recipient=php(`$u=(string)getenv("SMTP_USERNAME"); if(!preg_match("/@(?:gmail|googlemail)\\.com$/i",$u)) $u=(string)getenv("SMTP_FROM_EMAIL");
      if(!preg_match("/^([^@]+)@(gmail|googlemail)\\.com$/i",$u,$m)) exit(2);
      $local=preg_replace("/\\+.*/","",$m[1]); echo $local."+codex-reset-".$argv[2]."@".$m[2].".com";`,suffix);
    assert.ok(recipient.includes('+codex-reset-'));
    const registered=await fetch(base+'api/auth/register',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({email:recipient,mat_khau:password,ho_ten:'Codex Gmail SMTP Test'})});
    assert.equal(registered.status,201,'test account registered');
    userId=(await registered.json()).id;
    db('getDB()->prepare("UPDATE nguoi_dung SET trang_thai = ? WHERE id = ? AND trang_thai = ?")->execute(["active",(int)$argv[2],"pending"]);',userId);
    const page=await fetch(base+'quen-mat-khau.php');
    assert.equal(page.status,200);
    const html=await page.text();
    const csrf=html.match(/const csrf = "([a-f0-9]{64})"/)?.[1];
    const cookie=page.headers.get('set-cookie')?.split(';')[0];
    assert.ok(csrf && cookie,'reset form session');
    const mailpitBefore=await mailpitCount();
    const requested=await fetch(base+'api/auth/forgot-password',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,Cookie:cookie},body:JSON.stringify({email:recipient})});
    assert.equal(requested.status,200,'reset request accepted');
    const stored=Number(db('echo getDB()->query("SELECT COUNT(*) FROM password_reset_tokens WHERE user_id = " . (int)$argv[2])->fetchColumn();',userId));
    assert.equal(stored,1,'reset token retained after SMTP send');
    let found;
    for(let attempt=0;attempt<9;attempt++) {
      const raw=execFileSync('docker',['compose','exec','-T','web','php','/tmp/gmail-imap-check.php',recipient],{encoding:'utf8'}).trim();
      const result=JSON.parse(raw);
      if(result.status==='found'){found=result;break;}
      if(result.status!=='not_found') throw new Error('Gmail IMAP check: '+result.status);
      if(attempt<8) await new Promise(resolve=>setTimeout(resolve,10000));
    }
    assert.ok(found,'message arrived in Gmail Inbox or Spam');
    assert.ok(['Inbox','Spam'].includes(found.folder));
    const configuredBase=php('echo rtrim((string)getenv("HERITAGE_SITE_URL"),"/");');
    assert.ok(found.url.startsWith(configuredBase+'/quen-mat-khau.php?token='),'email link uses configured URL');
    let linkStatus='unreachable';
    try {
      const opened=await fetch(found.url,{signal:AbortSignal.timeout(12000)});
      const body=await opened.text();
      linkStatus=opened.status===200 && body.includes('id="reset-form"') ? 'opened' : 'invalid_response';
    } catch { /* reported below without disclosing URL */ }
    const local=new URL(found.url);
    const localOpened=await fetch(base+'quen-mat-khau.php?token='+encodeURIComponent(local.searchParams.get('token')));
    assert.equal(localOpened.status,200);
    assert.ok((await localOpened.text()).includes('id="reset-form"'),'local reset page renders');
    const mailpitAfter=await mailpitCount();
    assert.equal(mailpitAfter,mailpitBefore,'live message did not go to Mailpit');
    console.log('smtp_delivery=confirmed_gmail');
    console.log('gmail_folder='+found.folder);
    console.log('email_link='+linkStatus);
    console.log('local_reset_page=opened');
    console.log('mailpit_unchanged=yes');
    if(linkStatus!=='opened') process.exitCode=2;
  } finally {
    if(userId) db('getDB()->prepare("DELETE FROM nguoi_dung WHERE id = ? AND email = ?")->execute([(int)$argv[2],$argv[3]]);',userId,recipient);
    if(recipient) db('getDB()->prepare("DELETE FROM password_reset_requests WHERE email_hash = ?")->execute([hash_hmac("sha256",$argv[2],getenv("HERITAGE_DB_PASSWORD"))]);',recipient.toLowerCase());
  }
}
main().catch(error=>{console.error('FAIL:',error.message);process.exitCode=1;});
