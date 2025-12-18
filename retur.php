<?php
require_once 'config.php';
checkLogin();

// retur barang
if (isset($_POST['tambah'])) {
    $idpenerimaan = intval($_POST['idpenerimaan']);
    $iduser = $_SESSION['iduser'];
    
    $check = $conn->query("SELECT * FROM penerimaan WHERE idpenerimaan = $idpenerimaan");
    if ($check->num_rows == 0) {
        $_SESSION['error'] = "Penerimaan tidak ditemukan!";
        header("Location: retur.php");
        exit;
    }
    
    $sql = "INSERT INTO retur (idpenerimaan, iduser) VALUES ($idpenerimaan, $iduser)";
    
    if ($conn->query($sql)) {
        $idretur = $conn->insert_id;
        $_SESSION['message'] = "Retur berhasil dibuat! Silakan pilih barang yang akan diretur.";
        header("Location: detail_retur.php?id=$idretur");
        exit;
    } else {
        $_SESSION['error'] = "Gagal membuat retur: " . $conn->error;
    }
}

if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    
    $details = $conn->query("
        SELECT dr.jumlah, dp.idbarang 
        FROM detail_retur dr
        JOIN detail_penerimaan dp ON dr.iddetail_penerimaan = dp.iddetail_penerimaan
        WHERE dr.idretur = $id
    ");
    
    while ($d = $details->fetch_assoc()) {
        $conn->query("UPDATE barang SET stok = stok + {$d['jumlah']} WHERE idbarang = {$d['idbarang']}");
    }
    
    // Hapus detail retur
    $conn->query("DELETE FROM detail_retur WHERE idretur = $id");
    // Hapus retur
    $conn->query("DELETE FROM retur WHERE idretur = $id");
    
    $_SESSION['message'] = "Retur berhasil dihapus!";
    header("Location: retur.php");
    exit;
}

