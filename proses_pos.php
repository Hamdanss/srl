<?php
session_start();
require 'koneksi.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_trx = "TRX-" . date('Ymd') . "-" . rand(1000, 9999);
    $customer_name  = !empty($_POST['customer_name']) ? mysqli_real_escape_string($conn, $_POST['customer_name']) : 'Pelanggan Umum';
    $order_type     = mysqli_real_escape_string($conn, $_POST['order_type']);
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $cart_data      = json_decode($_POST['cart_data'], true);

    if (empty($cart_data)) { die("Error: Keranjang kosong!"); }

    $total_price = 0;
    foreach ($cart_data as $item) { $total_price += ($item['price'] * $item['qty']); }

    mysqli_begin_transaction($conn);
    try {
        // 1. Simpan ke tabel orders
        mysqli_query($conn, "INSERT INTO orders (id_order, customer_name, order_type, payment_method, total_price, status, created_at) 
                             VALUES ('$id_trx', '$customer_name', '$order_type', '$payment_method', '$total_price', 'Pending', NOW())");

        foreach ($cart_data as $item) {
            $id_p  = (int)$item['id'];
            $qty_sold = (int)$item['qty'];
            $price = (float)$item['price'];

            // 2. Simpan item ke order_items
            mysqli_query($conn, "INSERT INTO order_items (id_order, id_product, qty, price) VALUES ('$id_trx', $id_p, $qty_sold, $price)");

            // 3. Potong Stok Produk Jadi (Tabel products)
            mysqli_query($conn, "UPDATE products SET stok = stok - $qty_sold WHERE id_product = $id_p");

            // --- FITUR OTOMATIS GUDANG ---
            // 4. Cari Resep dan Potong Stok Bahan Baku (Tabel ingredients)
            $res_recipe = mysqli_query($conn, "SELECT id_ingredient, quantity_needed FROM recipes WHERE id_product = $id_p");
            while ($recipe = mysqli_fetch_assoc($res_recipe)) {
                $id_ing = $recipe['id_ingredient'];
                $needed = $recipe['quantity_needed'] * $qty_sold;
                
                // Kurangi bahan baku di gudang
                mysqli_query($conn, "UPDATE ingredients SET stok = stok - $needed WHERE id_ingredient = $id_ing");
            }
        }

        mysqli_commit($conn);
        echo "success";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo "Gagal: " . $e->getMessage();
    }
}
?>