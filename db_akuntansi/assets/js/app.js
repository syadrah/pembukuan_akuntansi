let csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

function initializeApp() {
    initializeTooltips();
    
    initializePopovers();
    
    initializeFormValidation();
    
    initializeDataTables();
    
    initializeModals();
    
    initializeLoadingStates();
    
    initializeSearch();

    initializeKeyboardShortcuts();
    
    initializeAutoRefresh();
    
    console.log('Accounting System initialized successfully');
}

function initializeTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

function initializePopovers() {
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
}

function initializeFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
    
    addCustomValidationRules();
}

function addCustomValidationRules() {
    document.querySelectorAll('input[data-validate="currency"]').forEach(input => {
        input.addEventListener('input', function(e) {
            let value = e.target.value.replace(/[^\d.,]/g, '');
            let parts = value.split('.');
            if (parts.length > 2) {
                parts = [parts[0], parts.slice(1).join('')];
            }
            if (parts[1] && parts[1].length > 2) {
                parts[1] = parts[1].substring(0, 2);
            }
            e.target.value = parts.join('.');
        });
    });
    
    document.querySelectorAll('input[data-validate="numeric"]').forEach(input => {
        input.addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/[^\d]/g, '');
        });
    });
    
    document.querySelectorAll('input[data-validate="phone"]').forEach(input => {
        input.addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/[^\d+ -]/g, '');
        });
    });
}

function initializeDataTables() {
    document.querySelectorAll('.datatable').forEach(table => {
        initializeDataTable(table);
    });
}

function initializeDataTable(table) {
    const options = {
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        responsive: true,
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            },
            emptyTable: "Tidak ada data tersedia",
            zeroRecords: "Tidak ada data yang cocok"
        }
    };
    
    if (typeof $.fn.DataTable !== 'undefined') {
        $(table).DataTable(options);
    } else {
        addBasicTableFunctionality(table);
    }
}

function addBasicTableFunctionality(table) {
    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.className = 'form-control mb-3';
    searchInput.placeholder = 'Cari data...';
    searchInput.addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase();
        const rows = table.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    });
    
    table.parentNode.insertBefore(searchInput, table);
    
    const headers = table.querySelectorAll('th[data-sortable]');
    headers.forEach(header => {
        header.style.cursor = 'pointer';
        header.addEventListener('click', function() {
            sortTable(table, header);
        });
    });
}

function sortTable(table, header) {
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    const columnIndex = Array.from(header.parentNode.children).indexOf(header);
    const isAscending = !header.classList.contains('sort-asc');
    
    table.querySelectorAll('th').forEach(th => {
        th.classList.remove('sort-asc', 'sort-desc');
    });
    
    header.classList.add(isAscending ? 'sort-asc' : 'sort-desc');
    
    rows.sort((a, b) => {
        const aValue = a.children[columnIndex].textContent.trim();
        const bValue = b.children[columnIndex].textContent.trim();
        
        const aNum = parseFloat(aValue.replace(/[^\d.-]/g, ''));
        const bNum = parseFloat(bValue.replace(/[^\d.-]/g, ''));
        
        if (!isNaN(aNum) && !isNaN(bNum)) {
            return isAscending ? aNum - bNum : bNum - aNum;
        }
        
        return isAscending ? 
            aValue.localeCompare(bValue) : 
            bValue.localeCompare(aValue);
    });
    
    rows.forEach(row => tbody.appendChild(row));
}

function initializeModals() {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('shown.bs.modal', function() {
            const firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea');
            if (firstInput) {
                firstInput.focus();
            }
        });
        
        modal.addEventListener('hidden.bs.modal', function() {
            const form = modal.querySelector('form');
            if (form && !form.hasAttribute('data-persist')) {
                form.reset();
                form.classList.remove('was-validated');
            }
        });
    });
}

