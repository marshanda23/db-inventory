<?php
require_once 'config.php';
checkLogin();

// tambah data
if (isset($_POST['tambah'])) {
    $username = $_POST['username'];
    $password = md5($_POST['password']); 
    $idrole = $_POST['idrole'];

    // SP Tambah User
    $conn->query("CALL sp_tambah_user('$username', '$password', $idrole)");
    $_SESSION['message'] = "User berhasil ditambahkan!";
    header("Location: user.php");
    exit;
}

// (edit user)
if (isset($_POST['update'])) {
    $iduser = $_POST['iduser'];
    $username = $_POST['username'];
    $password = !empty($_POST['password']) ? md5($_POST['password']) : ''; // Jika kosong, tidak update password
    $idrole = $_POST['idrole'];

    // Stored Procedure Update User
    $conn->query("CALL update_user($iduser, '$username', '$password', $idrole)");
    $_SESSION['message'] = "Data user berhasil diperbarui!";
    header("Location: user.php");
    exit;
}

// Proses hapus user
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $conn->query("CALL sp_hapus_user($id)");
    header("Location: user.php");
    exit;
}

// VIEW menampilkan data
$result = $conn->query("SELECT * FROM view_user ORDER BY iduser DESC");

$role = $conn->query("SELECT * FROM role");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data User - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.0.0/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.0/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.0/js/dataTables.bootstrap5.min.js"></script>

    <style>
        body {
            background: linear-gradient(135deg, #313d74ff 0%,#624084ff 100%);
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
            background: linear-gradient(135deg, #4763dfff 0%, #9c79beff 100%);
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

        .btn-dark {
            background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
            border: none;
        }
        #userTable tbody td:nth-child(2) {
            text-align: center !important;
        }
    </style>
</head>
<body>

<div class="container my-5">
    <div class="main-container">
        <!-- Header -->
        <div class="header-section d-flex justify-content-between align-items-center">
            <h3>👥 Data User</h3>
            <a href="data_master.php" class="btn-back">← Kembali</a>
        </div>

        <!-- Content-->
        <div class="content-section">
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    ✅ <?= $_SESSION['message']; unset($_SESSION['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!--FORM TAMBAH USER -->
            <div class="card">
                <div class="card-header">➕ Tambah User Baru</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <input type="text" name="username" class="form-control" placeholder="Username" required>
                            </div>
                            <div class="col-md-3">
                                <input type="password" name="password" class="form-control" placeholder="Password" required>
                            </div>
                            <div class="col-md-3">
                                <select name="idrole" class="form-select" required>
                                    <option value="">Pilih Role</option>
                                    <?php while($r = $role->fetch_assoc()): ?>
                                        <option value="<?= $r['idrole'] ?>"><?= $r['nama_role'] ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" name="tambah" class="btn btn-success w-100">
                                    <i class="bi bi-plus-circle"></i> Tambah
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!--JUMLAH DATA -->
            <div class="d-flex align-items-center mb-3">
                <label for="entries" class="me-2 mb-0">Tampilkan</label>
                <select id="entries" class="form-select" style="width: 80px;">
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                </select>
                <span class="ms-2">data per halaman</span>
            </div>

            <!--TABEL DATA USER (VIEW) -->
            <table id="userTable" class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center"><?= $row['iduser'] ?></td>
                        <td><strong><?= $row['username'] ?></strong></td>
                        <td class="text-center">
                            <span class="badge bg-info"><?= $row['nama_role'] ?></span>
                        </td>
                        <td class="text-center">
                            <!-- Edit -->
                            <button class="btn btn-warning btn-sm editBtn"
                                    data-id="<?= $row['iduser'] ?>"
                                    data-username="<?= htmlspecialchars($row['username']) ?>"
                                    data-role="<?= $row['idrole'] ?>">
                                <i class="bi bi-pencil-square"></i> Edit
                            </button>

                            <!-- Hapus -->
                            <a href="?hapus=<?= $row['iduser'] ?>" 
                               class="btn btn-dark btn-sm"
                               onclick="return confirm('apakah anda ingin menghapus user ini secara permanen?')">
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

<!--EDIT USER -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white;">
        <h5 class="modal-title">✏️ Edit Data User</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="iduser" id="editId">

        <div class="mb-3">
          <label class="form-label fw-bold">Username</label>
          <input type="text" name="username" id="editUsername" class="form-control" required>
        </div>

        <div class="mb-3">
          <label class="form-label fw-bold">Password Baru</label>
          <input type="password" name="password" id="editPassword" class="form-control" >
          <small class="text-muted">*Kosongkan jika tidak ingin mengubah password</small>
        </div>

        <div class="mb-3">
          <label class="form-label fw-bold">Role</label>
          <select name="idrole" id="editRole" class="form-select" required>
            <?php
            $rol = $conn->query("SELECT * FROM role");
            while($r = $rol->fetch_assoc()):
            ?>
              <option value="<?= $r['idrole'] ?>"><?= $r['nama_role'] ?></option>
            <?php endwhile; ?>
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
    var table = $('#userTable').DataTable({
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
    $('#entries').on('change', function(){
        var val = parseInt($(this).val());
        if (!isNaN(val) && table) {
            table.page.len(val).draw();
        }
    });

    $('.editBtn').click(function(){
        $('#editId').val($(this).data('id'));
        $('#editUsername').val($(this).data('username'));
        $('#editPassword').val(''); 
        $('#editRole').val($(this).data('role'));
        new bootstrap.Modal($('#editModal')).show();
    });
});
</script>
</body>
</html>