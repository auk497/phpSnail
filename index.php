<?php
session_start();
define('MAX_SIZE', 10 * 1024 * 1024); // 10 MB
define('UPLOAD_DIR', 'uploads/');

// Dizin yoksa oluştur
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

// Rastgele token oluştur
function generateToken() {
    return bin2hex(random_bytes(16));
}

// JSON meta veri kaydet
function saveMeta($token, $title, $passwordHash, $fileCount, $totalSize) {
    $meta = [
        'title' => $title,
        'password' => $passwordHash,
        'file_count' => $fileCount,
        'total_size' => $totalSize,
        'created' => time()
    ];
    file_put_contents(UPLOAD_DIR . $token . '/metadata.json', json_encode($meta));
}

// Yükleme işlemi
$message = '';
$shareLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $plainPassword = $_POST['password'] ?? '';
    $passwordHash = !empty($plainPassword) ? password_hash($plainPassword, PASSWORD_DEFAULT) : null;

    // Hangi yükleme türü?
    $isFolderUpload = isset($_FILES['upload_folder']) && !empty($_FILES['upload_folder']['name'][0]);
    $isFileUpload = isset($_FILES['upload_files']) && !empty($_FILES['upload_files']['name'][0]);

    if (!$isFolderUpload && !$isFileUpload) {
        $message = 'Lütfen dosya veya klasör seçin.';
    } else {
        $files = $isFolderUpload ? $_FILES['upload_folder'] : $_FILES['upload_files'];
        $totalSize = 0;
        $fileList = [];

        // Boyut kontrolü (önce toplam hesapla)
        foreach ($files['size'] as $size) {
            $totalSize += $size;
        }
        if ($totalSize > MAX_SIZE) {
            $message = 'Toplam dosya boyutu 10 MB\'ı aşıyor.';
        } else {
            // Token ve klasör oluştur
            $token = generateToken();
            $targetDir = UPLOAD_DIR . $token . '/';
            mkdir($targetDir, 0777, true);

            $uploadOk = true;
            $fileCount = 0;

            // Dosyaları taşı
            for ($i = 0; $i < count($files['name']); $i++) {
                $originalName = $files['name'][$i];
                $tmpPath = $files['tmp_name'][$i];
                if ($tmpPath === '') continue;

                // Klasör yüklemede alt dizin yapısını koru
                if ($isFolderUpload) {
                    // relative path'i oluştur (örn: "altklasör/resim.jpg")
                    $relativePath = $originalName;
                    $targetPath = $targetDir . $relativePath;
                    $targetDirPath = dirname($targetPath);
                    if (!is_dir($targetDirPath)) {
                        mkdir($targetDirPath, 0777, true);
                    }
                } else {
                    // Düz dosya yükleme: adı çakışma olmaması için güvenli hale getir
                    $safeName = basename($originalName);
                    $targetPath = $targetDir . $safeName;
                    // aynı isim varsa sayı ekle
                    if (file_exists($targetPath)) {
                        $ext = pathinfo($safeName, PATHINFO_EXTENSION);
                        $base = pathinfo($safeName, PATHINFO_FILENAME);
                        $counter = 1;
                        while (file_exists($targetDir . $base . '_' . $counter . '.' . $ext)) {
                            $counter++;
                        }
                        $safeName = $base . '_' . $counter . '.' . $ext;
                        $targetPath = $targetDir . $safeName;
                    }
                }

                if (move_uploaded_file($tmpPath, $targetPath)) {
                    $fileCount++;
                } else {
                    $uploadOk = false;
                    $message = 'Dosya yüklenirken hata oluştu: ' . htmlspecialchars($originalName);
                    break;
                }
            }

            if ($uploadOk && $fileCount > 0) {
                saveMeta($token, $title, $passwordHash, $fileCount, $totalSize);
                $shareLink = 'download.php?token=' . $token;
                $message = 'Yükleme başarılı! Paylaşım linkiniz:';
            } elseif ($fileCount === 0) {
                $message = 'Hiç dosya yüklenemedi.';
                // boş klasörü temizle
                @rmdir($targetDir);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>SnailShare</title>
    <link rel="icon" href="snail.png" type="image/x-icon">
</head>
<body>
    <img src="logo.png" alt="Logo" style="max-height:80px;">
    <h1></h1>
    <?php if ($message): ?>
        <p><strong><?php echo htmlspecialchars($message); ?></strong></p>
        <?php if ($shareLink): ?>
            <p><a href="<?php echo htmlspecialchars($shareLink); ?>" target="_blank"><?php echo htmlspecialchars($shareLink); ?></a></p>
        <?php endif; ?>
        <hr>
    <?php endif; ?>

    <!-- Yöntem 1: Çoklu dosya yükleme -->
    <h2>Tekil / Çoklu Dosya Yükle</h2>
    <form method="post" enctype="multipart/form-data">
        <label>Dosya Açıklaması / Başlık:</label><br>
        <input type="text" name="title" size="40"><br><br>
        <label>Dosya Şifresi (isteğe bağlı):</label><br>
        <input type="password" name="password"><br><br>
        <label>Dosyalar (birden çok seçebilirsiniz):</label><br>
        <input type="file" name="upload_files[]" multiple><br><br>
        <input type="submit" value="Dosyaları Yükle">
    </form>