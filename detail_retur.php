<?php
require_once 'config.php';
checkLogin();

$idretur = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($idretur == 0) {
    $_SESSION['error'] = "ID Retur tidak valid!";
    header("Location: retur.php");
    exit;
}

// mengambil data retur
$retur = $conn->query("
    SELECT r.*, p.idpenerimaan, p.idpengadaan, v.nama_vendor, u.username
    FROM retur r
    LEFT JOIN penerimaan p ON r.idpenerimaan = p.idpenerimaan
    LEFT JOIN vendor v ON p.idvendor = v.idvendor
    LEFT JOIN user u ON r.iduser = u.iduser
    WHERE r.idretur = $idretur
")->fetch_assoc();

if (!$retur) {
    $_SESSION['error'] = "Retur tidak ditemukan!";
    header("Location: retur.php");
    exit;
}

$idpenerimaan = $retur['idpenerimaan'];

if (isset($_POST['tambah'])) {
    $iddetail_penerimaan = intval($_POST['iddetail_penerimaan']);
    $jumlah = intval($_POST['jumlah']);
    $alasan = $conn->real_escape_string($_POST['alasan']);
    
    // mengambil data detail penerimaan
    $dp = $conn->query("
        SELECT dp.*, b.stok 
        FROM detail_penerimaan dp
        JOIN barang b ON dp.idbarang = b.idbarang
        WHERE dp.iddetail_penerimaan = $iddetail_penerimaan
    ")->fetch_assoc();
    
    if (!$dp) {
        $_SESSION['error'] = "Detail penerimaan tidak ditemukan!";
        header("Location: detail_retur.php?id=$idretur");
        exit;
    }
    
    if ($jumlah > $dp['stok']) {
        $_SESSION['error'] = "Jumlah retur melebihi stok yang tersedia! Stok: {$dp['stok']}";
        header("Location: detail_retur.php?id=$idretur");
        exit;
    }
    
    $check = $conn->query("SELECT * FROM detail_retur WHERE idretur = $idretur AND iddetail_penerimaan = $iddetail_penerimaan");
    if ($check->num_rows > 0) {
        $_SESSION['error'] = "Barang ini sudah ditambahkan ke retur!";
        header("Location: detail_retur.php?id=$idretur");
        exit;
    }

    $sql = "INSERT INTO detail_retur (idretur, iddetail_penerimaan, jumlah, alasan)
            VALUES ($idretur, $iddetail_penerimaan, $jumlah, '$alasan')";
    
    if ($conn->query($sql)) {
  
        $conn->query("UPDATE barang SET stok = stok - $jumlah WHERE idbarang = {$dp['idbarang']}");
        
        $stok_baru = $conn->query("SELECT stok FROM barang WHERE idbarang = {$dp['idbarang']}")->fetch_assoc()['stok'];
        $conn->query("INSERT INTO kartu_stok (idbarang, jenis_transaksi, keluar, stock, idtransaksi)
                      VALUES ({$dp['idbarang']}, 'R', $jumlah, $stok_baru, $idretur)");
        
        $_SESSION['message'] = "Barang berhasil ditambahkan ke retur!";
    } else {
        $_SESSION['error'] = "Gagal: " . $conn->error;
    }
    
    header("Location: detail_retur.php?id=$idretur");
    exit;
}

if (isset($_GET['hapus_detail'])) {
    $id = intval($_GET['hapus_detail']);
    
    $detail = $conn->query("
        SELECT dr.*, dp.idbarang 
        FROM detail_retur dr
        JOIN detail_penerimaan dp ON dr.iddetail_penerimaan = dp.iddetail_penerimaan
        WHERE dr.iddetail_retur = $id
    ")->fetch_assoc();
    
    if ($detail) {
        // Kembalikan stok
        $conn->query("UPDATE barang SET stok = stok + {$detail['jumlah']} WHERE idbarang = {$detail['idbarang']}");
        
        // Hapus detail retur
        $conn->query("DELETE FROM detail_retur WHERE iddetail_retur = $id");
        
        $_SESSION['message'] = "Detail retur berhasil dihapus!";
    }
    
    header("Location: detail_retur.php?id=$idretur");
    exit;
}

$barang_penerimaan = $conn->query("
    SELECT 
        dp.*,
        b.nama as nama_barang,
        b.jenis,
        b.stok as stok_tersedia,
        s.nama_satuan
    FROM detail_penerimaan dp
    LEFT JOIN barang b ON dp.idbarang = b.idbarang
    LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
    WHERE dp.idpenerimaan = $idpenerimaan
    AND b.stok > 0
    AND dp.iddetail_penerimaan NOT IN (
        SELECT iddetail_penerimaan FROM detail_retur WHERE idretur = $idretur
    )
    ORDER BY b.nama ASC
");

$detail_retur = $conn->query("
    SELECT 
        dr.*,
        dp.idbarang,
        dp.jumlah_terima,
        dp.harga_satuan,
        b.nama as nama_barang,
        b.jenis,
        s.nama_satuan
    FROM detail_retur dr
    LEFT JOIN detail_penerimaan dp ON dr.iddetail_penerimaan = dp.iddetail_penerimaan
    LEFT JOIN barang b ON dp.idbarang = b.idbarang
    LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
    WHERE dr.idretur = $idretur
    ORDER BY dr.iddetail_retur ASC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Retur #<?= $idretur ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg,  #313d74ff 0%, #624084ff 100%);  min-height: 100vh; padding: 20px 0; }
        .main-container { background: white; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); overflow: hidden; max-width: 1400px; margin: 0 auto; }
        .header-section { background: linear-gradient(135deg, #4763dfff 0%, #9c79beff 100%); color: white; padding: 2rem 2.5rem; }
        .header-section h3 { margin: 0; font-weight: 700; font-size: 1.8rem; }
        .btn-back { background: rgba(255,255,255,0.2); border: 2px solid white; color: white; padding: 0.5rem 1.5rem; border-radius: 25px; text-decoration: none; font-weight: 600; }
        .btn-back:hover { background: white; color: #ef4444; }
        .content-section { padding: 2rem 2.5rem; }
        .info-card { background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); border-radius: 15px; padding: 1.5rem; margin-bottom: 2rem; border-left: 5px solid #ef4444; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 2rem; }
        .card-header { background: linear-gradient(135deg, #4763dfff 0%, #9c79beff 100%); color: white; padding: 1.2rem 1.5rem; font-weight: 700; }
        .card-header.success { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .form-control, .form-select { border: 2px solid #e5e7eb; border-radius: 10px; padding: 0.65rem 1rem; }
        .form-control:focus, .form-select:focus { border-color: #ef4444; box-shadow: 0 0 0 3px rgba(239,68,68,0.1); }
        .btn-danger { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border: none; font-weight: 600; border-radius: 10px; }
        .table thead th { background: #f8f9fa; border-bottom: 2px solid #e5e7eb; padding: 1rem; font-weight: 700; text-transform: uppercase; font-size: 0.75rem; text-align: center; }
        .table tbody td { padding: 0.8rem; vertical-align: middle; }
        .alert-success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none; color: white; border-radius: 15px; }
        .alert-danger { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border: none; color: white; border-radius: 15px; }
        .badge { padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600; }
        .stok-badge { background: #dbeafe; color: #1e40af; padding: 0.3rem 0.8rem; border-radius: 15px; font-weight: 600; font-size: 0.8rem; }
    </style>
</head>
<body>

<div class="container my-4">
    <div class="main-container">
        <div class="header-section d-flex justify-content-between align-items-center">
            <h3><i class="bi bi-arrow-return-left"></i> Detail Retur #<?= $idretur ?></h3>
            <a href="retur.php" class="btn-back"><i class="bi bi-arrow-left"></i> Kembali</a>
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

            <!-- Retur -->
            <div class="info-card">
                <h5 class="mb-3"><i class="bi bi-info-circle-fill text-danger"></i> Informasi Retur</h5>
                <div class="row">
                    <div class="col-md-3">
                        <strong>ID Retur:</strong> <span class="badge bg-danger">#<?= $idretur ?></span>
                    </div>
                    <div class="col-md-3">
                        <strong>Penerimaan:</strong> <span class="badge bg-primary">#<?= $idpenerimaan ?></span>
                    </div>
                    <div class="col-md-3">
                        <strong>Vendor:</strong> <?= $retur['nama_vendor'] ?>
                    </div>
                    <div class="col-md-3">
                        <strong>Tanggal:</strong> <?= date('d/m/Y H:i', strtotime($retur['created_at'])) ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <i class="bi bi-plus-circle"></i> Pilih Barang yang Diretur
                </div>
                <div class="card-body">
                    <?php if ($barang_penerimaan && $barang_penerimaan->num_rows > 0): ?>
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Pilih Barang</label>
                                <select name="iddetail_penerimaan" id="selectBarang" class="form-select" required>
                                    <option value="">-- Pilih Barang --</option>
                                    <?php while($bp = $barang_penerimaan->fetch_assoc()): ?>
                                    <option value="<?= $bp['iddetail_penerimaan'] ?>" data-stok="<?= $bp['stok_tersedia'] ?>">
                                        <?= $bp['nama_barang'] ?> (Stok: <?= $bp['stok_tersedia'] ?> <?= $bp['nama_satuan'] ?>)
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Jumlah Retur</label>
                                <input type="number" name="jumlah" id="jumlah" class="form-control" min="1" required>
                                <small class="text-muted" id="info_stok"></small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Alasan Retur</label>
                                <input type="text" name="alasan" class="form-control" placeholder="Rusak, tidak sesuai, dll" required>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" name="tambah" class="btn btn-danger w-100">
                                    <i class="bi bi-plus-lg"></i> Tambah
                                </button>
                            </div>
                        </div>
                    </form>
                    <?php else: ?>
                    <div class="alert alert-success mb-0">
                        <i class="bi bi-check-circle-fill"></i> Semua barang dari penerimaan ini sudah ditambahkan ke retur atau stok habis.
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header success">
                    <i class="bi bi-table"></i> Barang yang Diretur
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Barang</th>
                                <th>Jenis</th>
                                <th>Satuan</th>
                                <th>Jumlah Retur</th>
                                <th>Alasan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            if($detail_retur && $detail_retur->num_rows > 0):
                                while($dr = $detail_retur->fetch_assoc()): 
                            ?>
                            <tr>
                               <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td class="text-center"><strong><?= $dr['nama_barang'] ?></strong></td>
                                <td class="text-center"><?= $dr['jenis'] ?></td>
                                <td class="text-center"><?= $dr['nama_satuan'] ?></td>
                                <td class="text-center"><span class="badge bg-danger"><?= $dr['jumlah'] ?></span></td>
                                <td class="text-center"><?= $dr['alasan'] ?></td>
                                <td class="text-center">
                                    <a href="?id=<?= $idretur ?>&hapus_detail=<?= $dr['iddetail_retur'] ?>" 
                                       class="btn btn-dark btn-sm"
                                       onclick="return confirm('Hapus item ini? Stok akan dikembalikan.')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                    <p class="mb-0 mt-2">Belum ada barang yang diretur</p>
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
document.getElementById('selectBarang')?.addEventListener('change', function(){
    const stok = this.options[this.selectedIndex].dataset.stok;
    document.getElementById('jumlah').max = stok;
    document.getElementById('info_stok').textContent = stok ? 'Max: ' + stok : '';
});

document.getElementById('jumlah')?.addEventListener('input', function(){
    const max = parseInt(this.max);
    if (parseInt(this.value) > max) {
        this.value = max;
        alert('Jumlah tidak boleh melebihi stok!');
    }
});
</script>
</body>
</html>