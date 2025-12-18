<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
checkLogin();

// tambah penjualan
if (isset($_POST['tambah'])) {
    $iduser = $_SESSION['iduser'];
    $idmargin = intval($_POST['idmargin_penjualan']);
    $cart_data = json_decode($_POST['cart_data'], true);
    
    if(empty($cart_data)) {
        $_SESSION['error'] = "Keranjang belanja kosong!";
        header("Location: penjualan.php");
        exit;
    }
    
    $sql_penjualan = "INSERT INTO penjualan (iduser, idmargin_penjualan, subtotal_nilai, ppn, total_nilai) 
                      VALUES ($iduser, $idmargin, 0, 0, 0)";
    
    if($conn->query($sql_penjualan)) {
        $idpenjualan = $conn->insert_id;
        
        // Loop insert detail penjualan
        $error = false;
        foreach($cart_data as $item) {
            $idbarang = intval($item['idBarang']);
            $harga_jual = intval($item['hargaJual']);
            $jumlah = intval($item['jumlah']);
            $subtotal = intval($item['subtotal']);
            
            $check_stok = $conn->query("SELECT stok FROM barang WHERE idbarang = $idbarang");
            
            if($check_stok && $check_stok->num_rows > 0) {
                $stok = $check_stok->fetch_assoc()['stok'];
                
                if($jumlah > $stok) {
                    $_SESSION['error'] = "Stok {$item['nama']} tidak cukup! Stok tersedia: $stok";
                    $error = true;
                    break;
                }
            } else {
                $_SESSION['error'] = "Barang tidak ditemukan!";
                $error = true;
                break;
            }
            
            //  trg_stok_keluar 
            $sql_detail = "INSERT INTO detail_penjualan (
                            idpenjualan, idbarang, harga_satuan, jumlah, subtotal
                           ) VALUES (
                            $idpenjualan, $idbarang, $harga_jual, $jumlah, $subtotal
                           )";
            
            if(!$conn->query($sql_detail)) {
                $_SESSION['error'] = "Gagal menyimpan detail: " . $conn->error;
                $error = true;
                break;
            }
        }
        
        if($error) {
            //trg_after_delete_detail_penjualan
            $conn->query("DELETE FROM detail_penjualan WHERE idpenjualan = $idpenjualan");
            $conn->query("DELETE FROM penjualan WHERE idpenjualan = $idpenjualan");
            header("Location: penjualan.php");
            exit;
        }
        
        // (menghitung PPN dan total)
        $conn->query("UPDATE penjualan 
                      SET ppn = subtotal_nilai * 0.1,
                          total_nilai = subtotal_nilai + (subtotal_nilai * 0.1)
                      WHERE idpenjualan = $idpenjualan");
        
        $_SESSION['message'] = "Penjualan berhasil disimpan!";
        header("Location: detail_penjualan.php?id=$idpenjualan");
        exit;
    } else {
        $_SESSION['error'] = "Gagal menyimpan penjualan: " . $conn->error;
    }
}

// hapus penjualan
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);

    $conn->query("DELETE FROM detail_penjualan WHERE idpenjualan = $id");
    $conn->query("DELETE FROM penjualan WHERE idpenjualan = $id");
    
    $_SESSION['message'] = "Penjualan berhasil dihapus dan stok di-rollback!";
    header("Location: penjualan.php");
    exit;
}

