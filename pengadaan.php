<?php
require_once 'config.php';
checkLogin();

$show_all = isset($_GET['show']) && $_GET['show'] == 'all';

// Proses tambah pengadaan
if (isset($_POST['tambah'])) {
    $iduser = $_SESSION['iduser'];
    $idvendor = $_POST['idvendor'];

    // INSERT 
    $sql = "INSERT INTO pengadaan (iduser, idvendor, status) VALUES ($iduser, $idvendor, '1')";
    
    if($conn->query($sql)) {
        $idpengadaan = $conn->insert_id;
        
        $_SESSION['message'] = "Pengadaan berhasil ditambahkan!";
        header("Location: detail_pengadaan.php?id=$idpengadaan");
        exit;
    } else {
        $_SESSION['error'] = "Gagal menambah pengadaan: " . $conn->error;
    }
}

// untuk nonaktifkan
if (isset($_GET['nonaktif'])) {
    $id = intval($_GET['nonaktif']);
    
    // Query UPDATE 
    $conn->query("UPDATE pengadaan SET status = '0' WHERE idpengadaan = $id");
    $_SESSION['message'] = "Pengadaan berhasil dinonaktifkan!";
    header("Location: pengadaan.php");
    exit;
}

// untuk aktifkan
if (isset($_GET['aktif'])) {
    $id = intval($_GET['aktif']);
    
    // untuk UPDATE
    $conn->query("UPDATE pengadaan SET status = '1' WHERE idpengadaan = $id");
    $_SESSION['message'] = "Pengadaan berhasil diaktifkan!";
    header("Location: pengadaan.php");
    exit;
}

// Proses hapus pengadaan 
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    
    // Query SELECT 
    $check = $conn->query("SELECT COUNT(*) as total FROM penerimaan WHERE idpengadaan = $id");
    $result_check = $check->fetch_assoc();
    
    if($result_check['total'] > 0) {
        $_SESSION['error'] = "Tidak bisa dihapus! Sudah ada penerimaan.";
    } else {
        // DELETE 
        $conn->query("DELETE FROM detail_pengadaan WHERE idpengadaan = $id");
        $conn->query("DELETE FROM pengadaan WHERE idpengadaan = $id");
        $_SESSION['message'] = "Pengadaan berhasil dihapus!";
    }
    
    header("Location: pengadaan.php");
    exit;
}

