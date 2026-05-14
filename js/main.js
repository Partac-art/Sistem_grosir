// Konfigurasi API Path
const API_CONFIG = {
    products: 'backend/api/products.php',
    sales: 'backend/api/sales.php',
};

document.addEventListener('DOMContentLoaded', function() {
    console.log('Dashboard loaded, fetching data...');
    loadDashboardData();
    loadLowStockProducts();
    loadSalesChart();
});

async function loadDashboardData() {
    try {
        console.log('Fetching products from:', API_CONFIG.products);
        
        // Load products
        const productsResponse = await fetch(API_CONFIG.products);
        
        if (!productsResponse.ok) {
            throw new Error(`HTTP error! status: ${productsResponse.status}`);
        }
        
        const products = await productsResponse.json();
        console.log('Products loaded:', products);
        
        // Calculate totals
        const totalProducts = products.length;
        const totalStock = products.reduce((sum, product) => sum + parseInt(product.stock || 0), 0);
        
        // Load today's sales
        let todayTotal = 0;
        try {
            const today = new Date().toISOString().split('T')[0];
            console.log('Fetching sales for date:', today);
            
            const salesResponse = await fetch(`${API_CONFIG.sales}?start_date=${today}&end_date=${today}`);
            
            if (salesResponse.ok) {
                const todaySales = await salesResponse.json();
                console.log('Today sales loaded:', todaySales);
                
                if (Array.isArray(todaySales)) {
                    todayTotal = todaySales.reduce((sum, sale) => sum + parseFloat(sale.total_amount || 0), 0);
                }
            } else {
                console.warn('Sales API not available, using default value 0');
            }
        } catch (salesError) {
            console.warn('Error loading sales, using default value 0:', salesError);
        }
        
        // Hitung produk dengan stok rendah
        const lowStockCount = products.filter(product => 
            parseInt(product.stock || 0) <= parseInt(product.min_stock || 0)
        ).length;
        
        // Perbarui DOM dengan animasi
        animateNumber('total-products', 0, totalProducts, 1000);
        animateNumber('total-stock', 0, totalStock, 1000);
        updateCurrency('today-sales', todayTotal);
        animateNumber('low-stock', 0, lowStockCount, 1000);
        
        console.log('Dashboard data updated successfully');
        
    } catch (error) {
        console.error('Error loading dashboard data:', error);
        showError('Gagal memuat data dashboard: ' + error.message);
        
        // Set default values
        document.getElementById('total-products').textContent = '0';
        document.getElementById('total-stock').textContent = '0';
        document.getElementById('today-sales').textContent = 'Rp 0';
        document.getElementById('low-stock').textContent = '0';
    }
}