// mengambil data penjualan
$result = $conn->query("
    SELECT 
        pj.idpenjualan,
        pj.created_at,
        pj.subtotal_nilai,
        pj.ppn,
        pj.total_nilai,
        pj.iduser,
        u.username,
        pj.idmargin_penjualan,
        mp.persen AS margin_persen
    FROM penjualan pj
    LEFT JOIN user u ON pj.iduser = u.iduser
    LEFT JOIN margin_penjualan mp ON pj.idmargin_penjualan = mp.idmargin_penjualan
    ORDER BY pj.idpenjualan DESC
");

$margin = $conn->query("SELECT * FROM margin_penjualan WHERE status = 1 ORDER BY persen ASC");

$barang = $conn->query("
    SELECT 
        b.*,
        s.nama_satuan
    FROM barang b
    LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
    WHERE b.stok > 0
    ORDER BY b.nama ASC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penjualan - Inventory System</title>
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
        .alert-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border: none;
            color: white;
            border-radius: 15px;
        }
        .alert-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border: none;
            color: white;
            border-radius: 15px;
        }
        .info-box {
            background: linear-gradient(135deg, #e0e7ff 0%, #ede9fe 100%);
            border-left: 4px solid #667eea;
            padding: 1.2rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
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
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            font-weight: 600;
            border-radius: 8px;
        }
        .table thead th {
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border-bottom: 2px solid #e5e7eb;
            padding: 1rem;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.75rem;
            text-align: center;
            text-align: center !important;
        }
        .table tbody tr:hover {
            background: linear-gradient(135deg, #eff6ff 0%, #e0e7ff 100%);
        }
        .table tbody td {
            padding: 1rem;
            vertical-align: middle;
        }
        .badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
        }
        .btn-sm {
            margin: 2px;
            border-radius: 8px;
            font-weight: 600;
        }
        .btn-info {
            background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);
            border: none;
            color: white;
        }
        .btn-dark {
            background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
            border: none;
        }
        .summary-box {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-radius: 15px;
            padding: 1.5rem;
            margin-top: 1rem;
        }
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        .summary-item.total {
            font-size: 1.3rem;
            font-weight: 700;
            color: #92400e;
            border-top: 2px solid #d97706;
            padding-top: 0.5rem;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>

<div class="container my-4">
    <div class="main-container">
        <div class="header-section d-flex justify-content-between align-items-center">
            <h3><i class="bi bi-cart-check"></i> Data Penjualan</h3>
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

            <!-- TAMBAH PENJUALAN -->
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-plus-circle"></i> Tambah Penjualan Baru
                </div>
                <div class="card-body">
                    <form id="form-penjualan" method="POST">
                        <input type="hidden" name="tambah" value="1">
                        
                        <!-- PILIH MARGIN -->
                        <div class="mb-3">
                            <select id="margin" class="form-select" required>
                                <option value="">-- Pilih Margin --</option>
                                <?php if ($margin): while($m = $margin->fetch_assoc()): ?>
                                <option value="<?= $m['idmargin_penjualan'] ?>" data-persen="<?= $m['persen'] ?>">
                                    <?= $m['persen'] ?>%
                                </option>
                                <?php endwhile; endif; ?>
                            </select>
                        </div>

                        <hr>

                        <!--TAMBAH BARANG -->
                        <h5 class="mb-3">Tambah Barang ke Keranjang</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Barang</label>
                                <select id="barang" class="form-select">
                                    <option value="">-- Pilih Barang --</option>
                                    <?php if($barang): while($b = $barang->fetch_assoc()): ?>
                                    <option value="<?= $b['idbarang'] ?>" 
                                            data-nama="<?= $b['nama'] ?>" 
                                            data-harga="<?= $b['harga'] ?>"
                                            data-satuan="<?= $b['nama_satuan'] ?>"
                                            data-stok="<?= $b['stok'] ?>">
                                        <?= $b['nama'] ?> - Rp <?= number_format($b['harga'], 0, ',', '.') ?>/<?= $b['nama_satuan'] ?> (Stok: <?= $b['stok'] ?>)
                                    </option>
                                    <?php endwhile; endif; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Jumlah</label>
                                <input type="number" id="jumlah" class="form-control" min="1" placeholder="0">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="button" onclick="tambahBarang()" class="btn btn-primary w-100">
                                    <i class="bi bi-plus-lg"></i> Tambah
                                </button>
                            </div>
                        </div>

                        <hr>

                        <!--KERANJANG BELANJA -->
                        <h5 class="mb-3">🛒 Keranjang Belanja</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Barang</th>
                                        <th>Satuan</th>
                                        <th>Harga Modal</th>
                                        <th>Margin</th>
                                        <th>Harga Jual</th>
                                        <th>Jumlah</th>
                                        <th>Subtotal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="cart-body">
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">
                                            Keranjang kosong. Silakan tambah barang.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!--RINGKASAN TOTAL -->
                        <div class="summary-box">
                            <h5 class="mb-3"><i class="bi bi-calculator"></i> Ringkasan Total</h5>
                            <div class="summary-item">
                                <span>Subtotal:</span>
                                <strong id="subtotal-display">Rp 0</strong>
                            </div>
                            <div class="summary-item">
                                <span>PPN (10%):</span>
                                <strong id="ppn-display">Rp 0</strong>
                            </div>
                            <div class="summary-item total">
                                <span>TOTAL:</span>
                                <strong id="total-display">Rp 0</strong>
                            </div>
                        </div>

                        <input type="hidden" name="cart_data" id="cart-data">
                        <input type="hidden" name="idmargin_penjualan" id="hidden-margin">

                        <div class="mt-3 d-flex gap-2">
                            <button type="button" onclick="location.reload()" class="btn btn-secondary">
                                <i class="bi bi-x-lg"></i> Batal
                            </button>
                            <button type="button" onclick="simpanPenjualan()" class="btn btn-success flex-grow-1">
                                <i class="bi bi-save"></i> Simpan Penjualan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- DATA PENJUALAN -->
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-table"></i> Daftar Penjualan
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table id="penjualanTable" class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tanggal</th>
                                    <th>User</th>
                                    <th>Margin</th>
                                    <th>Subtotal</th>
                                    <th>PPN</th>
                                    <th>Total</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($result && $result->num_rows > 0): while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td class="text-center"><strong>#<?= $row['idpenjualan'] ?></strong></td>
                                    <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                                    <td><i class="bi bi-person-fill text-primary"></i> <?= $row['username'] ?></td>
                                    <td class="text-center"><span class="badge bg-info"><?= $row['margin_persen'] ?>%</span></td>
                                    <td class="text-center">Rp <?= number_format($row['subtotal_nilai'], 0, ',', '.') ?></td>
                                    <td class="text-center">Rp <?= number_format($row['ppn'], 0, ',', '.') ?></td>
                                    <td class="text-center"><strong>Rp <?= number_format($row['total_nilai'], 0, ',', '.') ?></strong></td>
                                    <td class="text-center">
                                        <a href="detail_penjualan.php?id=<?= $row['idpenjualan'] ?>" class="btn btn-info btn-sm">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="?hapus=<?= $row['idpenjualan'] ?>" class="btn btn-dark btn-sm"
                                           onclick="return confirm('Hapus penjualan ini?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">Belum ada data penjualan</td>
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
let cartItems = [];
let itemCounter = 1;
let selectedMargin = 0;
let selectedMarginId = 0;

document.getElementById('margin').addEventListener('change', function(){
    const selected = this.options[this.selectedIndex];
    selectedMargin = parseFloat(selected.getAttribute('data-persen')) || 0;
    selectedMarginId = parseInt(this.value) || 0;
    
    if(cartItems.length > 0) {
        cartItems.forEach(item => {
            item.hargaJual = Math.round(item.hargaModal + (item.hargaModal * selectedMargin / 100));
            item.subtotal = item.hargaJual * item.jumlah;
        });
        renderCart();
    }
});

function tambahBarang() {
    if(!selectedMarginId) {
        alert('Pilih margin penjualan terlebih dahulu!');
        return;
    }
    
    const selectBarang = document.getElementById('barang');
    const inputJumlah = document.getElementById('jumlah');
    
    const idBarang = parseInt(selectBarang.value);
    const opt = selectBarang.options[selectBarang.selectedIndex];
    const namaBarang = opt.dataset.nama;
    const satuan = opt.dataset.satuan;
    const hargaModal = parseInt(opt.dataset.harga);
    const stokTersedia = parseInt(opt.dataset.stok);
    const jumlah = parseInt(inputJumlah.value);
    
    if(!idBarang || !jumlah || jumlah <= 0) {
        alert('Pilih barang dan masukkan jumlah!');
        return;
    }
    
    if(jumlah > stokTersedia) {
        alert(`Stok tidak cukup! Stok tersedia: ${stokTersedia}`);
        return;
    }
    
    const exists = cartItems.find(item => item.idBarang == idBarang);
    if(exists) {
        alert('Barang sudah ada di keranjang!');
        return;
    }
    
    const hargaJual = Math.round(hargaModal + (hargaModal * selectedMargin / 100));
    const subtotal = hargaJual * jumlah;
    
    cartItems.push({
        id: itemCounter++,
        idBarang: idBarang,
        nama: namaBarang,
        satuan: satuan,
        hargaModal: hargaModal,
        hargaJual: hargaJual,
        jumlah: jumlah,
        subtotal: subtotal
    });
    
    renderCart();
    selectBarang.value = '';
    inputJumlah.value = '';
}

function hapusBarang(id) {
    cartItems = cartItems.filter(item => item.id !== id);
    renderCart();
}

function renderCart() {
    const tbody = document.getElementById('cart-body');
    tbody.innerHTML = '';
    
    let subtotalTotal = 0;
    
    if(cartItems.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted">Keranjang kosong.</td></tr>';
    } else {
        cartItems.forEach((item, index) => {
            subtotalTotal += item.subtotal;
            tbody.innerHTML += `
                <tr>
                    <td class="text-center">${index + 1}</td>
                    <td><strong>${item.nama}</strong></td>
                    <td>${item.satuan}</td>
                    <td class="text-end">Rp ${item.hargaModal.toLocaleString('id-ID')}</td>
                    <td class="text-center"><span class="badge bg-info">${selectedMargin}%</span></td>
                    <td class="text-end">Rp ${item.hargaJual.toLocaleString('id-ID')}</td>
                    <td class="text-center"><strong>${item.jumlah}</strong></td>
                    <td class="text-end"><strong>Rp ${item.subtotal.toLocaleString('id-ID')}</strong></td>
                    <td class="text-center">
                        <button type="button" onclick="hapusBarang(${item.id})" class="btn btn-danger btn-sm">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
        });
    }
    
    const ppn = Math.round(subtotalTotal * 0.1);
    const total = subtotalTotal + ppn;
    
    document.getElementById('subtotal-display').innerText = 'Rp ' + subtotalTotal.toLocaleString('id-ID');
    document.getElementById('ppn-display').innerText = 'Rp ' + ppn.toLocaleString('id-ID');
    document.getElementById('total-display').innerText = 'Rp ' + total.toLocaleString('id-ID');
}

function simpanPenjualan() {
    if(!selectedMarginId) {
        alert('Pilih margin penjualan!');
        return;
    }
    
    if(cartItems.length == 0) {
        alert('Tambahkan minimal 1 barang!');
        return;
    }
    
    document.getElementById('cart-data').value = JSON.stringify(cartItems);
    document.getElementById('hidden-margin').value = selectedMarginId;
    document.getElementById('form-penjualan').submit();
}

$(document).ready(function(){
    if($('#penjualanTable tbody tr').length > 0 && !$('#penjualanTable tbody tr td[colspan]').length) {
        $('#penjualanTable').DataTable({
            order: [[0, 'desc']],
            pageLength: 10,
            language: {
                search: "Cari:",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                paginate: { next: "»", previous: "«" }
            }
        });
    }
});
</script>
</body>
</html>