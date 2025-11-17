<?php
$in = 'data_sekolah.json';
$out = 'data_sekolah_hashed.json';

$data = json_decode(file_get_contents($in), true);
if (!$data) { die("JSON error\n"); }

foreach ($data as &$item) {
    $codes = $item['verification_codes'] ?? [];
    $hashed = [];
    foreach ($codes as $c) {
        // gunakan bcrypt, cost default (bisa tingkatkan)
        $hashed[] = password_hash((string)$c, PASSWORD_BCRYPT);
    }
    $item['verification_codes'] = $hashed;
}

// simpan hasil
file_put_contents($out, json_encode($data, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo "Wrote $out\n";
