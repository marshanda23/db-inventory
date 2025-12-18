<?php
require_once 'config.php';
checkLogin();

// Filter barang
$filter_barang = isset($_GET['idbarang']) ? intval($_GET['idbarang']) : 0;
$filter_jenis = isset($_GET['jenis']) ? $_GET['jenis'] : '';
$filter_dari = isset($_GET['dari']) ? $_GET['dari'] : '';
$filter_sampai = isset($_GET['sampai']) ? $_GET['sampai'] : '';

$list_barang = $conn->query("
    SELECT DISTINCT b.idbarang, b.nama 
    FROM kartu_stok ks
    JOIN barang b ON ks.idbarang = b.idbarang
    ORDER BY b.nama ASC
");

$where = "WHERE 1=1";
if ($filter_barang > 0) {
    $where .= " AND ks.idbarang = $filter_barang";
}
if ($filter_jenis == 'M' || $filter_jenis == 'K') {
    $where .= " AND ks.jenis_transaksi = '$filter_jenis'";
}
if ($filter_dari != '') {
    $where .= " AND DATE(ks.created_at) >= '$filter_dari'";
}
if ($filter_sampai != '') {
    $where .= " AND DATE(ks.created_at) <= '$filter_sampai'";
}

$kartu_stok = $conn->query("
    SELECT 
        ks.*,
        b.nama as nama_barang,
        s.nama_satuan
    FROM kartu_stok ks
    LEFT JOIN barang b ON ks.idbarang = b.idbarang
    LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
    $where
    ORDER BY ks.idkartu_stok DESC
");

// menghitung ringkasan
$ringkasan = $conn->query("
    SELECT 
        COALESCE(SUM(masuk), 0) as total_masuk,
        COALESCE(SUM(keluar), 0) as total_keluar
    FROM kartu_stok ks
    $where
")->fetch_assoc();

$info_barang = null;
if ($filter_barang > 0) {
    $info_barang = $conn->query("
        SELECT b.*, s.nama_satuan 
        FROM barang b 
        LEFT JOIN satuan s ON b.idsatuan = s.idsatuan 
        WHERE b.idbarang = $filter_barang
    ")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Stok - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.0.0/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.0/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.0/js/dataTables.bootstrap5.min.js"></script>
    <style>
        body {
            background: linear-gradient(135deg, #313d74ff 0%, #624084ff 100%);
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
            background: linear-gradient(135deg, #4763dfff 0%, #9c79beff 100%);
            color: white;
            padding: 2rem 2.5rem;
        }
        .header-section h3 {
            margin: 0;
            font-weight: 700;
            font-size: 1.8rem;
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
        .btn-back:hover {
            background: white;
            color: #667eea;
        }
        .content-section {
            padding: 2rem 2.5rem;
        }
        .filter-card {
            background: linear-gradient(135deg, #f0f4ff 0%, #e8ecff 100%);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 2px solid #667eea;
        }
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .summary-card {
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            color: white;
        }
        .summary-card.masuk {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        .summary-card.keluar {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        .summary-card.stok {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        }
        .summary-card h2 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
        }
        .summary-card p {
            margin: 0.5rem 0 0;
            opacity: 0.9;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.2rem 1.5rem;
            font-weight: 700;
        }
        .table thead th {
            background: #f8f9fa;
            border-bottom: 2px solid #e5e7eb;
            padding: 1rem;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.75rem;
            text-align: center;
            text-align: center !important; 
        }
        .table tbody tr:hover {
            background: #f0f4ff;
        }
        .table tbody td {
            padding: 0.8rem;
            vertical-align: middle;
        }
        .badge-masuk {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 0.25rem 0.6rem;
            border-radius: 15px;
            font-weight: 600;
            font-size: 0.7rem;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }
        .badge-keluar {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            padding: 0.25rem 0.6rem;
            border-radius: 15px;
            font-weight: 600;
            font-size: 0.7rem;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }
        .text-masuk {
            color: #059669;
            font-weight: 700;
        }
        .text-keluar {
            color: #dc2626;
            font-weight: 700;
        }
        .info-barang {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-left: 5px solid #f59e0b;
        }
        .form-control, .form-select {
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            padding: 0.5rem 1rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            font-weight: 600;
        }
        .btn-secondary {
            background: #6b7280;
            border: none;
            border-radius: 10px;
        }
    </style>
</head>
<body>

<div class="container my-4">
    <div class="main-container">
        <div class="header-section d-flex justify-content-between align-items-center">
            <h3><i class="bi bi-journal-text"></i> Kartu Stok</h3>
            <a href="index.php" class="btn-back"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <div class="content-section">
            <div class="filter-card">
                <h5 class="mb-3"><i class="bi bi-funnel"></i> Filter Data</h5>
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Pilih Barang</label>
                        <select name="idbarang" class="form-select">
                            <option value="">-- Semua Barang --</option>
                            <?php 
                            $list_barang->data_seek(0);
                            while($b = $list_barang->fetch_assoc()): 
                            ?>
                            <option value="<?= $b['idbarang'] ?>" <?= $filter_barang == $b['idbarang'] ? 'selected' : '' ?>>
                                <?= $b['nama'] ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Jenis Transaksi</label>
                        <select name="jenis" class="form-select">
                            <option value="">-- Semua --</option>
                            <option value="M" <?= $filter_jenis == 'M' ? 'selected' : '' ?>>Masuk</option>
                            <option value="K" <?= $filter_jenis == 'K' ? 'selected' : '' ?>>Keluar</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Dari Tanggal</label>
                        <input type="date" name="dari" class="form-control" value="<?= $filter_dari ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Sampai Tanggal</label>
                        <input type="date" name="sampai" class="form-control" value="<?= $filter_sampai ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i> Filter
                        </button>
                        <a href="kartu_stok.php" class="btn btn-secondary">
                            <i class="bi bi-x-lg"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <?php if ($info_barang): ?>
            <div class="info-barang">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h5 class="mb-2"><i class="bi bi-box-seam"></i> <?= $info_barang['nama'] ?></h5>
                        <p class="mb-0">
                            <strong>Jenis:</strong> <?= $info_barang['jenis'] ?> | 
                            <strong>Satuan:</strong> <?= $info_barang['nama_satuan'] ?> | 
                            <strong>Harga:</strong> Rp <?= number_format($info_barang['harga'], 0, ',', '.') ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <h4 class="mb-0">Stok Saat Ini: <strong class="text-primary"><?= $info_barang['stok'] ?></strong> <?= $info_barang['nama_satuan'] ?></h4>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="summary-cards">
                <div class="summary-card masuk">
                    <i class="bi bi-box-arrow-in-down" style="font-size: 2rem;"></i>
                    <h2><?= number_format($ringkasan['total_masuk'], 0, ',', '.') ?></h2>
                    <p>Total Masuk</p>
                </div>
                <div class="summary-card keluar">
                    <i class="bi bi-box-arrow-up" style="font-size: 2rem;"></i>
                    <h2><?= number_format($ringkasan['total_keluar'], 0, ',', '.') ?></h2>
                    <p>Total Keluar</p>
                </div>
                <div class="summary-card stok">
                    <i class="bi bi-boxes" style="font-size: 2rem;"></i>
                    <h2><?= number_format($ringkasan['total_masuk'] - $ringkasan['total_keluar'], 0, ',', '.') ?></h2>
                    <p>Selisih Stok</p>
                </div>
            </div>

            <!--Kartu Stok -->
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-table"></i> Riwayat Kartu Stok
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table id="kartustokTable" class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Tanggal</th>
                                    <th>Nama Barang</th>
                                    <th>Jenis</th>
                                    <th>Masuk</th>
                                    <th>Keluar</th>
                                    <th>Stok Akhir</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                if($kartu_stok && $kartu_stok->num_rows > 0):
                                    while($ks = $kartu_stok->fetch_assoc()): 
                                        $keterangan = ($ks['jenis_transaksi'] == 'P' || $ks['jenis_transaksi'] == 'M')
                                            ? "Penerimaan #" . $ks['idtransaksi']
                                            : "Penjualan #" . $ks['idtransaksi'];
                                ?>
                                <tr>
                                    <td class="text-center"><?= $no++ ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($ks['created_at'])) ?></td>
                                    <td><strong><?= $ks['nama_barang'] ?></strong></td>
                                    <td class="text-center">
                                        <?php if($ks['jenis_transaksi'] == 'P'): ?>
                                            <span class="badge-masuk"><i class="bi bi-arrow-down"></i> Penerimaan</span>
                                        <?php elseif($ks['jenis_transaksi'] == 'J'): ?>
                                            <span class="badge-keluar"><i class="bi bi-arrow-up"></i> Penjualan</span>
                                        <?php elseif($ks['jenis_transaksi'] == 'M'): ?>
                                            <span class="badge-masuk"><i class="bi bi-arrow-down"></i> Masuk</span>
                                        <?php else: ?>
                                            <span class="badge-keluar"><i class="bi bi-arrow-up"></i> Keluar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if($ks['masuk']): ?>
                                            <span class="text-masuk">+<?= $ks['masuk'] ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if($ks['keluar']): ?>
                                            <span class="text-keluar">-<?= $ks['keluar'] ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center"><strong><?= $ks['stock'] ?></strong></td>
                                    <td>
                                        <?php if($ks['jenis_transaksi'] == 'P' || $ks['jenis_transaksi'] == 'M'): ?>
                                            <a href="detail_penerimaan.php?id=<?= $ks['idtransaksi'] ?>" class="text-decoration-none">
                                                <i class="bi bi-box-arrow-in-down text-success"></i> <?= $keterangan ?>
                                            </a>
                                        <?php else: ?>
                                            <a href="detail_penjualan.php?id=<?= $ks['idtransaksi'] ?>" class="text-decoration-none">
                                                <i class="bi bi-cart text-danger"></i> <?= $keterangan ?>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php 
                                    endwhile;
                                else: 
                                ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                        <p class="mb-0 mt-2">Belum ada data kartu stok</p>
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
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function(){
    if($('#kartustokTable tbody tr').length > 1 || !$('#kartustokTable tbody tr td[colspan]').length) {
        $('#kartustokTable').DataTable({
            order: [[0, 'desc']],
            pageLength: 25,
            language: {
                search: "Cari:",
                paginate: { next: "»", previous: "«" },
                lengthMenu: "Tampilkan _MENU_ data"
            }
        });
    }
});
</script>
</body>
</html>