if ($show_all) {
    // JOIN 
    $result = $conn->query("
        SELECT p.*, u.username, v.nama_vendor
        FROM pengadaan p
        LEFT JOIN user u ON p.iduser = u.iduser
        LEFT JOIN vendor v ON p.idvendor = v.idvendor
        ORDER BY p.idpengadaan DESC
    ");
} else {
    // Query JOIN 
    $result = $conn->query("
        SELECT p.*, u.username, v.nama_vendor
        FROM pengadaan p
        LEFT JOIN user u ON p.iduser = u.iduser
        LEFT JOIN vendor v ON p.idvendor = v.idvendor
        WHERE p.status IN ('1', '2')
        ORDER BY p.idpengadaan DESC
    ");
}
$vendor = $conn->query("SELECT * FROM vendor WHERE status = '1' ORDER BY nama_vendor");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengadaan - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.0.0/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.0/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.0/js/dataTables.bootstrap5.min.js"></script>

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

        .header-section h3 {
            margin: 0;
            font-weight: 700;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-section h3 i {
            font-size: 2rem;
        }

        .btn-back {
            background: rgba(255,255,255,0.2);
            border: 2px solid white;
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            transition: all 0.3s ease;
            text-decoration: none;
            font-weight: 600;
            backdrop-filter: blur(10px);
        }

        .btn-back:hover {
            background: white;
            color: #667eea;
            transform: translateY(-2px);
        }

        .content-section {
            padding: 2rem 2.5rem;
        }

        .alert-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border: none;
            color: white;
            border-radius: 15px;
            padding: 1rem 1.5rem;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
            animation: slideInDown 0.5s ease;
        }

        .alert-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border: none;
            color: white;
            border-radius: 15px;
            padding: 1rem 1.5rem;
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
            animation: slideInDown 0.5s ease;
        }

        @keyframes slideInDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.2rem 1.5rem;
            font-weight: 700;
            font-size: 1.1rem;
            border: none;
        }

        .card-body {
            padding: 1.5rem;
        }

        .info-box {
            background: linear-gradient(135deg, #e0e7ff 0%, #ede9fe 100%);
            border-left: 4px solid #667eea;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
        }

        .info-box i {
            color: #667eea;
            font-size: 1.2rem;
            margin-right: 10px;
        }

        .info-box p {
            margin: 0;
            color: #4c1d95;
            font-weight: 500;
        }

        .form-label {
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            padding: 0.65rem 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border: none;
            font-weight: 600;
            padding: 0.65rem 1.5rem;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .btn-success:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.3);
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            font-weight: 600;
            padding: 0.5rem 1.2rem;
            border-radius: 8px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .control-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 15px;
        }

        .entries-control {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .entries-control label {
            margin: 0;
            font-weight: 500;
            color: #6b7280;
        }

        .entries-control select {
            width: 80px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 0.4rem;
        }

        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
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
            letter-spacing: 0.5px;
            text-align: center !important;
        }

        .table tbody tr {
            border-bottom: 1px solid #f3f4f6;
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background: linear-gradient(135deg, #eff6ff 0%, #e0e7ff 100%);
            transform: scale(1.01);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.1);
        }

        .table tbody td {
            padding: 1rem;
            vertical-align: middle;
            border: none;
        }

        .badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }

        .badge.bg-warning {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            color: #78350f;
        }

        .badge.bg-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }

        .badge.bg-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
        }

        .btn-sm {
            margin: 2px;
            border-radius: 8px;
            font-weight: 600;
            padding: 0.4rem 0.8rem;
            transition: all 0.3s ease;
        }

        .btn-info {
            background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);
            border: none;
            color: white;
        }

        .btn-info:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(6, 182, 212, 0.4);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border: none;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
        }

        .btn-dark {
            background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
            border: none;
        }

        .btn-dark:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(31, 41, 55, 0.4);
        }

        .btn-dark:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .btn-dark:disabled:hover {
            transform: none;
            box-shadow: none;
        }

        /* DataTables Custom Styling */
        .dataTables_wrapper .dataTables_filter input {
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            margin-left: 0.5rem;
        }

        .dataTables_wrapper .dataTables_filter input:focus {
            border-color: #667eea;
            outline: none;
        }

        .dataTables_wrapper .dataTables_info {
            color: #6b7280;
            font-weight: 500;
            padding-top: 1rem;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border-radius: 8px;
            padding: 0.4rem 0.8rem;
            margin: 0 2px;
        }
        #pengadaanTable tbody td:nth-child(2) {
            text-align: center !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white !important;
            border: none;
        }
    </style>
</head>
<body>

