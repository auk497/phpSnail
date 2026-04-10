<?php
session_start();
define('UPLOAD_DIR', 'uploads/');

$token = $_GET['token'] ?? '';
if (!$token || !preg_match('/^[a-f0-9]{32}$/', $token)) {
    die('Geçersiz token.');
}

$tokenDir = UPLOAD_DIR . $token . '/';
$metaFile = $tokenDir . 'metadata.json';
if (!file_exists($metaFile)) {
    die('Dosya bulunamadı.');
}

$meta = json_decode(file_get_contents($metaFile), true);
$hasPassword = !empty($meta['password']);

// Şifre varsa session kontrolü
if ($hasPassword) {
    if (!isset($_SESSION['verified_tokens'][$token]) || $_SESSION['verified_tokens'][$token] !== true) {
        die('Bu dosyaya erişmek için şifre gereklidir.');
    }
}

// Klasördeki dosyaları al (metadata hariç)
$files = [];
$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tokenDir, RecursiveDirectoryIterator::SKIP_DOTS));
foreach ($rii as $file) {
    if ($file->isFile() && $file->getFilename() !== 'metadata.json') {
        $relativePath = substr($file->getPathname(), strlen($tokenDir));
        $files[] = ['path' => $file->getPathname(), 'rel' => $relativePath];
    }
}

// Eğer tek bir dosya varsa ve alt klasör yoksa doğrudan gönder
$isSingleFile = (count($files) === 1 && dirname($files[0]['rel']) === '.');
if ($isSingleFile) {
    $file = $files[0];
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($file['rel']) . '"');
    header('Content-Length: ' . filesize($file['path']));
    readfile($file['path']);
    exit;
}

// Çoklu dosya veya klasör yapısı varsa ZIP oluştur
$zip = new ZipArchive();
$zipName = tempnam(sys_get_temp_dir(), 'share_') . '.zip';
if ($zip->open($zipName, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    die('ZIP oluşturulamadı.');
}

foreach ($files as $file) {
    $zip->addFile($file['path'], $file['rel']);
}
$zip->close();

// ZIP dosyasını gönder
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="dosyalar.zip"');
header('Content-Length: ' . filesize($zipName));
readfile($zipName);
unlink($zipName); // geçici dosyayı sil
exit;