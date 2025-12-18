<?php
require_once 'config.php';
checkLogin();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Master - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #40486aff 0%, #5d407bff 100%);
            min-height: 100vh;
            padding: 40px 0;
        }
        
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .header-section {
            text-align: center;
            margin-bottom: 60px;
            animation: fadeInDown 0.8s ease;
        }
        
        .header-section h1 {
            color: white;
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 15px;
            text-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .header-section p {
            color: rgba(255,255,255,0.9);
            font-size: 1.2rem;
            font-weight: 300;
        }
        
        .user-info {
            position: absolute;
            top: 30px;
            right: 30px;
            background: white;
            padding: 12px 25px;
            border-radius: 50px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            gap: 12px;
            animation: fadeInRight 0.8s ease;
        }
        
        .user-info i {
            font-size: 2rem;
            color: #667eea;
        }
        
        .user-info .user-details {
            text-align: left;
        }
        
        .user-info .username {
            font-weight: 600;
            color: #2d3748;
            font-size: 0.95rem;
        }
        
        .user-info .role {
            font-size: 0.75rem;
            color: #718096;
        }
        
        .back-btn {
            position: absolute;
            top: 30px;
            left: 30px;
            animation: fadeInLeft 0.8s ease;
        }
        
        .back-btn a {
            background: white;
            color: #667eea;
            padding: 12px 25px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .back-btn a:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(0,0,0,0.2);
            background: #f7fafc;
        }
        
        .master-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-top: 40px;
            max-width: 1100px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .master-card {
            background: white;
            border-radius: 20px;
            padding: 0;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            cursor: pointer;
            text-decoration: none;
            display: block;
            position: relative;
        }
        
        .master-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .master-card:hover::before {
            opacity: 1;
        }
        
        .master-card:hover {
            transform: translateY(-15px) scale(1.03);
            box-shadow: 0 20px 60px rgba(0,0,0,0.25);
        }
        
        .card-header-colored {
            padding: 35px 25px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .card-header-colored::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }
        
        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .card-icon {
            font-size: 3.5rem;
            margin-bottom: 12px;
            color: white;
            filter: drop-shadow(0 5px 15px rgba(0,0,0,0.3));
            position: relative;
            z-index: 1;
        }
        
        .card-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: white;
            margin: 0;
            position: relative;
            z-index: 1;
        }
        
        .card-body-white {
            padding: 20px 25px;
            background: white;
        }
        
        .card-description {
            color: #718096;
            font-size: 0.85rem;
            margin: 0;
            line-height: 1.5;
        }
        
        /* Color Schemes */
        .card-blue { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .card-green { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
        .card-yellow { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
        .card-red { background: linear-gradient(135deg, #c479cdff 0%, #f5576c 100%); }
        .card-purple { background: linear-gradient(135deg, #4facfe 0%, #a8edea 100%); }
        .card-pink { background: linear-gradient(135deg, #ff6b9d 0%, #feca57 100%); }
        
        /* animasi */
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes fadeInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .master-card:nth-child(1) { animation: fadeInUp 0.6s ease 0.1s both; }
        .master-card:nth-child(2) { animation: fadeInUp 0.6s ease 0.2s both; }
        .master-card:nth-child(3) { animation: fadeInUp 0.6s ease 0.3s both; }
        .master-card:nth-child(4) { animation: fadeInUp 0.6s ease 0.4s both; }
        .master-card:nth-child(5) { animation: fadeInUp 0.6s ease 0.5s both; }
        .master-card:nth-child(6) { animation: fadeInUp 0.6s ease 0.6s both; }
        
        @media (max-width: 768px) {
            .header-section h1 { font-size: 2.5rem; }
            .user-info, .back-btn { position: static; margin-bottom: 20px; }
            .master-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="back-btn">
        <a href="index.php">
            <i class="bi bi-arrow-left"></i> Dashboard
        </a>
    </div>
    
    <div class="user-info">
        <i class="bi bi-person-circle"></i>
        <div class="user-details">
            <div class="username"><?= $_SESSION['username'] ?></div>
            <div class="role"><?= $_SESSION['nama_role'] ?></div>
        </div>
    </div>
    
    <div class="main-container">
        <div class="header-section">
            <h1><i class="bi bi-grid-3x3-gap-fill"></i> Data Master</h1>
            <p>Kelola semua data master sistem inventory</p>
        </div>
        
        <div class="master-grid">
            <!-- Data Barang -->
            <a href="barang.php" class="master-card">
                <div class="card-header-colored card-blue">
                    <i class="bi bi-box-seam card-icon"></i>
                    <h3 class="card-title">Data Barang</h3>
                </div>
                <div class="card-body-white">
                    <p class="card-description">
                        Kelola informasi barang, stok, harga, dan kategori produk inventory
                    </p>
                </div>
            </a>
            
            <!-- Data Vendor -->
            <a href="vendor.php" class="master-card">
                <div class="card-header-colored card-green">
                    <i class="bi bi-building card-icon"></i>
                    <h3 class="card-title">Data Vendor</h3>
                </div>
                <div class="card-body-white">
                    <p class="card-description">
                        Kelola informasi supplier dan vendor barang
                    </p>
                </div>
            </a>
            
            <!-- Data Satuan -->
            <a href="satuan.php" class="master-card">
                <div class="card-header-colored card-yellow">
                    <i class="bi bi-rulers card-icon"></i>
                    <h3 class="card-title">Data Satuan</h3>
                </div>
                <div class="card-body-white">
                    <p class="card-description">
                        Kelola satuan ukuran barang (Pcs, Kg, Liter, dll)
                    </p>
                </div>
            </a>
            
            <!-- Data Role -->
            <a href="role.php" class="master-card">
                <div class="card-header-colored card-red">
                    <i class="bi bi-shield-check card-icon"></i>
                    <h3 class="card-title">Data Role</h3>
                </div>
                <div class="card-body-white">
                    <p class="card-description">
                        Kelola peran dan hak akses pengguna dalam sistem
                    </p>
                </div>
            </a>
            
            <!-- Data User -->
            <a href="user.php" class="master-card">
                <div class="card-header-colored card-purple">
                    <i class="bi bi-people-fill card-icon"></i>
                    <h3 class="card-title">Data User</h3>
                </div>
                <div class="card-body-white">
                    <p class="card-description">
                        Kelola akun pengguna sistem dan pengaturan hak akses 
                    </p>
                </div>
            </a>
            
            <!-- Margin Penjualan -->
            <a href="margin_penjualan.php" class="master-card">
                <div class="card-header-colored card-pink">
                    <i class="bi bi-currency-dollar card-icon"></i>
                    <h3 class="card-title">Margin Penjualan</h3>
                </div>
                <div class="card-body-white">
                    <p class="card-description">
                        Kelola persentase margin keuntungan untuk penjualan barang
                    </p>
                </div>
            </a>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>