<div class="container my-4">
    <div class="main-container">
        <div class="header-section d-flex justify-content-between align-items-center">
            <h3><i class="bi bi-truck"></i> Data Pengadaan</h3>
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

            <div class="card">
                <div class="card-header">
                    <i class="bi bi-plus-circle"></i> Tambah Pengadaan Baru
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-9">
                                <label class="form-label"><i class="bi bi-building"></i> Vendor <span class="text-danger">*</span></label>
                                <select name="idvendor" class="form-select" required>
                                    <option value="">-- Pilih Vendor --</option>
                                    <?php 
                                    if ($vendor) {
                                        $vendor->data_seek(0);
                                        while($v = $vendor->fetch_assoc()): 
                                    ?>
                                    <option value="<?= $v['idvendor'] ?>"><?= $v['nama_vendor'] ?></option>
                                    <?php 
                                        endwhile; 
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" name="tambah" class="btn btn-success w-100">
                                    <i class="bi bi-plus-lg"></i> Buat Pengadaan
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="control-bar">
                <div>
                    <?php if ($show_all): ?>
                        <a href="pengadaan.php" class="btn btn-primary">
                            <i class="bi bi-funnel"></i> Tampilkan Proses & Selesai
                        </a>
                    <?php else: ?>
                        <a href="pengadaan.php?show=all" class="btn btn-success">
                            <i class="bi bi-list-ul"></i> Tampilkan Semua Data
                        </a>
                    <?php endif; ?>
                </div>

                <div class="entries-control">
                    <label>Tampilkan</label>
                    <select id="entries" class="form-select">
                        <option value="10" selected>10</option>
                        <option value="25">25</option>
                    </select>
                    <span>data</span>
                </div>
            </div>

            <div class="table-container">
                <table id="pengadaanTable" class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tanggal</th>
                            <th>User</th>
                            <th>Vendor</th>
                            <th>Subtotal</th>
                            <th>PPN (10%)</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($result && $result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()): 
                                // mengecek apakah sudah ada penerimaan
                                $check_penerimaan = $conn->query("SELECT COUNT(*) as total FROM penerimaan WHERE idpengadaan = {$row['idpengadaan']}");
                                $has_penerimaan = $check_penerimaan->fetch_assoc()['total'] > 0;
                        ?>
                        <tr>
                            <td class="text-center"><strong>#<?= $row['idpengadaan'] ?></strong></td>
                            <td><?= date('d/m/Y H:i', strtotime($row['timestamp'])) ?></td>
                            <td><i class="bi bi-person-fill text-primary"></i> <?= $row['username'] ?></td>
                            <td><i class="bi bi-building text-success"></i> <?= $row['nama_vendor'] ?></td>
                            <td class="text-end">Rp <?= number_format($row['subtotal_nilai'], 0, ',', '.') ?></td>
                            <td class="text-end">Rp <?= number_format($row['ppn'], 0, ',', '.') ?></td>
                            <td class="text-end"><strong>Rp <?= number_format($row['total_nilai'], 0, ',', '.') ?></strong></td>
                            <td class="text-center">
                                <?php if ($row['status'] == '1'): ?>
                                    <span class="badge bg-warning">🟡 Proses</span>
                                <?php elseif ($row['status'] == '2'): ?>
                                    <span class="badge bg-success">🟢 Selesai</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">🔴 Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <!-- Detail  -->
                                <a href="detail_pengadaan.php?id=<?= $row['idpengadaan'] ?>" class="btn btn-info btn-sm" title="Lihat Detail">
                                    <i class="bi bi-list-ul"></i> Detail
                                </a>

                                <!-- Nonaktif/Aktif -->
                                <?php if ($row['status'] != '0'): ?>
                                    <a href="?nonaktif=<?= $row['idpengadaan'] ?>" 
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Yakin ingin menonaktifkan pengadaan ini?')"
                                        title="Nonaktifkan">
                                        <i class="bi bi-x-circle"></i>
                                    </a>
                                <?php else: ?>
                                    <a href="?aktif=<?= $row['idpengadaan'] ?>" 
                                        class="btn btn-success btn-sm"
                                        title="Aktifkan">
                                        <i class="bi bi-check-circle"></i>
                                    </a>
                                <?php endif; ?>

                                <!-- Tombol Hapus-->
                                <?php if ($has_penerimaan): ?>
                                    <button class="btn btn-dark btn-sm" 
                                            disabled 
                                            title="Tidak bisa dihapus, sudah ada penerimaan">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                <?php else: ?>
                                    <a href="?hapus=<?= $row['idpengadaan'] ?>" 
                                        class="btn btn-dark btn-sm"
                                        onclick="return confirm('apakah anda yakin ingin menghapus pengadaan ini? Data tidak bisa dikembalikan!')"
                                        title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php 
                            endwhile;
                        } else {
                        ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                <p class="mt-2">Belum ada data pengadaan</p>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function()
    // Initialize DataTable
var hasData = $('#pengadaanTable tbody tr').length > 0 && 
              !$('#pengadaanTable tbody tr td[colspan]').length;

if (hasData) {
    var table = $('#pengadaanTable').DataTable({
        order: [[0, 'desc']],
        pageLength: parseInt($('#entries').val() || 10),
        lengthChange: false,
        language: {
            search: "Cari:",
            infoEmpty: "Tidak ada data",
            infoFiltered: "(difilter dari _MAX_ total data)",
            paginate: {
                next: "»",
                previous: "«"
            },
            zeroRecords: "Tidak ada data yang cocok"
        }
    });

    $('#entries').on('change', function(){
        var val = parseInt($(this).val());
        if (!isNaN(val) && table) {
            table.page.len(val).draw();
        }
    });
    
    $('#entries').on('change', function(){
        var val = parseInt($(this).val());
        if (!isNaN(val) && table) {
            table.page.len(val).draw();
        }
    });
});
</script>

</body>
</html>