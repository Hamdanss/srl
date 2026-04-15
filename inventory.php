<?php
session_start();
require 'koneksi.php'; 
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$current_user_name = $_SESSION['user_name'] ?? 'Hamdan (Admin)';

// --- LOGIKA PRODUKSI (PROSES MASAK) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['produce_product'])) {
    $id_product = (int)$_POST['id_product'];
    $qty_to_produce = (int)$_POST['qty_produce'];

    // 1. Ambil resep untuk produk ini
    $q_recipe = mysqli_query($conn, "SELECT r.*, i.nama_bahan, i.stok as stok_bahan 
                                   FROM recipes r 
                                   JOIN ingredients i ON r.id_ingredient = i.id_ingredient 
                                   WHERE r.id_product = $id_product");
    
    $can_produce = true;
    $ingredients = [];
    while($row = mysqli_fetch_assoc($q_recipe)) {
        $needed = $row['quantity_needed'] * $qty_to_produce;
        if($row['stok_bahan'] < $needed) {
            $can_produce = false;
            $msg = "Bahan '" . $row['nama_bahan'] . "' tidak cukup!";
            break;
        }
        $ingredients[] = $row;
    }

    if ($can_produce) {
        mysqli_begin_transaction($conn);
        try {
            foreach ($ingredients as $ing) {
                $deduct = $ing['quantity_needed'] * $qty_to_produce;
                mysqli_query($conn, "UPDATE ingredients SET stok = stok - $deduct WHERE id_ingredient = " . $ing['id_ingredient']);
            }
            // Tambah stok di tabel products (Yang dipakai POS)
            mysqli_query($conn, "UPDATE products SET stok = stok + $qty_to_produce WHERE id_product = $id_product");
            mysqli_commit($conn);
            $success_msg = "Berhasil memproduksi menu!";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $msg = "Terjadi kesalahan sistem.";
        }
    }
}

// --- AMBIL DATA STATISTIK ---
$q_asset = mysqli_query($conn, "SELECT SUM(stok * unit_cost) as total FROM ingredients");
$total_asset = mysqli_fetch_assoc($q_asset)['total'] ?? 0;

$q_low = mysqli_query($conn, "SELECT COUNT(*) as t FROM ingredients WHERE stok <= minStock");
$total_low_stock = mysqli_fetch_assoc($q_low)['t'] ?? 0;

