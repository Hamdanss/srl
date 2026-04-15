<?php
session_start();
require 'koneksi.php';

// --- JANGAN ADA PROTEKSI SESSION DI SINI ---
// Karena ini halaman login, kalau diproteksi malah gak bisa masuk.

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']); // Tangkap input password

    // Query cek username & password secara langsung (Plain Text)
    $query = "SELECT * FROM users WHERE username = '$username' AND password = '$password'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) === 1) {
        $row = mysqli_fetch_assoc($result);
        
        // Simpan data ke session
        $_SESSION['user_id'] = $row['id_user'];
        $_SESSION['user_name'] = $row['nama_lengkap'];
        $_SESSION['role'] = $row['role'];
        
        // Lempar ke Dashboard
        header("Location: dashboard.php");
        exit;
    } else {
        // Jika salah, munculin error
        $error = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Fryday System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #0D6EFD; --dark: #1E293B; --border: #E2E8F0; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background: #F4F7FE; display: flex; height: 100vh; overflow: hidden; }

        .login-container { display: flex; width: 100%; max-width: 1000px; margin: auto; background: white; border-radius: 24px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.1); height: 600px; }
        
        /* Left Side - Form */
        .login-left { flex: 1; padding: 60px; display: flex; flex-direction: column; justify-content: center; }
        .brand { display: flex; align-items: center; gap: 10px; margin-bottom: 40px; }
        .brand-icon { background: var(--primary); color: white; width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 20px; }
        
        h1 { font-size: 28px; font-weight: 800; color: var(--dark); margin-bottom: 8px; }
        p.subtitle { color: #64748B; margin-bottom: 30px; font-size: 14px; }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 13px; font-weight: 700; color: var(--dark); margin-bottom: 8px; }
        .input-wrapper { position: relative; }
        .input-wrapper i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #94A3B8; }
        .input-wrapper input { width: 100%; padding: 14px 14px 14px 45px; border-radius: 12px; border: 1px solid var(--border); outline: none; transition: 0.3s; }
        .input-wrapper input:focus { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.1); }

        .btn-login { width: 100%; padding: 16px; background: var(--primary); color: white; border: none; border-radius: 12px; font-weight: 700; font-size: 16px; cursor: pointer; transition: 0.3s; margin-top: 10px; }
        .btn-login:hover { background: #0b5ed7; transform: translateY(-2px); }

        /* Right Side - Visual */
        .login-right { flex: 1.2; background: var(--primary); padding: 60px; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; color: white; position: relative; }
        .login-right h2 { font-size: 24px; font-weight: 800; margin-bottom: 15px; }
        .login-right p { opacity: 0.8; font-size: 14px; line-height: 1.6; }

        .error-msg { background: #FEE2E2; color: #DC2626; padding: 12px; border-radius: 10px; font-size: 13px; font-weight: 600; margin-bottom: 20px; text-align: center; }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-left">
        <div class="brand">
            <div class="brand-icon">F</div>
            <span style="font-weight: 800; font-size: 20px; color: var(--dark);">Fryday System</span>
        </div>
        
        <h1>Hi, Brother!</h1>
        <p class="subtitle">Let's manage the kitchen!</p>

        <?php if(isset($error)): ?>
            <div class="error-msg"><i class="fas fa-exclamation-circle"></i> Username atau password salah!</div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label>EMPLOYEE ID / USERNAME</label>
                <div class="input-wrapper">
                    <i class="fas fa-user"></i>
                    <input type="text" name="username" placeholder="Masukkan username" required>
                </div>
            </div>
            <div class="form-group">
                <label>PASSWORD</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="Masukkan password" required>
                </div>
            </div>
            <button type="submit" name="login" class="btn-login">Login Sekarang</button>
        </form>

        <p style="text-align: center; margin-top: 30px; font-size: 12px; color: #94A3B8;">&copy; 2026 Fryday Digital Business Innovation</p>
    </div>
    
    <div class="login-right">
        <div style="background: rgba(255,255,255,0.1); padding: 40px; border-radius: 30px;">
            <i class="fas fa-fire-burner" style="font-size: 80px; margin-bottom: 20px;"></i>
            <h2>FRYDAY SYSTEM</h2>
            <p>Sistem terpusat untuk Management Fryday</p>
        </div>
    </div>
</div>

</body>
</html>