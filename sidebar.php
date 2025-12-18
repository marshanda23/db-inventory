<?php
// Tentukan halaman aktif
$current_page = basename($_SERVER['PHP_SELF']);
?>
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
        <a class="nav-link <?= $current_page == 'index.php' ? 'active' : '' ?>" href="index.php">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        
        <!-- Data Master -->
        <a class="nav-link <?= $current_page == 'data_master.php' ? 'active' : '' ?>" href="data_master.php">
            <i class="bi bi-database"></i> Data Master
        </a>
        
        <hr class="text-white mx-3">
        
        <!-- Transaksi Pengadaan -->
        <a class="nav-link <?= in_array($current_page, ['pengadaan.php', 'penerimaan.php']) ? 'active' : '' ?>" 
           data-bs-toggle="collapse" href="#menuPengadaan" 
           aria-expanded="<?= in_array($current_page, ['pengadaan.php', 'penerimaan.php']) ? 'true' : 'false' ?>">
            <i class="bi bi-truck"></i> Transaksi Pengadaan
            <i class="bi bi-chevron-down float-end"></i>
        </a>
        <div class="collapse <?= in_array($current_page, ['pengadaan.php', 'penerimaan.php']) ? 'show' : '' ?>" id="menuPengadaan">
            <a class="nav-link ps-5 <?= $current_page == 'pengadaan.php' ? 'active' : '' ?>" href="pengadaan.php">
                <i class="bi bi-file-text"></i> Pengadaan
            </a>
            <a class="nav-link ps-5 <?= $current_page == 'penerimaan.php' ? 'active' : '' ?>" href="penerimaan.php">
                <i class="bi bi-box-arrow-in-down"></i> Penerimaan
            </a>
        </div>
        
        <!-- Transaksi Penjualan -->
        <a class="nav-link <?= $current_page == 'penjualan.php' ? 'active' : '' ?>" 
           data-bs-toggle="collapse" href="#menuPenjualan" 
           aria-expanded="<?= $current_page == 'penjualan.php' ? 'true' : 'false' ?>">
            <i class="bi bi-cash-coin"></i> Transaksi Penjualan
            <i class="bi bi-chevron-down float-end"></i>
        </a>
        <div class="collapse <?= $current_page == 'penjualan.php' ? 'show' : '' ?>" id="menuPenjualan">
            <a class="nav-link ps-5 <?= $current_page == 'penjualan.php' ? 'active' : '' ?>" href="penjualan.php">
                <i class="bi bi-receipt"></i> Penjualan
            </a>
        </div>
        
        <hr class="text-white mx-3">
        
        <!-- Laporan & Monitoring -->
        <a class="nav-link <?= in_array($current_page, ['kartu_stok.php', 'retur.php', 'laporan_pengadaan.php', 'laporan_penerimaan.php', 'laporan_penjualan.php']) ? 'active' : '' ?>" 
           data-bs-toggle="collapse" href="#menuLaporan" 
           aria-expanded="<?= in_array($current_page, ['kartu_stok.php', 'retur.php', 'laporan_pengadaan.php', 'laporan_penerimaan.php', 'laporan_penjualan.php']) ? 'true' : 'false' ?>">
            <i class="bi bi-graph-up"></i> Laporan & Monitoring
            <i class="bi bi-chevron-down float-end"></i>
        </a>
        <div class="collapse <?= in_array($current_page, ['kartu_stok.php', 'retur.php', 'laporan_pengadaan.php', 'laporan_penerimaan.php', 'laporan_penjualan.php']) ? 'show' : '' ?>" id="menuLaporan">
            <a class="nav-link ps-5 <?= $current_page == 'kartu_stok.php' ? 'active' : '' ?>" href="kartu_stok.php">
                <i class="bi bi-clipboard-data"></i> Kartu Stok
            </a>
            <a class="nav-link ps-5 <?= $current_page == 'retur.php' ? 'active' : '' ?>" href="retur.php">
                <i class="bi bi-arrow-return-left"></i> Retur Barang
            </a>
            <a class="nav-link ps-5 <?= $current_page == 'laporan_pengadaan.php' ? 'active' : '' ?>" href="laporan_pengadaan.php">
                <i class="bi bi-file-earmark-text"></i> Lap. Pengadaan
            </a>
            <a class="nav-link ps-5 <?= $current_page == 'laporan_penerimaan.php' ? 'active' : '' ?>" href="laporan_penerimaan.php">
                <i class="bi bi-file-earmark-text"></i> Lap. Penerimaan
            </a>
            <a class="nav-link ps-5 <?= $current_page == 'laporan_penjualan.php' ? 'active' : '' ?>" href="laporan_penjualan.php">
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