$query_ingredients = mysqli_query($conn, "SELECT * FROM ingredients ORDER BY category ASC");
$query_products = mysqli_query($conn, "SELECT id_product, namaProduct, stok FROM products");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fryday - Production & Inventory</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-main: #F4F7FE; --bg-card: #FFFFFF; --text-dark: #1E293B; --text-muted: #64748B;
            --primary: #0D6EFD; --primary-light: #E0EAFF; --success: #10B981; --success-light: #D1FAE5;
            --warning: #F59E0B; --warning-light: #FEF3C7; --danger: #EF4444; --danger-light: #FEE2E2; --border: #E2E8F0;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-main); color: var(--text-dark); display: flex; height: 100vh; overflow: hidden; }

        /* SIDEBAR */
        .sidebar { width: 260px; background: var(--bg-card); border-right: 1px solid var(--border); display: flex; flex-direction: column; padding: 20px; }
        .sidebar-brand { display: flex; align-items: center; gap: 12px; margin-bottom: 30px; }
        .brand-icon { width: 40px; height: 40px; background: var(--primary); color: white; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 800; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 12px 15px; border-radius: 8px; color: var(--text-muted); text-decoration: none; font-size: 14px; font-weight: 600; margin-bottom: 5px; }
        .nav-item.active { background: var(--primary); color: white; }

        /* CONTENT */
        .main-content { flex: 1; overflow-y: auto; padding: 30px 40px; }
        .grid-layout { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; }

        .card { background: var(--bg-card); border-radius: 16px; padding: 24px; border: 1px solid var(--border); box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
        .card-title { font-size: 18px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }

        /* STATS */
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-mini { background: white; padding: 15px; border-radius: 12px; border: 1px solid var(--border); display: flex; align-items: center; gap: 12px; }
        .stat-mini i { font-size: 20px; color: var(--primary); }
        .stat-mini-val { font-weight: 800; font-size: 16px; display: block; }
        .stat-mini-label { font-size: 11px; color: var(--text-muted); text-transform: uppercase; }

        /* TABLES */
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 11px; text-transform: uppercase; color: var(--text-muted); padding: 12px 8px; border-bottom: 1px solid var(--border); }
        td { padding: 14px 8px; font-size: 13px; border-bottom: 1px solid #F8FAFC; }

        /* PRODUCTION FORM */
        .produce-box { display: flex; flex-direction: column; gap: 15px; }
        .input-group { display: flex; flex-direction: column; gap: 5px; }
        select, input { padding: 12px; border-radius: 8px; border: 1px solid var(--border); font-size: 14px; background: #F9FAFB; }
        .btn-action { background: var(--success); color: white; padding: 14px; border: none; border-radius: 10px; font-weight: 700; cursor: pointer; transition: 0.2s; }
        .btn-action:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2); }

        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 13px; font-weight: 600; }
        .alert-success { background: var(--success-light); color: var(--success); }
        .alert-error { background: var(--danger-light); color: var(--danger); }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon">F</div>
            <div class="brand-text"><h2>Fryday</h2><span>Inventory Lab</span></div>
        </div>
        <nav class="nav-menu">
            <a href="dashboard.php" class="nav-item"><i class="fas fa-chart-pie"></i> Overview</a>
            <a href="pos.php" class="nav-item"><i class="fas fa-desktop"></i> Layar Kasir</a>
            <a href="kitchen.php" class="nav-item"><i class="fas fa-fire-burner"></i> Dapur (KDS)</a>
            <a href="inventory.php" class="nav-item active"><i class="fas fa-boxes"></i> Manajemen Stok</a>
        </nav>
    </aside>

    <main class="main-content">
        <div class="top-header">
            <div class="header-title">
                <h1>Smart Inventory & Production</h1>
                <p>Konversi bahan baku menjadi stok menu siap jual.</p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-mini">
                <i class="fas fa-wallet"></i>
                <div><span class="stat-mini-label">Asset Value</span><span class="stat-mini-val">Rp <?= number_format($total_asset, 0, ',', '.') ?></span></div>
            </div>
            <div class="stat-mini">
                <i class="fas fa-exclamation-circle" style="color: var(--danger);"></i>
                <div><span class="stat-mini-label">Low Stock Items</span><span class="stat-mini-val"><?= $total_low_stock ?> SKU</span></div>
            </div>
            <div class="stat-mini">
                <i class="fas fa-box-open"></i>
                <div><span class="stat-mini-label">Items in POS</span><span class="stat-mini-val"><?= mysqli_num_rows($query_products) ?> Menu</span></div>
            </div>
        </div>

        <?php if(isset($success_msg)): ?> <div class="alert alert-success"><?= $success_msg ?></div> <?php endif; ?>
        <?php if(isset($msg)): ?> <div class="alert alert-error"><?= $msg ?></div> <?php endif; ?>

        <div class="grid-layout">
            <div class="card">
                <div class="card-title"><i class="fas fa-leaf" style="color: var(--success);"></i> Raw Materials (Bahan Baku)</div>
                <table>
                    <thead>
                        <tr>
                            <th>Bahan</th>
                            <th>Kategori</th>
                            <th>Sisa Stok</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($query_ingredients)): ?>
                        <tr>
                            <td style="font-weight: 700;"><?= $row['nama_bahan'] ?></td>
                            <td><span style="font-size: 11px; padding: 4px 8px; background: #f1f5f9; border-radius: 4px;"><?= $row['category'] ?></span></td>
                            <td>
                                <span style="font-weight: 700; color: var(--primary);"><?= number_format($row['stok'], 0) ?></span> 
                                <span style="font-size: 11px; color: gray;"><?= $row['satuan'] ?></span>
                            </td>
                            <td>
                                <?php if($row['stok'] <= $row['minStock']): ?>
                                    <span style="color: var(--danger); font-size: 11px; font-weight: 800;"><i class="fas fa-times-circle"></i> KRITIS</span>
                                <?php else: ?>
                                    <span style="color: var(--success); font-size: 11px; font-weight: 800;"><i class="fas fa-check-circle"></i> AMAN</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <div class="card-title"><i class="fas fa-mortar-pestle" style="color: var(--warning);"></i> Production Unit</div>
                <form action="inventory.php" method="POST" class="produce-box">
                    <div class="input-group">
                        <label style="font-size: 12px; font-weight: 700; color: var(--text-muted);">Pilih Menu yang Sedia:</label>
                        <select name="id_product" required>
                            <option value="">-- Pilih Menu Fryday --</option>
                            <?php 
                            mysqli_data_seek($query_products, 0);
                            while($p = mysqli_fetch_assoc($query_products)): ?>
                                <option value="<?= $p['id_product'] ?>"><?= $p['namaProduct'] ?> (Stok POS: <?= $p['stok'] ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="input-group">
                        <label style="font-size: 12px; font-weight: 700; color: var(--text-muted);">Jumlah Produksi (Porsi):</label>
                        <input type="number" name="qty_produce" value="1" min="1" required>
                    </div>
                    <button type="submit" name="produce_product" class="btn-action">
                        <i class="fas fa-magic"></i> PRODUKSI SEKARANG
                    </button>
                    <p style="font-size: 11px; color: var(--text-muted); text-align: center; margin-top: 10px;">
                        *Produksi akan otomatis memotong bahan baku dan menambah stok di POS.
                    </p>
                </form>

                <hr style="margin: 25px 0; border: 0; border-top: 1px dashed var(--border);">
                
                <div class="card-title" style="font-size: 15px;">Live POS Stock Tracking</div>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <?php 
                    mysqli_data_seek($query_products, 0);
                    while($p = mysqli_fetch_assoc($query_products)): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px; background: #F9FAFB; border-radius: 8px;">
                            <span style="font-size: 13px; font-weight: 600;"><?= $p['namaProduct'] ?></span>
                            <span style="background: var(--primary); color: white; padding: 2px 8px; border-radius: 10px; font-size: 12px; font-weight: 800;"><?= $p['stok'] ?></span>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </main>

</body>
</html>