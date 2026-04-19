<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';

startSession();
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard/");
    exit;
}


$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token CSRF tidak valid!';
    } elseif (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi!';
    } else {
        $conn = getDBConnection();
        
        $sql = "SELECT id, username, email, password_hash, nama_lengkap, peran, status 
                FROM pengguna WHERE username = ? OR email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password_hash'])) {
                if ($user['status'] != 'aktif') {
                    $error = 'Akun Anda tidak aktif. Silakan hubungi administrator.';
                } else {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                    $_SESSION['peran'] = $user['peran'];
                    $_SESSION['login_time'] = time();
                    
                    $updateSql = "UPDATE pengguna SET terakhir_login = NOW() WHERE id = ?";
                    $updateStmt = $conn->prepare($updateSql);
                    $updateStmt->bind_param("i", $user['id']);
                    $updateStmt->execute();
                    
                    logActivity($user['id'], 'Login berhasil', 'pengguna', $user['id']);
                    
                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        $expiry = time() + (30 * 24 * 60 * 60);
                        setcookie('remember_token', $token, $expiry, '/', '', false, true);
                    }
                    
                    redirect('dashboard/');
                }
            } else {
                $error = 'Password salah!';
            }
        } else {
            $error = 'Username/email tidak ditemukan!';
        }
    }
}

if (isset($_GET['registered']) && $_GET['registered'] == 'true') {
    $success = 'Registrasi berhasil! Silakan login.';
}

if (isset($_GET['reset']) && $_GET['reset'] == 'true') {
    $success = 'Password berhasil direset! Silakan login dengan password baru.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Pembukuan Akuntansi</title>
    <link rel="shortcut icon" href="logo.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    body {
        background: linear-gradient(135deg, #334155 0%, #64748b 100%);
        min-height: 100vh;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .login-card {
        background: rgba(248, 250, 252, 0.95); 
        border-radius: 20px;
        box-shadow: 0 8px 24px rgba(0,0,0,0.08);
        max-width: 400px;
        width: 100%;
        overflow: hidden;
        transition: transform 0.3s ease;
    }
    
    .login-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    }
    
    .login-header {
        background: linear-gradient(135deg, #334155 0%, #64748b 100%);
        color: white;
        padding: 30px;
        text-align: center;
    }
    
    .login-header h1 {
        margin: 0;
        font-size: 24px;
        font-weight: 600;
    }
    
    .login-header p {
        margin: 10px 0 0 0;
        opacity: 0.9;
        font-size: 14px;
    }
    
    .login-body {
        padding: 40px 30px;
    }
    
    .form-control {
        border: 2px solid #cbd5e1;
        border-radius: 10px;
        padding: 12px 15px;
        font-size: 14px;
        transition: all 0.3s ease;
    }
    
    .form-control:focus {
        border-color: #64748b; 
        box-shadow: 0 0 0 0.2rem rgba(100,116,139,0.25);
    }
    
    .btn-login {
        background: linear-gradient(135deg, #334155 0%, #64748b 100%);
        border: none;
        border-radius: 10px;
        padding: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
        transition: all 0.3s ease;
        color: white;
    }
    
    .btn-login:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }
    
    .alert-danger {
        background-color: #ef4444;
        color: white;
        border: none;
    }
    
    .alert-success {
        background-color: #22c55e;
        color: white;
        border: none;
    }
    
    .extra-links a {
        color: #64748b; 
        text-decoration: none;
        font-size: 14px;
        transition: color 0.3s ease;
    }
    
    .extra-links a:hover {
        color: #cbd5e1; 
        text-decoration: underline;
    }
    
    .input-group-text {
        background: #f8fafc; 
        border: 2px solid #cbd5e1;
        border-right: none;
        border-radius: 10px 0 0 10px;
    }
    
    .form-check-input:checked {
        background-color: #64748b; 
        border-color: #64748b;
    }
</style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1><i class="fas fa-chart-line me-2"></i>Sistem Pembukuan</h1>
                <p>Perusahaan Ekspor-Impor</p>
            </div>
            
            <div class="login-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?= $success ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="form-group">
                        <label for="username" class="form-label">Username atau Email</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-user"></i>
                            </span>
                            <input type="text" class="form-control" id="username" name="username" 
                                   placeholder="Masukkan username atau email" required
                                   value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Masukkan password" required>
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                <i class="fas fa-eye" id="passwordToggle"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember">
                        <label class="form-check-label" for="remember">
                            Ingat saya
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-login w-100">
                        <i class="fas fa-sign-in-alt me-2"></i>Masuk
                    </button>
                </form>
                
                <div class="divider">
                    <span>atau</span>
                </div>
                
                <div class="extra-links">
                    <div class="mb-2">
                        <a href="register.php">
                            <i class="fas fa-user-plus me-1"></i> Daftar Akun Baru
                        </a>
                    </div>
                    <div>
                        <a href="forgot-password.php">
                            <i class="fas fa-key me-1"></i> Lupa Password?
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const passwordToggle = document.getElementById('passwordToggle');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                passwordToggle.classList.remove('fa-eye');
                passwordToggle.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                passwordToggle.classList.remove('fa-eye-slash');
                passwordToggle.classList.add('fa-eye');
            }
        }
        
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>

