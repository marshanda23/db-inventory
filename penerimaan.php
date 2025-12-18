<?php
require_once 'config.php';
checkLogin();

if (isset($_POST['tambah'])) {
    $idpengadaan = $_POST['idpengadaan'];
    $iduser = $_SESSION['iduser'];
    
    // mengambil data pengadaan 
    $pengadaan_data = $conn->query("SELECT idvendor FROM pengadaan WHERE idpengadaan = $idpengadaan")->fetch_assoc();
    
    if (!$pengadaan_data) {
        $_SESSION['message'] = "Pengadaan tidak ditemukan!";
        $_SESSION['msg_type'] = "danger";
        header("Location: penerimaan.php");
        exit;
    }
    
    $idvendor = $pengadaan_data['idvendor'];
    $tanggal_terima = date('Y-m-d'); 
    $status = '1';
    
    // SP Tambah Penerimaan
    $conn->query("CALL sp_tambah_penerimaan($idvendor, '$tanggal_terima', '$status', $idpengadaan, $iduser)");
    
    // ID penerimaan 
    $last_id_result = $conn->query("SELECT LAST_INSERT_ID() as id");
    $last_id = $last_id_result->fetch_assoc()['id'];
    
    $_SESSION['message'] = "Penerimaan berhasil ditambahkan! Silakan pilih barang yang diterima.";
    header("Location: detail_penerimaan.php?id=$last_id");
    exit;
}

// HAPUS
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $conn->query("CALL sp_hapus_penerimaan($id)");
    $_SESSION['message'] = "Penerimaan berhasil dihapus!";
    header("Location: penerimaan.php");
    exit;
}

// VIEW DATA 
$result = $conn->query("
    SELECT *
    FROM view_penerimaan
    WHERE idpengadaan IS NOT NULL 
      AND idpengadaan > 0
    ORDER BY idpenerimaan DESC
");
// masih proses (status)
$pengadaan = $conn->query("SELECT * FROM view_pengadaan WHERE status = '1' ORDER BY idpengadaan DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penerimaan - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.0.0/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.0/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.0/js/dataTables.bootstrap5.min.js"></script>

    <style>
        body {
            background: linear-gradient(135deg,  #313d74ff 0%,#624084ff 100%);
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

        .btn-back {
            background: rgba(255,255,255,0.2);
            border: 2px solid white;
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            transition: all 0.3s ease;
            text-decoration: none;
            font-weight: 600;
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

        @keyframes slideInDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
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

        .btn-dark {
            background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
            border: none;
        }

        .btn-dark:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(31, 41, 55, 0.4);
        }
    </style>
</head>
<body>

<div class="container my-4">
    <div class="main-container">

        <div class="header-section d-flex justify-content-between align-items-center">
            <h3><i class="bi bi-box-arrow-in-down"></i> Data Penerimaan Barang</h3>
            <a href="index.php" class="btn-back"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <div class="content-section">
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill"></i> <?= $_SESSION['message']; unset($_SESSION['message']); ?>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <i class="bi bi-plus-circle"></i> Tambah Penerimaan Baru
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-9">
                                <label class="form-label">
                                    <i class="bi bi-truck"></i> Pilih Pengadaan yang Akan Diterima
                                </label>
                                <select name="idpengadaan" class="form-select" required>
                                    <option value="">-- Pilih Pengadaan --</option>
                                    <?php while($p = $pengadaan->fetch_assoc()): ?>
                                        <option value="<?= $p['idpengadaan'] ?>">
                                            ID: <?= $p['idpengadaan'] ?> | 
                                            Vendor: <?= $p['nama_vendor'] ?> | 
                                            Total: Rp <?= number_format($p['total_nilai'], 0, ',', '.') ?> | 
                                            <?= date('d/m/Y', strtotime($p['timestamp'])) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                                <small class="text-muted d-block mt-2">
                                </small>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" name="tambah" class="btn btn-success w-100">
                                    <i class="bi bi-plus-lg"></i> Buat Penerimaan
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- TABEL DATA PENERIMAAN -->
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-table"></i> Daftar Penerimaan
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table id="penerimaanTable" class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tgl Input</th>
                                    <th>Vendor</th>
                                    <th>Tgl Terima</th>
                                    <th>ID Pengadaan</th>
                                    <th>User</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                if($result && $result->num_rows > 0):
                                    $result->data_seek(0);
                                    while ($row = $result->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td class="text-center"><strong>#<?= $row['idpenerimaan'] ?></strong></td>
                                    <td class="text-center"><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                                    <td>
                                        <i class="bi bi-building text-success"></i> <?= $row['nama_vendor'] ?>
                                    </td>
                                    <td class="text-center"><?= date('d/m/Y', strtotime($row['tanggal_terima'])) ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-primary">#<?= $row['idpengadaan'] ?></span>
                                    </td>
                                    <td>
                                        <i class="bi bi-person-fill text-primary"></i> <?= $row['username'] ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($row['status'] == '1'): ?>
                                            <span class="badge bg-success">✓ Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">○ Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <a href="detail_penerimaan.php?id=<?= $row['idpenerimaan'] ?>" 
                                           class="btn btn-info btn-sm" 
                                           title="Lihat Detail">
                                            <i class="bi bi-list-ul"></i> Detail
                                        </a>

                                        <a href="?hapus=<?= $row['idpenerimaan'] ?>" 
                                           class="btn btn-dark btn-sm"
                                           onclick="return confirm('Yakin ingin menghapus penerimaan ini?')"
                                           title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php 
                                    endwhile;
                                else:
                                ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                        <p class="mb-0 mt-2">Belum ada data penerimaan</p>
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
    var hasData = $('#penerimaanTable tbody tr').length > 0 && 
                  !$('#penerimaanTable tbody tr td[colspan]').length;

    if (hasData) {
        $('#penerimaanTable').DataTable({
            order: [[0, 'desc']],
            pageLength: 10,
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
    }
});
</script>
</body>
</html>