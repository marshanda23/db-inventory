<?php 
require_once 'config.php';
checkLogin();

// === Statistik Data Master ===
$total_barang = $conn->query("SELECT COUNT(*) as total FROM barang WHERE status = 1")->fetch_assoc()['total'];
$total_vendor = $conn->query("SELECT COUNT(*) as total FROM vendor WHERE status = 1")->fetch_assoc()['total'];
$total_satuan = $conn->query("SELECT COUNT(*) as total FROM satuan WHERE status = 1")->fetch_assoc()['total'];
$total_user = $conn->query("SELECT COUNT(*) as total FROM user")->fetch_assoc()['total'];

// === Statistik Transaksi ===
$total_pengadaan = $conn->query("SELECT COUNT(*) as total FROM pengadaan")->fetch_assoc()['total'];
$total_penerimaan = $conn->query("SELECT COUNT(*) as total FROM penerimaan")->fetch_assoc()['total'];
$total_penjualan = $conn->query("SELECT COUNT(*) as total FROM penjualan")->fetch_assoc()['total'];

// === Barang terbaru ===
$recent_items = $conn->query("SELECT b.*, s.nama_satuan FROM barang b 
                              LEFT JOIN satuan s ON b.idsatuan = s.idsatuan 
                              WHERE b.status = 1 ORDER BY b.idbarang DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #313d74ff 0%, #624084ff 100%);
        }
        .nav-link {
            color: rgba(255, 255, 255, 1);
            padding: 12px 20px;
            margin: 5px 10px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .nav-link:hover, .nav-link.active {
            background: rgba(255,255,255,0.2);
            color: white;
        }
        .nav-link i.bi-chevron-down {
            transition: transform 0.3s;
        }
        .nav-link[aria-expanded="true"] i.bi-chevron-down {
            transform: rotate(180deg);
        }
        .stat-card {
            border-left: 4px solid;
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px hsla(237, 76%, 65%, 1.00);
        }
    </style>
</head>
<body class="bg-light">
<div class="container-fluid">
    <div class="row">
        <!-- SIDEBAR -->
        <div class="col-md-2 sidebar p-0">
            <div class="p-3 text-white">
                <h4 class="text-center mb-4">
                    <i class="bi bi-box-seam"></i> Inventory
                </h4>
                <hr class="text-white">
                <div class="text-center mb-3">
                    <i class="bi bi-person-circle" style="font-size: 3rem;"></i>
                    <h6 class="mt-2"><?= $_SESSION['username'] ?></h6>
                    <small><?= $_SESSION['nama_role'] ?></small>
                </div>
                <hr class="text-white">
            </div>
            
            <nav class="nav flex-column">
                <!-- Dashboard -->
                <a class="nav-link active" href="index.php">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
                
                <!-- Data Master -->
                <a class="nav-link" href="data_master.php">
                    <i class="bi bi-database"></i> Data Master
                </a>
                
                <hr class="text-white mx-3">
                
                <!-- Transaksi Pengadaan (dengan dropdown) -->
                <a class="nav-link" data-bs-toggle="collapse" href="#menuPengadaan" aria-expanded="false">
                    <i class="bi bi-truck"></i> Transaksi Pengadaan
                    <i class="bi bi-chevron-down float-end"></i>
                </a>
                <div class="collapse" id="menuPengadaan">
                    <a class="nav-link ps-5" href="pengadaan.php">
                        <i class="bi bi-file-text"></i> Pengadaan
                    </a>
                    <a class="nav-link ps-5" href="penerimaan.php">
                        <i class="bi bi-box-arrow-in-down"></i> Penerimaan
                    </a>
                </div>
                
                <!-- Transaksi Penjualan -->
                <a class="nav-link" data-bs-toggle="collapse" href="#menuPenjualan" aria-expanded="false">
                    <i class="bi bi-cash-coin"></i> Transaksi Penjualan
                    <i class="bi bi-chevron-down float-end"></i>
                </a>
                <div class="collapse" id="menuPenjualan">
                    <a class="nav-link ps-5" href="penjualan.php">
                        <i class="bi bi-receipt"></i> Penjualan
                    </a>
                </div>
                
                <hr class="text-white mx-3">
                
                <!-- Laporan & Monitoring -->
                <a class="nav-link" data-bs-toggle="collapse" href="#menuLaporan" aria-expanded="false">
                    <i class="bi bi-graph-up"></i> Laporan & Monitoring
                    <i class="bi bi-chevron-down float-end"></i>
                </a>
                <div class="collapse" id="menuLaporan">
                    <a class="nav-link ps-5" href="kartu_stok.php">
                        <i class="bi bi-clipboard-data"></i> Kartu Stok
                    </a>
                    <a class="nav-link ps-5" href="retur.php">
                        <i class="bi bi-arrow-return-left"></i> Retur Barang
                    </a>
                    <a class="nav-link ps-5" href="laporan_pengadaan.php">
                        <i class="bi bi-file-earmark-text"></i> Lap. Pengadaan
                    </a>
                    <a class="nav-link ps-5" href="laporan_penerimaan.php">
                        <i class="bi bi-file-earmark-text"></i> Lap. Penerimaan
                    </a>
                    <a class="nav-link ps-5" href="laporan_penjualan.php">
                        <i class="bi bi-file-earmark-text"></i> Lap. Penjualan
                    </a>
                </div>
                
                <hr class="text-white mx-3">
                
                <!-- Logout -->
                <a class="nav-link" href="logout.php">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </nav>
        </div>

        <!-- MAIN CONTENT -->
        <div class="col-md-10 p-4">
            <h2 class="mb-4">Dashboard</h2>

            <!-- Pesan -->
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-<?= $_SESSION['msg_type'] ?> alert-dismissible fade show">
                    <?= $_SESSION['message'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['message']); unset($_SESSION['msg_type']); ?>
            <?php endif; ?>

            <!-- STATISTIK DATA MASTER -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card stat-card border-primary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted">Total Barang</h6>
                                    <h3><?= $total_barang ?></h3>
                                </div>
                                <i class="bi bi-box text-primary" style="font-size: 2.5rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card stat-card border-success">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted">Total Vendor</h6>
                                    <h3><?= $total_vendor ?></h3>
                                </div>
                                <i class="bi bi-building text-success" style="font-size: 2.5rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card stat-card border-warning">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted">Total Satuan</h6>
                                    <h3><?= $total_satuan ?></h3>
                                </div>
                                <i class="bi bi-rulers text-warning" style="font-size: 2.5rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card stat-card border-info">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted">Total User</h6>
                                    <h3><?= $total_user ?></h3>
                                </div>
                                <i class="bi bi-people text-info" style="font-size: 2.5rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STATISTIK TRANSAKSI -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card stat-card border-secondary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted">Total Pengadaan</h6>
                                    <h3><?= $total_pengadaan ?></h3>
                                </div>
                                <i class="bi bi-truck text-secondary" style="font-size: 2.5rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card stat-card border-danger">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted">Total Penerimaan</h6>
                                    <h3><?= $total_penerimaan ?></h3>
                                </div>
                                <i class="bi bi-box-arrow-in-down text-danger" style="font-size: 2.5rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card stat-card border-success">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted">Total Penjualan</h6>
                                    <h3><?= $total_penjualan ?></h3>
                                </div>
                                <i class="bi bi-cash-coin text-success" style="font-size: 2.5rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BARANG TERBARU -->
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-clock-history"></i> Barang Terbaru</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Barang</th>
                                    <th>Satuan</th>
                                    <th>Harga</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($item = $recent_items->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $item['idbarang'] ?></td>
                                    <td><?= $item['nama'] ?></td>
                                    <td><?= $item['nama_satuan'] ?></td>
                                    <td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>