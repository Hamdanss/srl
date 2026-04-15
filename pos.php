<?php
session_start();
require 'koneksi.php'; 
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
// --- 1. HANDLE AJAX TOGGLE FAVORITE (SPECIALTY) ---
if (isset($_GET['action']) && $_GET['action'] == 'toggle_star') {
    $id = (int)$_GET['id'];
    $q = mysqli_query($conn, "SELECT kategori_menu FROM products WHERE id_product = $id");
    $row = mysqli_fetch_assoc($q);
    // Jika sudah Specialty, kembalikan ke Classic. Jika bukan, jadikan Specialty.
    $newCat = ($row['kategori_menu'] == 'Specialty') ? 'Classic' : 'Specialty';
    mysqli_query($conn, "UPDATE products SET kategori_menu = '$newCat' WHERE id_product = $id");
    echo json_encode(['status'=>'success', 'new_category'=>$newCat]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'edit_product') {
    $id = (int)$_POST['id_product'];
    $nama = mysqli_real_escape_string($conn, $_POST['namaProduct']);
    $harga = (float)$_POST['harga'];
    $stok = (int)$_POST['stok'];
    $min_stok = (int)$_POST['min_stok'];
    
    // Jalankan Update
    $q = "UPDATE products SET namaProduct='$nama', harga='$harga', stok='$stok', min_stok='$min_stok' WHERE id_product=$id";
    mysqli_query($conn, $q);
    
    // Refresh halaman biar datanya update
    header("Location: pos.php");
    exit();
}


// --- HANDLE AJAX DELETE BULK ---
// --- HANDLE AJAX DELETE BULK (SOFT DELETE) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete_bulk') {
    ob_end_clean();
    header('Content-Type: application/json');

    $ids = json_decode($_POST['ids']);
    if(!empty($ids)) {
        $idList = implode(',', array_map('intval', $ids));
        
        // GANTI DELETE MENJADI UPDATE STATUS
        $query = "UPDATE products SET status_item = 'Deleted' WHERE id_product IN ($idList)";
        $update = mysqli_query($conn, $query);
        
        if($update) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'msg' => mysqli_error($conn)]);
        }
    }
    exit();
}

// --- 2. HANDLE FORM TAMBAH MENU (ADMIN) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_product') {
    $nama = mysqli_real_escape_string($conn, $_POST['namaProduct']);
    $harga = (float)$_POST['harga'];
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori_menu']);
    
    // Logic upload foto sederhana (jika ada)
    $foto = NULL;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
    $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
    $foto_name = "menu_" . time() . "." . $ext; // Nama unik agar tidak bentrok
    move_uploaded_file($_FILES['foto']['tmp_name'], "uploads/" . $foto_name); // PINDAHIN KE FOLDER
    $foto = $foto_name; // SIMPAN NAMA INI KE DATABASE
}

    $q_insert = "INSERT INTO products (namaProduct, harga, kategori_menu, status_item, foto) 
                 VALUES ('$nama', '$harga', '$kategori', 'Available', '$foto')";
    mysqli_query($conn, $q_insert);
    
    header("Location: pos.php");
    exit();
}

// --- 3. LOAD HALAMAN UTAMA ---
$current_user_name = $_SESSION['user_name'] ?? 'Hamdan (Kasir)';
$trx_id = "TRX-" . date('Ymd') . "-" . rand(1000, 9999);