function initializeLoadingStates() {
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function() {
            if (form.checkValidity()) {
                showLoading();
            }
        });
    });
    
    const originalFetch = window.fetch;
    window.fetch = function(...args) {
        showLoading();
        return originalFetch.apply(this, args).finally(() => {
            hideLoading();
        });
    };
}

function showLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        overlay.style.display = 'flex';
    }
}

function hideLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        overlay.style.display = 'none';
    }
}

function initializeSearch() {
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'f') {
            e.preventDefault();
            showGlobalSearch();
        }
    });
}

function showGlobalSearch() {
    const modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.innerHTML = `
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Pencarian Global</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="text" class="form-control" id="globalSearchInput" placeholder="Cari transaksi, pelanggan, atau lainnya...">
                    <div id="globalSearchResults" class="mt-3"></div>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    const modalInstance = new bootstrap.Modal(modal);
    modalInstance.show();
    
    const input = modal.querySelector('#globalSearchInput');
    input.focus();
    
    input.addEventListener('input', function(e) {
        performGlobalSearch(e.target.value);
    });
    
    modal.addEventListener('hidden.bs.modal', function() {
        document.body.removeChild(modal);
    });
}

function performGlobalSearch(query) {
    if (query.length < 2) {
        document.getElementById('globalSearchResults').innerHTML = '';
        return;
    }
    
    console.log('Searching for:', query);
}

function initializeKeyboardShortcuts() {
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 's') {
            e.preventDefault();
            const activeForm = document.querySelector('form:focus-within') || document.querySelector('form');
            if (activeForm) {
                activeForm.submit();
            }
        }
        
        if (e.ctrlKey && e.key === 'n') {
            e.preventDefault();
            window.location.href = '../transaksi/penjualan.php';
        }
        
        if (e.ctrlKey && e.key === 'r') {
            e.preventDefault();
            location.reload();
        }
        
        if (e.key === 'Escape') {
            const openModal = document.querySelector('.modal.show');
            if (openModal) {
                bootstrap.Modal.getInstance(openModal).hide();
            }
        }
    });
}

function viewCustomer(id) {
    fetch(`get-customer.php?id=${id}`)
        .then(res => res.json())
        .then(data => {
            let html = `
                <table class="table table-borderless">
                    <tr><th>Kode:</th><td>${data.kode_pelanggan}</td></tr>
                    <tr><th>Nama:</th><td>${data.nama_pelanggan}</td></tr>
                    <tr><th>Kontak Person:</th><td>${data.kontak_person || '-'}</td></tr>
                    <tr><th>Telepon:</th><td>${data.telepon || '-'}</td></tr>
                    <tr><th>Email:</th><td>${data.email || '-'}</td></tr>
                    <tr><th>Alamat:</th><td>${data.alamat || '-'}</td></tr>
                    <tr><th>Kota:</th><td>${data.kota || '-'}</td></tr>
                    <tr><th>Provinsi:</th><td>${data.provinsi || '-'}</td></tr>
                    <tr><th>Negara:</th><td>${data.negara || '-'}</td></tr>
                    <tr><th>Kode Pos:</th><td>${data.kode_pos || '-'}</td></tr>
                    <tr><th>Batas Kredit:</th><td>${data.batas_kredit}</td></tr>
                    <tr><th>Status:</th><td>${data.status}</td></tr>
                </table>
            `;
            document.getElementById('viewCustomerContent').innerHTML = html;
            const modal = new bootstrap.Modal(document.getElementById('viewCustomerModal'));
            modal.show();
        })
        .catch(err => {
            document.getElementById('viewCustomerContent').innerHTML = '<p class="text-danger">Gagal memuat data!</p>';
            console.error(err);
        });
}


function initializeAutoRefresh() {
    if (window.location.pathname.includes('dashboard')) {
        setInterval(() => {
            if (!document.hidden) {
                refreshDashboard();
            }
        }, 300000);
    }
}

function refreshDashboard() {
    console.log('Refreshing dashboard...');
}

function formatCurrency(amount, currency = 'IDR') {
    const formatter = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: currency,
        minimumFractionDigits: 2
    });
    return formatter.format(amount);
}

function formatDate(date, format = 'DD/MM/YYYY') {
    const d = new Date(date);
    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const year = d.getFullYear();
    
    return format
        .replace('DD', day)
        .replace('MM', month)
        .replace('YYYY', year);
}

function showToast(message, type = 'info', duration = 5000) {
    const toastContainer = document.getElementById('toastContainer');
    const toastId = 'toast_' + Date.now();
    
    const toastHtml = `
        <div id="${toastId}" class="toast align-items-center text-white bg-${type} border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    `;
    
    toastContainer.insertAdjacentHTML('beforeend', toastHtml);
    
    const toastElement = document.getElementById(toastId);
    const toast = new bootstrap.Toast(toastElement, {
        autohide: true,
        delay: duration
    });
    
    toast.show();
    
    toastElement.addEventListener('hidden.bs.toast', () => {
        toastElement.remove();
    });
}

