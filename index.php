<?php
    session_start();
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
?>
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Manajemen Bengkel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="h-full bg-gradient-to-br from-blue-50 to-indigo-100 font-sans">
    <div class="flex h-full">
        <!-- Sidebar -->
        <nav class="w-64 bg-white shadow-lg slide-in flex flex-col">
            <div class="p-6 border-b border-gray-200">
                <h1 class="text-2xl font-bold text-gray-800">🔧 Bengkel Pro</h1>
                <p class="text-sm text-gray-600 mt-1">Sistem Manajemen</p>
            </div>
            <ul class="mt-6 flex-grow">
                <li><button onclick="showSection('dashboard', event)" class="nav-btn w-full text-left px-6 py-3 text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-200 border-l-4 border-transparent hover:border-blue-500">📊 Dashboard</button></li>
                <li><button onclick="showSection('customers', event)" class="nav-btn w-full text-left px-6 py-3 text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-200 border-l-4 border-transparent hover:border-blue-500">👥 Pelanggan</button></li>
                <li><button onclick="showSection('invoices', event)" class="nav-btn w-full text-left px-6 py-3 text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-200 border-l-4 border-transparent hover:border-blue-500">📄 Nota</button></li>
                <li id="inventory-menu"><button onclick="showSection('inventory', event)" class="nav-btn w-full text-left px-6 py-3 text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-200 border-l-4 border-transparent hover:border-blue-500">📦 Inventori</button></li>
                <li><button onclick="showSection('reports', event)" class="nav-btn w-full text-left px-6 py-3 text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-200 border-l-4 border-transparent hover:border-blue-500">📈 Laporan</button></li>
                <li id="user-management-menu" class="hidden"><button onclick="showSection('user-management', event)" class="nav-btn w-full text-left px-6 py-3 text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-200 border-l-4 border-transparent hover:border-blue-500">👤 Manajemen User</button></li>
            </ul>
            <div class="p-6 border-t border-gray-200">
                <button onclick="logout()" class="nav-btn w-full text-left px-6 py-3 text-gray-700 hover:bg-red-50 hover:text-red-600 transition-colors duration-200 border-l-4 border-transparent hover:border-red-500">🚪 Logout</button>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="flex-1 overflow-auto">
            <!-- Dashboard Section -->
            <section id="dashboard" class="section-content p-8">
                <div class="fade-in">
                    <h2 class="text-3xl font-bold text-gray-800 mb-8">Dashboard</h2>
                    
                    <!-- Stats Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
                            <div class="flex items-center">
                                <div class="text-blue-500 text-2xl mr-4">👥</div>
                                <div>
                                    <p class="text-gray-600 text-sm">Total Pelanggan</p>
                                    <p class="text-2xl font-bold text-gray-800" id="totalCustomers">0</p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                            <div class="flex items-center">
                                <div class="text-green-500 text-2xl mr-4">📄</div>
                                <div>
                                    <p class="text-gray-600 text-sm">Nota Bulan Ini</p>
                                    <p class="text-2xl font-bold text-gray-800" id="monthlyInvoices">0</p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-yellow-500">
                            <div class="flex items-center">
                                <div class="text-yellow-500 text-2xl mr-4">📦</div>
                                <div>
                                    <p class="text-gray-600 text-sm">Total Barang</p>
                                    <p class="text-2xl font-bold text-gray-800" id="totalItems">0</p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-purple-500">
                            <div class="flex items-center">
                                <div class="text-purple-500 text-2xl mr-4">💰</div>
                                <div>
                                    <p class="text-gray-600 text-sm">Pendapatan Bulan Ini</p>
                                    <p class="text-2xl font-bold text-gray-800" id="monthlyRevenue">Rp 0</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activities -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Aktivitas Terbaru</h3>
                        <div id="recentActivities" class="space-y-3">
                            <p class="text-gray-500 text-center py-8">Belum ada aktivitas</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Customers Section -->
            <section id="customers" class="section-content p-8 hidden">
                <div class="fade-in">
                    <div class="flex justify-between items-center mb-8">
                        <h2 class="text-3xl font-bold text-gray-800">Data Pelanggan</h2>
                        <button onclick="showCustomerForm()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition-colors duration-200 shadow-md">+ Tambah Pelanggan</button>
                    </div>

                    <!-- Customer Form -->
                    <div id="customerForm" class="bg-white rounded-lg shadow-md p-6 mb-6 hidden">
                        <h3 id="customerFormTitle" class="text-xl font-semibold text-gray-800 mb-4">Tambah Pelanggan Baru</h3>
                        <form onsubmit="saveCustomer(event)" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="customerName" class="block text-sm font-medium text-gray-700 mb-2">Nama Lengkap</label>
                                <input type="text" id="customerName" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <label for="customerPhone" class="block text-sm font-medium text-gray-700 mb-2">No. Telepon</label>
                                <input type="tel" id="customerPhone" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div class="md:col-span-2">
                                <label for="customerAddress" class="block text-sm font-medium text-gray-700 mb-2">Alamat</label>
                                <textarea id="customerAddress" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                            </div>
                            <div class="md:col-span-2 flex gap-3">
                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition-colors duration-200">Simpan</button>
                                <button type="button" onclick="hideCustomerForm()" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg transition-colors duration-200">Batal</button>
                            </div>
                        </form>
                    </div>

                    <!-- Customer List -->
                    <div class="bg-white rounded-lg shadow-md overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Telepon</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Alamat</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="customerList" class="bg-white divide-y divide-gray-200">
                                    <tr>
                                        <td colspan="4" class="px-6 py-8 text-center text-gray-500">Belum ada data pelanggan</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Invoices Section -->
            <section id="invoices" class="section-content p-8 hidden">
                <div class="fade-in">
                    <div class="flex justify-between items-center mb-8">
                        <h2 class="text-3xl font-bold text-gray-800">Nota Servis</h2>
                        <button onclick="showInvoiceForm()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition-colors duration-200 shadow-md">+ Buat Nota</button>
                    </div>

                    <!-- Invoice Form -->
                    <div id="invoiceForm" class="bg-white rounded-lg shadow-md p-6 mb-6 hidden">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Buat Nota Baru</h3>
                        <form onsubmit="addInvoice(event)">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label for="invoiceCustomer" class="block text-sm font-medium text-gray-700 mb-2">Pilih Pelanggan</label>
                                    <select id="invoiceCustomer" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        <option value="">Pilih pelanggan...</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="invoiceDate" class="block text-sm font-medium text-gray-700 mb-2">Tanggal</label>
                                    <input type="date" id="invoiceDate" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Deskripsi Servis</label>
                                <div class="border border-gray-300 rounded-lg">
                                    <!-- Item selection dropdown -->
                                    <div class="p-3 border-b border-gray-200">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                            <select id="itemSelector" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                                <option value="">Tambah barang dari inventori...</option>
                                            </select>
                                            <button type="button" id="addItemBtn" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">Tambah Barang</button>
                                        </div>
                                    </div>
                                    <!-- Custom service charge input -->
                                    <div class="p-3 border-b border-gray-200">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                            <input type="text" id="serviceChargeName" placeholder="Nama biaya servis" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                            <div class="flex gap-3">
                                                <input type="number" id="serviceChargePrice" placeholder="Harga" min="0" value="0" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                                <button type="button" id="addServiceChargeBtn" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg">Tambah Biaya</button>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Service items list -->
                                    <div id="serviceItemsList" class="max-h-60 overflow-y-auto p-3">
                                        <p class="text-gray-500 text-center py-4">Belum ada item servis ditambahkan</p>
                                    </div>
                                </div>
                                <!-- Total amount display -->
                                <div class="mt-2 flex justify-between items-center">
                                    <span class="font-semibold">Total Harga:</span>
                                    <span id="totalAmountDisplay" class="font-bold text-lg text-blue-600">Rp 0</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label for="invoiceStatus" class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                                    <select id="invoiceStatus" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        <option value="Selesai">Selesai</option>
                                        <option value="Dalam Proses">Dalam Proses</option>
                                        <option value="Menunggu Sparepart">Menunggu Sparepart</option>
                                    </select>
                                </div>
                            </div>

                            <div class="flex gap-3">
                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition-colors duration-200">Simpan Nota</button>
                                <button type="button" onclick="hideInvoiceForm()" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg transition-colors duration-200">Batal</button>
                            </div>
                        </form>
                    </div>

                    <!-- Invoice List -->
                    <div class="bg-white rounded-lg shadow-md overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. Nota</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pelanggan</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="invoiceList" class="bg-white divide-y divide-gray-200">
                                    <tr>
                                        <td colspan="6" class="px-6 py-8 text-center text-gray-500">Belum ada nota servis</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Inventory Section -->
            <section id="inventory" class="section-content p-8 hidden">
                <div class="fade-in">
                    <div class="flex justify-between items-center mb-8">
                        <h2 class="text-3xl font-bold text-gray-800">Manajemen Inventori</h2>
                        <div class="flex gap-3">
                            <button onclick="showItemForm()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition-colors duration-200 shadow-md">+ Tambah Barang</button>
                            <button onclick="showStockForm()" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition-colors duration-200 shadow-md">📦 Kelola Stok</button>
                        </div>
                    </div>

                    <!-- Item Form -->
                    <div id="itemForm" class="bg-white rounded-lg shadow-md p-6 mb-6 hidden">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Tambah Barang Baru</h3>
                        <form onsubmit="addItem(event)" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="itemName" class="block text-sm font-medium text-gray-700 mb-2">Nama Barang</label>
                                <input type="text" id="itemName" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <label for="itemCategory" class="block text-sm font-medium text-gray-700 mb-2">Kategori</label>
                                <select id="itemCategory" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="Oli">Oli</option>
                                    <option value="Sparepart">Sparepart</option>
                                    <option value="Aksesoris">Aksesoris</option>
                                    <option value="Tools">Tools</option>
                                </select>
                            </div>
                            <div>
                                <label for="itemPrice" class="block text-sm font-medium text-gray-700 mb-2">Harga (Rp)</label>
                                <input type="number" id="itemPrice" required min="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div class="md:col-span-3 flex gap-3">
                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition-colors duration-200">Simpan</button>
                                <button type="button" onclick="hideItemForm()" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg transition-colors duration-200">Batal</button>
                            </div>
                        </form>
                    </div>

                    <!-- Stock Form -->
                    <div id="stockForm" class="bg-white rounded-lg shadow-md p-6 mb-6 hidden">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Kelola Stok Barang</h3>
                        <form onsubmit="updateStock(event)" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <label for="stockItem" class="block text-sm font-medium text-gray-700 mb-2">Pilih Barang</label>
                                <select id="stockItem" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="">Pilih barang...</option>
                                </select>
                            </div>
                            <div>
                                <label for="stockType" class="block text-sm font-medium text-gray-700 mb-2">Jenis Transaksi</label>
                                <select id="stockType" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="masuk">Barang Masuk</option>
                                    <option value="keluar">Barang Keluar</option>
                                </select>
                            </div>
                            <div>
                                <label for="stockQuantity" class="block text-sm font-medium text-gray-700 mb-2">Jumlah</label>
                                <input type="number" id="stockQuantity" required min="1" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <label for="stockDate" class="block text-sm font-medium text-gray-700 mb-2">Tanggal</label>
                                <input type="date" id="stockDate" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div class="md:col-span-4">
                                <label for="stockNote" class="block text-sm font-medium text-gray-700 mb-2">Keterangan</label>
                                <input type="text" id="stockNote" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Keterangan tambahan (opsional)">
                            </div>
                            <div class="md:col-span-4 flex gap-3">
                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition-colors duration-200">Update Stok</button>
                                <button type="button" onclick="hideStockForm()" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg transition-colors duration-200">Batal</button>
                            </div>
                        </form>
                    </div>

                    <!-- Inventory List -->
                    <div class="bg-white rounded-lg shadow-md overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Barang</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stok</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Harga</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="inventoryList" class="bg-white divide-y divide-gray-200">
                                    <tr>
                                        <td colspan="5" class="px-6 py-8 text-center text-gray-500">Belum ada data barang</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Reports Section -->
            <section id="reports" class="section-content p-8 hidden">
                <div class="fade-in">
                    <div class="flex justify-between items-center mb-8">
                        <h2 class="text-3xl font-bold text-gray-800">Laporan</h2>
                        <button onclick="printReport()" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition-colors duration-200 shadow-md">🖨️ Cetak Laporan</button>
                    </div>
                    
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <!-- Sales Report -->
                        <div class="bg-white rounded-lg shadow-md p-6">
                            <h3 class="text-xl font-semibold text-gray-800 mb-4">📊 Laporan Penjualan</h3>
                            <div class="space-y-4">
                                <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                                    <span class="text-gray-600">Hari Ini</span>
                                    <span class="font-semibold text-gray-800" id="todayRevenue">Rp 0</span>
                                </div>
                                <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                                    <span class="text-gray-600">Minggu Ini</span>
                                    <span class="font-semibold text-gray-800" id="weekRevenue">Rp 0</span>
                                </div>
                                <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                                    <span class="text-gray-600">Bulan Ini</span>
                                    <span class="font-semibold text-gray-800" id="monthRevenue">Rp 0</span>
                                </div>
                                <div class="flex justify-between items-center p-3 bg-blue-50 rounded border border-blue-200">
                                    <span class="text-blue-600 font-medium">Total Keseluruhan</span>
                                    <span class="font-bold text-blue-800" id="totalRevenue">Rp 0</span>
                                </div>
                            </div>
                        </div>

                        <!-- Stock Report -->
                        <div class="bg-white rounded-lg shadow-md p-6">
                            <h3 class="text-xl font-semibold text-gray-800 mb-4">📦 Laporan Stok</h3>
                            <div class="space-y-4">
                                <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                                    <span class="text-gray-600">Total Item</span>
                                    <span class="font-semibold text-gray-800" id="reportTotalItems">0</span>
                                </div>
                                <div class="flex justify-between items-center p-3 bg-yellow-50 rounded border border-yellow-200">
                                    <span class="text-yellow-600">Stok Menipis (< 5)</span>
                                    <span class="font-semibold text-yellow-800" id="lowStockItems">0</span>
                                </div>
                                <div class="flex justify-between items-center p-3 bg-red-50 rounded border border-red-200">
                                    <span class="text-red-600">Stok Habis</span>
                                    <span class="font-semibold text-red-800" id="outOfStockItems">0</span>
                                </div>
                            </div>
                            <div id="lowStockList" class="mt-4 space-y-2 hidden">
                                <h4 class="font-medium text-gray-700">Barang Stok Menipis:</h4>
                                <div id="lowStockDetails" class="text-sm text-gray-600"></div>
                            </div>
                        </div>

                        <!-- Recent Transactions -->
                        <div class="bg-white rounded-lg shadow-md p-6 lg:col-span-2">
                            <h3 class="text-xl font-semibold text-gray-800 mb-4">📋 Transaksi Stok Terbaru</h3>
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Barang</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Jenis</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Jumlah</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody id="stockTransactionsList" class="divide-y divide-gray-200">
                                        <tr>
                                            <td colspan="5" class="px-4 py-8 text-center text-gray-500">Belum ada transaksi stok</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- User Management Section -->
            <section id="user-management" class="section-content p-8 hidden">
                <div class="fade-in">
                    <div class="flex justify-between items-center mb-8">
                        <h2 class="text-3xl font-bold text-gray-800">Manajemen User</h2>
                        <button onclick="showUserForm()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition-colors duration-200 shadow-md">+ Tambah User</button>
                    </div>

                    <!-- User Form -->
                    <div id="userForm" class="bg-white rounded-lg shadow-md p-6 mb-6 hidden">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4">Tambah User Baru</h3>
                        <form onsubmit="addUser(event)" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="newUsername" class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                                <input type="text" id="newUsername" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <label for="newPassword" class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                                <input type="password" id="newPassword" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <label for="userRole" class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                                <select id="userRole" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="user">User</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div class="md:col-span-3 flex gap-3">
                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition-colors duration-200">Simpan User</button>
                                <button type="button" onclick="hideUserForm()" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg transition-colors duration-200">Batal</button>
                            </div>
                        </form>
                    </div>

                    <!-- User List -->
                    <div class="bg-white rounded-lg shadow-md overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Username</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal Dibuat</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="userList" class="bg-white divide-y divide-gray-200">
                                    <!-- User rows will be inserted here -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

        </main>
    </div>

    <script src="js/script.js"></script>
