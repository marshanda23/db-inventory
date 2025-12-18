<?php
require_once 'config.php';
checkLogin();

// Ambil ID Penerimaan
$idpenerimaan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($idpenerimaan == 0) {
    $_SESSION['message'] = "ID Penerimaan tidak valid!";
    header("Location: penerimaan.php");
    exit;
}

// Ambil data penerimaan & pengadaan
$penerimaan = $conn->query("
    SELECT pen.*, p.idvendor, p.idpengadaan, v.nama_vendor
    FROM penerimaan pen
    LEFT JOIN pengadaan p ON pen.idpengadaan = p.idpengadaan
    LEFT JOIN vendor v ON p.idvendor = v.idvendor
    WHERE pen.idpenerimaan = $idpenerimaan
")->fetch_assoc();

if (!$penerimaan) {
    $_SESSION['message'] = "Penerimaan tidak ditemukan!";
    header("Location: penerimaan.php");
    exit;
}

$idpengadaan = $penerimaan['idpengadaan'];

// ==========================================
// PROSES TAMBAH DETAIL PENERIMAAN
// ==========================================
if (isset($_POST['tambah'])) {
    $iddetail_pengadaan = (int)$_POST['iddetail_pengadaan'];
    $idbarang = (int)$_POST['idbarang'];
    $jumlah_terima = (int)$_POST['jumlah_terima'];
    $harga_satuan = (float)$_POST['harga_satuan'];
    $subtotal = $harga_satuan * $jumlah_terima;
    
    // Validasi jumlah terima tidak melebihi sisa
    $check = $conn->query("
        SELECT (jumlah - jumlah_diterima) as sisa
        FROM detail_pengadaan
        WHERE iddetail_pengadaan = $iddetail_pengadaan
    ")->fetch_assoc();
    
    if ($jumlah_terima > $check['sisa']) {
        $_SESSION['message'] = "Error: Jumlah terima melebihi sisa! Sisa yang belum diterima: " . $check['sisa'];
        header("Location: detail_penerimaan.php?id=$idpenerimaan");
        exit;
    }
    
    // Insert detail penerimaan (TANPA kolom tanggal - karena tidak ada di tabel)
    $query = "
        INSERT INTO detail_penerimaan 
        (idpenerimaan, idbarang, iddetail_pengadaan, jumlah_terima, harga_satuan, subtotal)
        VALUES 
        ($idpenerimaan, $idbarang, $iddetail_pengadaan, $jumlah_terima, $harga_satuan, $subtotal)
    ";
    
    if ($conn->query($query)) {
        $_SESSION['message'] = "Detail penerimaan berhasil ditambahkan! Trigger auto update stok & status pengadaan.";
    } else {
        $_SESSION['message'] = "Error: " . $conn->error;
    }
    
    header("Location: detail_penerimaan.php?id=$idpenerimaan");
    exit;
}

// ==========================================
// PROSES HAPUS DETAIL
// ==========================================
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    
    // Ambil data detail untuk rollback jumlah_diterima
    $detail_data = $conn->query("
        SELECT iddetail_pengadaan, jumlah_terima 
        FROM detail_penerimaan 
        WHERE iddetail_penerimaan = $id
    ")->fetch_assoc();
    
    if ($detail_data) {
        // Kurangi jumlah_diterima di detail_pengadaan
        $conn->query("
            UPDATE detail_pengadaan 
            SET jumlah_diterima = jumlah_diterima - {$detail_data['jumlah_terima']}
            WHERE iddetail_pengadaan = {$detail_data['iddetail_pengadaan']}
        ");
        
        // Hapus detail penerimaan
        $conn->query("DELETE FROM detail_penerimaan WHERE iddetail_penerimaan = $id");
        
        // Update status pengadaan kembali jadi proses kalau ada yang dihapus
        $conn->query("UPDATE pengadaan SET status = '1' WHERE idpengadaan = $idpengadaan");
        
        $_SESSION['message'] = "Detail penerimaan berhasil dihapus!";
    }
    
    header("Location: detail_penerimaan.php?id=$idpenerimaan");
    exit;
}

// ==========================================
// AMBIL DATA DETAIL PENGADAAN (yang belum/belum lengkap diterima)
// ==========================================
$detail_pengadaan = $conn->query("
    SELECT dp.*, b.nama as nama_barang, b.jenis, s.nama_satuan,
           (dp.jumlah - dp.jumlah_diterima) as sisa_belum_terima
    FROM detail_pengadaan dp
    LEFT JOIN barang b ON dp.idbarang = b.idbarang
    LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
    WHERE dp.idpengadaan = $idpengadaan
    AND dp.jumlah > dp.jumlah_diterima
    ORDER BY dp.iddetail_pengadaan ASC
");

// ==========================================
// AMBIL DATA DETAIL PENERIMAAN (yang sudah disave)
// ==========================================
$detail_penerimaan = $conn->query("
    SELECT dpen.*, b.nama as nama_barang, b.jenis, s.nama_satuan
    FROM detail_penerimaan dpen
    LEFT JOIN barang b ON dpen.idbarang = b.idbarang
    LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
    WHERE dpen.idpenerimaan = $idpenerimaan
    ORDER BY dpen.iddetail_penerimaan ASC
");

// Hitung total yang sudah diterima
$total_diterima = $conn->query("
    SELECT COALESCE(SUM(jumlah_terima), 0) as total 
    FROM detail_penerimaan 
    WHERE idpenerimaan = $idpenerimaan
")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Penerimaan #<?= $idpenerimaan ?> - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
        }
        .main-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
            max-width: 1400px;
            margin: 0 auto;
        }
        .header-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 2.5rem;
        }
        .btn-back {
            background: rgba(255,255,255,0.2);
            border: 2px solid white;
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
        }
        .content-section { padding: 2rem 2.5rem; }
        .info-card {
            background: linear-gradient(135deg, #e0e7ff 0%, #ede9fe 100%);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-left: 5px solid #667eea;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.2rem 1.5rem;
            font-weight: 700;
        }
        .form-control, .form-select {
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            padding: 0.65rem 1rem;
        }
        .table thead th {
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border-bottom: 2px solid #e5e7eb;
            padding: 1rem;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.75rem;
            text-align: center;
        }
        .table tbody tr:hover {
            background: linear-gradient(135deg, #eff6ff 0%, #e0e7ff 100%);
        }
        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border: none;
            font-weight: 600;
        }
        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border: none;
        }
        .alert-warning {
            background: #fef3c7;
            border: 2px solid #f59e0b;
            color: #92400e;
            border-radius: 15px;
        }
        .alert-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border: none;
            color: white;
            border-radius: 15px;
        }
        .badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
        }
    </style>
</head>
<body>

<div class="container my-4">
    <div class="main-container">
        <!-- Header -->
        <div class="header-section d-flex justify-content-between align-items-center">
            <h3><i class="bi bi-list-check"></i> Detail Penerimaan #<?= $idpenerimaan ?></h3>
            <a href="penerimaan.php" class="btn-back"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <!-- Content -->
        <div class="content-section">
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill"></i> <?= $_SESSION['message']; unset($_SESSION['message']); ?>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Info Penerimaan -->
            <div class="info-card">
                <h5 class="mb-3"><i class="bi bi-info-circle-fill"></i> Informasi Penerimaan</h5>
                <div class="row">
                    <div class="col-md-4">
                        <strong>ID Pengadaan:</strong> <span class="badge bg-primary">#<?= $idpengadaan ?></span>
                    </div>
                    <div class="col-md-4">
                        <strong>Vendor:</strong> <?= $penerimaan['nama_vendor'] ?>
                    </div>
                    <div class="col-md-4">
                        <strong>Tanggal Terima:</strong> <?= date('d/m/Y', strtotime($penerimaan['tanggal_terima'])) ?>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-12">
                        <strong>Total Diterima:</strong> <span class="badge bg-success"><?= number_format($total_diterima, 0, ',', '.') ?> item</span>
                    </div>
                </div>
            </div>

        
            <!-- Form Tambah Detail Penerimaan (Ambil dari Detail Pengadaan) -->
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-plus-circle"></i> Pilih Barang yang Diterima (Dari Detail Pengadaan)
                </div>
                <div class="card-body">
                    <?php if ($detail_pengadaan->num_rows > 0): ?>
                        <form method="POST">
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label fw-bold">Pilih Barang</label>
                                    <select name="iddetail_pengadaan" id="selectBarang" class="form-select" required>
                                        <option value="">-- Pilih Barang --</option>
                                        <?php 
                                        $detail_pengadaan->data_seek(0);
                                        while($dp = $detail_pengadaan->fetch_assoc()): 
                                        ?>
                                            <option value="<?= $dp['iddetail_pengadaan'] ?>" 
                                                    data-idbarang="<?= $dp['idbarang'] ?>"
                                                    data-harga="<?= $dp['harga_satuan'] ?>"
                                                    data-max="<?= $dp['sisa_belum_terima'] ?>">
                                                <?= $dp['nama_barang'] ?> - Sisa: <?= $dp['sisa_belum_terima'] ?> <?= $dp['nama_satuan'] ?> 
                                                (Rp <?= number_format($dp['harga_satuan'], 0, ',', '.') ?>)
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                    <input type="hidden" name="idbarang" id="idbarang">
                                    <input type="hidden" name="harga_satuan" id="harga_satuan">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-bold">Jumlah Diterima</label>
                                    <input type="number" name="jumlah_terima" id="jumlah_terima" class="form-control" min="1" placeholder="0" required>
                                    <small class="text-muted" id="info_max"></small>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label fw-bold">Harga Satuan</label>
                                    <input type="text" id="display_harga" class="form-control" readonly>
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" name="tambah" class="btn btn-success w-100">
                                        <i class="bi bi-plus-lg"></i> Terima
                                    </button>
                                </div>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">
                            <i class="bi bi-check-circle-fill"></i> Semua barang dari pengadaan ini sudah diterima lengkap!
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tabel Detail Penerimaan (Yang Sudah Disave) -->
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-table"></i> Barang yang Sudah Diterima
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Barang</th>
                                <th>Jenis</th>
                                <th>Satuan</th>
                                <th>Harga Satuan</th>
                                <th>Jumlah Terima</th>
                                <th>Subtotal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            $total_terima = 0;
                            $detail_penerimaan->data_seek(0);
                            while($dpen = $detail_penerimaan->fetch_assoc()): 
                                $total_terima++;
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td><strong><?= $dpen['nama_barang'] ?></strong></td>
                                <td><?= $dpen['jenis'] ?></td>
                                <td class="text-center"><?= $dpen['nama_satuan'] ?></td>
                                <td class="text-end">Rp <?= number_format($dpen['harga_satuan'], 0, ',', '.') ?></td>
                                <td class="text-center"><strong><?= $dpen['jumlah_terima'] ?></strong></td>
                                <td class="text-end"><strong>Rp <?= number_format($dpen['subtotal'], 0, ',', '.') ?></strong></td>
                                <td class="text-center">
                                    <a href="?id=<?= $idpenerimaan ?>&hapus=<?= $dpen['iddetail_penerimaan'] ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Hapus detail penerimaan ini?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            
                            <?php if ($total_terima == 0): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                    <p class="mb-0 mt-2">Belum ada barang yang diterima</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Auto-fill harga & validasi jumlah
document.getElementById('selectBarang').addEventListener('change', function(){
    const selected = this.options[this.selectedIndex];
    const idbarang = selected.getAttribute('data-idbarang');
    const harga = selected.getAttribute('data-harga');
    const max = selected.getAttribute('data-max');
    
    document.getElementById('idbarang').value = idbarang || '';
    document.getElementById('harga_satuan').value = harga || '';
    document.getElementById('display_harga').value = harga ? 'Rp ' + parseInt(harga).toLocaleString('id-ID') : '';
    document.getElementById('jumlah_terima').max = max || '';
    document.getElementById('info_max').textContent = max ? 'Max: ' + max : '';
});
</script>
</body>
</html>