function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

function ajaxRequest(url, options = {}) {
    const defaultOptions = {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken
        }
    };
    
    const finalOptions = { ...defaultOptions, ...options };
    
    return fetch(url, finalOptions)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .catch(error => {
            console.error('AJAX Error:', error);
            showToast('Terjadi kesalahan. Silakan coba lagi.', 'danger');
            throw error;
        });
}

function printElement(elementId) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
            <head>
                <title>Print</title>
                <style>
                    body { font-family: Arial, sans-serif; }
                    table { width: 100%; border-collapse: collapse; }
                    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                    th { background-color: #f2f2f2; }
                    @media print { .no-print { display: none; } }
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

function exportToExcel(data, filename, headers) {
    let csvContent = headers.join(',') + '\n';
    
    data.forEach(row => {
        csvContent += row.map(cell => {
            const cellStr = String(cell).replace(/"/g, '""');
            return cellStr.includes(',') ? `"${cellStr}"` : cellStr;
        }).join(',') + '\n';
    });
    
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', filename + '.csv');
    link.style.visibility = 'hidden';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function formatNumber(num, decimals = 2) {
    return parseFloat(num).toFixed(decimals).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function throttle(func, limit) {
    let inThrottle;
    return function() {
        const args = arguments;
        const context = this;
        if (!inThrottle) {
            func.apply(context, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

function saveToLocalStorage(key, data) {
    try {
        localStorage.setItem(key, JSON.stringify(data));
    } catch (e) {
        console.error('Failed to save to localStorage:', e);
    }
}

function getFromLocalStorage(key) {
    try {
        const data = localStorage.getItem(key);
        return data ? JSON.parse(data) : null;
    } catch (e) {
        console.error('Failed to get from localStorage:', e);
        return null;
    }
}

function saveToSessionStorage(key, data) {
    try {
        sessionStorage.setItem(key, JSON.stringify(data));
    } catch (e) {
        console.error('Failed to save to sessionStorage:', e);
    }
}

function getFromSessionStorage(key) {
    try {
        const data = sessionStorage.getItem(key);
        return data ? JSON.parse(data) : null;
    } catch (e) {
        console.error('Failed to get from sessionStorage:', e);
        return null;
    }
}

window.addEventListener('error', function(e) {
    console.error('Global error:', e.error);
    showToast('Terjadi kesalahan yang tidak terduga.', 'danger');
});

window.addEventListener('unhandledrejection', function(e) {
    console.error('Unhandled promise rejection:', e.reason);
    showToast('Terjadi kesalahan dalam memproses data.', 'danger');
});

window.AppUtils = {
    formatCurrency,
    formatDate,
    showToast,
    confirmAction,
    ajaxRequest,
    printElement,
    exportToExcel,
    formatNumber,
    debounce,
    throttle,
    saveToLocalStorage,
    getFromLocalStorage,
    saveToSessionStorage,
    getFromSessionStorage,
    showLoading,
    hideLoading
};
