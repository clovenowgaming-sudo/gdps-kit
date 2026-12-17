<?php
/**
 * Homepage GDPS - login/register, browse level, rate (like) + set stars/difficulty, khusus admin.
 * Taro file ini di root folder GDPS (sejajar musicupload.php, getGJSongInfo.php, dll).
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
session_start();

const GD_SECRET = 'Wmfd2893gb7';
const GAME_VERSION = 22;
const BINARY_VERSION = 42;
const ADMIN_USERNAME = 'admin'; // cuma akun ini yang boleh rate/set rating

// value => [label, starDifficulty, starDemon, starAuto, starDemonDiff]
const DIFFICULTIES = [
    'na'            => ['N/A (unrated)',   0, 0, 0, 0],
    'easy'          => ['Easy',           10, 0, 0, 0],
    'normal'        => ['Normal',         20, 0, 0, 0],
    'hard'          => ['Hard',           30, 0, 0, 0],
    'harder'        => ['Harder',         40, 0, 0, 0],
    'insane'        => ['Insane',         50, 0, 0, 0],
    'auto'          => ['Auto',           50, 0, 1, 0],
    'demon_easy'    => ['Easy Demon',     50, 1, 0, 1],
    'demon_medium'  => ['Medium Demon',   50, 1, 0, 2],
    'demon_hard'    => ['Hard Demon',     50, 1, 0, 3],
    'demon_insane'  => ['Insane Demon',   50, 1, 0, 4],
    'demon_extreme' => ['Extreme Demon',  50, 1, 0, 5],
];

function base_url() {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $scheme = $_SERVER['HTTP_X_FORWARDED_PROTO'];
    }
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return "$scheme://$host";
}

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

function isAdminSession() {
    return !empty($_SESSION['loggedIn']) && strcasecmp($_SESSION['username'], ADMIN_USERNAME) === 0;
}

function difficultyLabel($diff, $demon, $auto, $demonDiff) {
    if ($demon) {
        $map = [1=>'Easy Demon',2=>'Medium Demon',3=>'Hard Demon',4=>'Insane Demon',5=>'Extreme Demon'];
        return $map[$demonDiff] ?? 'Demon';
    }
    if ($auto) return 'Auto';
    $map = [0=>'N/A',10=>'Easy',20=>'Normal',30=>'Hard',40=>'Harder',50=>'Insane'];
    return $map[$diff] ?? 'N/A';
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

require __DIR__ . '/config/connection.php';
$pdo = null;
$dbErr = '';
try {
    $pdo = new PDO("mysql:host=$servername;port=$port;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    $dbErr = $e->getMessage();
}

// ===== RATE (LIKE) LEVEL - KHUSUS ADMIN =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do']) && $_POST['do'] === 'rate') {
    if (!isAdminSession()) {
        $msg = 'Cuma akun admin yang boleh ngerate level.'; $msgType = 'err';
    } else {
        $levelID = (int)($_POST['levelID'] ?? 0);
        [$res, $err] = gd_api('likeGJItem211.php', [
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
            $msg = "Level #$levelID berhasil di-like!"; $msgType = 'ok';
        } else {
            $msg = 'Gagal ngelike (kode: ' . htmlspecialchars(trim((string)$res)) . ').';
            $msgType = 'err';
        }
    }
}

// ===== SET STARS + DIFFICULTY - KHUSUS ADMIN (langsung update DB) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do']) && $_POST['do'] === 'setrating') {
    if (!isAdminSession()) {
        $msg = 'Cuma akun admin yang boleh set rating.'; $msgType = 'err';
    } elseif (!$pdo) {
        $msg = 'Gak bisa konek database: ' . $dbErr; $msgType = 'err';
    } else {
        $levelID = (int)($_POST['levelID'] ?? 0);
        $stars = max(0, (int)($_POST['stars'] ?? 0));
        $diffKey = $_POST['difficulty'] ?? 'na';
        if (!isset(DIFFICULTIES[$diffKey])) $diffKey = 'na';
        [$label, $diff, $demon, $auto, $demonDiff] = DIFFICULTIES[$diffKey];

        try {
            $stmt = $pdo->prepare("UPDATE levels SET starStars=?, starDifficulty=?, starDemon=?, starAuto=?, starDemonDiff=?, rateDate=UNIX_TIMESTAMP() WHERE levelID=?");
            $stmt->execute([$stars, $diff, $demon, $auto, $demonDiff, $levelID]);
            $msg = "Level #$levelID di-set jadi $label, $stars stars.";
            $msgType = 'ok';
        } catch (PDOException $e) {
            $msg = 'Gagal set rating: ' . $e->getMessage(); $msgType = 'err';
        }
    }
}

$levels = [];
if ($pdo) {
    try {
        $stmt = $pdo->query("SELECT levelID, levelName, levelDesc, downloads, likes, userName,
                                     starStars, starDifficulty, starDemon, starAuto, starDemonDiff
                              FROM levels
                              WHERE isDeleted = 0
                              ORDER BY levelID DESC LIMIT 30");
        $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $dbErr = $e->getMessage();
    }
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
  .sub { color:#999; font-size:13px; margin-bottom:20px; word-break:break-all; }
  nav a { color:#7bd3ff; margin-right:14px; text-decoration:none; font-size:14px; }
  nav { margin-bottom:20px; border-bottom:1px solid #333; padding-bottom:12px; }
  input, button, select { font-size:15px; padding:10px; border-radius:8px; border:1px solid #444; background:#1c1c1c; color:#eee; width:100%; box-sizing:border-box; margin-top:6px;}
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
  .rate-form { display:flex; gap:6px; margin-top:8px; flex-wrap:wrap; }
  .rate-form button { margin:0; width:auto; padding:8px 14px; }
  .rating-form { margin-top:10px; padding-top:10px; border-top:1px solid #333; display:flex; gap:6px; flex-wrap:wrap; align-items:flex-end; }
  .rating-form > div { flex:1; min-width:110px; }
  .rating-form label { font-size:11px; color:#999; display:block; margin-bottom:2px; }
  .rating-form input, .rating-form select { margin-top:0; }
  .rating-form button { margin:0; width:auto; padding:8px 14px; flex:0 0 auto; }
  .badge { background:#2d6cdf; color:#fff; font-size:11px; padding:2px 8px; border-radius:20px; }
  .badge-admin { background:#e8a33d; color:#111; }
  .diff-badge { background:#333; color:#e8a33d; font-size:11px; padding:2px 8px; border-radius:20px; margin-left:6px; }
</style>
</head>
<body>
<h1>🪐 GDPS Homepage</h1>
<div class="sub">Server kamu: <?php echo htmlspecialchars(base_url()); ?></div>

<nav>
  <a href="homepage.php">Home</a>
  <a href="musicupload.php">Upload Musik</a>
  <?php if (!empty($_SESSION['loggedIn'])): ?>
    <span class="badge <?php echo isAdminSession() ? 'badge-admin' : ''; ?>">
      <?php echo htmlspecialchars($_SESSION['username']); ?><?php echo isAdminSession() ? ' (admin)' : ''; ?>
    </span>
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
  $id = $lv['levelID'];
  $name = $lv['levelName'] !== '' ? $lv['levelName'] : 'Untitled';
  $descRaw = $lv['levelDesc'] ?? '';
  $desc = base64_decode($descRaw, true);
  if ($desc === false) $desc = $descRaw;
  $downloads = $lv['downloads'] ?? '0';
  $likes = $lv['likes'] ?? '0';
  $author = $lv['userName'] !== '' ? $lv['userName'] : 'Unknown';
  $curDiffLabel = difficultyLabel((int)$lv['starDifficulty'], (int)$lv['starDemon'], (int)$lv['starAuto'], (int)$lv['starDemonDiff']);
  $curStars = (int)$lv['starStars'];
?>
  <div class="lvl">
    <b>#<?php echo (int)$id; ?> - <?php echo htmlspecialchars($name); ?></b>
    <span class="diff-badge"><?php echo htmlspecialchars($curDiffLabel); ?> &middot; <?php echo $curStars; ?>⭐</span>
    <div class="meta">by <?php echo htmlspecialchars($author); ?> &middot; ⬇ <?php echo htmlspecialchars($downloads); ?> &middot; 👍 <?php echo htmlspecialchars($likes); ?></div>
    <?php if ($desc): ?><div class="meta"><?php echo htmlspecialchars(mb_substr($desc, 0, 150)); ?></div><?php endif; ?>

    <?php if (isAdminSession()): ?>
    <form method="post" class="rate-form">
      <input type="hidden" name="do" value="rate">
      <input type="hidden" name="levelID" value="<?php echo (int)$id; ?>">
      <button type="submit">👍 Like level ini</button>
    </form>
    <form method="post" class="rating-form">
      <input type="hidden" name="do" value="setrating">
      <input type="hidden" name="levelID" value="<?php echo (int)$id; ?>">
      <div>
        <label>Stars</label>
        <input type="number" name="stars" min="0" max="99" value="<?php echo $curStars; ?>">
      </div>
      <div>
        <label>Difficulty</label>
        <select name="difficulty">
          <?php foreach (DIFFICULTIES as $key => $d): ?>
            <option value="<?php echo htmlspecialchars($key); ?>"><?php echo htmlspecialchars($d[0]); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit">⭐ Set rating</button>
    </form>
    <?php elseif (!empty($_SESSION['loggedIn'])): ?>
      <div class="meta">Cuma admin yang bisa rate/set rating level.</div>
    <?php endif; ?>
  </div>
<?php endforeach; endif; ?>

</body>
</html>
