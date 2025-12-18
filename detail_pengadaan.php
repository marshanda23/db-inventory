<?php
require_once 'config.php';
checkLogin();

// mengambil ID Pengadaan
$idpengadaan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($idpengadaan == 0) {
    $_SESSION['message'] = "ID Pengadaan tidak valid!";
    header("Location: pengadaan.php");
    exit;
}

// view pengadaan
$pengadaan = $conn->query("SELECT * FROM view_pengadaan WHERE idpengadaan = $idpengadaan")->fetch_assoc();

if (!$pengadaan) {
    $_SESSION['message'] = "Pengadaan tidak ditemukan!";
    header("Location: pengadaan.php");
    exit;
}

// cek
$is_locked = ($pengadaan['status'] == '2');

// SP tambah detail - trigger after insert detail

if (isset($_POST['tambah']) && !$is_locked) {

    $idbarang = (int)$_POST['idbarang'];
    $jumlah = (int)$_POST['jumlah'];
    $conn->query("CALL sp_tambah_detail_pengadaan($idpengadaan, $idbarang, $jumlah)");

    $_SESSION['message'] = "Detail barang berhasil ditambahkan!";
    header("Location: detail_pengadaan.php?id=$idpengadaan");
    exit;
}

// trigger after delete 

if (isset($_GET['hapus']) && !$is_locked) {
    $id = (int)$_GET['hapus'];

    $conn->query("DELETE FROM detail_pengadaan WHERE iddetail_pengadaan = $id");
    // TRIGGER otomatis update total di tabel pengadaan

    $_SESSION['message'] = "Detail barang berhasil dihapus!";
    header("Location: detail_pengadaan.php?id=$idpengadaan");
    exit;
}