// Ambil semua produk untuk dikirim ke JavaScript
// Ambil hanya produk yang tersedia (Bukan yang sudah dihapus/deleted)
$query_products = mysqli_query($conn, "SELECT * FROM products WHERE status_item = 'Available'");
$products = [];
while($row = mysqli_fetch_assoc($query_products)) {
    $products[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fryday POS - Checkout</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
    user-select: none; /* Biar teks nggak bisa diblok/diseleksi */
    -webkit-user-select: none;
    cursor: default; /* Biar kursor panah terus, bukan kursor ketik */
}

/* Biar input nama tetap bisa diketik */
input[type="text"], input[type="number"], select {
    user-select: text !important;
    -webkit-user-select: text !important;
    cursor: text;
}
        /* --- UI MASTER TEMPLATE --- */
        :root { 
        --bg-main: #F8FAFC; --bg-card: #FFFFFF; --text-dark: #1E293B; --text-muted: #64748B; 
        --primary: #0D6EFD; --primary-hover: #0b5ed7; --primary-light: #EFF6FF; 
        --success: #10B981; --success-hover: #059669; --danger: #EF4444; --border: #E2E8F0; 
        --dark-box: #0F172A; --star-color: #F59E0B;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
    body { display: flex; flex-direction: column; height: 100vh; background-color: var(--bg-main); color: var(--text-dark); overflow: hidden; }

        .top-navbar { background: var(--primary); color: white; padding: 12px 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1); z-index: 20; }
        .nav-left { display: flex; align-items: center; gap: 16px; }
        .brand-logo { font-size: 20px; font-weight: 800; letter-spacing: 1px; }
        .store-info { font-size: 12px; opacity: 0.9; border-left: 1px solid rgba(255,255,255,0.3); padding-left: 16px; margin-left: 8px; }
        .nav-right { display: flex; align-items: center; gap: 20px; }
        .cashier-info { display: flex; align-items: center; gap: 10px; text-align: right; }
        .cashier-info div { font-size: 14px; font-weight: 600; }
        .cashier-info span { font-size: 11px; opacity: 0.8; }
        .avatar { width: 36px; height: 36px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px; }
        .btn-action { background: rgba(255,255,255,0.1); color: white; border: 1px solid rgba(255,255,255,0.2); padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer; display: flex; align-items: center; gap: 6px; transition: 0.2s; }
        .btn-action:hover { background: rgba(255,255,255,0.2); }

        .workspace { display: flex; flex: 1; overflow: hidden; }

        .sidebar-cat { width: 260px; background: var(--bg-card); border-right: 1px solid var(--border); padding: 20px; display: flex; flex-direction: column; gap: 20px; overflow-y: auto; }
        .search-box { position: relative; }
        .search-box i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 14px; }
        .search-box input { width: 100%; padding: 10px 10px 10px 35px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px; outline: none; }
        .search-box input:focus { border-color: var(--primary); }
        
        .cat-title { font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; }
        .cat-list { display: flex; flex-direction: column; gap: 6px; }
        .cat-btn { display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; border-radius: 8px; background: transparent; border: none; font-size: 14px; font-weight: 600; color: var(--text-dark); cursor: pointer; transition: 0.2s; }
        .cat-btn:hover { background: var(--bg-main); }
        .cat-btn.active { background: var(--primary); color: white; }
        .cat-badge { background: #E2E8F0; color: #475569; padding: 2px 8px; border-radius: 50px; font-size: 11px; }
        .cat-btn.active .cat-badge { background: rgba(255,255,255,0.2); color: white; }

        .product-area { flex: 1; padding: 24px; overflow-y: auto; background: var(--bg-main); }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 20px; }
        .product-card { position: relative; background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; padding: 16px; cursor: pointer; transition: 0.2s; display: flex; flex-direction: column; align-items: center; text-align: center; }
        .product-card:hover { border-color: var(--primary); box-shadow: 0 4px 12px rgba(13,110,253,0.1); transform: translateY(-2px); }
        
        /* Favorite Star Styling */
        .btn-star { position: absolute; top: 12px; right: 12px; font-size: 18px; color: #CBD5E1; cursor: pointer; transition: 0.2s; background: white; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .btn-star:hover { transform: scale(1.1); }
        .btn-star.is-specialty { color: var(--star-color); }

        .p-img { width: 100px; height: 100px; object-fit: contain; margin-bottom: 12px; color: var(--primary); font-size: 50px; display: flex; align-items: center; justify-content: center; border-radius: 8px; background: var(--primary-light); }
        .p-img img { width: 100%; height: 100%; object-fit: cover; border-radius: 8px; }
        .p-name { font-size: 14px; font-weight: 700; margin-bottom: 4px; line-height: 1.3; }
        .p-price { font-size: 15px; font-weight: 800; color: var(--primary); }

        .empty-state { grid-column: 1 / -1; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 60px 20px; color: var(--text-muted); text-align: center; }
        .empty-state i { font-size: 50px; color: #CBD5E1; margin-bottom: 16px; }
        .empty-state h3 { font-size: 18px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px; }

        .cart-area { width: 400px; background: var(--bg-card); border-left: 1px solid var(--border); display: flex; flex-direction: column; }
        .cart-header { padding: 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: flex-start; }
        .cart-header h3 { font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 4px; }
        .cart-header .trx-id { font-size: 16px; font-weight: 800; color: var(--text-dark); }
        .btn-clear { background: #FEF2F2; color: var(--danger); border: 1px solid #FECACA; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 6px; }
        
        .cart-items { flex: 1; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 12px; }
        .cart-item { display: flex; justify-content: space-between; align-items: center; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--bg-main); }
        .ci-info { flex: 1; }
        .ci-name { font-size: 13px; font-weight: 700; margin-bottom: 4px; }
        .ci-price { font-size: 13px; font-weight: 600; color: var(--primary); }
        .ci-controls { display: flex; align-items: center; gap: 12px; }
        .qty-box { display: flex; align-items: center; background: white; border: 1px solid var(--border); border-radius: 6px; overflow: hidden; }
        .qty-btn { width: 28px; height: 28px; background: #F8FAFC; border: none; font-size: 14px; font-weight: 700; cursor: pointer; color: var(--text-dark); }
        .qty-val { width: 30px; text-align: center; font-size: 13px; font-weight: 700; border-left: 1px solid var(--border); border-right: 1px solid var(--border); }
        .btn-remove { color: var(--danger); background: transparent; border: none; font-size: 16px; cursor: pointer; }

        .cart-summary { padding: 20px; border-top: 1px solid var(--border); background: var(--bg-card); }
        .sum-row { display: flex; justify-content: space-between; font-size: 13px; color: var(--text-muted); margin-bottom: 8px; }
        .total-box { background: var(--dark-box); color: white; padding: 20px; border-radius: 12px; margin: 16px 0; }
        .total-box span { display: block; font-size: 12px; font-weight: 600; opacity: 0.8; margin-bottom: 4px; }
        .total-box h2 { font-size: 28px; font-weight: 800; }

        .pay-methods { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 20px; }
        .pm-btn { border: 2px solid var(--border); background: white; padding: 12px 8px; border-radius: 8px; text-align: center; cursor: pointer; font-size: 12px; font-weight: 700; color: var(--text-muted); display: flex; flex-direction: column; align-items: center; gap: 6px; }
        .pm-btn.active { border-color: var(--success); color: var(--success); background: var(--success-light); }

        .form-group { margin-bottom: 15px; }
        .form-group input, .form-group select { width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px; outline: none; }
        
        .btn-confirm { width: 100%; padding: 16px; background: var(--success); color: white; border: none; border-radius: 12px; font-size: 16px; font-weight: 700; cursor: pointer; display: flex; justify-content: center; gap: 10px; }
        .btn-confirm:disabled { background: #9CA3AF; cursor: not-allowed; }

        /* --- MODAL TAMBAH PRODUK --- */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 100; display: none; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal-content { background: white; padding: 24px; border-radius: 16px; width: 400px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .modal-header h3 { font-size: 18px; font-weight: 700; }
        .btn-close { background: none; border: none; font-size: 20px; cursor: pointer; color: var(--text-muted); }

        /* Border merah saat menu dipilih */
.product-card.selected { 
        border: 2px solid var(--danger) !important; 
        background: #FFF5F5; 
        box-shadow: 0 0 10px rgba(239, 68, 68, 0.2); 
    }

/* Memperbaiki Bar Hapus agar melayang di bawah (Floating) */
.bulk-delete-bar { 
        position: fixed; 
        bottom: 30px; 
        left: 50%; 
        transform: translateX(-50%); 
        background: #0F172A; 
        color: white; 
        padding: 14px 28px; 
        border-radius: 50px; 
        display: none; 
        align-items: center; 
        gap: 20px; 
        box-shadow: 0 10px 30px rgba(0,0,0,0.3); 
        z-index: 9999; 
    }

<style>
    /* Style untuk mode select/hapus */
    .product-card.selected { border: 3px solid var(--danger) !important; background: #FFF5F5; }
    .selection-check { position: absolute; top: 10px; left: 10px; display: none; color: var(--danger); font-size: 20px; }
    .product-card.selected .selection-check { display: block; }
    
    /* Bar hitam melayang untuk hapus bulk */
    /* 1. Class baru untuk border merah saat produk dipilih */
.product-card.selected { 
    border: 2px solid var(--danger) !important; /* Pakai !important biar gak ketimpa hover */
    background: #FFF5F5; /* Kasih background merah sangat muda biar makin keliatan */
    box-shadow: 0 0 10px rgba(239, 68, 68, 0.2); 
}

/* 2. Perbaiki bar hapus agar melayang di bawah (Floating) */
.bulk-delete-bar { 
    position: fixed; /* WAJIB fixed biar melayang */
    bottom: 30px;    /* Jarak dari bawah layar */
    left: 50%; 
    transform: translateX(-50%); 
    background: #0F172A; /* Warna gelap elegan ala Figma */
    color: white; 
    padding: 14px 28px; 
    border-radius: 50px; 
    display: none;   /* Awalnya sembunyi, muncul via JS */
    align-items: center; 
    gap: 20px; 
    box-shadow: 0 10px 30px rgba(0,0,0,0.3); 
    z-index: 9999;   /* Pastikan di atas semua elemen */
}


</style>
    </style>
</head>
<body>


<input type="hidden" name="payment_method" id="payment-input" value="Cash">
    <nav class="top-navbar">
        <div class="nav-left">
            <div class="brand-logo">FRYDAY POS</div>
            <div class="store-info">
                <div>Store #001 - Bandung</div>
                <div style="font-size: 10px; opacity: 0.7;"><?= date('d M Y, H:i') ?></div>
            </div>
        </div>
        <div class="nav-right">
    <button class="btn-action btn-select-mode" id="toggleSelectBtn" onclick="toggleSelectMode()">
        <i class="fas fa-mouse-pointer"></i> Select Mode
    </button>

    <button class="btn-action" onclick="document.getElementById('addModal').classList.add('active')">
        <i class="fas fa-plus-circle"></i> Add Menu
    </button>
    
    <div class="cashier-info">
        <div>
            <span>Cashier</span><br>
            <div><?= $current_user_name ?></div>
        </div>
        <div class="avatar"><i class="fas fa-user"></i></div>
    </div>
    <a href="dashboard.php" class="btn-action" style="background: transparent; border:none;"><i class="fas fa-sign-out-alt"></i> Dashboard</a>
</div>
    </nav>

    <div class="workspace">
        <aside class="sidebar-cat">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search menu..." onkeyup="filterProducts()">
            </div>
            
            <div>
                <div class="cat-title">Categories</div>
                <div class="cat-list">
                    <button class="cat-btn active" onclick="setCategory('All', this)">
                        <span><i class="fas fa-th-large" style="margin-right:8px;"></i> All Products</span>
                    </button>
                    <button class="cat-btn" onclick="setCategory('Classic', this)">
                        <span><i class="fas fa-hamburger" style="margin-right:8px;"></i> Classic</span>
                    </button>
                    <button class="cat-btn" onclick="setCategory('Specialty', this)">
                        <span><i class="fas fa-star" style="margin-right:8px;"></i> Specialty</span>
                    </button>
                    <button class="cat-btn" onclick="setCategory('Frozen-Kit', this)">
                        <span><i class="fas fa-snowflake" style="margin-right:8px;"></i> Frozen-Kit</span>
                    </button>
                </div>
            </div>
        </aside>

        <main class="product-area">
            <div class="product-grid" id="product-grid-container">
                </div>
        </main>

        <aside class="cart-area">
            <div class="cart-header">
                <div>
                    <h3>Transaction</h3>
                    <div class="trx-id">#<?= $trx_id ?></div>
                </div>
                <button class="btn-clear" onclick="confirmClearCart()"><i class="fas fa-trash-alt"></i> Clear All</button>
            </div>
            
            <div class="cart-items" id="cart-container">
                <div style="text-align:center; color: var(--text-muted); font-size: 13px; margin-top: 50px;">
                    <i class="fas fa-shopping-cart" style="font-size: 40px; margin-bottom: 10px; opacity: 0.3;"></i>
                    <p>No items in cart</p>
                </div>
            </div>

            <div class="cart-summary">
                <div class="sum-row">
                    <span>Items (<span id="total-items">0</span>)</span>
                    <span id="subtotal-display">Rp 0</span>
                </div>
                
                <div class="total-box">
                    <span>TOTAL AMOUNT</span>
                    <h2 id="total-display">Rp 0</h2>
                </div>

                <form action="proses_pos.php" method="POST" id="form-checkout">
                    <input type="hidden" name="cart_data" id="cart-data-input">
                    <input type="hidden" name="payment_method" id="payment-input" value="Cash">
                    
                    <div class="form-group">
                        <input type="text" name="customer_name" placeholder="Customer Name (Optional)">
                    </div>
                    <div class="form-group">
                        <select name="order_type" required>
                            <option value="On-the-spot">Dine-in / Takeaway</option>
                            <option value="Bulk/Event">Event / Bulk Order</option>
                            <option value="Frozen-Kit">Frozen DIY Kit</option>
                        </select>
                    </div>

                    <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); margin-bottom: 10px;">Payment Method</div>
                    <div class="pay-methods">
                        <div class="pm-btn active" onclick="setPayment(this, 'Cash')"><i class="fas fa-money-bill-wave"></i> Cash</div>
                        <div class="pm-btn" onclick="setPayment(this, 'QRIS')"><i class="fas fa-qrcode"></i> QRIS</div>
                        <div class="pm-btn" onclick="setPayment(this, 'Transfer')"><i class="fas fa-credit-card"></i> Debit/TF</div>
                    </div>

                    <button type="button" class="btn-confirm" id="btn-submit" onclick="processCheckout()" disabled>
                        <i class="fas fa-check-circle"></i> Confirm Payment
                    </button>
                </form>
            </div>
        </aside>
    </div>

<div class="modal-overlay" id="editModal">
    <div class="modal-content">
        <h3>Edit Menu</h3>
        <form action="pos.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit_product">
            <input type="hidden" name="id_product" id="edit_id">
            <input type="text" name="namaProduct" id="edit_nama" required placeholder="Nama Menu">
            <input type="number" name="harga" id="edit_harga" required placeholder="Harga">
            <input type="number" name="stok" id="edit_stok" required placeholder="Jumlah Stok">
            <input type="number" name="min_stok" id="edit_min_stok" required placeholder="Minimal Stok">
            <button type="submit" class="btn-confirm">Update Menu</button>
            <button type="button" onclick="document.getElementById('editModal').classList.remove('active')">Batal</button>
        </form>
    </div>
</div>

    <div class="modal-overlay" id="addModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Tambah Menu Baru</h3>
                <button class="btn-close" onclick="document.getElementById('addModal').classList.remove('active')"><i class="fas fa-times"></i></button>
                
            </div>
            <form action="pos.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_product">
                <div class="form-group">
                    <label style="font-size: 12px; font-weight: 600; margin-bottom: 4px; display: block;">Nama Menu</label>
                    <input type="text" name="namaProduct" required placeholder="Cth: Spicy Fire Fries">
                </div>
                <div class="form-group">
                    <label style="font-size: 12px; font-weight: 600; margin-bottom: 4px; display: block;">Harga (Rp)</label>
                    <input type="number" name="harga" required placeholder="Cth: 25000">
                </div>
                <div class="form-group">
                    <label style="font-size: 12px; font-weight: 600; margin-bottom: 4px; display: block;">Kategori</label>
                    <select name="kategori_menu" required>
                        <option value="Classic">Classic</option>
                        <option value="Specialty">Specialty</option>
                        <option value="Frozen-Kit">Frozen-Kit</option>
                    </select>
                </div>
                <div class="form-group">
                    <label style="font-size: 12px; font-weight: 600; margin-bottom: 4px; display: block;">Foto (Opsional)</label>
                    <input type="file" name="foto" accept="image/*">
                </div>
                <button type="submit" class="btn-confirm" style="margin-top: 20px;">Simpan Menu</button>
            </form>
        </div>
    </div>

    <script>
    // 1. DATA MASTER
    let allProducts = <?= json_encode($products) ?>;
    let cart = [];
    let currentCategory = 'All';
    let selectMode = false;
    let selectedIds = [];

    // 2. INITIAL LOAD (HANYA SATU)
    window.onload = () => {
        filterProducts();
    };

    // 3. FUNGSI RENDER & FILTER
    function setCategory(cat, btn) {
        currentCategory = cat;
        document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        filterProducts();
    }

    function filterProducts() {
    const searchVal = document.getElementById('searchInput').value.toLowerCase();
    const grid = document.getElementById('product-grid-container');
    grid.innerHTML = '';

    let filtered = allProducts.filter(p => {
        let matchCat = (currentCategory === 'All' || p.kategori_menu === currentCategory);
        let matchSearch = p.namaProduct.toLowerCase().includes(searchVal);
        return matchCat && matchSearch;
    });

    filtered.forEach(p => {
        // --- KUNCI: KITA DEFINISIKAN SEMUA VARIABELNYA DULU DI SINI ---
        let isFav = (p.kategori_menu === 'Specialty');
        let isSelected = selectedIds.includes(parseInt(p.id_product)) ? 'selected' : '';
        let imgHTML = p.foto ? `<img src="uploads/${p.foto}">` : '<i class="fas fa-hamburger" style="font-size:40px; color:#0D6EFD"></i>';
        
        // Ini variabel yang tadi bikin error karena belum didefinisikan
        let outOfStockClass = (parseInt(p.stok) <= 0) ? 'out-of-stock' : '';

        // --- SEKARANG TEMPEL STRUKTUR PUNYAMU ---
        // Saya cuma selipin ${outOfStockClass} di class biar CSS-nya jalan
        grid.innerHTML += `
            <div class="product-card ${isSelected} ${outOfStockClass}" onclick="handleCardClick(${p.id_product}, '${p.namaProduct.replace(/'/g, "\\'")}', ${p.harga})">
                <div class="selection-check" style="display: ${isSelected ? 'block' : 'none'}"><i class="fas fa-check-circle"></i></div>
                <div class="btn-star ${isFav ? 'is-specialty' : ''}" onclick="event.stopPropagation(); toggleSpecialty(${p.id_product})">
                    <i class="${isFav ? 'fas' : 'far'} fa-star"></i>
                </div>
                <div class="p-img">${imgHTML}</div>
                <div class="p-name">${p.namaProduct}</div>
                <div class="p-price">Rp ${parseFloat(p.harga).toLocaleString('id-ID')}</div>
                <div style="font-size:10px; color:gray; margin-top:5px;">Stok: ${p.stok}</div>
            </div>`;
    });
}

    // 4. LOGIKA KLIK & KERANJANG
    function handleCardClick(id, name, price) {
    let p = allProducts.find(x => x.id_product == id);
    
    // Kalau stok 0 dan BUKAN mode pilih, kasih tau user
    if (parseInt(p.stok) <= 0 && !selectMode) {
        Swal.fire('Maaf!', 'Menu ini sudah habis terjual.', 'error');
        return;
    }

    if (selectMode) {
        toggleSelection(id);
    } else {
        addToCart(id, name, price);
    }
}

    function addToCart(id, name, price) {
        let item = cart.find(i => i.id === id);
        if (item) { item.qty++; } else { cart.push({id, name, price, qty:1}); }
        renderCart();
    }

    function renderCart() {
    const container = document.getElementById('cart-container');
    const totalDisplay = document.getElementById('total-display');
    const itemsCountDisplay = document.getElementById('total-items');
    const hiddenInput = document.getElementById('cart-data-input');
    const btnSubmit = document.getElementById('btn-submit');
    
    container.innerHTML = '';
    let grandTotal = 0; 
    let totalItems = 0;

    if (cart.length === 0) {
        container.innerHTML = `
            <div style="text-align:center; color: var(--text-muted); font-size: 13px; margin-top: 50px;">
                <i class="fas fa-shopping-cart" style="font-size: 40px; margin-bottom: 10px; opacity: 0.3;"></i>
                <p>No items in cart</p>
            </div>`;
        totalDisplay.innerText = 'Rp 0'; 
        if(itemsCountDisplay) itemsCountDisplay.innerText = '0';
        hiddenInput.value = ''; 
        btnSubmit.disabled = true; 
        return;
    }

    cart.forEach(item => {
        let subtotal = item.price * item.qty;
        grandTotal += subtotal; 
        totalItems += item.qty;

        container.innerHTML += `
            <div class="cart-item">
                <div class="ci-info">
                    <div class="ci-name" style="font-weight:700; font-size:13px;">${item.name}</div>
                    <div class="ci-price" style="color:var(--primary); font-size:12px;">Rp ${item.price.toLocaleString('id-ID')}</div>
                </div>
                <div class="ci-controls" style="display:flex; align-items:center; gap:10px;">
                    <div class="qty-box" style="display:flex; align-items:center; background:#eee; border-radius:5px; overflow:hidden;">
                        <button type="button" onclick="updateQty(${item.id}, -1)" style="width:25px; border:none; cursor:pointer;">-</button>
                        <div style="width:30px; text-align:center; font-weight:700; font-size:13px; background:white;">${item.qty}</div>
                        <button type="button" onclick="updateQty(${item.id}, 1)" style="width:25px; border:none; cursor:pointer;">+</button>
                    </div>
                    <button type="button" onclick="removeItem(${item.id})" style="color:var(--danger); background:none; border:none; cursor:pointer;">
                        <i class="fas fa-times-circle"></i>
                    </button>
                </div>
            </div>`;
    });
    

    totalDisplay.innerText = 'Rp ' + grandTotal.toLocaleString('id-ID');
    if(itemsCountDisplay) itemsCountDisplay.innerText = totalItems;
    hiddenInput.value = JSON.stringify(cart); 
    btnSubmit.disabled = false;
}


    // 5. FITUR PEMBAYARAN
    function setPayment(element, method) {
        document.querySelectorAll('.pm-btn').forEach(btn => btn.classList.remove('active'));
        element.classList.add('active');
        document.getElementById('payment-input').value = method;
    }

    // Fungsi untuk Tambah (+) atau Kurang (-) jumlah barang
function updateQty(id, change) {
    let item = cart.find(i => i.id === id);
    if (item) {
        item.qty += change;
        // Kalau jumlahnya jadi 0, otomatis hapus dari keranjang
        if (item.qty <= 0) {
            cart = cart.filter(i => i.id !== id);
        }
    }
    renderCart(); // Gambar ulang keranjang
}

// Fungsi untuk hapus barang (Tombol X)
function removeItem(id) {
    cart = cart.filter(i => i.id !== id);
    renderCart();
}

    function processCheckout() {
        const name = document.getElementsByName('customer_name')[0].value || 'Pelanggan';
        const method = document.getElementById('payment-input').value;
        let htmlContent = `Konfirmasi bayar Cash: <b>${name}</b>?`;
        let icon = 'question';

        if(method === 'QRIS') {
            htmlContent = `<img src="uploads/qris_dummy.png" style="width:180px;"><br><p>Total: ${document.getElementById('total-display').innerText}</p>`;
            icon = 'info';
        } else if(method === 'Transfer') {
            htmlContent = `<div style="text-align:left;"><b>BCA: 82112338232</b><br>A/N Hamdan Surya</div>`;
            icon = 'warning';
        }

        Swal.fire({
            title: 'Verifikasi Pembayaran',
            html: htmlContent,
            icon: icon,
            showCancelButton: true,
            confirmButtonText: 'Konfirmasi & Selesai'
        }).then((result) => {
            if (result.isConfirmed) {
                let formData = new FormData(document.getElementById('form-checkout'));
                fetch('proses_pos.php', { method: 'POST', body: formData })
                .then(() => {
                    Swal.fire({ title: 'Success!', icon: 'success', timer: 1500, showConfirmButton: false });
                    cart = []; renderCart();
                });
            }
        });
    }

    // 6. FITUR ADMIN (SELECT & DELETE)
    function toggleSelectMode() {
        selectMode = !selectMode;
        document.getElementById('bulkBar').style.display = selectMode ? 'flex' : 'none';
        selectedIds = [];
        filterProducts();
    }

    function toggleSelection(id) {
    if (selectedIds.includes(id)) {
        selectedIds = selectedIds.filter(sid => sid !== id);
    } else {
        selectedIds.push(id);
    }
    
    // --- LOGIKA TAMPILIN TOMBOL EDIT ---
    const btnEdit = document.getElementById('btnEditSingle');
    if (selectedIds.length === 1) {
        // Kalau cuma pilih 1, munculin tombol edit
        btnEdit.style.display = 'block';
    } else {
        // Kalau pilih 0 atau lebih dari 1, sembunyiin
        btnEdit.style.display = 'none';
    }

    document.getElementById('selectCount').innerText = `${selectedIds.length} Items Selected`;
    filterProducts();
}

// --- INI FUNGSI "KURIR" YANG KIRIM DATA KE DAPUR & KDS ---
function executeOrder(customerName) {
    // 1. Ambil semua data di form (Nama, Metode Bayar, Isi Keranjang)
    let formData = new FormData(document.getElementById('form-checkout'));
    
    // 2. Kasih loading biar kasir nggak klik-klik panik
    Swal.fire({
        title: 'Memproses Pesanan...',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    // 3. Tembak data ke proses_pos.php
    fetch('proses_pos.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(res => {
        // Cek jawaban dari proses_pos.php
        if(res.trim() === "success") {
            // Kalau sukses, kasih tau kasir lewat SweetAlert
            Swal.fire({ 
                title: 'Berhasil!', 
                text: `Pesanan ${customerName} sudah masuk ke Dapur.`, 
                icon: 'success', 
                timer: 1500, 
                showConfirmButton: false 
            }).then(() => {
                // Bersihkan keranjang lokal
                cart = []; 
                renderCart();
                
                // REFRESH HALAMAN: Ini wajib biar stok yang baru dipotong tadi 
                // langsung muncul angka barunya di layar POS.
                location.reload(); 
            });
        } else {
            // Kalau PHP ngirim error (misal database mati)
            Swal.fire('Gagal!', 'Terjadi masalah di server: ' + res, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire('Error', 'Koneksi internet atau server bermasalah!', 'error');
    });
}
function openEditModal() {
    // 1. Ambil ID barang yang lagi kamu centang
    let id = selectedIds[0];
    
    // 2. Cari data lengkap barang itu di memori
    let p = allProducts.find(x => x.id_product == id);
    
    if(p) {
        // 3. Masukin datanya ke input modal satu-satu
        document.getElementById('edit_id').value = p.id_product;
        document.getElementById('edit_nama').value = p.namaProduct;
        document.getElementById('edit_harga').value = p.harga;
        document.getElementById('edit_stok').value = p.stok;
        document.getElementById('edit_min_stok').value = p.min_stok;
        
        // Pastikan kategori juga terpilih dengan benar
        if(document.getElementById('edit_kategori')) {
            document.getElementById('edit_kategori').value = p.kategori_menu;
        }
        
        // 4. Buka Modal-nya!
        document.getElementById('editModal').classList.add('active');
    }
}

    function deleteSelected() {
    if (selectedIds.length === 0) return;

    Swal.fire({
        title: 'Hapus Menu?',
        text: `Yakin ingin menghapus ${selectedIds.length} menu?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#EF4444',
        confirmButtonText: 'Ya, Hapus!'
    }).then((result) => {
        if (result.isConfirmed) {
            let fd = new FormData();
            fd.append('action', 'delete_bulk');
            fd.append('ids', JSON.stringify(selectedIds));

            fetch('pos.php', { method: 'POST', body: fd })
            .then(res => res.text()) // Ambil sebagai teks dulu
            .then(text => {
                // DETEKTIF: Cari di mana JSON-nya berada
                try {
                    // Membersihkan karakter aneh di awal/akhir teks
                    const cleaned = text.substring(text.indexOf('{'), text.lastIndexOf('}') + 1);
                    const data = JSON.parse(cleaned);

                    if(data.status === 'success') {
                        // Hilangkan dari layar
                        allProducts = allProducts.filter(p => !selectedIds.includes(Number(p.id_product)));
                        toggleSelectMode();
                        filterProducts();
                        Swal.fire({ title: 'Terhapus!', icon: 'success', timer: 1500, showConfirmButton: false });
                    } else {
                        Swal.fire('Gagal!', data.msg || 'Database Error', 'error');
                    }
                } catch (e) {
                    console.error("Respon Server Rusak: ", text);
                    Swal.fire('Kesalahan Server!', 'Respon bukan JSON murni. Cek Console (F12)', 'error');
                }
            });
        }
    });
}

    function confirmClearCart() {
        if(cart.length === 0) return;
        Swal.fire({ title: 'Clear Cart?', icon: 'warning', showCancelButton: true }).then(res => {
            if(res.isConfirmed) { cart = []; renderCart(); }
        });
    }

    function toggleSpecialty(id) {
        fetch(`pos.php?action=toggle_star&id=${id}`).then(res => res.json()).then(data => {
            let p = allProducts.find(x => x.id_product == id);
            p.kategori_menu = data.new_category;
            filterProducts();
        });
    }
</script>
    <div class="bulk-delete-bar" id="bulkBar">
    <span id="selectCount">0 Items Selected</span>
    <div style="display: flex; gap: 10px;">
        <button class="btn-action" id="btnEditSingle" style="background: #0D6EFD; display: none;" onclick="openEditModal()">
            <i class="fas fa-edit"></i> Edit Menu
        </button>
        
        <button class="btn-action" style="background: #EF4444; border: none;" onclick="deleteSelected()">
            <i class="fas fa-trash"></i> Delete Selected
        </button>
    </div>
</div>
</body>
</html>