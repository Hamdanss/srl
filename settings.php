<?php
session_start();
require 'koneksi.php';

// --- PROTEKSI ---
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require 'cek_akses.php';
// --- LOGIKA SIMPAN PENGATURAN (Simulasi) ---
$msg = '';
if (isset($_POST['save_settings'])) {
    // Di sini nantinya kamu bisa query UPDATE ke tabel user untuk menyimpan preferensi
    // Contoh: $theme = $_POST['theme_mode'];
    // mysqli_query($conn, "UPDATE user SET theme='$theme' WHERE idUser=".$_SESSION['user_id']);
    
    $msg = "Preferences successfully updated!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CV XOSO - System Preferences</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-body: #f8fafc; --bg-white: #ffffff; --text-main: #0f172a; --text-muted: #64748b;
            --border-color: #e2e8f0; --primary-blue: #1e3a8a; --btn-blue: #2563eb;
            --green: #10b981; --red: #ef4444; --yellow: #eab308; --blue: #3b82f6; --light-blue: #0ea5e9;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-body); color: var(--text-main); display: flex; min-height: 100vh; }

        /* --- SIDEBAR --- */
        .sidebar { width: 250px; background: var(--bg-white); border-right: 1px solid var(--border-color); padding: 24px 16px; position: fixed; height: 100vh; z-index: 10;}
        .brand { display: flex; align-items: center; gap: 12px; margin-bottom: 40px; padding: 0 8px; }
        .brand-icon { background: var(--primary-blue); color: white; width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; }
        .brand-text h2 { font-size: 16px; font-weight: 700; }
        .nav-menu { display: flex; flex-direction: column; gap: 8px; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 8px; color: var(--text-muted); text-decoration: none; font-size: 14px; font-weight: 500; transition: 0.2s; }
        .nav-item:hover { background-color: #f1f5f9; color: var(--text-main); }
        .nav-item.active { background: var(--primary-blue); color: white; }

        /* --- MAIN CONTENT --- */
        .main-content { margin-left: 250px; flex: 1; padding: 32px 40px; overflow-x: hidden; }

        /* --- MODIFIED HEADER --- */
        .top-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; padding-bottom: 24px; border-bottom: 1px solid var(--border-color); }
        .top-header h1 { font-size: 24px; font-weight: 600; }
        .top-header p { font-size: 14px; color: var(--text-muted); margin-top: 4px; }
        
        .header-right { display: flex; align-items: center; gap: 24px; }
        .search-bar { position: relative; }
        .search-bar i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
        .search-bar input { padding: 10px 16px 10px 40px; border: 1px solid var(--border-color); border-radius: 8px; width: 280px; font-size: 14px; outline: none; font-family: 'Inter'; }

        .user-profile { display: flex; align-items: center; gap: 12px; }
        .user-profile img { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; }
        .user-info p { font-size: 14px; font-weight: 600; }
        .user-info span { font-size: 12px; color: var(--text-muted); text-transform: capitalize; }

        /* --- DASHBOARD ELEMENTS --- */
        .dashboard-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 24px; }
        .stat-box { background: var(--bg-white); padding: 24px; border-radius: 12px; border: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: flex-start; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .stat-box-content p { color: var(--text-muted); font-size: 13px; font-weight: 500; margin-bottom: 8px; }
        .stat-box-content h3 { font-size: 24px; font-weight: 700; }
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; }

        .charts-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px; }
        .chart-card { background: var(--bg-white); padding: 24px; border-radius: 12px; border: 1px solid var(--border-color); }
        .chart-wrapper { position: relative; height: 250px; width: 100%; }

        .orders-card { background: var(--bg-white); padding: 24px; border-radius: 12px; border: 1px solid var(--border-color); }
        .orders-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { padding: 12px 16px; font-size: 13px; color: var(--text-muted); border-bottom: 1px solid var(--border-color); }
        td { padding: 16px; font-size: 13px; border-bottom: 1px solid var(--border-color); vertical-align: middle;}
        
        .badge { padding: 4px 10px; border-radius: 6px; font-weight: 600; font-size: 11px; }
        .bg-pending { background: #fef3c7; color: #d97706; }
        .bg-paid { background: #dcfce7; color: #16a34a; }
        .bg-processing { background: #e0f2fe; color: #0284c7; }
        .bg-delivered { background: #dcfce7; color: #16a34a; }

        .pagination-area { display: flex; justify-content: space-between; align-items: center; margin-top: 20px; font-size: 13px; color: var(--text-muted); }
        .page-btn { padding: 6px 12px; border: 1px solid var(--border-color); background: white; border-radius: 6px; cursor: pointer; text-decoration: none; color: inherit; }
        .page-btn.active { background: var(--primary-blue); color: white; }

        /* SETTINGS UI */
        .settings-container { max-width: 800px; }
        
        .alert-success { background: #dcfce7; color: #166534; padding: 16px; border-radius: 8px; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; font-weight: 500; font-size: 14px; border: 1px solid #bbf7d0; }

        .settings-card { background: var(--bg-white); border-radius: 12px; border: 1px solid var(--border-color); margin-bottom: 24px; overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .settings-card-header { padding: 20px 24px; border-bottom: 1px solid var(--border-color); background: #f8fafc; }
        .settings-card-header h3 { font-size: 16px; font-weight: 600; color: var(--text-main); display: flex; align-items: center; gap: 8px;}
        .settings-card-body { padding: 0 24px; }

        .setting-row { display: flex; justify-content: space-between; align-items: center; padding: 20px 0; border-bottom: 1px solid var(--border-color); }
        .setting-row:last-child { border-bottom: none; }
        
        .setting-info h4 { font-size: 14px; font-weight: 600; color: var(--text-main); margin-bottom: 4px; }
        .setting-info p { font-size: 13px; color: var(--text-muted); max-width: 400px; line-height: 1.5; }

        /* TOGGLE SWITCH MODERN (iOS Style) */
        .switch { position: relative; display: inline-block; width: 44px; height: 24px; }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .3s; border-radius: 34px; }
        .slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .3s; border-radius: 50%; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        input:checked + .slider { background-color: var(--green); }
        input:checked + .slider:before { transform: translateX(20px); }

        /* SELECT DROPDOWN */
        .setting-select { padding: 10px 16px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px; outline: none; font-family: 'Inter', sans-serif; min-width: 200px; color: var(--text-main); background: var(--bg-white); }

        .btn-save { padding: 12px 24px; border-radius: 8px; background: var(--btn-blue); color: white; border: none; font-weight: 600; font-size: 14px; cursor: pointer; transition: 0.2s; display: inline-flex; align-items: center; gap: 8px; }
        .btn-save:hover { background: #1d4ed8; }

        /* SIMULASI DARK MODE (Optional feature) */
        body.dark-mode { --bg-body: #0f172a; --bg-white: #1e293b; --text-main: #f8fafc; --text-muted: #94a3b8; --border-color: #334155; }
        body.dark-mode .settings-card-header { background: #1e293b; }
        body.dark-mode .slider { background-color: #475569; }
        body.dark-mode input:checked + .slider { background-color: var(--green); }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <main class="main-content">
        <header class="top-header">
            <div>
                <h1>System Preferences</h1>
                <p>Customize your workspace and notification settings.</p>
            </div>
            <div class="header-right">
                <div class="user-profile">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['user_name']) ?>&background=dbeafe&color=1e40af" alt="User">
                    <div class="user-info">
                        <p><?= $_SESSION['user_name'] ?></p>
                        <span><?= $_SESSION['user_peran'] ?></span>
                    </div>
                </div>
            </div>
        </header>

        <div class="settings-container">
            <?php if($msg != ''): ?>
                <div class="alert-success">
                    <i class="fas fa-check-circle"></i> <?= $msg ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                
                <div class="settings-card">
                    <div class="settings-card-header">
                        <h3><i class="fas fa-paint-brush" style="color:var(--primary-blue);"></i> Appearance</h3>
                    </div>
                    <div class="settings-card-body">
                        <div class="setting-row">
                            <div class="setting-info">
                                <h4>Night Mode / Dark Theme</h4>
                                <p>Switch the dashboard to a darker color scheme to reduce eye strain during night hours.</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="darkModeToggle" name="dark_mode">
                                <span class="slider"></span>
                            </label>
                        </div>
                        <div class="setting-row">
                            <div class="setting-info">
                                <h4>Compact Sidebar</h4>
                                <p>Collapse the sidebar to show only icons and free up screen space.</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="compact_sidebar">
                                <span class="slider"></span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="settings-card">
                    <div class="settings-card-header">
                        <h3><i class="fas fa-bell" style="color:var(--yellow);"></i> Notifications</h3>
                    </div>
                    <div class="settings-card-body">
                        <div class="setting-row">
                            <div class="setting-info">
                                <h4>Order Alerts</h4>
                                <p>Receive pop-up notifications when a new sales order is created.</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="notif_orders" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                        <div class="setting-row">
                            <div class="setting-info">
                                <h4>Low Stock Warning (Email)</h4>
                                <p>Send an email alert to your registered address when production stock falls below minimum.</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="notif_stock" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="settings-card">
                    <div class="settings-card-header">
                        <h3><i class="fas fa-globe" style="color:var(--green);"></i> Regional Settings</h3>
                    </div>
                    <div class="settings-card-body">
                        <div class="setting-row">
                            <div class="setting-info">
                                <h4>System Language</h4>
                                <p>Select your preferred language for the ERP interface.</p>
                            </div>
                            <select class="setting-select" name="language">
                                <option value="en">English (US)</option>
                                <option value="id" selected>Bahasa Indonesia</option>
                            </select>
                        </div>
                        <div class="setting-row">
                            <div class="setting-info">
                                <h4>Timezone</h4>
                                <p>Ensure reports and orders match your local time.</p>
                            </div>
                            <select class="setting-select" name="timezone">
                                <option value="WIB" selected>WIB (Jakarta) GMT+7</option>
                                <option value="WITA">WITA (Makassar) GMT+8</option>
                                <option value="WIT">WIT (Jayapura) GMT+9</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div style="text-align: right; margin-bottom: 50px;">
                    <button type="submit" name="save_settings" class="btn-save">
                        <i class="fas fa-save"></i> Save Preferences
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script>
        const darkToggle = document.getElementById('darkModeToggle');
        
        // Cek localStorage apakah user sebelumnya pakai dark mode
        if (localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
            darkToggle.checked = true;
        }

        // Live preview saat tombol digeser
        darkToggle.addEventListener('change', function() {
            if (this.checked) {
                document.body.classList.add('dark-mode');
                localStorage.setItem('theme', 'dark');
            } else {
                document.body.classList.remove('dark-mode');
                localStorage.setItem('theme', 'light');
            }
        });
    </script>
</body>
</html>