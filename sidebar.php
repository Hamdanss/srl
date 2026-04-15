<?php 
$current_page = basename($_SERVER['PHP_SELF']); 
$peran = $_SESSION['user_peran'] ?? ''; // Ambil role user dari session
?>
<aside class="sidebar">
    <div class="brand">
        <div class="brand-icon"><i class="fas fa-leaf"></i></div>
        <div class="brand-text">
            <h2>CV XOSO</h2>
            <span>Essential Oils</span>
        </div>
    </div>

    <nav class="nav-menu" style="display: flex; flex-direction: column; height: calc(100% - 100px);">
        
        <a href="dashboard.php" class="nav-item <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fas fa-chart-line" style="width: 20px;"></i> Dashboard
        </a>

        <?php if(in_array($peran, ['Staff Production', 'Manager', 'Admin'])): ?>
            <a href="products.php" class="nav-item <?= ($current_page == 'products.php') ? 'active' : ''; ?>">
                <i class="fas fa-box" style="width: 20px;"></i> Products
            </a>
            <a href="production.php" class="nav-item <?= ($current_page == 'production.php') ? 'active' : ''; ?>">
                <i class="fas fa-industry" style="width: 20px;"></i> Production
            </a>
        <?php endif; ?>

        <?php if(in_array($peran, ['Staff Sales', 'Manager', 'Admin'])): ?>
            <a href="orders.php" class="nav-item <?= ($current_page == 'orders.php') ? 'active' : ''; ?>">
                <i class="fas fa-shopping-cart" style="width: 20px;"></i> Orders
            </a>
        <?php endif; ?>

        <?php if(in_array($peran, ['Accounting', 'Manager', 'Admin'])): ?>
            <a href="payments.php" class="nav-item <?= ($current_page == 'payments.php') ? 'active' : ''; ?>">
                <i class="fas fa-credit-card" style="width: 20px;"></i> Payments
            </a>
            <a href="reports.php" class="nav-item <?= ($current_page == 'reports.php') ? 'active' : ''; ?>">
                <i class="fas fa-file-alt" style="width: 20px;"></i> Reports
            </a>
        <?php endif; ?>

        <?php if(in_array($peran, ['Staff Warehouse', 'Manager', 'Admin'])): ?>
            <a href="suppliers.php" class="nav-item <?= ($current_page == 'suppliers.php') ? 'active' : ''; ?>">
                <i class="fas fa-truck" style="width: 20px;"></i> Suppliers
            </a>
        <?php endif; ?>

        <?php if(in_array($peran, ['Staff RnD', 'Manager', 'Admin'])): ?>
            <a href="rnd.php" class="nav-item <?= ($current_page == 'rnd.php' || $current_page == 'export-standards.php') ? 'active' : ''; ?>" style="margin-top: 20px;">
                <i class="fas fa-flask" style="width: 20px;"></i> R&D
            </a>
        <?php endif; ?>

        <?php if(in_array($peran, ['Manager', 'Admin'])): ?>
            <a href="admin.php" class="nav-item <?= ($current_page == 'admin.php') ? 'active' : ''; ?>">
                <i class="fas fa-user-shield" style="width: 20px;"></i> Admin Panel
            </a>
        <?php endif; ?>

        <a href="settings.php" class="nav-item <?= ($current_page == 'settings.php') ? 'active' : ''; ?>"><i class="fas fa-cog"></i> Settings</a>

        <div style="margin-top: auto; padding-top: 20px; border-top: 1px solid #e2e8f0;">
            <a href="javascript:void(0)" class="nav-item logout-link" onclick="openLogoutModal()">
                <i class="fas fa-sign-out-alt" style="width: 20px;"></i> Logout
            </a>
        </div>
    </nav>
</aside>

<div id="logoutModal" class="logout-modal-overlay">
    <div class="logout-modal-card">
        <div class="logout-modal-icon">
            <i class="fas fa-sign-out-alt"></i>
        </div>
        <h3>Ready to Leave?</h3>
        <p>Apakah Anda yakin ingin keluar dari sistem CV XOSO? Sesi Anda akan diakhiri.</p>
        <div class="logout-modal-actions">
            <button onclick="closeLogoutModal()" class="btn-cancel">Batal</button>
            <a href="logout.php" class="btn-confirm-logout">Ya, Logout</a>
        </div>
    </div>
</div>

<style>
    /* Sidebar Logout Style */
    .logout-link {
        color: #ef4444 !important;
        font-weight: 600;
        cursor: pointer;
    }
    .logout-link:hover {
        background-color: #fef2f2 !important;
        color: #dc2626 !important;
    }

    /* Modern Modal Logout CSS */
    .logout-modal-overlay {
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(15, 23, 42, 0.4); /* Overlay transparan */
        backdrop-filter: blur(4px); /* Efek Blur Background */
        display: none; /* Hidden by default */
        justify-content: center;
        align-items: center;
        z-index: 9999;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    .logout-modal-overlay.active {
        display: flex;
        opacity: 1;
    }

    .logout-modal-card {
        background: white;
        padding: 32px;
        border-radius: 16px;
        width: 100%;
        max-width: 400px;
        text-align: center;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        transform: translateY(20px);
        transition: transform 0.3s ease;
    }
    .logout-modal-overlay.active .logout-modal-card {
        transform: translateY(0);
    }

    .logout-modal-icon {
        width: 64px; height: 64px;
        background: #fef2f2;
        color: #ef4444;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto 20px;
        font-size: 24px;
    }

    .logout-modal-card h3 {
        font-size: 20px; font-weight: 700; color: #0f172a; margin-bottom: 12px;
    }
    .logout-modal-card p {
        font-size: 14px; color: #64748b; line-height: 1.6; margin-bottom: 32px;
    }

    .logout-modal-actions {
        display: flex; gap: 12px;
    }
    .logout-modal-actions button, .logout-modal-actions a {
        flex: 1;
        padding: 12px;
        border-radius: 10px;
        font-size: 14px; font-weight: 600;
        text-decoration: none;
        transition: 0.2s;
        cursor: pointer;
        border: none;
        font-family: 'Inter', sans-serif;
    }
    .btn-cancel {
        background: #f1f5f9; color: #475569;
    }
    .btn-cancel:hover { background: #e2e8f0; }

    .btn-confirm-logout {
        background: #ef4444; color: white;
    }
    .btn-confirm-logout:hover { background: #dc2626; box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3); }
</style>

<script>
    function openLogoutModal() {
        const modal = document.getElementById('logoutModal');
        modal.classList.add('active');
    }

    function closeLogoutModal() {
        const modal = document.getElementById('logoutModal');
        modal.classList.remove('active');
    }

    // Menutup modal jika user klik di luar kotak modal
    window.onclick = function(event) {
        const modal = document.getElementById('logoutModal');
        if (event.target == modal) {
            closeLogoutModal();
        }
    }
</script>