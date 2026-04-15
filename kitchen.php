<?php
session_start();
require 'koneksi.php'; 
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
// --- PROTEKSI ---
// if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$current_user_name = $_SESSION['user_name'] ?? 'Yoel / Yere (Dapur)';

// --- LOGIKA UPDATE STATUS (Tombol Selesai Digoreng) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_order'])) {
    // Gunakan real_escape_string karena ID sekarang adalah Teks (String)
    $id_order = mysqli_real_escape_string($conn, $_POST['id_order']);
    
    // Ubah status dari Pending menjadi Delivered
    $update_query = "UPDATE orders SET status = 'Delivered' WHERE id_order = '$id_order'";
    mysqli_query($conn, $update_query);
    
    header("Location: kitchen.php");
    exit();
}

// --- AMBIL DATA PESANAN YANG SEDANG "PENDING" ---
// Mengambil id_order (TRX ID), customer_name, order_type, dan created_at
$query_orders = mysqli_query($conn, "SELECT id_order, customer_name, order_type, created_at FROM orders WHERE status = 'Pending' ORDER BY created_at ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="10">
    
    <title>Fryday - Kitchen Display</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* MASTER UI TEMPLATE - DO NOT CHANGE */
        :root {
            --bg-main: #F4F7FE; --bg-card: #FFFFFF; --text-dark: #1E293B; --text-muted: #64748B;
            --primary: #0D6EFD; --primary-light: #E0EAFF; --success: #10B981; --success-light: #D1FAE5;
            --warning: #F59E0B; --warning-light: #FEF3C7; --danger: #EF4444; --danger-light: #FEE2E2; --border: #E2E8F0;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-main); color: var(--text-dark); display: flex; height: 100vh; overflow: hidden; }

        .sidebar { width: 260px; background: var(--bg-card); border-right: 1px solid var(--border); display: flex; flex-direction: column; padding: 20px; z-index: 10; }
        .sidebar-brand { display: flex; align-items: center; gap: 12px; margin-bottom: 30px; padding: 10px; }
        .brand-icon { width: 40px; height: 40px; background: var(--primary); color: white; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 800; }
        .brand-text h2 { font-size: 18px; font-weight: 700; color: var(--text-dark); }
        .brand-text span { font-size: 12px; color: var(--text-muted); }

        .nav-menu { list-style: none; display: flex; flex-direction: column; gap: 5px; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 12px 15px; border-radius: 8px; color: var(--text-muted); text-decoration: none; font-size: 14px; font-weight: 600; transition: 0.2s; }
        .nav-item:hover { background: #f8fafc; color: var(--text-dark); }
        .nav-item.active { background: var(--primary); color: white; box-shadow: 0 4px 10px rgba(13, 110, 253, 0.2); }

        .main-content { flex: 1; display: flex; flex-direction: column; overflow-y: auto; padding: 30px 40px; }
        .top-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header-title h1 { font-size: 26px; font-weight: 800; display: flex; align-items: center; gap: 10px; }
        .header-title p { font-size: 15px; color: var(--text-muted); margin-top: 5px; }
        
        .live-indicator { display: flex; align-items: center; gap: 8px; background: var(--danger-light); color: var(--danger); padding: 8px 16px; border-radius: 50px; font-size: 14px; font-weight: 700; }
        .pulse { width: 10px; height: 10px; background: var(--danger); border-radius: 50%; animation: blink 1.5s infinite; }
        @keyframes blink { 0% { opacity: 1; } 50% { opacity: 0.4; } 100% { opacity: 1; } }

        .ticket-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 25px; align-items: start; }
        
        .ticket { background: var(--bg-card); border-radius: 16px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: 1px solid var(--border); display: flex; flex-direction: column; }
        .ticket-header { background: var(--text-dark); color: white; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; }
        .t-number { font-size: 20px; font-weight: 800; }
        .t-time { font-size: 13px; background: rgba(255,255,255,0.2); padding: 4px 10px; border-radius: 6px; font-weight: 600; }
        
        .ticket-info { padding: 12px 20px; background: #FAFAFA; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; font-size: 13px; font-weight: 600; color: var(--text-muted); }
        .badge-type { background: var(--primary-light); color: var(--primary); padding: 4px 10px; border-radius: 6px; }

        .ticket-body { padding: 0; flex: 1; }
        .item-row { display: flex; align-items: center; padding: 16px 20px; border-bottom: 1px solid #f1f5f9; }
        .item-row:last-child { border-bottom: none; }
        .item-qty { font-size: 22px; font-weight: 800; color: var(--primary); width: 40px; }
        .item-name { font-size: 18px; font-weight: 700; color: var(--text-dark); }
        
        .ticket-footer { padding: 16px 20px; background: white; border-top: 1px dashed var(--border); }
        .btn-done { width: 100%; padding: 16px; background: var(--success); color: white; border: none; border-radius: 12px; font-size: 18px; font-weight: 800; cursor: pointer; transition: 0.2s; display: flex; align-items: center; justify-content: center; gap: 10px; text-transform: uppercase; letter-spacing: 1px; }
        .btn-done:hover { background: #059669; transform: translateY(-3px); box-shadow: 0 8px 20px rgba(16, 185, 129, 0.3); }

        .empty-state { grid-column: 1 / -1; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 100px 0; color: var(--text-muted); }
        .empty-state i { font-size: 60px; color: var(--border); margin-bottom: 20px; }
        .empty-state h3 { font-size: 20px; font-weight: 700; color: var(--text-dark); }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon">F</div>
            <div class="brand-text">
                <h2>Fryday System</h2>
                <span>Akses: Dapur (KDS)</span>
            </div>
        </div>
        <ul class="nav-menu">
            <a href="dashboard.php" class="nav-item"><i class="fas fa-chart-pie"></i> Overview</a>
            <a href="pos.php" class="nav-item"><i class="fas fa-desktop"></i> Layar Kasir (POS)</a>
            <a href="kitchen.php" class="nav-item active"><i class="fas fa-fire-burner"></i> Dapur (KDS)</a>
            <a href="inventory.php" class="nav-item"><i class="fas fa-boxes"></i> Manajemen Stok</a>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <div class="header-title">
                <h1><i class="fas fa-fire-burner" style="color: var(--primary);"></i> Kitchen Display</h1>
                <p>Pesanan yang harus digoreng & disiapkan saat ini.</p>
            </div>
            <div class="live-indicator">
                <div class="pulse"></div> Auto-Sync: Live
            </div>
        </header>

        <div class="ticket-grid">
            <?php if(mysqli_num_rows($query_orders) > 0): ?>
                <?php while($order = mysqli_fetch_assoc($query_orders)): ?>
                    <?php 
                        $id_order = $order['id_order'];
                        // SINKRONISASI UTAMA: Menggunakan '$id_order' dengan kutip karena tipenya VARCHAR/Teks
                        $q_items = mysqli_query($conn, "SELECT oi.qty, p.namaProduct 
                                                      FROM order_items oi 
                                                      JOIN products p ON oi.id_product = p.id_product 
                                                      WHERE oi.id_order = '$id_order'");
                        
                        // Hitung waktu tunggu
                        $order_time = strtotime($order['created_at']);
                        $now = time();
                        $diff_minutes = round(abs($now - $order_time) / 60,0);
                        
                        // Logika Warna
                        $header_bg = "var(--text-dark)";
                        if ($diff_minutes > 15) { $header_bg = "var(--danger)"; }
                        elseif ($diff_minutes > 10) { $header_bg = "var(--warning)"; }
                    ?>

                    <div class="ticket">
                        <div class="ticket-header" style="background: <?= $header_bg ?>;">
                            <div class="t-number">#<?= $id_order ?></div>
                            <div class="t-time"><i class="fas fa-clock"></i> <?= $diff_minutes ?> Menit lalu</div>
                        </div>
                        <div class="ticket-info">
                            <span><i class="fas fa-user"></i> <?= htmlspecialchars($order['customer_name'] ?? 'Pelanggan Umum') ?></span>
                            <span class="badge-type"><?= $order['order_type'] ?></span>
                        </div>
                        <div class="ticket-body">
                            <?php if(mysqli_num_rows($q_items) > 0): ?>
                                <?php while($item = mysqli_fetch_assoc($q_items)): ?>
                                <div class="item-row">
                                    <div class="item-qty"><?= $item['qty'] ?>x</div>
                                    <div class="item-name"><?= $item['namaProduct'] ?></div>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="item-row" style="padding: 20px; text-align: center; color: var(--danger); font-size: 13px;">
                                    <i class="fas fa-exclamation-triangle"></i> Menu tidak terbaca
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="ticket-footer">
                            <form action="kitchen.php" method="POST">
                                <input type="hidden" name="id_order" value="<?= $id_order ?>">
                                <button type="submit" class="btn-done">
                                    <i class="fas fa-check-circle"></i> Selesai
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-mug-hot"></i>
                    <h3>Dapur Bersih!</h3>
                    <p>Belum ada pesanan masuk.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>