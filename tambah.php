<?php
session_start();
if (!isset($_SESSION['login'])) { header("Location: login.php"); exit; }
include 'koneksi.php';

if (isset($_POST['simpan'])) {
    $contract_number = $_POST['contract_number'];
    $title = $_POST['title'];
    $party_name = $_POST['party_name'];
    $start_date = $_POST['start_date'];
    $value = $_POST['value'];
    $signature = $_POST['signature_data']; // Data Base64 dari Canvas

    // Insert Kontrak (Create)
    $query = "INSERT INTO contracts (contract_number, title, party_name, start_date, value, signature) 
              VALUES ('$contract_number', '$title', '$party_name', '$start_date', '$value', '$signature')";
    
    if (mysqli_query($conn, $query)) {
        $contract_id = mysqli_insert_id($conn);

        // Fitur 1: Upload Multiple File
        if (!empty($_FILES['files']['name'][0])) {
            foreach ($_FILES['files']['name'] as $key => $val) {
                $file_name = time() . '_' . $_FILES['files']['name'][$key];
                $target_dir = "uploads/" . $file_name;

                if (move_uploaded_file($_FILES['files']['tmp_name'][$key], $target_dir)) {
                    mysqli_query($conn, "INSERT INTO attachments (contract_id, file_name) VALUES ($contract_id, '$file_name')");
                }
            }
        }
        header("Location: index.php");
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Buat Kontrak Baru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Desain Canvas untuk Area Tanda Tangan */
        #canvasSignature {
            border: 2px dashed #ccc;
            border-radius: 5px;
            cursor: crosshair;
            background-color: #fafafa;
        }
    </style>
</head>
<body class="bg-light">
<div class="container my-5">
    <div class="card p-4 shadow-sm max-width-md mx-auto" style="max-width: 700px;">
        <h3>Buat Kontrak Elektronik Baru</h3>
        <hr>
        <form method="POST" enctype="multipart/form-data" onsubmit="prepareSignature()">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label>No Kontrak</label>
                    <input type="text" name="contract_number" class="form-control" placeholder="CTR-001" required>
                </div>
                <div class="col-md-6">
                    <label>Nama Pihak Kedua</label>
                    <input type="text" name="party_name" class="form-control" required>
                </div>
            </div>
            <div class="mb-3">
                <label>Judul Kontrak Kerja Sama</label>
                <input type="text" name="title" class="form-control" required>
            </div>
            <div class="row mb-3">
                <div class="col-md-6">
                    <label>Tanggal Mulai</label>
                    <input type="date" name="start_date" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label>Nilai Kontrak (IDR)</label>
                    <input type="number" name="value" class="form-control" placeholder="Contoh: 50000000" required>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Upload Lampiran Dokumen Kontrak (Bisa pilih banyak file sekaligus)</label>
                <input type="file" name="files[]" class="form-control" multiple>
            </div>

            <div class="mb-4">
                <label class="form-label d-block">Tanda Tangan Digital Pihak Kedua (Goreskan pada kotak di bawah)</label>
                <canvas id="canvasSignature" width="500" height="200"></canvas>
                <br>
                <button type="button" class="btn btn-sm btn-secondary mt-1" onclick="clearCanvas()">Hapus Tanda Tangan</button>
                <input type="hidden" name="signature_data" id="signature_data">
            </div>

            <div class="d-flex justify-content-between">
                <a href="index.php" class="btn btn-light">Kembali</a>
                <button type="submit" name="simpan" class="btn btn-primary">Simpan & Daftarkan Kontrak</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Logika Javascript untuk Fitur Canvas Signature
    const canvas = document.getElementById('canvasSignature');
    const ctx = canvas.getContext('2current-context' === '2d' ? '2d' : '2d'); 
    ctx.lineWidth = 3;
    ctx.lineCap = "round";
    ctx.strokeStyle = "#000000";

    let drawing = false;

    canvas.addEventListener('mousedown', () => drawing = true);
    canvas.addEventListener('mouseup', () => { ctx.beginPath(); drawing = false; });
    canvas.addEventListener('mousemove', draw);

    function draw(e) {
        if (!drawing) return;
        const rect = canvas.getBoundingClientRect();
        ctx.lineTo(e.clientX - rect.left, e.clientY - rect.top);
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(e.clientX - rect.left, e.clientY - rect.top);
    }

    function clearCanvas() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
    }

    // Mengubah hasil goresan canvas menjadi string teks Base64 sebelum form disubmit
    function prepareSignature() {
        const dataUrl = canvas.toDataURL();
        document.getElementById('signature_data').value = dataUrl;
    }
</script>
</body>
</html>