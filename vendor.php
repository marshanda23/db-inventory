<?php
require_once 'config.php';
checkLogin();

// Tombol tampilkan aktif/all
$show_all = isset($_GET['show']) && $_GET['show'] == 'all';

// Proses tambah data
if (isset($_POST['tambah'])) {
    $nama_vendor = $_POST['nama_vendor'];
    $badan_hukum = $_POST['badan_hukum'];
    $status = '1';

    // SP Tambah Vendor
    $conn->query("CALL sp_tambah_vendor('$nama_vendor', '$badan_hukum', '$status')");
    $_SESSION['message'] = "Vendor berhasil ditambahkan!";
    header("Location: vendor.php");
    exit;
}

// Proses update(edit vendor)
if (isset($_POST['update'])) {
    $idvendor = $_POST['idvendor'];
    $nama_vendor = $_POST['nama_vendor'];
    $badan_hukum = $_POST['badan_hukum'];

    // SP Update Vendor
    $conn->query("CALL update_vendor($idvendor, '$nama_vendor', '$badan_hukum')");
    $_SESSION['message'] = "Data vendor berhasil diperbarui!";
    header("Location: vendor.php");
    exit;
}

// Proses nonaktifkan / aktifkan
if (isset($_GET['nonaktif'])) {
    $id = $_GET['nonaktif'];
    $conn->query("SELECT fn_nonaktifkan_vendor($id)");
    header("Location: vendor.php");
    exit;
}

if (isset($_GET['aktif'])) {
    $id = $_GET['aktif'];
    $conn->query("SELECT aktifkan_vendor($id)");
    header("Location: vendor.php");
    exit;
}

// Proses hapus vendor
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $conn->query("CALL sp_hapus_vendor($id)");
    header("Location: vendor.php");
    exit;
}

// VIEW menampilkan data
if ($show_all) {
    // view untuk semua data (aktif dan nonaktif)
    $result = $conn->query("SELECT * FROM view_vendor ORDER BY idvendor DESC");
} else {
    // view untuk data aktif saja
    $result = $conn->query("SELECT * FROM view_vendor_aktif ORDER BY idvendor DESC");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Vendor - Inventory System</title>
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
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .main-container {
            background: white;
            border-radius: 20px;
            padding: 0;
            margin-top: -3rem;
            margin-bottom: 1rem;
            overflow: hidden;
        }

        .header-section {
            background: linear-gradient(135deg, #4763dfff 50%,  #9c79beff 100%);
            color: white;
            padding: 2.5rem;
            margin: 0;
        }

        .header-section h3 {
            margin: 0;
            font-weight: 600;
            font-size: 2rem;
        }

        .btn-back {
            background: transparent;
            border: 2px solid white;
            color: white;
            padding: 0.6rem 1.8rem;
            border-radius: 30px;
            transition: all 0.3s ease;
            text-decoration: none;
            font-weight: 500;
        }

        .btn-back:hover {
            background: white;
            color: #3b82f6;
        }

        .content-section {
            padding: 2.0rem;
        }

        .alert-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border: none;
            color: white;
            border-radius: 12px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .card-header {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 1rem 1.5rem;
            font-weight: 600;
        }

        .form-control, .form-select {
            border: 2px solid #3b82f6;
            border-radius: 10px;
            padding: 0.6rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border: none;
            font-weight: 600;
        }

        .btn-success:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
        }

        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            border: none;
            font-weight: 600;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        }

        .table thead th {
            background: white;
            border-bottom: 2px solid #e5e7eb;
            padding: 1rem;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.8rem;
            color: #1f2937;
            text-align: center;
            text-align: center !important; 
        }

        .table tbody tr:nth-child(odd) {
            background: #f9fafb;
        }

        .table tbody tr:nth-child(even) {
            background: white;
        }

        .table tbody tr:hover {
            background: #eff6ff !important;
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
        }

        .btn-sm {
            margin: 2px;
            border-radius: 6px;
            font-weight: 600;
        }

        .btn-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            border: none;
            color: white;
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border: none;
        }
        #vendorTable tbody td:nth-child(2) {
    text-align: center !important;
}

        .btn-dark {
            background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
            border: none;
        }
    </style>
</head>
<body>

