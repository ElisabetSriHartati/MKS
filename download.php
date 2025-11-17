<?php
session_start();
// settings
$json_hashed = __DIR__ . '/data_sekolah_hashed.json';
$pdf_folder = realpath(__DIR__ . '/pdf_files');
$log_file = __DIR__ . '/downloads.log';

// method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method Not Allowed'); }

// simple rate-limit per session (5 attempts / 60s)
$limit = 5; $window = 60;
if (!isset($_SESSION['attempts'])) $_SESSION['attempts'] = [];
$_SESSION['attempts'] = array_filter($_SESSION['attempts'], fn($t)=> $t > time()-$window);
if (count($_SESSION['attempts']) >= $limit) { http_response_code(429); exit('Terlalu banyak percobaan, coba nanti.'); }
$_SESSION['attempts'][] = time();

// CSRF (optional if you add token in index.php)
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
    http_response_code(403); exit('Invalid CSRF token');
}

// inputs
$code = trim($_POST['code'] ?? '');
$pendamping = trim($_POST['pendamping'] ?? '');
$sekolah = trim($_POST['sekolah'] ?? '');
$pdf_file = trim($_POST['pdf_file'] ?? '');

// validate
if (!preg_match('/^\d{4}$/', $code)) { http_response_code(400); exit('Kode harus 4 digit.'); }
if ($pendamping === '' || $sekolah === '' || $pdf_file === '') { http_response_code(400); exit('Data tidak lengkap.'); }

// read hashed json
if (!file_exists($json_hashed)) { http_response_code(500); exit('Server config error'); }
$data = json_decode(file_get_contents($json_hashed), true);

// find expected hash
$expected_hash = null;
foreach ($data as $item) {
    if (strcasecmp($item['sekolah'], $sekolah) === 0) {
        foreach ($item['pendamping'] as $i => $p) {
            if (strcasecmp(trim($p), $pendamping) === 0) {
                $expected_hash = $item['verification_codes'][$i] ?? null;
                break 2;
            }
        }
    }
}
if ($expected_hash === null) { http_response_code(404); exit('Pendamping tidak ditemukan.'); }

// verify hash
if (!password_verify($code, $expected_hash)) {
    http_response_code(403); exit('Kode verifikasi salah.');
}

// resolve realpath, prevent traversal
$target = realpath($pdf_folder . DIRECTORY_SEPARATOR . $pdf_file);
if ($target === false || strpos($target, $pdf_folder) !== 0) { http_response_code(403); exit('Akses file tidak diizinkan.'); }
if (!file_exists($target)) { http_response_code(404); exit('File tidak ditemukan.'); }

// MIME check
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $target);
finfo_close($finfo);
if ($mime !== 'application/pdf') { http_response_code(415); exit('File bukan PDF.'); }

// log (append)
$logLine = sprintf("[%s] %s | %s | %s | %s\n", date('Y-m-d H:i:s'), $_SERVER['REMOTE_ADDR'], $sekolah, $pendamping, basename($pdf_file));
file_put_contents($log_file, $logLine, FILE_APPEND | LOCK_EX);

// send file
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . basename($target) . '"');
header('Content-Length: ' . filesize($target));
readfile($target);
exit;
