<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';

startSession();

if (isLoggedIn()) {
    redirect('dashboard/');
}

$error = '';
$success = '';
$sent = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$sent) {
    $email = sanitize($_POST['email'] ?? '');
    
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token CSRF tidak valid!';
    } elseif (empty($email)) {
        $error = 'Email harus diisi!';
    } elseif (!isValidEmail($email)) {
        $error = 'Format email tidak valid!';
    } else {
        $conn = getDBConnection();
        
        $sql = "SELECT id, username, nama_lengkap FROM pengguna WHERE email = ? AND status = 'aktif'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            $resetToken = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $tokenKey = 'reset_token_' . $user['id'];
            updateSetting($tokenKey, $resetToken . '|' . $expiry, 'Reset password token');
            
            $resetLink = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset-password.php?token=" . $resetToken . "&id=" . $user['id'];
            
            $success = "Link reset password telah dikirim ke email Anda. Untuk demo: <a href='$resetLink'>$resetLink</a>";
            $sent = true;
            
            logActivity($user['id'], 'Request reset password', 'pengguna', $user['id']);
        } else {
            $success = "Jika email terdaftar, link reset password akan dikirim ke email Anda.";
            $sent = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Sistem Pembukuan Akuntansi</title>
    <link rel="shortcut icon" href="logo.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
        background: linear-gradient(135deg, #334155 0%, #64748b 100%);
        min-height: 100vh;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .forgot-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .forgot-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-width: 400px;
            width: 100%;
            transition: transform 0.3s ease;
        }
        
        .forgot-card:hover {
            transform: translateY(-5px);
        }
        
        .forgot-header {
        background: linear-gradient(135deg, #334155 0%, #64748b 100%);
        color: white;
        padding: 30px;
        text-align: center;
        }
        
        .forgot-header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }
        
        .forgot-header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
            font-size: 14px;
        }
        
        .forgot-body {
            padding: 40px 30px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            font-weight: 500;
            color: #333;
            margin-bottom: 8px;
        }
        
        .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #64748b; /* primary-color */
            box-shadow: 0 0 0 0.2rem rgba(100,116,139,0.25);
        }
        
        .input-group-text {
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-right: none;
            border-radius: 10px 0 0 10px;
        }
        
        .btn-forgot {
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
        
        .btn-forgot:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .back-link {
            text-align: center;
            margin-top: 25px;
        }
        
        .back-link a {
            color: #64748b; /* primary-color */
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s ease;
        }
        
        .back-link a:hover {
            color: #64748b; /* primary-color */
            text-decoration: underline;
        }
        
        .info-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            color: #64748b; /* primary-color */        }
        
        .info-box h5 {
            color: #64748b; /* primary-color */
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .info-box p {
            margin: 0;
            color: #666;
            font-size: 14px;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <div class="forgot-container">
        <div class="forgot-card">
            <div class="forgot-header">
                <h1><i class="fas fa-key me-2"></i>Lupa Password</h1>
                <p>Reset password akun Anda</p>
            </div>
            
            <div class="forgot-body">
                <?php if (!$sent): ?>
                    <div class="info-box">
                        <h5><i class="fas fa-info-circle me-2"></i>Informasi</h5>
                        <p>Masukkan email yang terdaftar pada akun Anda. Kami akan mengirimkan link untuk reset password ke email tersebut.</p>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        
                        <div class="form-group">
                            <label for="email" class="form-label">Email Terdaftar</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-envelope"></i>
                                </span>
                                <input type="email" class="form-control" id="email" name="email" 
                                       placeholder="Masukkan email Anda" required
                                       value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-forgot w-100">
                            <i class="fas fa-paper-plane me-2"></i>Kirim Link Reset
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?= $success ?>
                    </div>
                <?php endif; ?>
                
                <div class="back-link">
                    <a href="login.php">
                        <i class="fas fa-arrow-left me-1"></i> Kembali ke Login
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-hide alerts after 5 seconds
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
