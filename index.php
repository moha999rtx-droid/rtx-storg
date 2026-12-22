<?php
// كلمة سر الرفع
const PASSWORD = 'mohamed999rtx';
const MAX_MB   = 500;

$dir = __DIR__ . '/files';
if (!is_dir($dir)) mkdir($dir, 0755, true);
if (!file_exists("$dir/.htaccess")) file_put_contents("$dir/.htaccess", "Require all denied\n");

function fail($msg, $code = 400) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(['error' => $msg], JSON_UNESCAPED_UNICODE));
}

// التنزيل: index.php?f=TOKEN
if (isset($_GET['f'])) {
    $t = $_GET['f'];
    if (!is_string($t) || !preg_match('/^[a-f0-9]{24}$/D', $t) || !is_file("$dir/$t.bin")) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        exit('الرابط غير صالح أو الملف محذوف');
    }
    $name = json_decode(file_get_contents("$dir/$t.json"), true)['name'] ?? 'file';
    header('Content-Type: application/octet-stream');
    header("Content-Disposition: attachment; filename=\"file\"; filename*=UTF-8''" . rawurlencode($name));
    header('Content-Length: ' . filesize("$dir/$t.bin"));
    header('X-Content-Type-Options: nosniff');
    while (ob_get_level()) ob_end_clean();
    readfile("$dir/$t.bin");
    exit;
}

// الرفع
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (PASSWORD === 'CHANGE_ME') fail('غيّر كلمة السر داخل index.php أولاً', 403);
    if (!hash_equals(PASSWORD, (string)($_POST['password'] ?? ''))) { sleep(2); fail('كلمة السر خاطئة', 403); }
    $f = $_FILES['file'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) fail('فشل الرفع، ربما الملف أكبر من حد الاستضافة');
    if ($f['size'] > MAX_MB * 1048576) fail('الملف أكبر من ' . MAX_MB . 'MB');
    $t = bin2hex(random_bytes(12));
    if (!move_uploaded_file($f['tmp_name'], "$dir/$t.bin")) fail('تعذر حفظ الملف', 500);
    file_put_contents("$dir/$t.json", json_encode(['name' => basename($f['name'])], JSON_UNESCAPED_UNICODE));
    header('Content-Type: application/json');
    exit(json_encode(['token' => $t]));
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ابعث ملف</title>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap" rel="stylesheet">
<style>
:root{--bg:#e8eefc;--card:#fff;--ink:#14213d;--blue:#2447f9;--yellow:#ffd23f}
@media(prefers-color-scheme:dark){:root{--bg:#0e1530;--card:#18224a;--ink:#eef1ff;--blue:#7189ff}}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:var(--bg);color:var(--ink);font-family:Cairo,sans-serif}
main{width:100%;max-width:440px}
h1{font-size:2.2rem;font-weight:900;margin:0 0 16px}
#drop{display:block;background:var(--card);border:3px dashed var(--blue);border-radius:24px;padding:48px 16px;text-align:center;cursor:pointer;overflow-wrap:anywhere}
#drop.over{background:var(--yellow);color:#14213d}
#drop b{display:block;font-size:1.3rem}
#file{position:absolute;opacity:0;width:1px}
input[type=password],#link,button{width:100%;margin-top:12px;padding:14px;border-radius:14px;font:inherit;border:2px solid var(--blue);background:var(--card);color:var(--ink)}
button{background:var(--blue);color:#fff;font-weight:700;cursor:pointer}
button:disabled{opacity:.5}
progress{width:100%;height:14px;margin-top:12px;accent-color:var(--blue)}
[hidden]{display:none!important}
</style>
</head>
<body>
<main>
  <h1>ارفع ملف، وابعث الرابط</h1>
  <label id="drop" for="file"><b id="name">اضغط أو اسحب الملف هنا</b>الحد الأقصى <?= MAX_MB ?>MB</label>
  <input type="file" id="file">
  <input type="password" id="pass" placeholder="كلمة السر">
  <button id="send">ارفع الملف</button>
  <progress id="bar" max="100" value="0" hidden></progress>
  <p id="msg" role="status"></p>
  <div id="result" hidden>
    <input id="link" readonly dir="ltr">
    <button id="copy">انسخ الرابط</button>
  </div>
</main>
<script>
const $ = id => document.getElementById(id);
let picked = null;
function pick(f){ if(!f) return; picked = f; $('name').textContent = f.name; $('result').hidden = true; $('msg').textContent = ''; }
$('file').onchange = e => pick(e.target.files[0]);
const drop = $('drop');
drop.ondragover = e => { e.preventDefault(); drop.classList.add('over'); };
drop.ondragleave = () => drop.classList.remove('over');
drop.ondrop = e => { e.preventDefault(); drop.classList.remove('over'); pick(e.dataTransfer.files[0]); };

$('send').onclick = () => {
  if(!picked) return $('msg').textContent = 'اختر ملف أولاً';
  if(picked.size > <?= MAX_MB ?> * 1048576) return $('msg').textContent = 'الملف كبير بزاف';
  const data = new FormData();
  data.append('password', $('pass').value);
  data.append('file', picked);
  const x = new XMLHttpRequest();
  const done = text => { $('send').disabled = false; $('bar').hidden = true; $('msg').textContent = text; };
  x.upload.onprogress = e => { if(e.lengthComputable) $('bar').value = e.loaded / e.total * 100; };
  x.onload = () => {
    let r; try { r = JSON.parse(x.responseText); } catch { r = {}; }
    if(!r.token) return done(r.error || 'خطأ في السيرفر، تأكد من حد الرفع في الاستضافة');
    $('link').value = location.origin + location.pathname + '?f=' + r.token;
    $('result').hidden = false;
    done('تم الرفع');
  };
  x.onerror = () => done('انقطع الاتصال، أعد المحاولة');
  $('send').disabled = true; $('bar').value = 0; $('bar').hidden = false; $('msg').textContent = 'جاري الرفع...';
  x.open('POST', location.pathname);
  x.send(data);
};
$('copy').onclick = async () => {
  try { await navigator.clipboard.writeText($('link').value); $('msg').textContent = 'تم نسخ الرابط'; }
  catch { $('link').select(); $('msg').textContent = 'انسخه يدوياً'; }
};
</script>
</body>
</html>
