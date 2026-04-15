<?php
session_start();
require 'koneksi.php'; 
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
// Proteksi
// if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$current_user_name = $_SESSION['user_name'] ?? 'Hamdan';

// --- 1. AMBIL DATA KPI (Sesuai Database Terbaru) ---
// Total Pendapatan
$q_rev = mysqli_query($conn, "SELECT SUM(total_price) as total FROM orders WHERE status IN ('Paid', 'Delivered')");
$total_revenue = mysqli_fetch_assoc($q_rev)['total'] ?? 0;

// Total Transaksi
$q_trx = mysqli_query($conn, "SELECT COUNT(id_order) as total FROM orders WHERE status IN ('Paid', 'Delivered')");
$total_transactions = mysqli_fetch_assoc($q_trx)['total'] ?? 0;

// Rata-rata Transaksi per Orang
$avg_transaction = ($total_transactions > 0) ? ($total_revenue / $total_transactions) : 0;

// Jumlah Items Terjual
$q_items = mysqli_query($conn, "SELECT SUM(oi.qty) as total FROM order_items oi JOIN orders o ON oi.id_order = o.id_order WHERE o.status IN ('Paid', 'Delivered')");
$total_items_sold = mysqli_fetch_assoc($q_items)['total'] ?? 0;

// --- 2. DATA UNTUK GRAFIK ---
// A. Grafik Penjualan Harian (7 Hari Terakhir)
$daily_labels = [];
$daily_sales = [];
$q_daily = mysqli_query($conn, "SELECT DATE(created_at) as tgl, SUM(total_price) as total FROM orders WHERE status IN ('Paid', 'Delivered') GROUP BY tgl ORDER BY tgl DESC LIMIT 7");
$temp_daily = [];
while($row = mysqli_fetch_assoc($q_daily)) { $temp_daily[] = $row; }
$temp_daily = array_reverse($temp_daily); 
foreach($temp_daily as $r) {
    $daily_labels[] = date('d M', strtotime($r['tgl']));
    $daily_sales[] = $r['total'];
}

// B. Grafik Metode Pembayaran
$pay_labels = [];
$pay_data = [];
$q_pay = mysqli_query($conn, "SELECT payment_method, COUNT(id_order) as total FROM orders WHERE status IN ('Paid', 'Delivered') GROUP BY payment_method");
if($q_pay) {
    while($row = mysqli_fetch_assoc($q_pay)) {
        $pay_labels[] = $row['payment_method'] ?: 'Cash'; 
        $pay_data[] = $row['total'];
    }
}
if(empty($pay_data)) {
    $pay_labels = ['QRIS', 'Cash', 'Transfer'];
    $pay_data = [65, 25, 10];
}

