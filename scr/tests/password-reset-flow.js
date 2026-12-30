// Local Docker/Mailpit integration check. Prints statuses only, never secrets.
const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {randomBytes} = require('node:crypto');

const base = 'http://localhost:8082/du_an_van_hoa/';
const mailpit = 'http://localhost:8025/api/v1/';
const suffix = randomBytes(7).toString('hex');
const email = `codex.reset.${suffix}@example.test`;
const pendingEmail = `codex.pending.${suffix}@example.test`;
const googleEmail = `codex.google.${suffix}@example.test`;
const oldPassword = `Old9!${randomBytes(16).toString('hex')}`;
const newPassword = `New9!${randomBytes(16).toString('hex')}`;
let activeId, pendingId, googleId;

function db(php, ...args) {
  const encoded = Buffer.from('require "/var/www/html/du_an_van_hoa/api/config/database.php"; ' + php).toString('base64');
  return execFileSync('docker', ['compose', 'exec', '-T', 'web', 'php', '-r', 'eval(base64_decode($argv[1]));', encoded, ...args.map(String)], {encoding: 'utf8'}).trim();
}
async function request(path, {method='GET', body, bearer, cookie, csrf, host}={}) {
  const headers = {};
  if (body) headers['Content-Type'] = 'application/json';
  if (bearer) headers.Authorization = 'Bearer ' + bearer;
  if (cookie) headers.Cookie = cookie;
  if (csrf) headers['X-CSRF-Token'] = csrf;
  if (host) headers.Host = host;
  const response = await fetch(base + path, {method, headers, body: body && JSON.stringify(body), redirect: 'manual'});
  const text = await response.text();
  let data; try {data = JSON.parse(text);} catch {data = text;}
  return {status: response.status, data, headers: response.headers};
}
async function resetPage() {
  const page = await request('quen-mat-khau.php');
  assert.equal(page.status, 200);
  const csrf = page.data.match(/const csrf = "([a-f0-9]{64})"/);
  const cookie = page.headers.get('set-cookie')?.split(';')[0];
  assert.ok(csrf && cookie, 'CSRF token and session cookie present');
  return {csrf: csrf[1], cookie};
}
async function messages() {
  return (await (await fetch(mailpit + 'messages')).json()).messages;
}
async function newestToken() {
  const list = await messages();
  const detail = await (await fetch(mailpit + 'message/' + list[0].ID)).json();
  const match = detail.Text?.match(/token=([a-f0-9]{64})/);
  assert.ok(match, 'reset link captured in Mailpit');
  const configuredBase = db('echo rtrim((string)getenv("HERITAGE_SITE_URL"), "/");');
  assert.ok(detail.Text.includes(configuredBase + '/quen-mat-khau.php?token='), 'reset URL uses configured site URL');
  assert.ok(!detail.Text.includes('attacker.example'), 'untrusted Host is excluded');
  return match[1];
}
async function forgot(emailAddress, session) {
  return request('api/auth/forgot-password', {method:'POST', body:{email: emailAddress}, ...session});
}
async function reset(token, password, session) {
  return request('api/auth/reset-password', {method:'POST', body:{token, mat_khau_moi:password}, ...session});
}
async function main() {
  try {
    await fetch(mailpit + 'messages', {method:'DELETE'});
    const active = await request('api/auth/register', {method:'POST', body:{email, mat_khau:oldPassword, ho_ten:'Codex Reset Test'}});
    assert.equal(active.status, 201); activeId = active.data.id;
    const pending = await request('api/auth/register', {method:'POST', body:{email:pendingEmail, mat_khau:oldPassword, ho_ten:'Codex Pending Reset Test'}});
    assert.equal(pending.status, 201); pendingId = pending.data.id;
    assert.equal((await request('api/auth/login', {method:'POST', body:{email:pendingEmail, mat_khau:oldPassword}})).status, 403);
    db('getDB()->prepare("UPDATE nguoi_dung SET trang_thai = ? WHERE id = ?")->execute(["active", (int)$argv[2]]);', activeId);
    const login = await request('api/auth/login', {method:'POST', body:{email, mat_khau:oldPassword}});
    assert.equal(login.status, 200);
    const expiryHours = Number(db('echo getDB()->query("SELECT TIMESTAMPDIFF(HOUR, NOW(), token_het_han) FROM nguoi_dung WHERE id = " . (int)$argv[2])->fetchColumn();', activeId));
    assert.ok(expiryHours >= 23 && expiryHours <= 24, `login session lifetime expected 24 hours, got ${expiryHours}`);
    const oldBearer = login.data.token;
    assert.equal((await request('api/auth/me', {bearer:oldBearer})).status, 200);
    assert.equal((await request('admin/index.php', {cookie:'heritage_session=' + oldBearer})).status, 403);
    const session = await resetPage();
    assert.equal((await forgot(email, {cookie:session.cookie})).status, 403, 'CSRF required');
    const unknown = await forgot(`absent.${suffix}@example.test`, session);
    assert.equal(unknown.status, 200);
    assert.equal((await messages()).length, 0, 'unknown email sends no mail');
    const known = await forgot(email, {...session, host:'attacker.example'});
    assert.equal(known.status, 200);
    assert.deepEqual(known.data, unknown.data, 'known and unknown email responses match');
    assert.equal((await messages()).length, 1);
    const expiredToken = await newestToken();
    assert.equal((await reset('0'.repeat(64), newPassword, session)).status, 400);
    db('getDB()->prepare("UPDATE password_reset_tokens SET expires_at = NOW() - INTERVAL 1 MINUTE WHERE token_hash = ?")->execute([hash("sha256", $argv[2])]);', expiredToken);
    assert.equal((await reset(expiredToken, newPassword, session)).status, 400);
    await forgot(email, session);
    assert.equal((await messages()).length, 2);
    const validToken = await newestToken();
    assert.equal((await reset(validToken, newPassword, session)).status, 200);
    assert.equal((await reset(validToken, newPassword, session)).status, 400, 'one use only');
    assert.equal((await request('api/auth/me', {bearer:oldBearer})).status, 401, 'old session revoked');
    assert.equal((await request('api/auth/login', {method:'POST', body:{email, mat_khau:oldPassword}})).status, 401);
    const relogin = await request('api/auth/login', {method:'POST', body:{email, mat_khau:newPassword}});
    assert.equal(relogin.status, 200);
    assert.equal((await request('api/auth/logout', {method:'POST', body:{}, bearer:relogin.data.token})).status, 200);
    assert.equal((await request('api/auth/me', {bearer:relogin.data.token})).status, 401);
    await forgot(pendingEmail, session);
    assert.equal((await messages()).length, 3);
    assert.equal((await reset(await newestToken(), newPassword, session)).status, 200);
    assert.equal((await request('api/auth/login', {method:'POST', body:{email:pendingEmail, mat_khau:newPassword}})).status, 403, 'pending status preserved');
    const state = db('echo getDB()->query("SELECT trang_thai FROM nguoi_dung WHERE id = " . (int)$argv[2])->fetchColumn();', pendingId);
    assert.equal(state, 'pending');
    googleId = db('getDB()->prepare("INSERT INTO nguoi_dung (email, mat_khau_hash, google_sub, ho_ten, vai_tro, cap_fpic_duoc_phep, trang_thai, password_login_enabled) VALUES (?, ?, ?, ?, ?, ?, ?, 0)")->execute([$argv[2], password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT), $argv[3], "Codex Google Only", "reader", "level_1_open", "active"]); echo getDB()->lastInsertId();', googleEmail, `codex-${suffix}`);
    const googleResponse = await forgot(googleEmail, session);
    assert.deepEqual(googleResponse.data, known.data);
    assert.equal((await messages()).length, 3, 'Google-only account sends no reset');
    await forgot(email, session); // third request for this address is permitted
    assert.equal((await messages()).length, 4);
    for (let i=0;i<2;i++) assert.deepEqual((await forgot(email, session)).data, known.data);
    assert.equal((await messages()).length, 4, 'email rate limit prevents more mail');
    console.log('PASS: login lifetime, pending, CSRF, known/unknown, Mailpit, configured URL, invalid/expired/used token, old/new password, session revoke, Google-only, rate limit');
  } finally {
    for (const id of [activeId, pendingId, googleId].filter(Boolean)) {
      db('getDB()->prepare("DELETE FROM nguoi_dung WHERE id = ?")->execute([(int)$argv[2]]);', id);
    }
    for (const address of [email, pendingEmail, googleEmail, `absent.${suffix}@example.test`]) {
      db('getDB()->prepare("DELETE FROM password_reset_requests WHERE email_hash = ?")->execute([hash_hmac("sha256", $argv[2], getenv("HERITAGE_DB_PASSWORD"))]);', address);
    }
  }
}
main().catch(error => { console.error('FAIL:', error.stack); process.exitCode = 1; });