async function loadLowStockProducts() {
    try {
        console.log('Fetching low stock products...');
        
        const response = await fetch(API_CONFIG.products);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const products = await response.json();
        
        const lowStockProducts = products.filter(product => 
            parseInt(product.stock || 0) <= parseInt(product.min_stock || 0)
        );
        
        console.log('Low stock products:', lowStockProducts);
        
        const tableBody = document.querySelector('#lowStockTable tbody');
        tableBody.innerHTML = '';
        
        if (lowStockProducts.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="5" style="text-align: center;">Tidak ada produk dengan stok rendah</td></tr>';
            return;
        }
        
        lowStockProducts.forEach(product => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td><strong>${product.barcode}</strong></td>
                <td>${product.name}</td>
                <td class="low-stock">${product.stock} ${product.unit}</td>
                <td>${product.min_stock} ${product.unit}</td>
                <td>
                    <button onclick="restockProduct(${product.id}, '${product.name}')" class="btn-success">
                        <i class="fas fa-plus"></i> Restock
                    </button>
                </td>
            `;
            tableBody.appendChild(row);
        });
        
        console.log('Low stock table updated');
        
    } catch (error) {
        console.error('Error loading low stock products:', error);
        const tableBody = document.querySelector('#lowStockTable tbody');
        tableBody.innerHTML = `<tr><td colspan="5" style="text-align: center; color: red;">Error: ${error.message}</td></tr>`;
    }
}

async function loadSalesChart() {
    try {
        console.log('Loading sales chart...');
        
        // Dapatkan data untuk 30 hari terakhir
        const endDate = new Date();
        const startDate = new Date();
        startDate.setDate(startDate.getDate() - 30);
        
        const start = startDate.toISOString().split('T')[0];
        const end = endDate.toISOString().split('T')[0];
        
        let salesData = [];
        
        try {
            const response = await fetch(`${API_CONFIG.sales}?start_date=${start}&end_date=${end}`);
            
            if (response.ok) {
                salesData = await response.json();
                console.log('Sales data for chart:', salesData);
            } else {
                console.warn('Sales API not available for chart');
            }
        } catch (error) {
            console.warn('Error loading sales for chart:', error);
        }
        
        // Penjualan kelompok berdasarkan tanggal
        const salesByDate = {};
        
        if (Array.isArray(salesData)) {
            salesData.forEach(sale => {
                const date = sale.sale_date || sale.created_at;
                if (date) {
                    const dateKey = date.split(' ')[0]; // Get only date part
                    if (!salesByDate[dateKey]) {
                        salesByDate[dateKey] = 0;
                    }
                    salesByDate[dateKey] += parseFloat(sale.total_amount || 0);
                }
            });
        }
        
        // Siapkan data grafik untuk 7 hari terakhir.
        const labels = [];
        const data = [];
        
        for (let i = 6; i >= 0; i--) {
            const date = new Date();
            date.setDate(date.getDate() - i);
            const dateKey = date.toISOString().split('T')[0];
            const dayName = date.toLocaleDateString('id-ID', { weekday: 'short' });
            
            labels.push(dayName);
            data.push(salesByDate[dateKey] || 0);
        }
        
        console.log('Chart labels:', labels);
        console.log('Chart data:', data);
        
        // Create chart
        const ctx = document.getElementById('salesChart');
        
        if (ctx) {
            // Hapus grafik yang ada jika ada.
            if (window.salesChartInstance) {
                window.salesChartInstance.destroy();
            }
            
            window.salesChartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Penjualan (Rp)',
                        data: data,
                        backgroundColor: 'rgba(76, 175, 80, 0.2)',
                        borderColor: 'rgba(76, 175, 80, 1)',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });
            
            console.log('Chart created successfully');
        }
        
    } catch (error) {
        console.error('Error loading sales chart:', error);
    }
}

async function restockProduct(productId, productName) {
    const quantity = prompt(`Tambah stok untuk: ${productName}\n\nMasukkan jumlah stok yang akan ditambahkan:`);
    
    if (quantity === null) return; // User cancelled
    
    if (quantity && !isNaN(quantity) && parseInt(quantity) > 0) {
        try {
            // Dapatkan data produk terkini
            const response = await fetch(`${API_CONFIG.products}?id=${productId}`);
            
            if (!response.ok) {
                throw new Error('Gagal mengambil data produk');
            }
            
            const product = await response.json();
            
            if (product.error) {
                throw new Error(product.error);
            }
            
            // Update stock
            const newStock = parseInt(product.stock) + parseInt(quantity);
            
            const updateData = {
                id: productId,
                barcode: product.barcode,
                name: product.name,
                category: product.category,
                unit: product.unit,
                purchase_price: product.purchase_price,
                selling_price: product.selling_price,
                stock: newStock,
                min_stock: product.min_stock
            };
            
            const updateResponse = await fetch(API_CONFIG.products, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(updateData)
            });
            
            if (!updateResponse.ok) {
                throw new Error('Gagal mengupdate stok');
            }
            
            const result = await updateResponse.json();
            
            if (result.success) {
                alert(` Stok ${productName} berhasil ditambahkan ${quantity} unit!\nStok sekarang: ${newStock}`);
                // Reload data
                loadLowStockProducts();
                loadDashboardData();
            } else {
                throw new Error(result.error || 'Unknown error');
            }
            
        } catch (error) {
            console.error('Error updating stock:', error);
            alert(' Gagal mengupdate stok: ' + error.message);
        }
    } else if (quantity !== null) {
        alert(' Jumlah tidak valid! Masukkan angka positif.');
    }
}

// Fungsi pembantu untuk menganimasikan angka
function animateNumber(elementId, start, end, duration) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    const range = end - start;
    const increment = range / (duration / 16); // 60fps
    let current = start;
    
    const timer = setInterval(() => {
        current += increment;
        if ((increment > 0 && current >= end) || (increment < 0 && current <= end)) {
            current = end;
            clearInterval(timer);
        }
        element.textContent = Math.floor(current);
    }, 16);
}

// Helper function to update currency
function updateCurrency(elementId, amount) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    element.textContent = 'Rp ' + Math.floor(amount).toLocaleString('id-ID');
}

// Helper function to show error
function showError(message) {
    console.error(message);
    
}

// Refresh data 
setInterval(() => {
    console.log('Auto-refreshing dashboard data...');
    loadDashboardData();
    loadLowStockProducts();
    loadSalesChart();
}, 5 * 60 * 1000);