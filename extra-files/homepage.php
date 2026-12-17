<?php
/**
 * Homepage GDPS - login/register, browse level, rate (like) level.
 * Taro file ini di root folder GDPS (sejajar musicupload.php, getGJSongInfo.php, dll).
 * Pakai akun GD asli di server kamu sendiri (lewat endpoint accounts/*.php bawaan GMDprivateServer).
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
session_start();

const GD_SECRET = 'Wmfd2893gb7'; // secret standar protokol GD, dipakai GMDprivateServer
const GAME_VERSION = 22;
const BINARY_VERSION = 42;

function base_url() {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $scheme = $_SERVER['HTTP_X_FORWARDED_PROTO'];
    }
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return "$scheme://$host";
}

// panggil endpoint GD lewat loopback (server yang sama, port 8080), lebih cepat dari lewat tunnel
function gd_api($path, $params) {
    $ch = curl_init("http://127.0.0.1:8080/$path");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($params),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
    ]);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    return [$res, $err];
}

function xorCipher($str, $key) {
    $out = '';
    $len = strlen($key);
    for ($i = 0; $i < strlen($str); $i++) {
        $out .= chr(ord($str[$i]) ^ ord($key[$i % $len]));
    }
    return $out;
}
function makeGJP2($password) {
    $hash = sha1($password . 'mI29fmAnxgTs');
    return base64_encode(xorCipher($hash, '37526'));
}

$msg = '';
$msgType = '';

// ===== LOGOUT =====
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: homepage.php');
    exit;
}

// ===== REGISTER =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do']) && $_POST['do'] === 'register') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    $e = trim($_POST['email'] ?? '');

    if ($u === '' || $p === '' || $e === '') {
        $msg = 'Semua field wajib diisi.'; $msgType = 'err';
    } else {
        [$res, $err] = gd_api('accounts/registerGJAccount.php', [
            'secret' => GD_SECRET,
            'userName' => $u,
            'password' => $p,
            'email' => $e,
            'gameVersion' => GAME_VERSION,
            'binaryVersion' => BINARY_VERSION,
        ]);
        if ($err) {
            $msg = 'Gagal konek ke server: ' . $err; $msgType = 'err';
        } elseif (trim($res) === '1') {
            $msg = 'Akun berhasil dibuat! Sekarang login di bawah.'; $msgType = 'ok';
        } else {
            $msg = 'Gagal register (kode: ' . htmlspecialchars(trim($res)) . '). Mungkin username/email sudah dipakai.';
            $msgType = 'err';
        }
    }
}

// ===== LOGIN =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do']) && $_POST['do'] === 'login') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    if (!isset($_SESSION['udid'])) {
        $_SESSION['udid'] = (string) rand(100000000, 999999999);
    }
    [$res, $err] = gd_api('accounts/loginGJAccount.php', [
        'secret' => GD_SECRET,
        'userName' => $u,
        'password' => $p,
        'udid' => $_SESSION['udid'],
        'gameVersion' => GAME_VERSION,
        'binaryVersion' => BINARY_VERSION,
    ]);
    $res = trim((string)$res);
    if ($err) {
        $msg = 'Gagal konek ke server: ' . $err; $msgType = 'err';
    } elseif (strpos($res, ',') !== false) {
        [$accountID, $playerID] = explode(',', $res);
        $_SESSION['loggedIn'] = true;
        $_SESSION['username'] = $u;
        $_SESSION['accountID'] = $accountID;
        $_SESSION['playerID'] = $playerID;
        $_SESSION['gjp2'] = makeGJP2($p);
        $msg = 'Login berhasil, selamat datang ' . htmlspecialchars($u) . '!'; $msgType = 'ok';
    } else {
        $msg = 'Login gagal (kode: ' . htmlspecialchars($res) . '). Cek username/password.';
        $msgType = 'err';
    }
}

// ===== RATE (LIKE) LEVEL =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do']) && $_POST['do'] === 'rate') {
    if (empty($_SESSION['loggedIn'])) {
        $msg = 'Harus login dulu buat ngerate level.'; $msgType = 'err';
    } else {
        $levelID = (int)($_POST['levelID'] ?? 0);
        [$res, $err] = gd_api('database/likeGJItem211.php', [
            'secret' => GD_SECRET,
            'udid' => $_SESSION['udid'],
            'uuid' => $_SESSION['playerID'],
            'accountID' => $_SESSION['accountID'],
            'gjp2' => $_SESSION['gjp2'],
            'itemID' => $levelID,
            'type' => 1,
            'special' => 0,
            'like' => 1,
        ]);
        if ($err) {
            $msg = 'Gagal konek ke server: ' . $err; $msgType = 'err';
        } elseif (trim((string)$res) === '1') {
            $msg = "Level #$levelID berhasil di-rate (like)!"; $msgType = 'ok';
        } else {
            $msg = 'Gagal ngerate (kode: ' . htmlspecialchars(trim((string)$res)) . ').';
            $msgType = 'err';
        }
    }
}

require __DIR__ . '/config/connection.php';
$levels = [];
$dbErr = '';
try {
    $db = new PDO("mysql:host=$servername;port=$port;dbname=$dbname", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    try {
        $stmt = $db->query("SELECT levels.ID, levels.name, levels.description, levels.downloads, levels.likes, users.userName
                             FROM levels LEFT JOIN users ON levels.userID = users.extID
                             ORDER BY levels.ID DESC LIMIT 30");
        $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // fallback kalau nama kolom beda di versi GMDprivateServer-nya
        $stmt = $db->query("SELECT * FROM levels ORDER BY ID DESC LIMIT 30");
        $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $dbErr = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>GDPS Homepage</title>
<style>
  body { font-family: -apple-system, Arial, sans-serif; background:#111; color:#eee; max-width:720px; margin:0 auto; padding:16px; }
  h1 { color:#7bd3ff; font-size:24px; margin-bottom:4px; }
  .sub { color:#999; font-size:13px; margin-bottom:20px; }
  nav a { color:#7bd3ff; margin-right:14px; text-decoration:none; font-size:14px; }
  nav { margin-bottom:20px; border-bottom:1px solid #333; padding-bottom:12px; }
  input, button { font-size:15px; padding:10px; border-radius:8px; border:1px solid #444; background:#1c1c1c; color:#eee; width:100%; box-sizing:border-box; margin-top:6px;}
  button { background:#2d6cdf; border:none; margin-top:12px; cursor:pointer; }
  button:hover { background:#3a7bf0; }
  .card { background:#1c1c1c; padding:14px; border-radius:10px; margin-bottom:12px; }
  .lvl { background:#1c1c1c; padding:12px 14px; border-radius:8px; margin-bottom:10px; }
  .lvl b { color:#7bd3ff; }
  .meta { color:#999; font-size:12px; margin:4px 0; }
  .err { color:#ff7b7b; }
  .ok { color:#7bffa0; }
  .msg { padding:10px 14px; border-radius:8px; margin-bottom:16px; background:#1c1c1c; }
  .grid2 { display:flex; gap:10px; flex-wrap:wrap; }
  .grid2 > div { flex:1; min-width:220px; }
  .rate-form { display:flex; gap:6px; margin-top:8px; }
  .rate-form input { width:70px; margin:0; }
  .rate-form button { margin:0; width:auto; padding:8px 14px; }
  .badge { background:#2d6cdf; color:#fff; font-size:11px; padding:2px 8px; border-radius:20px; }
</style>
</head>
<body>
<h1>🪐 GDPS Homepage</h1>
<div class="sub">Server kamu: <?php echo htmlspecialchars(base_url()); ?></div>

<nav>
  <a href="homepage.php">Home</a>
  <a href="musicupload.php">Upload Musik</a>
  <?php if (!empty($_SESSION['loggedIn'])): ?>
    <span class="badge"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
    <a href="?logout=1">Logout</a>
  <?php endif; ?>
</nav>

<?php if ($msg): ?>
  <div class="msg <?php echo $msgType; ?>"><?php echo htmlspecialchars($msg); ?></div>
<?php endif; ?>

<?php if (empty($_SESSION['loggedIn'])): ?>
<div class="grid2">
  <div class="card">
    <h3 style="margin-top:0;color:#7bd3ff;">Login</h3>
    <form method="post">
      <input type="hidden" name="do" value="login">
      <input type="text" name="username" placeholder="Username" required>
      <input type="password" name="password" placeholder="Password" required>
      <button type="submit">Login</button>
    </form>
  </div>
  <div class="card">
    <h3 style="margin-top:0;color:#7bd3ff;">Register</h3>
    <form method="post">
      <input type="hidden" name="do" value="register">
      <input type="text" name="username" placeholder="Username" required>
      <input type="password" name="password" placeholder="Password (min 6 char)" required minlength="6">
      <input type="email" name="email" placeholder="Email" required>
      <button type="submit">Daftar</button>
    </form>
  </div>
</div>
<?php endif; ?>

<h2 style="font-size:17px;color:#7bd3ff;margin-top:24px;">Level terbaru</h2>
<?php if ($dbErr): ?>
  <p class="err">Gak bisa baca daftar level: <?php echo htmlspecialchars($dbErr); ?></p>
<?php elseif (!$levels): ?>
  <p class="meta">Belum ada level yang dipublish di server ini.</p>
<?php else: foreach ($levels as $lv):
  $id = $lv['ID'] ?? $lv['levelID'] ?? 0;
  $name = $lv['name'] ?? 'Untitled';
  $desc = $lv['description'] ?? '';
  $downloads = $lv['downloads'] ?? '0';
  $likes = $lv['likes'] ?? '0';
  $author = $lv['userName'] ?? 'Unknown';
?>
  <div class="lvl">
    <b>#<?php echo htmlspecialchars($id); ?> - <?php echo htmlspecialchars($name); ?></b>
    <div class="meta">by <?php echo htmlspecialchars($author); ?> &middot; ⬇ <?php echo htmlspecialchars($downloads); ?> &middot; 👍 <?php echo htmlspecialchars($likes); ?></div>
    <?php if ($desc): ?><div class="meta"><?php echo htmlspecialchars(base64_decode($desc) !== false ? @base64_decode($desc) : $desc); ?></div><?php endif; ?>
    <?php if (!empty($_SESSION['loggedIn'])): ?>
    <form method="post" class="rate-form">
      <input type="hidden" name="do" value="rate">
      <input type="hidden" name="levelID" value="<?php echo (int)$id; ?>">
      <button type="submit">👍 Rate level ini</button>
    </form>
    <?php endif; ?>
  </div>
<?php endforeach; endif; ?>

</body>
</html>
