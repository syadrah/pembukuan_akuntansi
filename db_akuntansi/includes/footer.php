<?php
?>
        </div>
    </main>
    
    <div class="dropdown-menu dropdown-menu-end" id="notificationDropdown" style="display: none; position: fixed; top: 70px; right: 20px; width: 350px; max-height: 400px; overflow-y: auto; z-index: 1050;">
        <div class="dropdown-header d-flex justify-content-between align-items-center">
            <span>Notifikasi</span>
            <button class="btn btn-sm btn-outline-secondary" onclick="markAllAsRead()">
                <i class="fas fa-check-double"></i> Tandai semua dibaca
            </button>
        </div>
        <div class="dropdown-divider"></div>
        <div id="notificationList">
        </div>
    </div>
    
    <div class="dropdown-menu dropdown-menu-end" id="userMenuDropdown" style="display: none; position: fixed; top: 70px; right: 20px; width: 200px; z-index: 1050;">
        <a class="dropdown-item" href="../profile/">
            <i class="fas fa-user me-2"></i> Profil Saya
        </a>
        <a class="dropdown-item" href="../profile/change-password.php">
            <i class="fas fa-key me-2"></i> Ubah Password
        </a>
        <div class="dropdown-divider"></div>
        <a href="/db_akuntansi/logout.php" class="dropdown-item text-danger">
    <i class="fas fa-sign-out-alt me-2"></i> Logout