<div class="container my-5">
    <div class="main-container">
        <div class="header-section d-flex justify-content-between align-items-center">
            <h3>🏢 Data Vendor</h3>
            <a href="data_master.php" class="btn-back">← Kembali</a>
        </div>
        <div class="content-section">
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    ✅ <?= $_SESSION['message']; unset($_SESSION['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!--FORM TAMBAH VENDOR -->
            <div class="card">
                <div class="card-header">➕ Tambah Vendor Baru</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <input type="text" name="nama_vendor" class="form-control" placeholder="Nama Vendor" required>
                            </div>
                            <div class="col-md-3">
                                <select name="badan_hukum" class="form-select" required>
                                    <option value="">Pilih Badan Hukum</option>
                                    <option value="P">PT (Perseroan Terbatas)</option>
                                    <option value="T">Tbk (Terbuka)</option>
                                    <option value="C">CV (Commanditaire Vennootschap)</option>
                                    <option value="U">UD (Usaha Dagang)</option>
                                    <option value="F">Firma</option>
                                    <option value="K">Koperasi</option>
                                    <option value="L">Lainnya</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" name="tambah" class="btn btn-success w-100">
                                    <i class="bi bi-plus-circle"></i> Tambah Vendor
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="d-flex align-items-center mb-3 flex-wrap gap-3">
                <!-- Tombol tampilkan semua / aktif saja -->
                <div>
                    <?php if ($show_all): ?>
                        <a href="vendor.php" class="btn btn-primary">
                            <i class="bi bi-funnel"></i> Tampilkan Aktif Saja
                        </a>
                    <?php else: ?>
                        <a href="vendor.php?show=all" class="btn btn-success">
                            <i class="bi bi-list-ul"></i> Tampilkan Semua Data
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Dropdown jumlah data per halaman -->
                <div class="d-flex align-items-center">
                    <label for="entries" class="me-2 mb-0">Tampilkan</label>
                    <select id="entries" class="form-select" style="width: 80px;">
                        <option value="10" selected>10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                    <span class="ms-2">data per halaman</span>
                </div>
            </div>

            <!--TABEL DATA VENDOR (VIEW) -->
            <table id="vendorTable" class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Vendor</th>
                        <th>Badan Hukum</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center"><?= $row['idvendor'] ?></td>
                        <td><strong><?= $row['nama_vendor'] ?></strong></td>
                        <td class="text-center">
                            <?php 
                            $bh = $row['badan_hukum'];
                            if ($bh == 'P') echo '<span class="badge bg-primary">PT</span>';
                            elseif ($bh == 'T') echo '<span class="badge bg-success">Tbk</span>';
                            elseif ($bh == 'C') echo '<span class="badge bg-info">CV</span>';
                            elseif ($bh == 'U') echo '<span class="badge bg-warning">UD</span>';
                            elseif ($bh == 'F') echo '<span class="badge bg-dark">Firma</span>';
                            elseif ($bh == 'K') echo '<span class="badge bg-purple">Koperasi</span>';
                            else echo '<span class="badge bg-secondary">Lainnya</span>';
                            ?>
                        </td>
                        <td class="text-center">
                            <?php if ($row['status'] == '1'): ?>
                                <span class="badge bg-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <!-- Tombol Edit -->
                            <button class="btn btn-warning btn-sm editBtn"
                                    data-id="<?= $row['idvendor'] ?>"
                                    data-nama="<?= htmlspecialchars($row['nama_vendor']) ?>"
                                    data-badan="<?= htmlspecialchars($row['badan_hukum']) ?>">
                                <i class="bi bi-pencil-square"></i> Edit
                            </button>

                            <!-- Tombol Aktif / Nonaktif -->
                            <?php if ($row['status'] == '1'): ?>
                                <a href="?nonaktif=<?= $row['idvendor'] ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Yakin ingin menonaktifkan vendor ini?')">
                                    <i class="bi bi-slash-circle"></i> Nonaktifkan
                                </a>
                            <?php else: ?>
                                <a href="?aktif=<?= $row['idvendor'] ?>" 
                                   class="btn btn-success btn-sm">
                                    <i class="bi bi-check-circle"></i> Aktifkan
                                </a>
                            <?php endif; ?>

                            <!-- Tombol Hapus -->
                            <a href="?hapus=<?= $row['idvendor'] ?>" 
                               class="btn btn-dark btn-sm"
                               onclick="return confirm('Yakin ingin menghapus vendor ini secara permanen?')">
                                <i class="bi bi-trash"></i> Hapus
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- EDIT VENDOR -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white;">
        <h5 class="modal-title">✏️ Edit Data Vendor</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="idvendor" id="editId">

        <div class="mb-3">
          <label class="form-label fw-bold">Nama Vendor</label>
          <input type="text" name="nama_vendor" id="editNama" class="form-control" required>
        </div>

        <div class="mb-3">
          <label class="form-label fw-bold">Badan Hukum</label>
          <select name="badan_hukum" id="editBadan" class="form-select" required>
            <option value="P">PT (Perseroan Terbatas)</option>
            <option value="T">Tbk (Terbuka)</option>
            <option value="C">CV (Commanditaire Vennootschap)</option>
            <option value="U">UD (Usaha Dagang)</option>
            <option value="F">Firma</option>
            <option value="K">Koperasi</option>
            <option value="L">Lainnya</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" name="update" class="btn btn-primary">
            <i class="bi bi-save"></i> Simpan Perubahan
        </button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function(){
    var table = $('#vendorTable').DataTable({
        order: [[0, 'desc']],
        pageLength: parseInt($('#entries').val() || 10),
        lengthChange: false,
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data per halaman",
            infoEmpty: "Tidak ada data",
            infoFiltered: "(difilter dari _MAX_ total data)",
            paginate: {
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });

    // Ketika user ubah pilihan jumlah baris, ubah page length DataTable
    $('#entries').on('change', function(){
        var val = parseInt($(this).val());
        if (!isNaN(val) && table) {
            table.page.len(val).draw();
        }
    });

    // Isi otomatis form modal saat tombol Edit diklik
    $('.editBtn').click(function(){
        $('#editId').val($(this).data('id'));
        $('#editNama').val($(this).data('nama'));
        $('#editBadan').val($(this).data('badan'));
        new bootstrap.Modal($('#editModal')).show();
    });
});
</script>
</body>
</html>