<?php

$pageTitle = 'Akses Ditolak';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - <?= $pageTitle ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .error-container {
            text-align: center;
            color: white;
            padding: 50px;
            max-width: 600px;
        }
        
        .error-code {
            font-size: 8rem;
            font-weight: bold;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            margin-bottom: 20px;
        }
        
        .error-title {
            font-size: 2.5rem;
            margin-bottom: 20px;
        }
        
        .error-description {
            font-size: 1.2rem;
            margin-bottom: 30px;
            opacity: 0.9;
        }
        
        .warning-box {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .btn-custom {
            background: white;
            color: #dc3545;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            margin: 5px;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            color: #c82333;
        }
        
        .btn-outline {
            background: transparent;
            color: white;
            border: 2px solid white;
        }
        
        .btn-outline:hover {
            background: white;
            color: #dc3545;
        }
        
        .lock-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.8;
        }
        
        .animation {
            animation: shake 0.5s ease-in-out;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="lock-icon pulse">
            <i class="fas fa-lock"></i>
        </div>
        
        <div class="error-code animation">403</div>
        
        <h1 class="error-title">Akses Ditolak</h1>
        
        <p class="error-description">
            Anda tidak memiliki izin untuk mengakses halaman ini.
        </p>
        
        <div class="warning-box">
            <h5><i class="fas fa-exclamation-triangle me-2"></i>Informasi Keamanan</h5>
            <p class="mb-0">
                Upaya akses yang tidak sah telah dicatat untuk tujuan keamanan. 
                Jika ini adalah kesalahan, silakan hubungi administrator sistem.
            </p>
        </div>
        
        <div class="action-buttons">
            <a href="../dashboard/" class="btn-custom">
                <i class="fas fa-home me-2"></i>Kembali ke Dashboard
            </a>
            <a href="../auth/login.php" class="btn-custom btn-outline">
                <i class="fas fa-sign-in-alt me-2"></i>Login Ulang
            </a>
        </div>
        
        <div class="mt-4">
            <small style="opacity: 0.7;">
                <i class="fas fa-info-circle me-1"></i>
                Jika Anda yakin seharusnya memiliki akses, silakan hubungi:
                <br>
                <i class="fas fa-envelope me-1"></i> support@company.com
                <br>
                <i class="fas fa-phone me-1"></i> +62-21-1234567
            </small>
        </div>
        
        <div class="mt-5">
            <small style="opacity: 0.7;">
                <i class="fas fa-code me-1"></i>
                Sistem Akuntansi NEXLY
            </small>
        </div>
    </div>
    
    <script>
        const securityData = {
            url: window.location.href,
            referrer: document.referrer,
            userAgent: navigator.userAgent,
            timestamp: new Date().toISOString(),
            ip: null 
        };
        
        fetch('../api/log-security.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                type: '403',
                data: securityData
            })
        }).catch(() => {
        });
        
        let countdown = 10;
        const countdownElement = document.createElement('div');
        countdownElement.className = 'mt-3';
        countdownElement.innerHTML = `<small>Auto-redirect ke dashboard dalam <span id="countdown">${countdown}</span> detik...</small>`;
        document.querySelector('.error-container').appendChild(countdownElement);
        
        const timer = setInterval(() => {
            countdown--;
            const countdownSpan = document.getElementById('countdown');
            if (countdownSpan) {
                countdownSpan.textContent = countdown;
            }
            
            if (countdown <= 0) {
                clearInterval(timer);
                window.location.href = '../dashboard/';
            }
        }, 1000);
        
        document.addEventListener('click', () => {
            clearInterval(timer);
            if (countdownElement) {
                countdownElement.remove();
            }
        });
        
        document.addEventListener('keypress', () => {
            clearInterval(timer);
            if (countdownElement) {
                countdownElement.remove();
            }
        });
    </script>
</body>
</html>
