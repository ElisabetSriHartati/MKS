<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Peserta Bebras Challenge 2025</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h1>Daftar Peserta Bebras Challenge 2025</h1>

<div class="school-list">
<?php
// Baca file JSON
$json_file = 'data_sekolah.json';
$json_data = file_get_contents($json_file);
if ($json_data === false) {
    die("Error: Tidak dapat membaca file JSON.");
}
$data = json_decode($json_data, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    die("Error: Format JSON tidak valid: " . json_last_error_msg());
}

// Kelompokkan data berdasarkan sekolah
$grouped_data = [];
foreach ($data as $item) {
    $school = $item['sekolah'];

    if (!isset($grouped_data[$school])) {
        $grouped_data[$school] = [
            'pdf_file' => $item['pdf_file'],
            'pendamping_list' => []
        ];
    }

    foreach ($item['pendamping'] as $i => $pendamping_nama) {
        $grouped_data[$school]['pendamping_list'][] = [
            'name' => $pendamping_nama
        ];
    }
}

ksort($grouped_data);

// Tampilkan daftar sekolah
foreach ($grouped_data as $school => $info) {
    $nama_sekolah = htmlspecialchars($school);
    $pdf_file = $info['pdf_file'];

    echo "<div class='school-item'>";
    echo "<h3>$nama_sekolah</h3>";
    echo "<ul class='pendamping-list'>";

    foreach ($info['pendamping_list'] as $p) {
        $nama = htmlspecialchars($p['name']);

        echo "<li>";
        echo "<strong>Pendamping:</strong> $nama ";
        echo "<button class='download-btn' onclick='openModal(\"$pdf_file\", \"$nama\", \"$nama_sekolah\")'>Download PDF</button>";
        echo "</li>";
    }

    echo "</ul>";
    echo "</div>";
}
?>
</div>

<!-- Modal -->
<div id="myModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h3>Verifikasi Unduhan</h3>
        <p id="modal-pendamping-name"></p>

        <form id="verificationForm" method="POST" action="download.php">
            <input type="hidden" name="pendamping" id="pendampingInput">
            <input type="hidden" name="pdf_file" id="pdfFileInput">
            <input type="hidden" name="sekolah" id="schoolInput">

            <label>Kode Verifikasi (4 Digit)</label>
            <input type="text" name="code_input" id="verificationCode" required maxlength="4">
            <div id="errorMessage" class="error-message"></div>

            <button type="submit">Verifikasi & Unduh</button>
        </form>

    </div>
</div>

<script>
const modal = document.getElementById("myModal");

function openModal(pdfFile, pendampingName, schoolName) {
    document.getElementById("pdfFileInput").value = pdfFile;
    document.getElementById("pendampingInput").value = pendampingName;
    document.getElementById("schoolInput").value = schoolName;

    document.getElementById("modal-pendamping-name").textContent =
        "Pendamping: " + pendampingName;

    document.getElementById("verificationCode").value = "";
    document.getElementById("errorMessage").textContent = "";

    modal.style.display = "block";
}

function closeModal() {
    modal.style.display = "none";
}

// Tutup modal jika klik area luar
window.onclick = function(event) {
    if (event.target == modal) closeModal();
}
</script>

</body>
</html>
