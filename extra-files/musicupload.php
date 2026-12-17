<?php
/**
 * Halaman upload musik custom buat GMDPrivateServer.
 * Taro file ini di root folder GDPS (sejajar sama index/getGJSongInfo.php dll).
 * Lagu yg diupload disimpan di folder "customsongs/" dan otomatis didaftarin
 * ke tabel `songs` database, jadi langsung bisa dipake di level GD (Newgrounds ID).
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

$secret = getenv('UPLOAD_SECRET');
if ($secret === false || $secret === '') {
    $secret = 'ganti-aku';
}

session_start();

$authed = isset($_SESSION['music_authed']) && $_SESSION['music_authed'] === true;

if (isset($_POST['password'])) {
    if (hash_equals($secret, (string)$_POST['password'])) {
        $_SESSION['music_authed'] = true;
        $authed = true;
    } else {
        $loginError = "Kode salah.";
    }
}

function base_url() {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    // cloudflared quick tunnel selalu https dan forward Host header asli
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $scheme = $_SERVER['HTTP_X_FORWARDED_PROTO'];
    }
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return "$scheme://$host";
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upload Musik Custom - GDPS</title>
<style>
  body { font-family: -apple-system, Arial, sans-serif; background:#111; color:#eee; max-width:600px; margin:40px auto; padding:0 16px; }
  h1 { color:#7bd3ff; font-size:22px; }
  input, button { font-size:16px; padding:10px; border-radius:8px; border:1px solid #444; background:#1c1c1c; color:#eee; width:100%; box-sizing:border-box; margin-top:6px;}
  button { background:#2d6cdf; border:none; margin-top:14px; cursor:pointer; }
  button:hover { background:#3a7bf0; }
  .song { background:#1c1c1c; padding:10px 14px; border-radius:8px; margin-bottom:10px; }
  .song b { color:#7bd3ff; }
  .err { color:#ff7b7b; }
  .ok { color:#7bffa0; }
  a { color:#7bd3ff; }
  label { display:block; margin-top:12px; font-size:14px; color:#aaa; }
</style>
</head>
<body>
<h1>🎵 Upload Musik Custom ke GDPS</h1>

<?php if (!$authed): ?>

  <?php if (!empty($loginError)): ?><p class="err"><?php echo htmlspecialchars($loginError); ?></p><?php endif; ?>
  <form method="post">
    <label>Masukin kode rahasia dulu:</label>
    <input type="password" name="password" required autofocus>
    <button type="submit">Masuk</button>
  </form>

<?php else: ?>

<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['song'])) {
    $name   = trim($_POST['name'] ?? '');
    $author = trim($_POST['author'] ?? 'Unknown');
    $file   = $_FILES['song'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo '<p class="err">Upload gagal (error code ' . (int)$file['error'] . ').</p>';
    } elseif ($file['size'] > 25 * 1024 * 1024) {
        echo '<p class="err">File kegedean, maksimal 25MB.</p>';
    } else {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        $allowedMimes = ['audio/mpeg', 'audio/mp3', 'audio/ogg', 'audio/wav', 'audio/x-wav', 'application/ogg'];
        $allowedExt = ['mp3', 'ogg', 'wav'];

        if (!in_array($mime, $allowedMimes, true) && !in_array($ext, $allowedExt, true)) {
            echo '<p class="err">File harus berupa audio (mp3/ogg/wav). Terdeteksi: ' . htmlspecialchars($mime) . '</p>';
        } else {
            if ($name === '') $name = pathinfo($file['name'], PATHINFO_FILENAME);

            $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
            $destDir = __DIR__ . '/customsongs';
            if (!is_dir($destDir)) mkdir($destDir, 0777, true);
            $destName = $safeName . '_' . substr(md5(uniqid('', true)), 0, 6) . '.' . $ext;
            $destPath = $destDir . '/' . $destName;

            if (move_uploaded_file($file['tmp_name'], $destPath)) {
                $sizeMb = round(filesize($destPath) / 1024 / 1024, 2);
                $downloadUrl = base_url() . '/customsongs/' . rawurlencode($destName);

                require __DIR__ . '/config/connection.php';
                try {
                    $db = new PDO("mysql:host=$servername;port=$port;dbname=$dbname", $username, $password);
                    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                    $check = $db->prepare("SELECT COUNT(*) FROM songs WHERE download = :download");
                    $check->execute([':download' => $downloadUrl]);

                    $stmt = $db->prepare("INSERT INTO songs (name, authorID, authorName, size, download, hash)
                        VALUES (:name, 9, :author, :size, :download, '')");
                    $stmt->execute([
                        ':name' => $name,
                        ':author' => $author,
                        ':size' => $sizeMb,
                        ':download' => $downloadUrl,
                    ]);
                    $songId = $db->lastInsertId();

                    echo '<p class="ok">Berhasil! Musik "<b>' . htmlspecialchars($name) . '</b>" sudah terdaftar.</p>';
                    echo '<div class="song">Song ID (pakai ini di level GD): <b>' . $songId . '</b><br>';
                    echo 'Link langsung: <a href="' . htmlspecialchars($downloadUrl) . '" target="_blank">' . htmlspecialchars($downloadUrl) . '</a></div>';
                } catch (PDOException $e) {
                    echo '<p class="err">Gagal simpan ke database: ' . htmlspecialchars($e->getMessage()) . '</p>';
                }
            } else {
                echo '<p class="err">Gagal pindahin file ke server.</p>';
            }
        }
    }
}
?>

<form method="post" enctype="multipart/form-data">
  <label>File musik (mp3/ogg/wav, maks 25MB)</label>
  <input type="file" name="song" accept="audio/*" required>
  <label>Nama lagu (opsional, default nama file)</label>
  <input type="text" name="name" placeholder="Judul lagu">
  <label>Nama artis</label>
  <input type="text" name="author" placeholder="Nama kamu / artis asli">
  <button type="submit">Upload & Daftarin</button>
</form>

<h2 style="font-size:16px; color:#aaa; margin-top:30px;">Musik yang sudah diupload</h2>
<?php
require __DIR__ . '/config/connection.php';
try {
    $db = new PDO("mysql:host=$servername;port=$port;dbname=$dbname", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $rows = $db->query("SELECT ID, name, authorName, size, download FROM songs WHERE download LIKE '%/customsongs/%' ORDER BY ID DESC LIMIT 50");
    foreach ($rows as $row) {
        echo '<div class="song"><b>#' . $row['ID'] . '</b> - ' . htmlspecialchars($row['name']) . ' (' . htmlspecialchars($row['authorName']) . ') - ' . htmlspecialchars($row['size']) . 'MB<br>';
        echo '<a href="' . htmlspecialchars($row['download']) . '" target="_blank">dengerin / link</a></div>';
    }
} catch (PDOException $e) {
    echo '<p class="err">Gak bisa baca daftar lagu: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
?>

<?php endif; ?>

</body>
</html>