// --- 3. DATA TRANSAKSI TERBARU ---
$orders = mysqli_query($conn, "SELECT * FROM orders ORDER BY id_order DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fryday - Overview Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --bg-main: #F4F7FE; --bg-card: #FFFFFF; --text-dark: #1E293B; --text-muted: #64748B;
            --primary: #0D6EFD; --primary-light: #E0EAFF; --success: #10B981; --success-light: #D1FAE5;
            --warning: #F59E0B; --danger: #EF4444; --danger-light: #FEE2E2; --border: #E2E8F0;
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
        .top-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; }
        .header-title h1 { font-size: 24px; font-weight: 700; margin-bottom: 4px; }
        .header-title p { font-size: 14px; color: var(--text-muted); }

        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--bg-card); padding: 24px; border-radius: 16px; box-shadow: 0 2px 10px rgba(0,0,0,0.02); display: flex; align-items: center; gap: 16px; }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
        .stat-info { display: flex; flex-direction: column; }
        .stat-title { font-size: 13px; color: var(--text-muted); font-weight: 600; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-value { font-size: 22px; font-weight: 800; color: var(--text-dark); }

        .charts-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 30px; }
        .chart-card { background: var(--bg-card); padding: 24px; border-radius: 16px; box-shadow: 0 2px 10px rgba(0,0,0,0.02); }
        .chart-title { font-size: 16px; font-weight: 700; margin-bottom: 20px; color: var(--text-dark); }
        .chart-wrapper { position: relative; height: 280px; width: 100%; }

        .table-card { background: var(--bg-card); padding: 24px; border-radius: 16px; box-shadow: 0 2px 10px rgba(0,0,0,0.02); }
        .table-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .table-header h3 { font-size: 16px; font-weight: 700; }
        
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 12px 10px; font-size: 12px; font-weight: 600; color: var(--text-muted); border-bottom: 1px solid var(--border); text-transform: uppercase; }
        td { padding: 16px 10px; font-size: 14px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .status-badge { padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; }
        .bg-success { background: var(--success-light); color: var(--success); }
        .bg-warning { background: #FEF3C7; color: var(--warning); }
        .bg-primary { background: var(--primary-light); color: var(--primary); }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon">F</div>
            <div class="brand-text">
                <h2>Fryday System</h2>
                <span>Manager: <?= $current_user_name ?></span>
            </div>
        </div>
        <ul class="nav-menu">
            <a href="dashboard.php" class="nav-item active"><i class="fas fa-chart-pie"></i> Overview</a>
            <a href="pos.php" class="nav-item"><i class="fas fa-desktop"></i> Layar Kasir (POS)</a>
            <a href="kitchen.php" class="nav-item"><i class="fas fa-fire-burner"></i> Dapur (KDS)</a>
            <a href="inventory.php" class="nav-item"><i class="fas fa-boxes"></i> Manajemen Stok</a>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <div class="header-title">
                <h1>Overview Bisnis</h1>
                <p>Ringkasan performa penjualan Fryday.</p>
            </div>
        </header>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: #e0f2fe; color: #0284c7;"><i class="fas fa-hamburger"></i></div>
                <div class="stat-info">
                    <span class="stat-title">Items Terjual</span>
                    <span class="stat-value"><?= number_format($total_items_sold, 0, ',', '.') ?> Porsi</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: #f3e8ff; color: #9333ea;"><i class="fas fa-users"></i></div>
                <div class="stat-info">
                    <span class="stat-title">Total Transaksi</span>
                    <span class="stat-value"><?= number_format($total_transactions, 0, ',', '.') ?> Struk</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: #ffedd5; color: #ea580c;"><i class="fas fa-receipt"></i></div>
                <div class="stat-info">
                    <span class="stat-title">Rata-rata Trx</span>
                    <span class="stat-value">Rp <?= number_format($avg_transaction, 0, ',', '.') ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--success-light); color: var(--success);"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-info">
                    <span class="stat-title">Total Revenue</span>
                    <span class="stat-value">Rp <?= number_format($total_revenue, 0, ',', '.') ?></span>
                </div>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-card">
                <div class="chart-title">Penjualan Harian</div>
                <div class="chart-wrapper"><canvas id="barChart"></canvas></div>
            </div>
            <div class="chart-card">
                <div class="chart-title">Metode Pembayaran</div>
                <div class="chart-wrapper"><canvas id="pieChart"></canvas></div>
            </div>
        </div>

        <div class="table-card">
            <div class="table-header"><h3>Transaksi Terbaru</h3></div>
            <table>
                <thead>
                    <tr>
                        <th>ID Order</th>
                        <th>Pelanggan</th>
                        <th>Waktu</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th style="text-align: right;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($orders) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($orders)): ?>
                        <tr>
                            <td style="font-weight: 700;">#<?= $row['id_order'] ?></td>
                            <td><?= htmlspecialchars($row['customer_name'] ?? 'Pelanggan Umum') ?></td>
                            <td style="color: var(--text-muted);"><?= date('d M, H:i', strtotime($row['created_at'])) ?></td>
                            <td><span style="font-weight: 600; font-size: 13px;"><?= $row['payment_method'] ?: 'Cash' ?></span></td>
                            <td>
                                <?php 
                                    $bClass = 'bg-warning'; $icon = 'fa-clock';
                                    if(in_array($row['status'], ['Paid', 'Delivered'])) { $bClass = 'bg-success'; $icon = 'fa-check'; }
                                    elseif($row['status'] == 'Pending') { $bClass = 'bg-primary'; $icon = 'fa-fire'; }
                                ?>
                                <span class="status-badge <?= $bClass ?>"><i class="fas <?= $icon ?>"></i> <?= $row['status'] ?></span>
                            </td>
                            <td style="text-align: right; font-weight: 700;">Rp <?= number_format($row['total_price'], 0, ',', '.') ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center;">Belum ada data.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script>
        // Data Bar Chart
        new Chart(document.getElementById('barChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($daily_labels) ?>,
                datasets: [{ 
                    label: 'Pendapatan (Rp)', 
                    data: <?= json_encode($daily_sales) ?>, 
                    backgroundColor: '#0D6EFD', 
                    borderRadius: 6 
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        // Data Doughnut Chart
        new Chart(document.getElementById('pieChart'), {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($pay_labels) ?>,
                datasets: [{
                    data: <?= json_encode($pay_data) ?>,
                    backgroundColor: ['#10B981', '#0D6EFD', '#F59E0B'],
                    borderWidth: 0,
                    cutout: '65%'
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    </script>
</body>
</html>