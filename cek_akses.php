<?php
// Bersihkan spasi dan pastikan nama file huruf kecil semua agar aman
$peran_user = trim($_SESSION['user_peran'] ?? '');
$halaman_saat_ini = strtolower(basename($_SERVER['PHP_SELF']));

// 1. DAFTAR JALUR VIP (Halaman yang SEMUA ROLE boleh akses)
$halaman_bebas = [
    'dashboard.php', 
    'settings.php', 
    'logout.php'
];

// Jika halaman saat ini TIDAK ADA di jalur VIP, lakukan razia!
if (!in_array($halaman_saat_ini, $halaman_bebas)) {
    
    // 2. DAFTAR MASTER HAK AKSES KHUSUS (Tanpa Underscore, sesuai Database)
    $hak_akses = [
        'products.php'         => ['Staff Production', 'Manager', 'Admin'],
        'production.php'       => ['Staff Production', 'Manager', 'Admin'],
        
        'orders.php'           => ['Staff Sales', 'Manager', 'Admin'],
        
        'suppliers.php'        => ['Staff Warehouse', 'Manager', 'Admin'],
        
        'rnd.php'              => ['Staff RnD', 'Manager', 'Admin'],
        'export-standards.php' => ['Staff RnD', 'Manager', 'Admin'],
        
        'reports.php'          => ['Accounting', 'Manager', 'Admin'],
        'payments.php'         => ['Accounting', 'Manager', 'Admin'],
        
        'admin.php'            => ['Manager', 'Admin']
    ];

    // Cek apakah halaman yang dibuka ada Gembok-nya
    if (array_key_exists($halaman_saat_ini, $hak_akses)) {
        // Jika Peran user TIDAK ADA di daftar izin, tendang ke Dashboard!
        if (!in_array($peran_user, $hak_akses[$halaman_saat_ini])) {
            echo "<script>
                alert('AKSES DITOLAK: Role Anda (" . $peran_user . ") tidak diizinkan mengakses halaman ini.');
                window.location.href = 'dashboard.php';
            </script>";
            exit();
        }
    }
}
?>