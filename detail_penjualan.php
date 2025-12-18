<?php
require_once 'config.php';
checkLogin();

$idpenjualan = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($idpenjualan == 0) {
    $_SESSION['error'] = "ID Penjualan tidak valid!";
    header("Location: penjualan.php");
    exit;
}

// mengambil data penjualan
$penjualan = $conn->query("
    SELECT p.*, u.username, m.persen
    FROM penjualan p
    LEFT JOIN user u ON p.iduser = u.iduser
    LEFT JOIN margin_penjualan m ON p.idmargin_penjualan = m.idmargin_penjualan
    WHERE p.idpenjualan = $idpenjualan
")->fetch_assoc();

if (!$penjualan) {
    $_SESSION['error'] = "Penjualan tidak ditemukan!";
    header("Location: penjualan.php");
    exit;
}

// detail penjualan
$detail = $conn->query("
    SELECT dp.*, b.nama as nama_barang, b.jenis, b.harga as harga_beli, s.nama_satuan
    FROM detail_penjualan dp
    LEFT JOIN barang b ON dp.idbarang = b.idbarang
    LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
    WHERE dp.idpenjualan = $idpenjualan
    ORDER BY dp.iddetail_penjualan ASC
");

// menghitung jumlah item
$total_items = $detail->num_rows;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Penjualan #<?= $idpenjualan ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #313d74ff 0%, #624084ff 100%); min-height: 100vh; padding: 20px 0; }
        .main-container { background: white; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); overflow: hidden; max-width: 1000px; margin: 0 auto; }
        .header-section { background: linear-gradient(135deg, #4763dfff 0%, #9c79beff 100%); color: white; padding: 2rem 2.5rem; }
        .header-section h3 { margin: 0; font-weight: 700; font-size: 1.8rem; }
        .btn-back { background: rgba(255,255,255,0.2); border: 2px solid white; color: white; padding: 0.5rem 1.5rem; border-radius: 25px; text-decoration: none; font-weight: 600; }
        .btn-back:hover { background: white; color: #667eea; }
        .btn-print { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); border: none; color: white; padding: 0.5rem 1.5rem; border-radius: 25px; font-weight: 600; }
        .btn-print:hover { background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color: white; }
        .content-section { padding: 2rem 2.5rem; }
        .info-card { background: linear-gradient(135deg, #e0e7ff 0%, #ede9fe 100%); border-radius: 15px; padding: 1.5rem; margin-bottom: 2rem; border-left: 5px solid #667eea; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 2rem; }
        .card-header { background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 1.2rem 1.5rem; font-weight: 700; }
        .table thead th { background: #f8f9fa; border-bottom: 2px solid #e5e7eb; padding: 1rem; font-weight: 700; text-transform: uppercase; font-size: 0.75rem; text-align: center; }
        .table tbody td { padding: 0.8rem; vertical-align: middle; }
        .badge { padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600; }
        .summary-box { background: #f8fafc; border-radius: 10px; padding: 1rem; }
        .summary-row { display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px dashed #e5e7eb; }
        .summary-row:last-child { border-bottom: none; }
        .summary-row.total { background: #d1fae5; margin: 0.5rem -1rem -1rem; padding: 1rem; border-radius: 0 0 10px 10px; font-size: 1.2rem; }

        @media print {
            @page {
                size: 80mm auto;
                margin: 0;
            }
            
            body {
                background: white !important;
                padding: 0 !important;
                margin: 0 !important;
                font-family: 'Courier New', monospace !important;
                font-size: 12px !important;
            }
            
            .main-container {
                box-shadow: none !important;
                border-radius: 0 !important;
                max-width: 100% !important;
            }
            
            .header-section, .content-section, .no-print {
                display: none !important;
            }
            
            .print-area {
                display: block !important;
                padding: 10px !important;
            }
            
            .receipt {
                width: 100%;
                max-width: 280px;
                margin: 0 auto;
                font-family: 'Courier New', monospace;
            }
            
            .receipt-header {
                text-align: center;
                border-bottom: 2px dashed #000;
                padding-bottom: 10px;
                margin-bottom: 10px;
            }
            
            .receipt-header h2 {
                font-size: 18px;
                font-weight: bold;
                margin: 0 0 5px;
            }
            
            .receipt-header p {
                font-size: 10px;
                margin: 2px 0;
            }
            
            .receipt-info {
                border-bottom: 1px dashed #000;
                padding-bottom: 10px;
                margin-bottom: 10px;
                font-size: 11px;
            }
            
            .receipt-info div {
                display: flex;
                justify-content: space-between;
                margin: 3px 0;
            }
            
            .receipt-items {
                border-bottom: 1px dashed #000;
                padding-bottom: 10px;
                margin-bottom: 10px;
            }
            
            .receipt-item {
                margin-bottom: 8px;
                font-size: 11px;
            }
            
            .receipt-item .item-name {
                font-weight: bold;
            }
            
            .receipt-item .item-detail {
                display: flex;
                justify-content: space-between;
                color: #555;
            }
            
            .receipt-total {
                font-size: 11px;
            }
            
            .receipt-total div {
                display: flex;
                justify-content: space-between;
                margin: 3px 0;
            }
            
            .receipt-total .grand-total {
                font-size: 14px;
                font-weight: bold;
                border-top: 2px dashed #000;
                padding-top: 8px;
                margin-top: 8px;
            }
            
            .receipt-footer {
                text-align: center;
                margin-top: 15px;
                padding-top: 10px;
                border-top: 2px dashed #000;
                font-size: 10px;
            }
            
            .receipt-footer p {
                margin: 3px 0;
            }
        }
        
        .print-area {
            display: none;
        }
    </style>
</head>
<body>

<!-- PRINT -->
<div class="print-area">
    <div class="receipt">
        <div class="receipt-header">
            <h2>🏪 TOKO INVENTORY</h2>
            <p>Jl. Gubeng Airlangga No. 12</p>
            <p>Telp: 0821-45678990</p>
            <p>================================</p>
        </div>
        
        <div class="receipt-info">
            <div><span>No. Transaksi</span><span>#<?= str_pad($idpenjualan, 6, '0', STR_PAD_LEFT) ?></span></div>
            <div><span>Tanggal</span><span><?= date('d/m/Y H:i', strtotime($penjualan['created_at'])) ?></span></div>
            <div><span>Kasir</span><span><?= $penjualan['username'] ?></span></div>
            <div><span>Margin</span><span><?= $penjualan['persen'] ?>%</span></div>
        </div>
        
        <div class="receipt-items">
            <?php 
            $detail->data_seek(0);
            while($d = $detail->fetch_assoc()): 
            ?>
            <div class="receipt-item">
                <div class="item-name"><?= $d['nama_barang'] ?></div>
                <div class="item-detail">
                    <span><?= $d['jumlah'] ?> x Rp <?= number_format($d['harga_satuan'], 0, ',', '.') ?></span>
                    <span>Rp <?= number_format($d['subtotal'], 0, ',', '.') ?></span>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        
        <div class="receipt-total">
            <div><span>Subtotal (<?= $total_items ?> item)</span><span>Rp <?= number_format($penjualan['subtotal_nilai'], 0, ',', '.') ?></span></div>
            <div><span>PPN (10%)</span><span>Rp <?= number_format($penjualan['ppn'], 0, ',', '.') ?></span></div>
            <div class="grand-total">
                <span>TOTAL</span>
                <span>Rp <?= number_format($penjualan['total_nilai'], 0, ',', '.') ?></span>
            </div>
        </div>
        
        <div class="receipt-footer">
            <p>================================</p>
            <p>✨ Terima Kasih ✨</p>
            <p>Atas Kunjungan Anda</p>
            <p>Barang yang sudah dibeli</p>
            <p>tidak dapat dikembalikan</p>
            <p>================================</p>
            <p style="font-size: 9px; margin-top: 10px;"><?= date('d/m/Y H:i:s') ?></p>
        </div>
    </div>
</div>

<!-- SCREEN VIEW -->
<div class="container my-4 no-print">
    <div class="main-container">
        <div class="header-section d-flex justify-content-between align-items-center">
            <h3><i class="bi bi-receipt"></i> Detail Penjualan #<?= $idpenjualan ?></h3>
            <div class="d-flex gap-2">
                <button onclick="window.print()" class="btn-print"><i class="bi bi-printer"></i> Print Struk</button>
                <a href="penjualan.php" class="btn-back"><i class="bi bi-arrow-left"></i> Kembali</a>
            </div>
        </div>

        <div class="content-section">
            <div class="info-card">
                <div class="row">
                    <div class="col-md-6">
                        <h5 class="mb-3"><i class="bi bi-info-circle-fill"></i> Informasi Penjualan</h5>
                        <table class="table table-borderless table-sm mb-0">
                            <tr>
                                <td width="150"><strong>ID Penjualan</strong></td>
                                <td>: <span class="badge bg-primary">#<?= $idpenjualan ?></span></td>
                            </tr>
                            <tr>
                                <td><strong>Tanggal</strong></td>
                                <td>: <?= date('d/m/Y H:i', strtotime($penjualan['created_at'])) ?></td>
                            </tr>
                            <tr>
                                <td><strong>Kasir</strong></td>
                                <td>: <i class="bi bi-person"></i> <?= $penjualan['username'] ?></td>
                            </tr>
                            <tr>
                                <td><strong>Margin</strong></td>
                                <td>: <span class="badge bg-warning text-dark"><?= $penjualan['persen'] ?>%</span></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <div class="summary-box">
                            <h6 class="mb-3"><i class="bi bi-calculator"></i> Ringkasan</h6>
                            <div class="summary-row">
                                <span>Subtotal (<?= $total_items ?> item)</span>
                                <strong>Rp <?= number_format($penjualan['subtotal_nilai'], 0, ',', '.') ?></strong>
                            </div>
                            <div class="summary-row">
                                <span>PPN (10%)</span>
                                <strong>Rp <?= number_format($penjualan['ppn'], 0, ',', '.') ?></strong>
                            </div>
                            <div class="summary-row total">
                                <span><strong>TOTAL</strong></span>
                                <strong>Rp <?= number_format($penjualan['total_nilai'], 0, ',', '.') ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Detail -->
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-list-ul"></i> Daftar Barang
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Barang</th>
                                <th>Jenis</th>
                                <th>Satuan</th>
                                <th>Harga Beli</th>
                                <th>Harga Jual</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            $detail->data_seek(0);
                            while($d = $detail->fetch_assoc()): 
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td><strong><?= $d['nama_barang'] ?></strong></td>
                                <td><?= $d['jenis'] ?></td>
                                <td class="text-center"><?= $d['nama_satuan'] ?></td>
                                <td class="text-center text-muted">Rp <?= number_format($d['harga_beli'], 0, ',', '.') ?></td>
                                <td class="text-center text-success fw-bold">Rp <?= number_format($d['harga_satuan'], 0, ',', '.') ?></td>
                                <td class="text-center"><strong><?= $d['jumlah'] ?></strong></td>
                                <td class="text-center"><strong>Rp <?= number_format($d['subtotal'], 0, ',', '.') ?></strong></td>
                            </tr>
                            <?php endwhile; ?>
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