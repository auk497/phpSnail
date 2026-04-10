<?php
session_start();
define('UPLOAD_DIR', 'uploads/');

$token = $_GET['token'] ?? '';
if (!$token || !preg_match('/^[a-f0-9]{32}$/', $token)) {
    die('Geçersiz veya eksik token.');
}

$metaFile = UPLOAD_DIR . $token . '/metadata.json';
if (!file_exists($metaFile)) {
    die('Dosya bulunamadı.');
}

$meta = json_decode(file_get_contents($metaFile), true);
$title = htmlspecialchars($meta['title'] ?: '(Başlık yok)');
$hasPassword = !empty($meta['password']);
$fileCount = $meta['file_count'];
$totalSize = $meta['total_size'];

// Şifre kontrolü
$passwordVerified = false;
if ($hasPassword) {
    if (isset($_POST['password']) && !empty($_POST['password'])) {
        if (password_verify($_POST['password'], $meta['password'])) {
            $_SESSION['verified_tokens'][$token] = true;
            $passwordVerified = true;
        } else {
            $error = 'Şifre yanlış.';
        }
    } elseif (isset($_SESSION['verified_tokens'][$token]) && $_SESSION['verified_tokens'][$token] === true) {
        $passwordVerified = true;
    }
} else {
    $passwordVerified = true; // şifre yoksa her zaman doğru
}

// Boyut formatla
function formatSize($bytes) {
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 2) . ' KB';
    return $bytes . ' B';
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Dosya İndir - <?php echo $title; ?></title>
    <link rel="icon" href="dow.ico" type="image/x-icon">
</head>
<body>
    <img src="logo.png" alt="Logo" style="max-height:80px;">
    <h1>Dosya Bilgileri</h1>
    <p><strong>Başlık:</strong> <?php echo $title; ?></p>
    <p><strong>İçerik:</strong> <?php echo $fileCount; ?> dosya</p>
    <p><strong>Toplam Boyut:</strong> <?php echo formatSize($totalSize); ?></p>

    <?php if ($hasPassword && !$passwordVerified): ?>
        <h3>Bu dosya şifrelidir.</h3>
        <?php if (isset($error)) echo '<p style="color:red;">' . htmlspecialchars($error) . '</p>'; ?>
        <form method="post">
            <label>Şifre:</label>
            <input type="password" name="password" required>
            <input type="submit" value="Şifreyi Gönder">
        </form>
    <?php elseif ($passwordVerified): ?>
        <h3>İndirme Bağlantısı</h3>
        <p>
            <a href="getfile.php?token=<?php echo urlencode($token); ?>">
                <img src="dow.ico" alt="Download" style="vertical-align:middle; width:32px; height:32px;"> Dosyayı İndir
            </a>
        </p>
        <p><em>Not: Birden fazla dosya varsa ZIP olarak sıkıştırılır.</em></p>
    <?php endif; ?>
</body>
</html>