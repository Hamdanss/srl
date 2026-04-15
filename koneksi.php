<?php
$host     = "localhost";
$username = "root"; // Default XAMPP
$password = "";     // Kosongkan jika pakai default XAMPP
$database = "fryday"; // Sesuaikan dengan nama yang kamu buat di phpMyAdmin

// Membuat koneksi ke database
$conn = new mysqli($host, $username, $password, $database);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi Database Gagal: " . $conn->connect_error);
}
?>