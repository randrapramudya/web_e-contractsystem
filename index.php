<?php
session_start();
if (!isset($_SESSION['login'])) { header("Location: login.php"); exit; }
include 'koneksi.php';

// Fitur AJAX untuk simpan data + Upload File + TTD Canvas
if (isset($_POST['action']) && $_POST['action'] == 'simpan_kontrak') {
    $contract_number = mysqli_real_escape_string($conn, $_POST['contract_number']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $party_name = mysqli_real_escape_string($conn, $_POST['party_name']);
    $value = mysqli_real_escape_string($conn, $_POST['value']);
    $start_date = mysqli_real_escape_string($conn, $_POST['start_date']);
    $signature = $_POST['signature_data']; 

    // 1. Simpan data kontrak utama
    $query = "INSERT INTO contracts (contract_number, title, party_name, value, start_date, signature) 
              VALUES ('$contract_number', '$title', '$party_name', '$value', '$start_date', '$signature')";
    
    if (mysqli_query($conn, $query)) {
        $contract_id = mysqli_insert_id($conn); 

        // 2. Proses Upload Multiple Files
        if (!empty($_FILES['attachments']['name'][0])) {
            foreach ($_FILES['attachments']['name'] as $key => $val) {
                $file_name = $_FILES['attachments']['name'][$key];
                $tmp_name  = $_FILES['attachments']['tmp_name'][$key];
                $target_dir = "uploads/" . $file_name;
                if (move_uploaded_file($tmp_name, $target_dir)) {
                    mysqli_query($conn, "INSERT INTO attachments (contract_id, file_name) VALUES ('$contract_id', '$file_name')");
                }
            }
        }
        echo json_encode(['status' => 'success', 'message' => 'Kontrak baru berhasil disimpan!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
    }
    exit;
}

// Hitung data untuk Statistik Card
$total_kontrak = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM contracts"));
$total_nilai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(value) as total FROM contracts"))['total'];
$belum_ttd = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM contracts WHERE signature IS NULL OR signature = ''"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard E-Contract Premium</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f9; }
        .sidebar { height: 100vh; width: 260px; position: fixed; top: 0; left: 0; background-color: #1e293b; color: #fff; transition: all 0.3s; z-index: 1000; }
        .sidebar .brand { padding: 20px; font-size: 1.25rem; font-weight: bold; background-color: #0f172a; text-align: center; border-bottom: 1px solid #334155; }
        .sidebar .nav-link { color: #94a3b8; padding: 12px 20px; display: flex; align-items: center; gap: 10px; border-radius: 8px; margin: 5px 15px; transition: all 0.2s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background-color: #334155; color: #fff; }
        .main-content { margin-left: 260px; padding: 30px; min-height: 100vh; }
        .card-stats { border: none; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); transition: transform 0.2s; }
        .card-stats:hover { transform: translateY(-5px); }
        .table-card { border: none; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .signature-pad { border: 2px dashed #cbd5e1; background-color: #fafafa; border-radius: 8px; cursor: crosshair; }
    </style>
</head>
<body>

<audio autoplay>
    <source src="https://assets.mixkit.co/active_storage/sfx/2869/2869-500.wav" type="audio/wav">
</audio>

<div class="sidebar">
    <div class="brand">
        <i class="fa-solid fa-file-signature text-warning"></i> E-Contract
    </div>
    <div class="mt-4">
        <a href="index.php" class="nav-link active"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
        <a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#addContractModal"><i class="fa-solid fa-plus"></i> Buat Kontrak</a>
        <div class="position-absolute bottom-0 w-100 p-3">
            <a href="logout.php" class="nav-link bg-danger text-white justify-content-center"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </div>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0">Selamat Datang, <?= $_SESSION['username']; ?>!</h4>
            <p class="text-muted small mb-0">Kelola dokumen dan tanda tangan elektronik dengan mudah.</p>
        </div>
        <button class="btn btn-primary px-4 py-2 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#addContractModal">
            <i class="fa-solid fa-plus me-2"></i>Kontrak Baru
        </button>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card card-stats bg-white p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small text-uppercase fw-bold">Total Kontrak</span>
                        <h3 class="fw-bold mb-0 mt-1"><?= $total_kontrak; ?></h3>
                    </div>
                    <div class="bg-primary-subtle p-3 rounded-circle text-primary"><i class="fa-solid fa-file-lines fa-xl"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-stats bg-white p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small text-uppercase fw-bold">Nilai Akumulasi</span>
                        <h3 class="fw-bold mb-0 mt-1 text-success" style="font-size: 1.35rem;">Rp <?= number_format($total_nilai, 0, ',', '.'); ?></h3>
                    </div>
                    <div class="bg-success-subtle p-3 rounded-circle text-success"><i class="fa-solid fa-wallet fa-xl"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-stats bg-white p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small text-uppercase fw-bold">Belum TTD</span>
                        <h3 class="fw-bold mb-0 mt-1 text-danger"><?= $belum_ttd; ?></h3>
                    </div>
                    <div class="bg-danger-subtle p-3 rounded-circle text-danger"><i class="fa-solid fa-pen-fancy fa-xl"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card table-card p-3 bg-white h-100">
                <h6 class="fw-bold text-muted mb-3"><i class="fa-solid fa-video me-2"></i>Live System Animation</h6>
                <div class="ratio ratio-16x9 rounded overflow-hidden bg-black">
                    <video autoplay muted loop playsinline controls style="object-fit: cover; width: 100%; height: 100%;">
                        <source src="animation.mp4" type="video/mp4">
                        Browser kamu tidak mendukung video lokal.
                    </video>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card table-card p-3 bg-white h-100">
                <h6 class="fw-bold text-muted mb-2"><i class="fa-solid fa-chart-line me-2"></i>Tren Nilai Kontrak Kerja Sama</h6>
                <canvas id="chartKontrak" style="max-height: 180px;"></canvas>
            </div>
        </div>
    </div>

    <div class="card table-card p-4 bg-white">
        <h6 class="fw-bold text-muted mb-3"><i class="fa-solid fa-list-check me-2"></i>Master Data Kontrak</h6>
        <div class="table-responsive">
            <table id="tabelKontrak" class="table table-hover align-middle" style="width:100%">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th>No Kontrak</th>
                        <th>Judul Kontrak</th>
                        <th>Pihak Kedua</th>
                        <th>Nilai Kontrak</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $res = mysqli_query($conn, "SELECT * FROM contracts");
                    $chart_labels = []; $chart_data = [];
                    $modals_data = []; // Menyimpan data untuk modal di luar tabel
                    while($row = mysqli_fetch_assoc($res)) {
                        $nilai_idr = "Rp " . number_format($row['value'], 0, ',', '.');
                        $chart_labels[] = $row['contract_number'];
                        $chart_data[] = $row['value'];
                        $modals_data[] = $row; // Simpan ke array modal
                    ?>
                    <tr>
                        <td class="fw-bold text-secondary"><?= $row['contract_number']; ?></td>
                        <td><?= $row['title']; ?></td>
                        <td><i class="fa-regular fa-user me-2 text-muted"></i><?= $row['party_name']; ?></td>
                        <td class="fw-semibold text-dark"><?= $nilai_idr; ?></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-outline-primary px-3 rounded-pill me-1" data-bs-toggle="modal" data-bs-target="#detailModal<?= $row['id']; ?>"><i class="fa-solid fa-eye me-1"></i> Detail</button>
                            <a href="hapus.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-light text-danger px-3 rounded-pill" onclick="return confirm('Hapus kontrak ini?')"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
            
            <?php 
            foreach($modals_data as $row) { 
                $nilai_idr = "Rp " . number_format($row['value'], 0, ',', '.');
            ?>
            <div class="modal fade" id="detailModal<?= $row['id']; ?>" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header bg-dark text-white">
                            <h5 class="modal-title fw-bold"><i class="fa-solid fa-circle-info me-2"></i>Detail Kontrak - <?= $row['contract_number']; ?></h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="text-muted small d-block">JUDUL KONTRAK</label>
                                    <span class="fw-bold text-dark fs-5"><?= $row['title']; ?></span>
                                </div>
                                <div class="col-md-6">
                                    <label class="text-muted small d-block">PIHAK KEDUA</label>
                                    <span class="fw-bold text-dark fs-5"><?= $row['party_name']; ?></span>
                                </div>
                                <div class="col-md-6">
                                    <label class="text-muted small d-block">TANGGAL MULAI</label>
                                    <span class="fw-semibold text-secondary"><?= date('d F Y', strtotime($row['start_date'])); ?></span>
                                </div>
                                <div class="col-md-6">
                                    <label class="text-muted small d-block">NILAI KONTRAK</label>
                                    <span class="fw-bold text-success fs-5"><?= $nilai_idr; ?></span>
                                </div>
                            </div>
                            <hr class="my-4">
                            <div class="row">
                                <div class="col-md-6 border-end">
                                    <h6 class="fw-bold text-muted"><i class="fa-solid fa-paperclip me-2"></i>File Lampiran</h6>
                                    <div class="list-group list-group-flush mt-2">
                                        <?php
                                        $c_id = $row['id'];
                                        $att_q = mysqli_query($conn, "SELECT * FROM attachments WHERE contract_id=$c_id");
                                        while($att = mysqli_fetch_assoc($att_q)){
                                            echo "<a href='uploads/".$att['file_name']."' target='_blank' class='list-group-item list-group-item-action text-primary text-truncate small'><i class='fa-regular fa-file-pdf me-2 text-danger'></i>".$att['file_name']."</a>";
                                        }
                                        if(mysqli_num_rows($att_q) == 0) echo "<span class='text-muted small italic'>Tidak ada file lampiran</span>";
                                        ?>
                                    </div>
                                </div>
                                <div class="col-md-6 ps-md-4">
                                    <h6 class="fw-bold text-muted"><i class="fa-solid fa-signature me-2"></i>Tanda Tangan Digital</h6>
                                    <div class="mt-2 text-center p-2 bg-light rounded border">
                                        <?php if($row['signature'] && $row['signature'] != ''): ?>
                                            <img src="<?= $row['signature']; ?>" style="max-width: 100%; height: auto; max-height: 120px;">
                                        <?php else: ?>
                                            <span class="text-danger small fw-semibold"><i class="fa-solid fa-circle-exclamation me-1"></i> Belum Ditandatangani</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php } ?>

        </div>
    </div>
</div>

<div class="modal fade" id="addContractModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg"> 
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-file-circle-plus me-2"></i>Buat Kontrak Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formTambahKontrak" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="simpan_kontrak">
                    <input type="hidden" name="signature_data" id="signature_data">
                    
                    <div class="row">
                        <div class="col-md-6 border-end">
                            <div class="mb-2">
                                <label class="form-label fw-semibold small text-muted">NOMOR KONTRAK</label>
                                <input type="text" name="contract_number" class="form-control form-control-sm" placeholder="Contoh: CTR-003" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-semibold small text-muted">JUDUL KONTRAK</label>
                                <input type="text" name="title" class="form-control form-control-sm" placeholder="Contoh: Pengadaan Server" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-semibold small text-muted">NAMA PIHAK KEDUA</label>
                                <input type="text" name="party_name" class="form-control form-control-sm" placeholder="Contoh: PT. Tech Indo" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-semibold small text-muted">NILAI KONTRAK (ANGKA)</label>
                                <input type="number" name="value" class="form-control form-control-sm" placeholder="Contoh: 75000000" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-muted">TANGGAL MULAI</label>
                                <input type="date" name="start_date" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-semibold small text-primary"><i class="fa-solid fa-paperclip me-1"></i>UPLOAD FILE LAMPIRAN</label>
                                <input type="file" name="attachments[]" class="form-control form-control-sm" multiple>
                            </div>
                        </div>

                        <div class="col-md-6 ps-md-4 d-flex flex-column justify-content-between">
                            <div>
                                <label class="form-label fw-semibold small text-success"><i class="fa-solid fa-signature me-1"></i>GORESKAN TANDA TANGAN DIGITAL</label>
                                <div class="position-relative">
                                    <canvas id="signaturePad" class="signature-pad" width="340" height="220"></canvas>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger mt-2" id="clearSignatureBtn"><i class="fa-solid fa-eraser me-1"></i> Hapus Coretan</button>
                            </div>
                            
                            <div class="text-end mt-4">
                                <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary px-4 fw-semibold"><i class="fa-solid fa-floppy-disk me-1"></i> Simpan Kontrak</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    $(document).ready(function() {
        // Setup DataTables
        const table = $('#tabelKontrak').DataTable({
            "pageLength": 5,
            "lengthMenu": [5, 10, 25]
        });

        // Setup Chart
        const ctx = document.getElementById('chartKontrak').getContext('2d');
        const myChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chart_labels); ?>,
                datasets: [{
                    label: 'Nilai Kontrak (Rp)',
                    data: <?= json_encode($chart_data); ?>,
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                    borderRadius: 6
                }]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true } } }
        });

        // --- CANVAS SIGNATURE PAD ---
        const canvas = document.getElementById('signaturePad');
        const context = canvas.getContext('2d');
        let isDrawing = false;

        context.strokeStyle = "#0f172a"; 
        context.lineWidth = 3;
        context.lineCap = "round";

        function getMousePos(canvasDom, touchOrMouseEvent) {
            const rect = canvasDom.getBoundingClientRect();
            const clientX = touchOrMouseEvent.touches ? touchOrMouseEvent.touches[0].clientX : touchOrMouseEvent.clientX;
            const clientY = touchOrMouseEvent.touches ? touchOrMouseEvent.touches[0].clientY : touchOrMouseEvent.clientY;
            return { x: clientX - rect.left, y: clientY - rect.top };
        }

        canvas.addEventListener('mousedown', (e) => { isDrawing = true; const pos = getMousePos(canvas, e); context.beginPath(); context.moveTo(pos.x, pos.y); });
        canvas.addEventListener('mousemove', (e) => { if (!isDrawing) return; const pos = getMousePos(canvas, e); context.lineTo(pos.x, pos.y); context.stroke(); });
        window.addEventListener('mouseup', () => { isDrawing = false; });

        canvas.addEventListener('touchstart', (e) => { isDrawing = true; const pos = getMousePos(canvas, e); context.beginPath(); context.moveTo(pos.x, pos.y); e.preventDefault(); });
        canvas.addEventListener('touchmove', (e) => { if (!isDrawing) return; const pos = getMousePos(canvas, e); context.lineTo(pos.x, pos.y); context.stroke(); e.preventDefault(); });

        $('#clearSignatureBtn').on('click', function() {
            context.clearRect(0, 0, canvas.width, canvas.height);
            $('#signature_data').val('');
        });

        // --- SUBMIT VIA AJAX ---
        $('#formTambahKontrak').on('submit', function(e) {
            e.preventDefault();

            const blankCanvas = document.createElement('canvas');
            blankCanvas.width = canvas.width;
            blankCanvas.height = canvas.height;
            
            if (canvas.toDataURL() !== blankCanvas.toDataURL()) {
                const base64Data = canvas.toDataURL('image/png');
                $('#signature_data').val(base64Data);
            }

            let formData = new FormData(this);

            $.ajax({
                url: 'index.php',
                type: 'POST',
                data: formData,
                contentType: false, 
                processData: false, 
                dataType: 'json',
                success: function(response) {
                    if (response.status == 'success') {
                        alert(response.message);
                        $('#addContractModal').modal('hide');
                        location.reload(); 
                    } else {
                        alert('Gagal menyimpan: ' + response.message);
                    }
                },
                error: function() {
                    alert('Terjadi kesalahan koneksi server.');
                }
            });
        });
    });
</script>
</body>
</html>