$result = $conn->query("
    SELECT 
        r.*,
        p.idpengadaan,
        v.nama_vendor,
        u.username,
        (SELECT COUNT(*) FROM detail_retur WHERE idretur = r.idretur) as total_item,
        (SELECT COALESCE(SUM(jumlah), 0) FROM detail_retur WHERE idretur = r.idretur) as total_qty
    FROM retur r
    LEFT JOIN penerimaan p ON r.idpenerimaan = p.idpenerimaan
    LEFT JOIN vendor v ON p.idvendor = v.idvendor
    LEFT JOIN user u ON r.iduser = u.iduser
    ORDER BY r.idretur DESC
");

$penerimaan = $conn->query("
    SELECT 
        p.*,
        v.nama_vendor,
        (SELECT COUNT(*) FROM detail_penerimaan WHERE idpenerimaan = p.idpenerimaan) as total_item
    FROM penerimaan p
    LEFT JOIN vendor v ON p.idvendor = v.idvendor
    WHERE p.status = '1'
    HAVING total_item > 0
    ORDER BY p.idpenerimaan DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Retur Barang - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg,  #313d74ff 0%, #624084ff 100%); min-height: 100vh; padding: 20px 0; }
        .main-container { background: white; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); overflow: hidden; max-width: 1400px; margin: 0 auto; }
        .header-section { background: linear-gradient(135deg, #4763dfff 0%, #9c79beff 100%); color: white; padding: 2rem 2.5rem; }
        .header-section h3 { margin: 0; font-weight: 700; font-size: 1.8rem; }
        .btn-back { background: rgba(255,255,255,0.2); border: 2px solid white; color: white; padding: 0.5rem 1.5rem; border-radius: 25px; text-decoration: none; font-weight: 600; }
        .btn-back:hover { background: white; color: #ef4444; }
        .content-section { padding: 2rem 2.5rem; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 2rem; }
        .card-header { background: linear-gradient(135deg, #4763dfff 0%, #9c79beff 100%); color: white; padding: 1.2rem 1.5rem; font-weight: 700; }
        .card-header.list { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .form-control, .form-select { border: 2px solid #e5e7eb; border-radius: 10px; padding: 0.65rem 1rem; }
        .form-control:focus, .form-select:focus { border-color: #ef4444; box-shadow: 0 0 0 3px rgba(239,68,68,0.1); }
        .btn-danger { background: linear-gradient(135deg, #727880ff 100%, #2678dcff 0%); border: none; font-weight: 600; border-radius: 10px; }
        .btn-danger:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(239,68,68,0.3); }
        .btn-info { background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%); border: none; color: white; }
        .btn-dark { background: linear-gradient(135deg, #1f2937 0%, #111827 100%); border: none; }
        .table thead th { background: #f8f9fa; border-bottom: 2px solid #e5e7eb; padding: 1rem; font-weight: 700; text-transform: uppercase; font-size: 0.75rem; text-align: center;text-align: center !important;  }
        .table tbody tr:hover { background: #fff5f5; }
        .table tbody td { padding: 0.8rem; vertical-align: middle; }
        .alert-success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none; color: white; border-radius: 15px; }
        .alert-danger { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border: none; color: white; border-radius: 15px; }
        .badge { padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600; }
        .info-box { background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); border-left: 4px solid #ef4444; padding: 1rem; border-radius: 10px; margin-bottom: 1.5rem; }
    </style>
</head>
<body>

<div class="container my-4">
    <div class="main-container">
        <div class="header-section d-flex justify-content-between align-items-center">
            <h3><i class="bi bi-arrow-return-left"></i> Retur Barang</h3>
            <a href="index.php" class="btn-back"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <div class="content-section">
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill"></i> <?= $_SESSION['message']; unset($_SESSION['message']); ?>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle-fill"></i> <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Tambah Retur -->
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-plus-circle"></i> Buat Retur Baru
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-9">
                                <label class="form-label"><i class="bi bi-box-arrow-in-down"></i> Pilih Penerimaan</label>
                                <select name="idpenerimaan" class="form-select" required>
                                    <option value="">-- Pilih Penerimaan --</option>
                                    <?php if($penerimaan): while($p = $penerimaan->fetch_assoc()): ?>
                                    <option value="<?= $p['idpenerimaan'] ?>">
                                        Penerimaan #<?= $p['idpenerimaan'] ?> | 
                                        <?= $p['nama_vendor'] ?> | 
                                        <?= date('d/m/Y', strtotime($p['tanggal_terima'])) ?> |
                                        <?= $p['total_item'] ?> item
                                    </option>
                                    <?php endwhile; endif; ?>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" name="tambah" class="btn btn-danger w-100">
                                    <i class="bi bi-plus-lg"></i> Buat Retur
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Daftar Retur -->
            <div class="card">
                <div class="card-header list">
                    <i class="bi bi-table"></i> Daftar Retur
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tanggal</th>
                                <th>Penerimaan</th>
                                <th>Vendor</th>
                                <th>User</th>
                                <th>Total Item</th>
                                <th>Total Qty</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($result && $result->num_rows > 0): while($r = $result->fetch_assoc()): ?>
                            <tr>
                                <td class="text-center"><strong>#<?= $r['idretur'] ?></strong></td>
                                <td><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
                                <td class="text-center">
                                    <span class="badge bg-primary">#<?= $r['idpenerimaan'] ?></span>
                                </td>
                                <td><i class="bi bi-building text-success"></i> <?= $r['nama_vendor'] ?></td>
                                <td><i class="bi bi-person text-primary"></i> <?= $r['username'] ?></td>
                                <td class="text-center"><span class="badge bg-info"><?= $r['total_item'] ?> item</span></td>
                                <td class="text-center"><strong><?= $r['total_qty'] ?></strong></td>
                                <td class="text-center">
                                    <a href="detail_retur.php?id=<?= $r['idretur'] ?>" class="btn btn-info btn-sm">
                                        <i class="bi bi-eye"></i> Detail
                                    </a>
                                    <a href="?hapus=<?= $r['idretur'] ?>" class="btn btn-dark btn-sm"
                                       onclick="return confirm('Hapus retur ini? Stok akan dikembalikan.')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                    <p class="mb-0 mt-2">Belum ada data retur</p>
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
</body>
</html>