// mengambil detal data
$detail = $conn->query("
    SELECT dp.*, b.nama as nama_barang, b.jenis, s.nama_satuan
    FROM detail_pengadaan dp
    LEFT JOIN barang b ON dp.idbarang = b.idbarang
    LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
    WHERE dp.idpengadaan = $idpengadaan
    ORDER BY dp.iddetail_pengadaan ASC
");

// Ambil barang 
$barang = $conn->query("
    SELECT b.*, s.nama_satuan 
    FROM barang b 
    LEFT JOIN satuan s ON b.idsatuan = s.idsatuan 
    WHERE b.status = 1
");

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pengadaan #<?= $idpengadaan ?> - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        body {
            background: linear-gradient(135deg,  #313d74ff 0%, #624084ff 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px 0;
        }

        .main-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
            margin: 0 auto;
            max-width: 1400px;
        }

        .header-section {
            background: linear-gradient(135deg, #4763dfff 0%, #9c79beff 100%);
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

        .content-section {
            padding: 2rem 2.5rem;
        }

        .info-card {
            background: linear-gradient(135deg, #e0e7ff 0%, #ede9fe 100%);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-left: 5px solid #667eea;
        }

        .info-item {
            margin-bottom: 0.5rem;
        }

        .info-label {
            font-weight: 600;
            color: #4c1d95;
            margin-right: 10px;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.2rem 1.5rem;
            font-weight: 700;
            border: none;
        }

        .form-control, .form-select {
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            padding: 0.65rem 1rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border: none;
            font-weight: 600;
            border-radius: 10px;
        }

        .table {
            margin: 0;
        }

        .table thead th {
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border: none;
            border-bottom: 2px solid #e5e7eb;
            padding: 1rem;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.75rem;
            color: #374151;
            text-align: center;
            text-align: center !important;
        }

        .table tbody tr:hover {
            background: linear-gradient(135deg, #eff6ff 0%, #e0e7ff 100%);
        }

        .table tbody td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #f3f4f6;
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border: none;
        }

        .summary-box {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-radius: 15px;
            padding: 1.5rem;
            margin-top: 2rem;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 1rem;
        }

        .summary-item.total {
            font-size: 1.3rem;
            font-weight: 700;
            color: #92400e;
            border-top: 2px solid #d97706;
            padding-top: 0.5rem;
            margin-top: 0.5rem;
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
    </style>
</head>
<body>

<div class="container my-4">
    <div class="main-container">
        <div class="header-section d-flex justify-content-between align-items-center">
            <h3><i class="bi bi-list-ul"></i> Detail Pengadaan #<?= $idpengadaan ?></h3>
            <a href="pengadaan.php" class="btn-back"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <div class="content-section">
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill"></i> <?= $_SESSION['message']; unset($_SESSION['message']); ?>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($is_locked): ?>
                <div class="alert alert-warning">
                    <i class="bi bi-lock-fill"></i> <strong>Pengadaan ini sudah selesai!</strong> Data tidak dapat diubah lagi.
                </div>
            <?php endif; ?>

            <div class="info-card">
                <h5 class="mb-3"><i class="bi bi-info-circle-fill"></i> Informasi Pengadaan</h5>
                <div class="row">
                    <div class="col-md-6">
                        <div class="info-item">
                            <span class="info-label">Vendor:</span>
                            <span><?= $pengadaan['nama_vendor'] ?></span> <!-- VIEW -->
                        </div>
                        <div class="info-item">
                            <span class="info-label">User:</span>
                            <span><?= $pengadaan['username'] ?></span> <!-- VIEW -->
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-item">
                            <span class="info-label">Status:</span>
                            <?php if ($pengadaan['status'] == '1'): ?> <!-- VIEW -->
                                <span class="badge" style="background: #fbbf24; color: #78350f;">Proses</span>
                            <?php else: ?>
                                <span class="badge" style="background: #10b981; color: white;">Selesai</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!$is_locked): ?>
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-plus-circle"></i> Tambah Barang ke Pengadaan 
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label fw-bold">Pilih Barang</label>
                                <select name="idbarang" class="form-select" required>
                                    <option value="">-- Pilih Barang --</option>
                                    <?php while($b = $barang->fetch_assoc()): ?>
                                        <option value="<?= $b['idbarang'] ?>">
                                            <?= $b['nama'] ?> - <?= $b['jenis'] ?> (Rp <?= number_format($b['harga'], 0, ',', '.') ?>/<?= $b['nama_satuan'] ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Jumlah</label>
                                <input type="number" name="jumlah" class="form-control" min="1" placeholder="0" required>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" name="tambah" class="btn btn-success w-100">
                                    <i class="bi bi-plus-lg"></i> Tambah
                                </button>
                            </div>
                            </div>
                        </div>
                    <?php endif;
                ?>
                <div class="card">
                <div class="card-header">
                    <i class="bi bi-table"></i> Daftar Barang dalam Pengadaan
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Barang</th>
                                    <th>Jenis</th>
                                    <th>Satuan</th>
                                    <th>Harga Satuan</th>
                                    <th>Jumlah</th>
                                    <th>Subtotal</th>
                                    <?php if (!$is_locked): ?>
                                    <th>Aksi</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                $total_item = 0;
                                while($d = $detail->fetch_assoc()): 
                                    $total_item++;
                                ?>
                               <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td class="text-center"><strong><?= $d['nama_barang'] ?></strong></td> 
                            <td class="text-center"><?= $d['jenis'] ?></td>
                            <td class="text-center"><?= $d['nama_satuan'] ?></td>
                            <td class="text-center">Rp <?= number_format($d['harga_satuan'], 0, ',', '.') ?></td> 
                            <td class="text-center"><strong><?= $d['jumlah'] ?></strong></td>
                            <td class="text-center"><strong>Rp <?= number_format($d['sub_total'], 0, ',', '.') ?></strong></td> 
                            <?php if (!$is_locked): ?>
                            <td class="text-center">
                                <a href="?id=<?= $idpengadaan ?>&hapus=<?= $d['iddetail_pengadaan'] ?>" 
                                class="btn btn-danger btn-sm"
                                onclick="return confirm('Hapus barang ini?')">
                                    <i class="bi bi-trash"></i>
                                     </a>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endwhile; ?>
                                
                                <?php if ($total_item == 0): ?>
                                <tr>
                                    <td colspan="<?= $is_locked ? 7 : 8 ?>" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                        <p class="mb-0 mt-2">Belum ada barang dalam pengadaan ini</p>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="summary-box">
                <h5 class="mb-3"><i class="bi bi-calculator"></i> Ringkasan Total </h5>
                <div class="summary-item">
                    <span>Subtotal:</span>
                    <strong>Rp <?= number_format($pengadaan['subtotal_nilai'], 0, ',', '.') ?></strong> 
                </div>
                <div class="summary-item">
                    <span>PPN (10%):</span>
                    <strong>Rp <?= number_format($pengadaan['ppn'], 0, ',', '.') ?></strong> 
                </div>
                <div class="summary-item total">
                    <span>TOTAL:</span>
                    <strong>Rp <?= number_format($pengadaan['total_nilai'], 0, ',', '.') ?></strong> 
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>