</a>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        let notificationDropdown = null;
        let userMenuDropdown = null;
        
        document.addEventListener('DOMContentLoaded', function() {
            notificationDropdown = document.getElementById('notificationDropdown');
            userMenuDropdown = document.getElementById('userMenuDropdown');
            
            loadNotifications();
            
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.notification-dropdown') && !e.target.closest('#notificationDropdown')) {
                    notificationDropdown.style.display = 'none';
                }
                
                if (!e.target.closest('.user-dropdown') && !e.target.closest('#userMenuDropdown')) {
                    userMenuDropdown.style.display = 'none';
                }
            });
            
            setInterval(loadNotifications, 30000);
        });
        
        function toggleNotifications() {
            if (notificationDropdown.style.display === 'none' || !notificationDropdown.style.display) {
                notificationDropdown.style.display = 'block';
                userMenuDropdown.style.display = 'none';
                loadNotifications();
            } else {
                notificationDropdown.style.display = 'none';
            }
        }
        
        function toggleUserMenu() {
            if (userMenuDropdown.style.display === 'none' || !userMenuDropdown.style.display) {
                userMenuDropdown.style.display = 'block';
                notificationDropdown.style.display = 'none';
            } else {
                userMenuDropdown.style.display = 'none';
            }
        }
        
        function loadNotifications() {
            const xhr = new XMLHttpRequest();
            xhr.open('GET', '../api/notifications.php', true);
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    const response = JSON.parse(xhr.responseText);
                    displayNotifications(response);
                }
            };
            xhr.send();
        }
        
        function displayNotifications(notifications) {
            const notificationList = document.getElementById('notificationList');
            
            if (notifications.length === 0) {
                notificationList.innerHTML = '<div class="dropdown-item text-muted text-center py-3">Tidak ada notifikasi baru</div>';
                return;
            }
            
            let html = '';
            notifications.forEach(function(notification) {
                const iconClass = getNotificationIcon(notification.type);
                const badgeClass = getNotificationBadge(notification.type);
                
                html += `
                    <a href="${notification.link}" class="dropdown-item ${notification.read ? '' : 'bg-light'}" onclick="markAsRead(${notification.id})">
                        <div class="d-flex align-items-start">
                            <div class="me-3">
                                <div class="rounded-circle ${badgeClass} p-2">
                                    <i class="${iconClass} text-white"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1">${notification.title}</h6>
                                <p class="mb-1 small text-muted">${notification.message}</p>
                                <small class="text-muted">${formatTime(notification.created_at)}</small>
                            </div>
                            ${!notification.read ? '<div class="ms-2"><span class="badge bg-primary">Baru</span></div>' : ''}
                        </div>
                    </a>
                    <div class="dropdown-divider"></div>
                `;
            });
            
            notificationList.innerHTML = html;
        }
        
        function getNotificationIcon(type) {
            const icons = {
                'invoice': 'fas fa-file-invoice',
                'payment': 'fas fa-money-bill-wave',
                'overdue': 'fas fa-exclamation-triangle',
                'system': 'fas fa-cog',
                'user': 'fas fa-user'
            };
            return icons[type] || 'fas fa-bell';
        }
        
        function getNotificationBadge(type) {
            const badges = {
                'invoice': 'bg-info',
                'payment': 'bg-success',
                'overdue': 'bg-danger',
                'system': 'bg-secondary',
                'user': 'bg-primary'
            };
            return badges[type] || 'bg-primary';
        }
        
        function formatTime(timestamp) {
            const date = new Date(timestamp);
            const now = new Date();
            const diff = Math.floor((now - date) / 1000); 
            
            if (diff < 60) {
                return 'Baru saja';
            } else if (diff < 3600) {
                return Math.floor(diff / 60) + ' menit yang lalu';
            } else if (diff < 86400) {
                return Math.floor(diff / 3600) + ' jam yang lalu';
            } else if (diff < 604800) {
                return Math.floor(diff / 86400) + ' hari yang lalu';
            } else {
                return date.toLocaleDateString('id-ID');
            }
        }
        
        function markAsRead(notificationId) {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', '../api/mark-notification-read.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.send('notification_id=' + notificationId);
        }
        
        function markAllAsRead() {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', '../api/mark-all-notifications-read.php', true);
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    loadNotifications();
                    const badge = document.querySelector('.notification-badge');
                    if (badge) {
                        badge.style.display = 'none';
                    }
                }
            };
            xhr.send();
        }
        
        function performSearch() {
            const searchTerm = document.getElementById('globalSearch').value.trim();
            if (searchTerm) {
                window.location.href = `../search/?q=${encodeURIComponent(searchTerm)}`;
            }
        }
        
        document.getElementById('globalSearch').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                performSearch();
            }
        });
        
        function confirmDelete(message = 'Apakah Anda yakin ingin menghapus data ini?') {
            return confirm(message);
        }
        
        function formatCurrency(amount, currency = 'IDR') {
            const symbols = {
                'IDR': 'Rp',
                'USD': '$',
                'EUR': '€',
                'GBP': '£',
                'JPY': '¥',
                'CNY': '¥',
                'INR': '₹',
                'SGD': 'S$',
                'MYR': 'RM',
                'AUD': 'A$'
            };
            
            const symbol = symbols[currency] || 'Rp';
            
            if (currency === 'IDR') {
                return symbol + ' ' + parseFloat(amount).toLocaleString('id-ID');
            } else {
                return symbol + ' ' + parseFloat(amount).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            }
        }
        
        function showLoading(element) {
            element.disabled = true;
            element.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Memuat...';
        }
        
        function hideLoading(element, originalText) {
            element.disabled = false;
            element.innerHTML = originalText;
        }
        
        function showToast(message, type = 'success') {
            const toastHtml = `
                <div class="toast align-items-center text-white bg-${type === 'success' ? 'success' : 'danger'} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                    <div class="d-flex">
                        <div class="toast-body">
                            ${message}
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                </div>
            `;
            
            const toastContainer = document.createElement('div');
            toastContainer.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            toastContainer.innerHTML = toastHtml;
            document.body.appendChild(toastContainer);
            
            const toast = new bootstrap.Toast(toastContainer.querySelector('.toast'));
            toast.show();
            
            setTimeout(() => {
                toastContainer.remove();
            }, 5000);
        }
        
        function printElement(elementId) {
            const element = document.getElementById(elementId);
            const printWindow = window.open('', '_blank');
            
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Print</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        table { width: 100%; border-collapse: collapse; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background-color: #f2f2f2; }
                        .text-right { text-align: right; }
                        .text-center { text-align: center; }
                        .mb-3 { margin-bottom: 15px; }
                        .mt-3 { margin-top: 15px; }
                    </style>
                </head>
                <body>
                    ${element.innerHTML}
                </body>
                </html>
            `);
            
            printWindow.document.close();
            printWindow.print();
        }
        
        function exportToExcel(tableId, filename) {
            const table = document.getElementById(tableId);
            const rows = table.querySelectorAll('tr');
            let csv = [];
            
            for (let i = 0; i < rows.length; i++) {
                const row = [], cols = rows[i].querySelectorAll('td, th');
                
                for (let j = 0; j < cols.length; j++) {
                    let data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, '').replace(/"/g, '""');
                    row.push('"' + data + '"');
                }
                
                csv.push(row.join(','));
            }
            
            const csvFile = new Blob([csv.join('\n')], {type: 'text/csv'});
            const downloadLink = document.createElement('a');
            downloadLink.download = filename + '.csv';
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.style.display = 'none';
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
</body>
</html>
