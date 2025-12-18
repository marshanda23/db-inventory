<?php
require_once 'config.php';
checkLogin();

$tgl_awal = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-m-01');
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-m-d');

$where = "WHERE DATE(pj.created_at) BETWEEN '$tgl_awal' AND '$tgl_akhir'";

$result = $conn->query("
    SELECT 
        pj.idpenjualan,
        pj.created_at,
        pj.subtotal_nilai,
        pj.ppn,
        pj.total_nilai,
        u.username,
        mp.persen AS margin_persen,
        (SELECT SUM(dp.jumlah) FROM detail_penjualan dp WHERE dp.idpenjualan = pj.idpenjualan) as total_qty
    FROM penjualan pj
    LEFT JOIN user u ON pj.iduser = u.iduser
    LEFT JOIN margin_penjualan mp ON pj.idmargin_penjualan = mp.idmargin_penjualan
    $where
    ORDER BY pj.idpenjualan DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px 0; }
        .main-container { background: white; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); overflow: hidden; max-width: 1200px; margin: 0 auto; }
        .header-section { background: linear-gradient(135deg, #4763dfff 0%, #9c79beff 100%); color: white; padding: 2rem 2.5rem; }
        .btn-back { background: rgba(255,255,255,0.2); border: 2px solid white; color: white; padding: 0.5rem 1.5rem; border-radius: 25px; text-decoration: none; font-weight: 600; }
        .btn-back:hover { background: white; color: #667eea; }
        .content-section { padding: 2rem 2.5rem; }
        .filter-card { background: linear-gradient(135deg, #e0e7ff 0%, #ede9fe 100%); border-radius: 15px; padding: 1.5rem; margin-bottom: 2rem; border-left: 5px solid #667eea; }
        .table thead th { background: #f8f9fa; border-bottom: 2px solid #e5e7eb; padding: 1rem; font-weight: 700; text-transform: uppercase; font-size: 0.75rem; text-align: center; }
        .table tbody td { padding: 0.8rem; vertical-align: middle; }
        .badge { padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600; }
        .btn-print { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); border: none; color: white; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }

        /* ========== PRINT STYLES ========== */
        @media print {
            @page { size: A4 landscape; margin: 15mm; }
            body { background: white !important; padding: 0 !important; margin: 0 !important; font-family: 'Times New Roman', serif !important; font-size: 11pt !important; }
            .main-container { box-shadow: none !important; border-radius: 0 !important; max-width: 100% !important; }
            .no-print, .header-section, .filter-card { display: none !important; }
            .content-section { padding: 0 !important; }
            .print-area { display: block !important; }
            .table { font-size: 10pt !important; }
            .table thead th { background: #f0f0f0 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; padding: 8px !important; font-size: 9pt !important; }
            .table tbody td { padding: 6px 8px !important; }
            .badge { border: 1px solid #333 !important; background: white !important; color: #333 !important; padding: 2px 8px !important; font-size: 9pt !important; }
        }
        .print-area { display: none; }
        .print-header { text-align: center; margin-bottom: 20px; border-bottom: 3px double #333; padding-bottom: 15px; }
        .print-header h2 { margin: 0; font-size: 18pt; font-weight: bold; text-transform: uppercase; letter-spacing: 2px; }
        .print-header h3 { margin: 5px 0 0; font-size: 14pt; font-weight: normal; }
        .print-header p { margin: 5px 0 0; font-size: 10pt; color: #666; }
        .print-info { margin-bottom: 15px; font-size: 10pt; }
        .print-info table { width: 100%; }
        .print-info td { padding: 3px 0; }
        .print-footer { margin-top: 30px; font-size: 10pt; }
        .signature-area { display: flex; justify-content: space-between; margin-top: 50px; }
        .signature-box { text-align: center; width: 200px; }
        .signature-box .line { border-bottom: 1px solid #333; margin-top: 60px; margin-bottom: 5px; }
    </style>
</head>
<body>

<!-- ========== PRINT AREA ========== -->
<div class="print-area">
    <div class="print-header">
        <h2>LAPORAN PENJUALAN BARANG</h2>
        <h3>Sistem Inventory</h3>
        <p>Jl. Gubeng Airlangga No. 23, Surabaya - Telp: (0821) 45789909</p>
    </div>
    
    <div class="print-info">
        <table>
            <tr>
                <td width="100">Periode</td>
                <td width="10">:</td>
                <td><strong><?= date('d F Y', strtotime($tgl_awal)) ?></strong> s/d <strong><?= date('d F Y', strtotime($tgl_akhir)) ?></strong></td>
            </tr>
            <tr>
                <td>Dicetak oleh</td>
                <td>:</td>
                <td><?= $_SESSION['username'] ?? 'Admin' ?></td>
            </tr>
            <tr>
                <td>Tanggal Cetak</td>
                <td>:</td>
                <td><?= date('d F Y H:i:s') ?></td>
            </tr>
        </table>
    </div>

    <table class="table table-bordered" style="font-size:10pt;">
        <thead>
            <tr>
                <th style="width:40px;">No</th>
                <th style="width:80px;">ID Penjualan</th>
                <th style="width:110px;">Tanggal</th>
                <th style="width:100px;">User</th>
                <th style="width:70px;">Margin</th>
                <th style="width:70px;">Qty</th>
                <th style="width:120px;">Subtotal</th>
                <th style="width:120px;">PPN (10%)</th>
                <th style="width:130px;">Total Nilai</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no=1; $grand_subtotal=0; $grand_ppn=0; $grand_total=0; $total_qty=0;
            $result->data_seek(0);
            while($row = $result->fetch_assoc()): 
                $grand_subtotal += $row['subtotal_nilai'] ?? 0;
                $grand_ppn += $row['ppn'] ?? 0;
                $grand_total += $row['total_nilai'] ?? 0;
                $total_qty += $row['total_qty'] ?? 0;
            ?>
            <tr>
                <td class="text-center"><?= $no++ ?></td>
                <td class="text-center"><?= $row['idpenjualan'] ?></td>
                <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                <td><?= $row['username'] ?></td>
                <td class="text-center"><?= $row['margin_persen'] ?>%</td>
                <td class="text-center"><?= $row['total_qty'] ?? 0 ?></td>
                <td class="text-end">Rp <?= number_format($row['subtotal_nilai'] ?? 0,0,',','.') ?></td>
                <td class="text-end">Rp <?= number_format($row['ppn'] ?? 0,0,',','.') ?></td>
                <td class="text-end">Rp <?= number_format($row['total_nilai'] ?? 0,0,',','.') ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
        <tfoot>
            <tr style="font-weight:bold; background:#f0f0f0;">
                <td colspan="5" class="text-end">TOTAL:</td>
                <td class="text-center"><?= $total_qty ?></td>
                <td class="text-end">Rp <?= number_format($grand_subtotal,0,',','.') ?></td>
                <td class="text-end">Rp <?= number_format($grand_ppn,0,',','.') ?></td>
                <td class="text-end">Rp <?= number_format($grand_total,0,',','.') ?></td>
            </tr>
        </tfoot>
    </table>

    <div class="print-footer">
        <p><strong>Total Transaksi Penjualan:</strong> <?= $no-1 ?> transaksi</p>
        <p><strong>Total Barang Terjual:</strong> <?= $total_qty ?> unit</p>
        <p><strong>Total Pendapatan (+ PPN):</strong> Rp <?= number_format($grand_total,0,',','.') ?></p>
    </div>

    <div class="signature-area">
        <div class="signature-box">
            <p>Mengetahui,</p>
            <div class="line"></div>
            <p><strong>Manager</strong></p>
        </div>
        <div class="signature-box">
            <p><?= date('d F Y') ?></p>
            <p>Dibuat oleh,</p>
            <div class="line"></div>
            <p><strong><?= $_SESSION['username'] ?? 'Admin' ?></strong></p>
        </div>
    </div>
</div>

<!-- ========== SCREEN VIEW ========== -->
<div class="container my-4 no-print">
    <div class="main-container">
        <div class="header-section d-flex justify-content-between align-items-center">
            <h3><i class="bi bi-cart-check"></i> Laporan Penjualan</h3>
            <div class="d-flex gap-2">
                <button onclick="window.print()" class="btn btn-print"><i class="bi bi-printer"></i> Cetak</button>
                <a href="index.php" class="btn-back"><i class="bi bi-arrow-left"></i> Kembali</a>
            </div>
        </div>
        <div class="content-section">
            <div class="filter-card">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Tanggal Awal</label>
                        <input type="date" name="tgl_awal" class="form-control" value="<?= $tgl_awal ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Tanggal Akhir</label>
                        <input type="date" name="tgl_akhir" class="form-control" value="<?= $tgl_akhir ?>">
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter"></i> Filter</button>
                    </div>
                </form>
            </div>
            
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID</th>
                            <th>Tanggal</th>
                            <th>User</th>
                            <th>Margin</th>
                            <th>Qty</th>
                            <th>Subtotal</th>
                            <th>PPN</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no=1; $grand_subtotal=0; $grand_ppn=0; $grand_total=0;
                        $result->data_seek(0);
                        while($row = $result->fetch_assoc()): 
                            $grand_subtotal += $row['subtotal_nilai'] ?? 0;
                            $grand_ppn += $row['ppn'] ?? 0;
                            $grand_total += $row['total_nilai'] ?? 0;
                        ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td class="text-center"><strong>#<?= $row['idpenjualan'] ?></strong></td>
                            <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                            <td><?= $row['username'] ?></td>
                            <td class="text-center"><span class="badge bg-info"><?= $row['margin_persen'] ?>%</span></td>
                            <td class="text-center"><?= $row['total_qty'] ?? 0 ?></td>
                            <td class="text-end">Rp <?= number_format($row['subtotal_nilai'] ?? 0,0,',','.') ?></td>
                            <td class="text-end">Rp <?= number_format($row['ppn'] ?? 0,0,',','.') ?></td>
                            <td class="text-end"><strong>Rp <?= number_format($row['total_nilai'] ?? 0,0,',','.') ?></strong></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background:#e0e7ff;">
                            <td colspan="6" class="text-end fw-bold">GRAND TOTAL:</td>
                            <td class="text-end fw-bold">Rp <?= number_format($grand_subtotal,0,',','.') ?></td>
                            <td class="text-end fw-bold">Rp <?= number_format($grand_ppn,0,',','.') ?></td>
                            <td class="text-end fw-bold">Rp <?= number_format($grand_total,0,',','.') ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>