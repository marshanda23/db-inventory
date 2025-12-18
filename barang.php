<?php
require_once 'config.php';
checkLogin();

// Tombol tampilkan aktif
$show_all = isset($_GET['show']) && $_GET['show'] == 'all';

// Proses tambah data
if (isset($_POST['tambah'])) {
    $jenis = $_POST['jenis'];
    $nama = $_POST['nama'];
    $idsatuan = $_POST['idsatuan'];
    $harga = $_POST['harga'];
    $status = 1;

    // SP Tambah Barang
    $conn->query("CALL sp_tambah_barang('$jenis', '$nama', $idsatuan, $harga, $status)");
    $_SESSION['message'] = "Barang berhasil ditambahkan!";
    header("Location: barang.php");
    exit;
}

// Proses update data (edit barang)
if (isset($_POST['update'])) {
    $idbarang = $_POST['idbarang'];
    $nama = $_POST['nama'];
    $idsatuan = $_POST['idsatuan'];
    $harga = $_POST['harga'];

    // SP Update Barang
    $conn->query("CALL update_barang($idbarang, '$nama', $idsatuan, $harga)");
    $_SESSION['message'] = "Data barang berhasil diperbarui!";
    header("Location: barang.php");
    exit;
}

// nonaktifkan / aktifkan
if (isset($_GET['nonaktif'])) {
    $id = $_GET['nonaktif'];
    $conn->query("SELECT fn_nonaktifkan_barang($id)");
    header("Location: barang.php");
    exit;
}

if (isset($_GET['aktif'])) {
    $id = $_GET['aktif'];
    $conn->query("SELECT aktifkan_barang($id)");
    header("Location: barang.php");
    exit;
}

// hapus barang
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $conn->query("CALL sp_hapus_barang($id)");
    header("Location: barang.php");
    exit;
}

// VIEW menampilkan data
if ($show_all) {
    // view untuk semua data (aktif dan nonaktif)
    $result = $conn->query("SELECT * FROM view_barang ORDER BY idbarang DESC");
} else {
    // view untuk data aktif saja
    $result = $conn->query("SELECT * FROM view_barang_aktif ORDER BY idbarang DESC");
}

