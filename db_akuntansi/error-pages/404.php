<?php

$pageTitle = 'Halaman Tidak Ditemukan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - <?= $pageTitle ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        }
        
        .error-code {
            font-size: 8rem;
            font-weight: bold;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            margin-bottom: 20px;
        }
        
        .error-title {
            font-size: 2rem;
            margin-bottom: 20px;
        }
        
        .error-description {
            font-size: 1.2rem;
            margin-bottom: 40px;
            opacity: 0.9;
        }
        
        .btn-custom {
            background: white;
            color: #667eea;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            color: #764ba2;
        }
        
        .search-box {
            max-width: 400px;
            margin: 0 auto 30px;
        }
        
        .search-input {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            border-radius: 50px;
            padding: 10px 20px;
            width: 100%;
        }
        
        .search-input::placeholder {
            color: rgba(255,255,255,0.7);
        }
        
        .search-input:focus {
            background: rgba(255,255,255,0.2);
            border-color: rgba(255,255,255,0.5);
            outline: none;
            box-shadow: 0 0 0 0.2rem rgba(255,255,255,0.25);
        }
        
        .quick-links {
            margin-top: 40px;
        }
        
        .quick-links a {
            color: white;
            text-decoration: none;
            margin: 0 15px;
            opacity: 0.8;
            transition: opacity 0.3s ease;
        }
        
        .quick-links a:hover {
            opacity: 1;
        }
        
        .animation {
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="animation">
            <div class="error-code">404</div>
        </div>
        
        <h1 class="error-title">Halaman Tidak Ditemukan</h1>
        
        <p class="error-description">
            Maaf, halaman yang Anda cari tidak dapat ditemukan atau telah dipindahkan.
        </p>
        
        <div class="search-box">
            <input type="text" class="search-input" placeholder="Cari di sistem akuntansi..." id="searchInput">
        </div>
        
        <div class="action-buttons">
            <a href="../" class="btn-custom">
                <i class="fas fa-home me-2"></i>Kembali ke Dashboard
            </a>
            <a href="javascript:history.back()" class="btn-custom ms-3">
                <i class="fas fa-arrow-left me-2"></i>Kembali ke Halaman Sebelumnya
            </a>
        </div>
        
        <div class="quick-links">
            <a href="../dashboard/">
                <i class="fas fa-tachometer-alt me-1"></i> Dashboard
            </a>
            <a href="../transaksi/">
                <i class="fas fa-exchange-alt me-1"></i> Transaksi
            </a>
            <a href="../laporan/">
                <i class="fas fa-chart-bar me-1"></i> Laporan
            </a>
            <a href="../master/">
                <i class="fas fa-database me-1"></i> Master Data
            </a>
        </div>
        
        <div class="mt-5">
            <small style="opacity: 0.7;">
                <i class="fas fa-code me-1"></i>
                Sistem Akuntansi PLANET
            </small>
        </div>
    </div>
    
    <script>
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const query = e.target.value.trim();
                if (query) {
                    window.location.href = `../dashboard/?search=${encodeURIComponent(query)}`;
                }
            }
        });
        
        const errorData = {
            url: window.location.href,
            referrer: document.referrer,
            userAgent: navigator.userAgent,
            timestamp: new Date().toISOString()
        };
        
        fetch('../api/log-error.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                type: '404',
                data: errorData
            })
        }).catch(() => {
        });
        
        document.addEventListener('mousemove', function(e) {
            const errorContainer = document.querySelector('.error-container');
            const x = e.clientX / window.innerWidth;
            const y = e.clientY / window.innerHeight;
            
            errorContainer.style.transform = `translate(${x * 10 - 5}px, ${y * 10 - 5}px)`;
        });
    </script>
</body>
</html>
