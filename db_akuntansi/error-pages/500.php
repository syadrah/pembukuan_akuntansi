<?php

$pageTitle = 'Kesalahan Server';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - <?= $pageTitle ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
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
        
        .error-box {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .btn-custom {
            background: white;
            color: #6c757d;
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
            color: #495057;
        }
        
        .btn-outline {
            background: transparent;
            color: white;
            border: 2px solid white;
        }
        
        .btn-outline:hover {
            background: white;
            color: #6c757d;
        }
        
        .server-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.8;
        }
        
        .animation {
            animation: spin 2s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        
        .status-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 8px;
        }
        
        .status-online {
            background-color: #28a745;
            animation: blink 1s infinite;
        }
        
        .status-offline {
            background-color: #dc3545;
        }
        
        @keyframes blink {
            0%, 50% { opacity: 1; }
            51%, 100% { opacity: 0.3; }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="server-icon animation">
            <i class="fas fa-server"></i>
        </div>
        
        <div class="error-code">500</div>
        
        <h1 class="error-title">Kesalahan Server Internal</h1>
        
        <p class="error-description">
            Terjadi kesalahan pada server kami. Tim teknis sedang bekerja untuk memperbaikinya.
        </p>
        
        <div class="error-box">
            <h5><i class="fas fa-tools me-2"></i>Status Sistem</h5>
            <div class="row text-start">
                <div class="col-md-6">
                    <p class="mb-1">
                        <span class="status-indicator status-offline"></span>
                        Server Status: Maintenance
                    </p>
                    <p class="mb-1">
                        <span class="status-indicator status-online"></span>
                        Database: Online
                    </p>
                </div>
                <div class="col-md-6">
                    <p class="mb-1">
                        <i class="fas fa-clock me-1"></i>
                        Estimasi: 5-10 menit
                    </p>
                    <p class="mb-1">
                        <i class="fas fa-user me-1"></i>
                        Admin: Notified
                    </p>
                </div>
            </div>
        </div>
        
        <div class="action-buttons">
            <a href="../dashboard/" class="btn-custom">
                <i class="fas fa-sync me-2"></i>Coba Lagi
            </a>
            <a href="javascript:location.reload()" class="btn-custom btn-outline">
                <i class="fas fa-redo me-2"></i>Refresh Halaman
            </a>
        </div>
        
        <div class="mt-4">
            <div class="row">
                <div class="col-md-4">
                    <div class="small opacity-7">
                        <i class="fas fa-phone me-1"></i>
                        Hotline: +62-21-1234567
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="small opacity-7">
                        <i class="fas fa-envelope me-1"></i>
                        support@company.com
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="small opacity-7">
                        <i class="fas fa-headset me-1"></i>
                        Live Chat: Online
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-5">
            <small style="opacity: 0.7;">
                <i class="fas fa-code me-1"></i>
                Sistem Akuntansi PLANET
            </small>
        </div>
    </div>
    
    <script>
        const errorId = 'ERR_' + Date.now();
        
        const errorData = {
            errorId: errorId,
            url: window.location.href,
            referrer: document.referrer,
            userAgent: navigator.userAgent,
            timestamp: new Date().toISOString(),
            browserInfo: {
                language: navigator.language,
                platform: navigator.platform,
                cookieEnabled: navigator.cookieEnabled,
                onLine: navigator.onLine
            }
        };
        
        fetch('../api/log-error.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                type: '500',
                data: errorData
            })
        }).catch(() => {
        });
        
        let retryCount = 0;
        const maxRetries = 3;
        
        function autoRetry() {
            if (retryCount < maxRetries) {
                retryCount++;
                
                const retryStatus = document.createElement('div');
                retryStatus.className = 'mt-3';
                retryStatus.innerHTML = `
                    <small class="pulse">
                        <i class="fas fa-sync fa-spin me-1"></i>
                        Mencoba kembali (${retryCount}/${maxRetries})...
                    </small>
                `;
                document.querySelector('.error-container').appendChild(retryStatus);
                
                fetch('../dashboard/')
                    .then(response => {
                        if (response.ok) {
                            window.location.href = '../dashboard/';
                        } else {
                            retryStatus.remove();
                            setTimeout(autoRetry, 5000);
                        }
                    })
                    .catch(() => {
                        setTimeout(autoRetry, 5000);
                    });
            } else {
                const retryStatus = document.createElement('div');
                retryStatus.className = 'mt-3';
                retryStatus.innerHTML = `
                    <small>
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        Gagal menghubungi server. Silakan refresh manual atau hubungi support.
                        <br>
                        Error ID: <code>${errorId}</code>
                    </small>
                `;
                document.querySelector('.error-container').appendChild(retryStatus);
            }
        }
        
        setTimeout(autoRetry, 3000);
        
        document.addEventListener('keydown', function(e) {
            if (e.key === 'F5' || (e.ctrlKey && e.key === 'r')) {
                e.preventDefault();
                location.reload();
            }
            if (e.key === 'Enter') {
                window.location.href = '../dashboard/';
            }
        });
    </script>
</body>
</html>