// Ambil satuan 
$satuan = $conn->query("SELECT * FROM satuan WHERE status = 1");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Barang - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.0.0/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.0/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.0/js/dataTables.bootstrap5.min.js"></script>

    <style>
        body {
            background: linear-gradient(135deg, #624084ff 0%, #313d74ff 100%);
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
            background: linear-gradient(135deg, #4763dfff 50%, #9c79beff 100%);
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
            color: #8188a7ff;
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
#barangTable tbody td:nth-child(2) {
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
        <!-- Header Section -->
        <div class="header-section d-flex justify-content-between align-items-center">
            <h3>📦 Data Barang</h3>
            <a href="data_master.php" class="btn-back">← Kembali</a>
        </div>

        <!-- Content Section -->
        <div class="content-section">
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    ✅ <?= $_SESSION['message']; unset($_SESSION['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!--FORM TAMBAH BARANG -->
            <div class="card">
                <div class="card-header">➕ Tambah Barang Baru</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-2">
                                <input type="text" name="jenis" class="form-control" placeholder="Jenis" required>
                            </div>
                            <div class="col-md-3">
                                <input type="text" name="nama" class="form-control" placeholder="Nama Barang" required>
                            </div>
                            <div class="col-md-2">
                                <select name="idsatuan" class="form-select" required>
                                    <option value="">Pilih Satuan</option>
                                    <?php while($s = $satuan->fetch_assoc()): ?>
                                        <option value="<?= $s['idsatuan'] ?>"><?= $s['nama_satuan'] ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="number" name="harga" class="form-control" placeholder="Harga" required>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" name="tambah" class="btn btn-success w-100">
                                    <i class="bi bi-plus-circle"></i> Tambah Barang
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!--TOMBOL TAMPILKAN  -->
            <div class="d-flex align-items-center mb-3 flex-wrap gap-3">
                <!-- Tombol tampilkan semua / aktif saja -->
                <div>
                    <?php if ($show_all): ?>
                        <a href="barang.php" class="btn btn-primary">
                            <i class="bi bi-funnel"></i> Tampilkan Aktif Saja
                        </a>
                    <?php else: ?>
                        <a href="barang.php?show=all" class="btn btn-success">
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
                        <option value="100">100</option>
                    </select>
                    <span class="ms-2">data per halaman</span>
                </div>
            </div>

            <!-- TABEL DATA BARANG (VIEW) -->
            <table id="barangTable" class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Barang</th>
                        <th>Jenis</th>
                        <th>Satuan</th>
                        <th>Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center"><?= $row['idbarang'] ?></td>
                        <td><strong><?= $row['nama'] ?></strong></td>
                        <td><?= $row['jenis'] ?></td>
                        <td><?= $row['nama_satuan'] ?></td>
                        <td>Rp <?= number_format($row['harga'], 0, ',', '.') ?></td>
                        <td class="text-center">
                            <?php if ($row['status'] == 1): ?>
                                <span class="badge bg-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <!-- Tombol Edit -->
                            <button class="btn btn-warning btn-sm editBtn"
                                    data-id="<?= $row['idbarang'] ?>"
                                    data-nama="<?= $row['nama'] ?>"
                                    data-satuan="<?= $row['idsatuan'] ?>"
                                    data-harga="<?= $row['harga'] ?>">
                                <i class="bi bi-pencil-square"></i> Edit
                            </button>

                            <!-- Tombol Aktif / Nonaktif -->
                            <?php if ($row['status'] == 1): ?>
                                <a href="?nonaktif=<?= $row['idbarang'] ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Yakin ingin menonaktifkan barang ini?')">
                                    <i class="bi bi-slash-circle"></i> Nonaktifkan
                                </a>
                            <?php else: ?>
                                <a href="?aktif=<?= $row['idbarang'] ?>" 
                                   class="btn btn-success btn-sm">
                                    <i class="bi bi-check-circle"></i> Aktifkan
                                </a>
                            <?php endif; ?>

                            <!-- Tombol Hapus -->
                            <a href="?hapus=<?= $row['idbarang'] ?>" 
                               class="btn btn-dark btn-sm"
                               onclick="return confirm('Yakin ingin menghapus barang ini secara permanen?')">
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

<!--EDIT BARANG -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white;">
        <h5 class="modal-title">✏️ Edit Data Barang</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="idbarang" id="editId">

        <div class="mb-3">
          <label class="form-label fw-bold">Nama Barang</label>
          <input type="text" name="nama" id="editNama" class="form-control" required>
        </div>

        <div class="mb-3">
          <label class="form-label fw-bold">Satuan</label>
          <select name="idsatuan" id="editSatuan" class="form-select" required>
            <?php
            $sat = $conn->query("SELECT * FROM satuan WHERE status = 1");
            while($s = $sat->fetch_assoc()):
            ?>
              <option value="<?= $s['idsatuan'] ?>"><?= $s['nama_satuan'] ?></option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label fw-bold">Harga</label>
          <input type="number" name="harga" id="editHarga" class="form-control" required>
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
    var table = $('#barangTable').DataTable({
        order: [[0, 'desc']],
        pageLength: parseInt($('#entries').val() || 10),
        lengthChange: false,
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data per halaman",
            infoEmpty: "Tidak ada data",
            paginate: {
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });
    $('#entries').on('change', function(){
        var val = parseInt($(this).val());
        if (!isNaN(val) && table) {
            table.page.len(val).draw();
        }
    });
    $('.editBtn').click(function(){
        $('#editId').val($(this).data('id'));
        $('#editNama').val($(this).data('nama'));
        $('#editSatuan').val($(this).data('satuan'));
        $('#editHarga').val($(this).data('harga'));
        new bootstrap.Modal($('#editModal')).show();
    });
});
</script>
</body>
</html>
