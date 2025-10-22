const API_URL = 'api.php';
let currentEditingCustomerId = null;
let currentUserRole = null;

// Utility function to fetch data from the API
async function fetchData(action, method = 'GET', data = null) {
    let url = `${API_URL}?action=${action}`;
    let options = { method };

    if (method === 'POST' && data) {
        const formData = new URLSearchParams();
        for (const key in data) {
            formData.append(key, data[key]);
        }
        options.body = formData;
    } else if (method === 'GET' && data) {
        url += '&' + new URLSearchParams(data).toString();
    }

    try {
        const response = await fetch(url, options);
        if (!response.ok) {
            if (response.status === 401) {
                window.location.href = 'login.php';
            }
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return await response.json();
    } catch (error) {
        console.error('Fetch error:', error);
        alert('Terjadi kesalahan saat mengambil data: ' + error.message);
        return { status: 'error', message: error.message };
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    initializeSession();
    document.getElementById('invoiceDate').valueAsDate = new Date();
    document.getElementById('stockDate').valueAsDate = new Date();
    
    const addItemBtn = document.getElementById('addItemBtn');
    if (addItemBtn) {
        addItemBtn.addEventListener('click', addItemToServiceList);
    }
    
    setTimeout(() => {
        updateItemSelector();
    }, 1000);
});

async function initializeSession() {
    const result = await fetchData('check_session');
    if (result.status === 'success' && result.loggedIn) {
        currentUserRole = result.role;
        applyRolePermissions();
        loadAllData();
    } else {
        window.location.href = 'login.php';
    }
}

function applyRolePermissions() {
    if (currentUserRole !== 'admin') {
        document.getElementById('inventory-menu').classList.add('hidden');
        document.getElementById('user-management-menu').classList.add('hidden');
    } else {
        document.getElementById('inventory-menu').classList.remove('hidden');
        document.getElementById('user-management-menu').classList.remove('hidden');
    }
}

async function loadAllData() {
    await updateDashboard();
    await updateReports();
    await updateCustomerList();
    await updateInvoiceCustomerOptions();
    await updateRecentActivities();
}

// Navigation
function showSection(sectionName, event) {
    document.querySelectorAll('.section-content').forEach(section => {
        section.classList.add('hidden');
    });
    
    document.querySelectorAll('.nav-btn').forEach(btn => {
        btn.classList.remove('bg-blue-50', 'text-blue-600', 'border-blue-500');
    });
    
    document.getElementById(sectionName).classList.remove('hidden');
    
    let targetButton = event.currentTarget;
    targetButton.classList.add('bg-blue-50', 'text-blue-600', 'border-blue-500');
    
    if (sectionName === 'dashboard') {
        updateDashboard();
        updateRecentActivities();
    } else if (sectionName === 'customers') {
        updateCustomerList();
    } else if (sectionName === 'invoices') {
        updateInvoiceList();
        updateInvoiceCustomerOptions();
    } else if (sectionName === 'inventory' && currentUserRole === 'admin') {
        updateInventoryList();
        updateStockItemOptions();
    } else if (sectionName === 'reports') {
        updateReports();
    } else if (sectionName === 'user-management' && currentUserRole === 'admin') {
        updateUserList();
    }
}

async function logout() {
    const result = await fetchData('logout', 'POST');
    if (result.status === 'success') {
        window.location.href = 'login.php';
    } else {
        alert('Logout failed. Please try again.');
    }
}

// User Management Functions
function showUserForm() {
    document.getElementById('userForm').classList.remove('hidden');
}

function hideUserForm() {
    document.getElementById('userForm').classList.add('hidden');
    document.getElementById('userForm').querySelector('form').reset();
}

async function updateUserList() {
    const tbody = document.getElementById('userList');
    const result = await fetchData('getUsers');
    
    if (result.status === 'success' && result.data.length > 0) {
        tbody.innerHTML = result.data.map(user => `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${user.username}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${user.role}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${new Date(user.created_at).toLocaleDateString('id-ID')}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <button onclick="deleteUser(${user.id})" class="text-red-600 hover:text-red-900">Hapus</button>
                </td>
            </tr>
        `).join('');
    } else {
        tbody.innerHTML = '<tr><td colspan="4" class="px-6 py-8 text-center text-gray-500">Belum ada data user</td></tr>';
    }
}

async function addUser(event) {
    event.preventDefault();
    const username = document.getElementById('newUsername').value;
    const password = document.getElementById('newPassword').value;
    const role = document.getElementById('userRole').value;

    const result = await fetchData('addUser', 'POST', { username, password, role });
    if (result.status === 'success') {
        alert(result.message);
        hideUserForm();
        await updateUserList();
    } else {
        alert(result.message);
    }
}

async function deleteUser(id) {
    if (!confirm('Apakah Anda yakin ingin menghapus user ini?')) return;
    
    const result = await fetchData('deleteUser', 'POST', { id });
    if (result.status === 'success') {
        alert(result.message);
        await updateUserList();
    } else {
        alert(result.message);
    }
}

// Customer Functions
function showCustomerForm() {
    document.getElementById('customerForm').classList.remove('hidden');
    document.getElementById('customerFormTitle').textContent = 'Tambah Pelanggan Baru';
    document.getElementById('customerForm').querySelector('button[type="submit"]').textContent = 'Simpan';
    currentEditingCustomerId = null;
}

function hideCustomerForm() {
    document.getElementById('customerForm').classList.add('hidden');
    document.getElementById('customerForm').querySelector('form').reset();
    currentEditingCustomerId = null;
}

async function saveCustomer(event) {
    event.preventDefault();
    
    const name = document.getElementById('customerName').value;
    const phone = document.getElementById('customerPhone').value;
    const address = document.getElementById('customerAddress').value;
    
    let result;
    if (currentEditingCustomerId) {
        result = await fetchData('updateCustomer', 'POST', { id: currentEditingCustomerId, name, phone, address });
    } else {
        result = await fetchData('addCustomer', 'POST', { name, phone, address });
    }
    
    if (result.status === 'success') {
        alert(result.message);
        hideCustomerForm();
        await updateCustomerList();
        await updateInvoiceCustomerOptions();
        await updateDashboard();
        await updateRecentActivities();
    } else {
        alert(result.message);
    }
}

async function editCustomer(id) {
    const result = await fetchData('getCustomers');
    if (result.status === 'success') {
        const customer = result.data.find(c => c.id == id);
        if (customer) {
            document.getElementById('customerName').value = customer.name;
            document.getElementById('customerPhone').value = customer.phone;
            document.getElementById('customerAddress').value = customer.address;
            document.getElementById('customerFormTitle').textContent = 'Edit Pelanggan';
            document.getElementById('customerForm').querySelector('button[type="submit"]').textContent = 'Update';
            currentEditingCustomerId = id;
            showCustomerForm();
        } else {
            alert('Pelanggan tidak ditemukan.');
        }
    } else {
        alert('Gagal mengambil data pelanggan.');
    }
}

async function updateCustomerList() {
    const tbody = document.getElementById('customerList');
    const result = await fetchData('getCustomers');
    
    if (result.status === 'success' && result.data.length > 0) {
        tbody.innerHTML = result.data.map(customer => `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${customer.name}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${customer.phone}</td>
                <td class="px-6 py-4 text-sm text-gray-500">${customer.address}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <button onclick="editCustomer(${customer.id})" class="text-blue-600 hover:text-blue-900 mr-3">Edit</button>
                    <button onclick="deleteCustomer(${customer.id})" class="text-red-600 hover:text-red-900">Hapus</button>
                </td>
            </tr>
        `).join('');
    } else {
        tbody.innerHTML = '<tr><td colspan="4" class="px-6 py-8 text-center text-gray-500">Belum ada data pelanggan</td></tr>';
    }
}

async function deleteCustomer(id) {
    if (!confirm('Apakah Anda yakin ingin menghapus pelanggan ini?')) return;
    
    const result = await fetchData('deleteCustomer', 'POST', { id });
    
    if (result.status === 'success') {
        alert(result.message);
        await updateCustomerList();
        await updateInvoiceCustomerOptions();
        await updateDashboard();
        await updateRecentActivities();
    } else {
        alert(result.message);
    }
}

async function updateInvoiceCustomerOptions() {
    const select = document.getElementById('invoiceCustomer');
    const result = await fetchData('getCustomers');
    
    if (result.status === 'success' && result.data.length > 0) {
        select.innerHTML = '<option value="">Pilih pelanggan...</option>' +
            result.data.map(customer => `<option value="${customer.id}">${customer.name}</option>`).join('');
    } else {
        select.innerHTML = '<option value="">Pilih pelanggan...</option>';
    }
}

// Invoice Functions
async function showInvoiceForm() {
    document.getElementById('invoiceForm').classList.remove('hidden');
    await updateInvoiceCustomerOptions();
    document.getElementById('invoiceForm').removeAttribute('data-invoice-id');
    document.getElementById('invoiceForm').querySelector('h3').textContent = 'Buat Nota Baru';
    document.getElementById('invoiceForm').querySelector('button[type="submit"]').textContent = 'Simpan Nota';
    
    serviceItems = [];
    renderServiceItems();
    updateTotalAmount();
    await updateItemSelector();
}

function hideInvoiceForm() {
    document.getElementById('invoiceForm').classList.add('hidden');
    document.getElementById('invoiceForm').querySelector('form').reset();
    document.getElementById('invoiceForm').removeAttribute('data-invoice-id');
    document.getElementById('invoiceForm').querySelector('h3').textContent = 'Buat Nota Baru';
    document.getElementById('invoiceForm').querySelector('button[type="submit"]').textContent = 'Simpan Nota';
}

var serviceItems = [];

async function updateItemSelector() {
    const itemSelector = document.getElementById('itemSelector');
    const result = await fetchData('getItems');
    
    if (result.status === 'success' && result.data.length > 0) {
        itemSelector.innerHTML = '<option value="">Tambah barang dari inventori...</option>';
        
        result.data.forEach(item => {
            const option = document.createElement('option');
            option.value = JSON.stringify({
                id: item.id,
                name: item.name,
                price: parseFloat(item.price || 0),
                stock: parseInt(item.stock || 0),
                type: 'inventory'
            });
            option.textContent = `${item.name} (Rp ${parseInt(item.price || 0).toLocaleString('id-ID')}, Stok: ${item.stock})`;
            itemSelector.appendChild(option);
        });
    } else {
        itemSelector.innerHTML = '<option value="">Belum ada barang di inventori</option>';
    }
}

function addItemToServiceList() {
    const itemSelector = document.getElementById('itemSelector');
    const selectedOption = itemSelector.value;
    
    if (!selectedOption) {
        alert('Silakan pilih barang terlebih dahulu');
        return;
    }
    
    const selectedItem = JSON.parse(selectedOption);
    
    const existingItemIndex = serviceItems.findIndex(item => item.id === selectedItem.id && item.type === 'inventory');
    if (existingItemIndex !== -1) {
        serviceItems[existingItemIndex].quantity += 1;
    } else {
        selectedItem.quantity = 1;
        serviceItems.push(selectedItem);
    }
    
    renderServiceItems();
    updateTotalAmount();
    
    itemSelector.value = '';
}

function addServiceCharge() {
    const name = document.getElementById('serviceChargeName').value.trim();
    const price = parseFloat(document.getElementById('serviceChargePrice').value);
    
    if (!name) {
        alert('Nama biaya servis harus diisi');
        return;
    }
    
    if (isNaN(price) || price < 0) {
        alert('Harga harus berupa angka positif');
        return;
    }
    
    const charge = {
        id: 'custom_' + Date.now(),
        name: name,
        price: price,
        quantity: 1,
        type: 'custom'
    };
    
    serviceItems.push(charge);
    
    renderServiceItems();
    updateTotalAmount();
    
    document.getElementById('serviceChargeName').value = '';
    document.getElementById('serviceChargePrice').value = '';
}

function removeItemFromServiceList(itemIndex) {
    try {
        if (itemIndex >= 0 && itemIndex < serviceItems.length) {
            serviceItems.splice(itemIndex, 1);
            renderServiceItems();
            updateTotalAmount();
        }
    } catch (error) {
        console.error('Error removing item:', error);
        alert('Terjadi kesalahan saat menghapus item: ' + error.message);
    }
}

function updateItemQuantity(itemIndex, newQuantity) {
    try {
        if (itemIndex >= 0 && itemIndex < serviceItems.length) {
            const item = serviceItems[itemIndex];
            newQuantity = parseInt(newQuantity);
            
            if (isNaN(newQuantity) || newQuantity <= 0) {
                serviceItems.splice(itemIndex, 1);
            } else {
                item.quantity = newQuantity;
            }
            
            renderServiceItems();
            updateTotalAmount();
        }
    } catch (error) {
        console.error('Error updating quantity:', error);
        alert('Terjadi kesalahan saat mengupdate kuantitas: ' + error.message);
    }
}

function renderServiceItems() {
    const serviceItemsList = document.getElementById('serviceItemsList');
    
    if (serviceItems.length === 0) {
        serviceItemsList.innerHTML = '<p class="text-gray-500 text-center py-4">Belum ada item servis ditambahkan</p>';
        return;
    }
    
    serviceItemsList.innerHTML = serviceItems.map((item, index) => {
        const escapedName = item.name.replace(/"/g, '&quot;').replace(/'/g, '&#x27;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        
        return `
            <div class="flex items-center justify-between p-2 border-b border-gray-100 last:border-b-0">
                <div class="flex-1">
                    <div class="font-medium">${escapedName}</div>
                    ${item.type === 'inventory' ? 
                        `<div class="text-sm text-gray-600">Rp ${parseInt(item.price).toLocaleString('id-ID')} x <input type="number" min="1" value="${item.quantity}" class="w-16 px-2 py-1 border border-gray-300 rounded" onchange="updateItemQuantity(${index}, this.value)"></div>` 
                        : 
                        `<div class="text-sm text-gray-600">Rp ${parseInt(item.price).toLocaleString('id-ID')}</div>`
                    }
                </div>
                <div class="text-right font-semibold">
                    Rp ${(item.price * item.quantity).toLocaleString('id-ID')}
                </div>
                <button type="button" onclick="removeItemFromServiceList(${index})" class="ml-3 text-red-600 hover:text-red-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                </button>
            </div>
        `;
    }).join('');
}

function updateTotalAmount() {
    const total = serviceItems.reduce((sum, item) => {
        return sum + (item.price * item.quantity);
    }, 0);
    
    document.getElementById('totalAmountDisplay').textContent = `Rp ${total.toLocaleString('id-ID')}`;
}

async function processInventoryItems(invoiceId, status = 'Dalam Proses') {
    const shouldUpdateStock = status === 'Selesai';
    
    if (!shouldUpdateStock) {
        return true;
    }
    
    const inventoryItems = serviceItems.filter(item => item.type === 'inventory');
    
    if (inventoryItems.length === 0) return true;
    
    for (const item of inventoryItems) {
        const stockUpdateResult = await fetchData('updateStock', 'POST', {
            itemId: item.id,
            type: 'keluar',
            quantity: item.quantity,
            transactionDate: document.getElementById('invoiceDate').value,
            note: `Pemakaian servis invoice #${invoiceId}`
        });
        
        if (stockUpdateResult.status !== 'success') {
            alert(`Gagal mengupdate stok untuk ${item.name}: ${stockUpdateResult.message}`);
            return false;
        }
    }
    
    return true;
}

async function processInventoryItemsForStatusChange(invoiceId, originalStatus, newStatus) {
    const invoiceDetails = await fetchData('getInvoiceDetails', 'GET', { id: invoiceId });
    
    if (invoiceDetails.status === 'success' && invoiceDetails.data) {
        const description = invoiceDetails.data.description;
        if (description) {
            const inventoryResult = await fetchData('getItems');
            const inventoryItems = {};
            
            if (inventoryResult.status === 'success' && inventoryResult.data) {
                inventoryResult.data.forEach(item => {
                    inventoryItems[item.name.toLowerCase()] = item;
                });
            }
            
            const items = description.split(',').map(item => item.trim()).filter(item => item);
            const itemsToProcess = [];
            
            for (const item of items) {
                const inventoryMatch = item.match(/^(\d+)x\s+(.+)$/);
                
                if (inventoryMatch) {
                    const quantity = parseInt(inventoryMatch[1]);
                    const itemName = inventoryMatch[2].trim();
                    
                    const inventoryItem = inventoryItems[itemName.toLowerCase()];
                    
                    if (inventoryItem) {
                        itemsToProcess.push({
                            id: inventoryItem.id,
                            name: inventoryItem.name,
                            price: parseFloat(inventoryItem.price || 0),
                            quantity: quantity,
                            type: 'inventory'
                        });
                    }
                }
            }
            
            if (originalStatus === 'Selesai' && newStatus !== 'Selesai') {
                for (const item of itemsToProcess) {
                    const stockUpdateResult = await fetchData('updateStock', 'POST', {
                        itemId: item.id,
                        type: 'masuk',
                        quantity: item.quantity,
                        transactionDate: document.getElementById('invoiceDate').value,
                        note: `Pengembalian stok dari invoice #${invoiceId} (status berubah dari Selesai ke ${newStatus})`
                    });
                    
                    if (stockUpdateResult.status !== 'success') {
                        alert(`Gagal mengembalikan stok untuk ${item.name}: ${stockUpdateResult.message}`);
                        return false;
                    }
                }
            } else if (originalStatus !== 'Selesai' && newStatus === 'Selesai') {
                for (const item of itemsToProcess) {
                    const stockUpdateResult = await fetchData('updateStock', 'POST', {
                        itemId: item.id,
                        type: 'keluar',
                        quantity: item.quantity,
                        transactionDate: document.getElementById('invoiceDate').value,
                        note: `Pemakaian servis invoice #${invoiceId} (status berubah ke Selesai)`
                    });
                    
                    if (stockUpdateResult.status !== 'success') {
                        alert(`Gagal mengupdate stok untuk ${item.name}: ${stockUpdateResult.message}`);
                        return false;
                    }
                }
            }
        }
    }
    
    return true;
}

async function parseInvoiceDescription(description, invoiceId) {
    if (!description) return;
    
    const inventoryResult = await fetchData('getItems');
    const inventoryItems = {};
    
    if (inventoryResult.status === 'success' && inventoryResult.data) {
        inventoryResult.data.forEach(item => {
            inventoryItems[item.name.toLowerCase()] = item;
        });
    }
    
    const items = description.split(',').map(item => item.trim()).filter(item => item);
    
    for (const item of items) {
        const inventoryMatch = item.match(/^(\d+)x\s+(.+)$/);
        const customChargeMatch = item.match(/^(.*?)\s+\((\d+)\)$/);
        
        if (inventoryMatch) {
            const quantity = parseInt(inventoryMatch[1]);
            const itemName = inventoryMatch[2].trim();
            
            const inventoryItem = inventoryItems[itemName.toLowerCase()];
            
            if (inventoryItem) {
                serviceItems.push({
                    id: inventoryItem.id,
                    name: inventoryItem.name,
                    price: parseFloat(inventoryItem.price || 0),
                    quantity: quantity,
                    stock: parseInt(inventoryItem.stock || 0),
                    type: 'inventory'
                });
            } else {
                serviceItems.push({
                    id: 'custom_' + Date.now() + '_' + serviceItems.length,
                    name: itemName,
                    price: 0,
                    quantity: quantity,
                    type: 'custom'
                });
            }
        } else if(customChargeMatch) {
            const name = customChargeMatch[1].trim();
            const price = parseFloat(customChargeMatch[2]);
            serviceItems.push({
                id: 'custom_' + Date.now() + '_' + serviceItems.length,
                name: name,
                price: price,
                quantity: 1,
                type: 'custom'
            });
        } else {
            const matchedItem = Object.values(inventoryItems).find(invItem => 
                invItem.name.toLowerCase() === item.toLowerCase()
            );
            
            if (matchedItem) {
                serviceItems.push({
                    id: matchedItem.id,
                    name: matchedItem.name,
                    price: parseFloat(matchedItem.price || 0),
                    quantity: 1,
                    stock: parseInt(matchedItem.stock || 0),
                    type: 'inventory'
                });
            } else {
                serviceItems.push({
                    id: 'custom_' + Date.now() + '_' + serviceItems.length,
                    name: item,
                    price: 0,
                    quantity: 1,
                    type: 'custom'
                });
            }
        }
    }
}

function getCombinedDescription() {
    if (serviceItems.length === 0) return '';
    
    return serviceItems.map(item => {
        if (item.type === 'inventory') {
            return `${item.quantity}x ${item.name}`;
        } else {
            return `${item.name} (${item.price})`;
        }
    }).join(', ');
}

async function addInvoice(event) {
    event.preventDefault();
    
    const customerId = document.getElementById('invoiceCustomer').value;
    const date = document.getElementById('invoiceDate').value;
    const description = getCombinedDescription();
    const amount = serviceItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const status = document.getElementById('invoiceStatus').value;
    
    const invoiceForm = document.getElementById('invoiceForm');
    const invoiceId = invoiceForm.getAttribute('data-invoice-id');
    
    if (!invoiceId && serviceItems.some(item => item.type === 'inventory')) {
        const result = await fetchData('addInvoice', 'POST', { 
            customerId, 
            invoiceDate: date, 
            description, 
            amount, 
            status 
        });
        
        if (result.status === 'success' && result.id) {
            const stockUpdateSuccess = await processInventoryItems(result.id, status);
            
            if (!stockUpdateSuccess) {
                alert('Catatan: Invoice berhasil dibuat tetapi gagal mengupdate stok barang.');
            } else {
                alert(result.message);
            }
            
            hideInvoiceForm();
            await updateInvoiceList();
            await updateDashboard();
            await updateReports();
            await updateRecentActivities();
            serviceItems = [];
            renderServiceItems();
            updateTotalAmount();
        } else {
            alert(result.message || 'Gagal membuat invoice');
        }
    } else {
        let result;
        if (invoiceId) {
            result = await fetchData('updateInvoice', 'POST', { 
                id: invoiceId, 
                customerId, 
                invoiceDate: date, 
                description, 
                amount, 
                status 
            });
        } else {
            result = await fetchData('addInvoice', 'POST', { customerId, invoiceDate: date, description, amount, status });
        }
        
        if (result.status === 'success') {
            if (invoiceId) {
                const originalStatus = document.getElementById('invoiceForm').getAttribute('data-original-status');
                
                if (serviceItems.some(item => item.type === 'inventory')) {
                    if (originalStatus === 'Selesai' && status !== 'Selesai') {
                        const stockUpdateSuccess = await processInventoryItemsForStatusChange(invoiceId, originalStatus, status);
                        
                        if (!stockUpdateSuccess) {
                            alert('Catatan: Status invoice berhasil diupdate tetapi gagal mengupdate stok barang.');
                        }
                    } 
                    else if (originalStatus !== 'Selesai' && status === 'Selesai') {
                        const stockUpdateSuccess = await processInventoryItemsForStatusChange(invoiceId, originalStatus, status);
                        
                        if (!stockUpdateSuccess) {
                            alert('Catatan: Status invoice berhasil diupdate tetapi gagal mengupdate stok barang.');
                        }
                    }
                }
            }
            
            alert(result.message);
            hideInvoiceForm();
            await updateInvoiceList();
            await updateDashboard();
            await updateReports();
            await updateRecentActivities();
            if (!invoiceId) {
                serviceItems = [];
                renderServiceItems();
                updateTotalAmount();
            }
        } else {
            alert(result.message);
        }
    }
}

async function updateInvoiceList() {
    const tbody = document.getElementById('invoiceList');
    const result = await fetchData('getInvoices');
    
    if (result.status === 'success' && result.data.length > 0) {
        tbody.innerHTML = result.data.map(invoice => `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${invoice.invoice_number}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${invoice.customer_name}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${new Date(invoice.invoice_date).toLocaleDateString('id-ID')}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">Rp ${parseInt(invoice.amount || 0).toLocaleString('id-ID')}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${getStatusColor(invoice.status)}">
                        ${invoice.status}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <button onclick="editInvoice(${invoice.id})" class="text-blue-600 hover:text-blue-900 mr-3">Edit</button>
                    <button onclick="printInvoice(${invoice.id})" class="text-green-600 hover:text-green-900 mr-3">Cetak</button>
                    <button onclick="deleteInvoice(${invoice.id})" class="text-red-600 hover:text-red-900">Hapus</button>
                </td>
            </tr>
        `).join('');
    } else {
        tbody.innerHTML = '<tr><td colspan="6" class="px-6 py-8 text-center text-gray-500">Belum ada nota servis</td></tr>';
    }
}

function getStatusColor(status) {
    switch(status) {
        case 'Selesai': return 'bg-green-100 text-green-800';
        case 'Dalam Proses': return 'bg-yellow-100 text-yellow-800';
        case 'Menunggu Sparepart': return 'bg-red-100 text-red-800';
        default: return 'bg-gray-100 text-gray-800';
    }
}

async function deleteInvoice(id) {
    if (!confirm('Apakah Anda yakin ingin menghapus nota ini?')) return;
    
    const result = await fetchData('deleteInvoice', 'POST', { id });
    
    if (result.status === 'success') {
        alert(result.message);
        await updateInvoiceList();
        await updateDashboard();
        await updateReports();
        await updateRecentActivities();
    } else {
        alert(result.message);
    }
}

async function editInvoice(id) {
    const result = await fetchData('getInvoiceDetails', 'GET', { id });
    if (result.status === 'success' && result.data) {
        const invoice = result.data;
        if (invoice) {
            document.getElementById('invoiceCustomer').value = invoice.customer_id;
            document.getElementById('invoiceDate').value = invoice.invoice_date;
            document.getElementById('invoiceStatus').value = invoice.status;
            
            document.getElementById('invoiceForm').classList.remove('hidden');
            document.getElementById('invoiceForm').querySelector('h3').textContent = 'Edit Nota Servis';
            document.getElementById('invoiceForm').querySelector('button[type="submit"]').textContent = 'Update Nota';
            
            const invoiceForm = document.getElementById('invoiceForm');
            invoiceForm.setAttribute('data-invoice-id', invoice.id);
            invoiceForm.setAttribute('data-original-status', invoice.status);
            
            serviceItems = [];
            await updateItemSelector();
            
            await parseInvoiceDescription(invoice.description, invoice.id);

            const parsedTotal = serviceItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const invoiceTotal = parseFloat(invoice.amount);
            const priceDifference = invoiceTotal - parsedTotal;

            const zeroPriceCustomCharges = serviceItems.filter(item => item.type === 'custom' && item.price === 0);

            if (priceDifference > 0 && zeroPriceCustomCharges.length === 1) {
                zeroPriceCustomCharges[0].price = priceDifference;
            }
            
            renderServiceItems();
            updateTotalAmount();
        } else {
            alert('Nota tidak ditemukan.');
        }
    } else {
        alert('Gagal mengambil detail nota.');
    }
}

// Add event listeners for the service charge buttons after the document loads
document.addEventListener('DOMContentLoaded', function() {
    const addItemBtn = document.getElementById('addItemBtn');
    const addServiceChargeBtn = document.getElementById('addServiceChargeBtn');
    
    if (addItemBtn) {
        addItemBtn.addEventListener('click', addItemToServiceList);
    }
    
    if (addServiceChargeBtn) {
        addServiceChargeBtn.addEventListener('click', addServiceCharge);
        
        document.getElementById('serviceChargePrice').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                addServiceCharge();
            }
        });
    }
    
    setTimeout(() => {
        updateItemSelector();
    }, 1000);
});

async function generatePrintableItems(description, totalAmount) {
    let serviceItems = [];
    const inventoryResult = await fetchData('getItems');
    const inventoryItems = {};
    if (inventoryResult.status === 'success' && inventoryResult.data) {
        inventoryResult.data.forEach(item => {
            inventoryItems[item.name.toLowerCase()] = item;
        });
    }

    const items = description.split(',').map(item => item.trim()).filter(item => item);

    for (const item of items) {
        const inventoryMatch = item.match(/^(\d+)x\s+(.+)$/);
        const customChargeMatch = item.match(/^(.*?)\s+\((\d+)\)$/);

        if (inventoryMatch) {
            const quantity = parseInt(inventoryMatch[1]);
            const itemName = inventoryMatch[2].trim();
            const inventoryItem = inventoryItems[itemName.toLowerCase()];
            if (inventoryItem) {
                serviceItems.push({
                    name: `${quantity}x ${itemName}`,
                    price: parseFloat(inventoryItem.price || 0) * quantity,
                });
            } else {
                serviceItems.push({ name: `${quantity}x ${itemName}`, price: 0 });
            }
        } else if (customChargeMatch) {
            const name = customChargeMatch[1].trim();
            const price = parseFloat(customChargeMatch[2]);
            serviceItems.push({ name, price });
        } else {
            serviceItems.push({ name: item, price: 0, isOldCustom: true });
        }
    }

    const parsedTotal = serviceItems.reduce((sum, item) => sum + item.price, 0);
    const priceDifference = parseFloat(totalAmount) - parsedTotal;

    const zeroPriceCustomCharges = serviceItems.filter(item => item.isOldCustom);
    if (priceDifference > 0 && zeroPriceCustomCharges.length === 1) {
        zeroPriceCustomCharges[0].price = priceDifference;
    }

    let itemsHtml = '<table style="width: 100%; border-collapse: collapse;">';
    for (const item of serviceItems) {
        itemsHtml += `
            <tr>
                <td style="padding: 8px; border-bottom: 1px solid #eee;">${item.name}</td>
                <td style="padding: 8px; border-bottom: 1px solid #eee; text-align: right;">Rp ${item.price.toLocaleString('id-ID')}</td>
            </tr>
        `;
    }
    itemsHtml += '</table>';
    return itemsHtml;
}

async function printInvoice(id) {
    const result = await fetchData('getInvoiceDetails', 'GET', { id });

    if (result.status === 'success' && result.data) {
        const invoice = result.data;
        const itemsHtml = await generatePrintableItems(invoice.description, invoice.amount);

        const printContent = `
            <div style="font-family: sans-serif; padding: 20px; max-width: 800px; margin: auto; border: 1px solid #eee; box-shadow: 0 0 10px rgba(0,0,0,.1);">
                <h2 style="text-align: center; color: #333; margin-bottom: 20px;">NOTA SERVIS</h2>
                <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
                
                <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
                    <div>
                        <p><strong>No. Nota:</strong> ${invoice.invoice_number}</p>
                        <p><strong>Tanggal:</strong> ${new Date(invoice.invoice_date).toLocaleDateString('id-ID')}</p>
                        <p><strong>Status:</strong> ${invoice.status}</p>
                    </div>
                    <div>
                        <p><strong>Pelanggan:</strong> ${invoice.customer_name}</p>
                        <p><strong>Telepon:</strong> ${invoice.customer_phone}</p>
                        <p><strong>Alamat:</strong> ${invoice.customer_address}</p>
                    </div>
                </div>

                <div style="margin-bottom: 20px;">
                    <h3 style="color: #555; margin-top: 0; border-bottom: 1px solid #ccc; padding-bottom: 5px;">Detail Servis:</h3>
                    ${itemsHtml}
                </div>

                <div style="text-align: right; margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
                    <p style="font-size: 1.3em; font-weight: bold; color: #333;">Total Biaya: Rp ${parseInt(invoice.amount || 0).toLocaleString('id-ID')}</p>
                </div>

                <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
                <p style="text-align: center; font-size: 0.9em; color: #777; margin-top: 20px;">Terima kasih atas kepercayaan Anda.</p>
            </div>
        `;

        const printWindow = window.open('', '_blank');
        printWindow.document.write(printContent);
        printWindow.document.close();
        printWindow.print();
    } else {
        alert('Gagal mengambil detail nota.');
    }
}

// Inventory Functions
function showItemForm() {
    document.getElementById('itemForm').classList.remove('hidden');
}

function hideItemForm() {
    document.getElementById('itemForm').classList.add('hidden');
    document.getElementById('itemForm').querySelector('form').reset();
}

function showStockForm() {
    document.getElementById('stockForm').classList.remove('hidden');
    updateStockItemOptions();
}

function hideStockForm() {
    document.getElementById('stockForm').classList.add('hidden');
    document.getElementById('stockForm').querySelector('form').reset();
}

async function addItem(event) {
    event.preventDefault();
    
    const name = document.getElementById('itemName').value;
    const category = document.getElementById('itemCategory').value;
    const price = document.getElementById('itemPrice').value;
    
    const result = await fetchData('addItem', 'POST', { name, category, price });
    
    if (result.status === 'success') {
        alert(result.message);
        hideItemForm();
        await updateInventoryList();
        await updateStockItemOptions();
        await updateDashboard();
        await updateRecentActivities();
    } else {
        alert(result.message);
    }
}

async function updateStockItemOptions() {
    const select = document.getElementById('stockItem');
    const result = await fetchData('getItems');
    
    if (result.status === 'success' && result.data.length > 0) {
        select.innerHTML = '<option value="">Pilih barang...</option>' +
            result.data.map(item => `<option value="${item.id}">${item.name} (Stok: ${item.stock})</option>`).join('');
    } else {
        select.innerHTML = '<option value="">Pilih barang...</option>';
    }
}

async function updateStock(event) {
    event.preventDefault();
    
    const itemId = document.getElementById('stockItem').value;
    const type = document.getElementById('stockType').value;
    const quantity = document.getElementById('stockQuantity').value;
    const transactionDate = document.getElementById('stockDate').value;
    const note = document.getElementById('stockNote').value;
    
    const result = await fetchData('updateStock', 'POST', { itemId, type, quantity, transactionDate, note });
    
    if (result.status === 'success') {
        alert(result.message);
        hideStockForm();
        await updateInventoryList();
        await updateStockItemOptions();
        await updateReports();
        await updateRecentActivities();
    } else {
        alert(result.message);
    }
}

async function updateInventoryList() {
    const tbody = document.getElementById('inventoryList');
    const result = await fetchData('getItems');
    
    if (result.status === 'success' && result.data.length > 0) {
        tbody.innerHTML = result.data.map(item => `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${item.name}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${item.category}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    <span class="px-2 py-1 text-xs rounded-full ${item.stock == 0 ? 'bg-red-100 text-red-800' : item.stock < 5 ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'}">
                        ${item.stock}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">Rp ${parseInt(item.price || 0).toLocaleString('id-ID')}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <button onclick="deleteItem(${item.id})" class="text-red-600 hover:text-red-900">Hapus</button>
                </td>
            </tr>
        `).join('');
    } else {
        tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-8 text-center text-gray-500">Belum ada data barang</td></tr>';
    }
}

async function deleteItem(id) {
    if (!confirm('Apakah Anda yakin ingin menghapus barang ini? Semua transaksi terkait juga akan dihapus.')) return;
    
    const result = await fetchData('deleteItem', 'POST', { id });
    
    if (result.status === 'success') {
        alert(result.message);
        await updateInventoryList();
        await updateStockItemOptions();
        await updateDashboard();
        await updateReports();
        await updateRecentActivities();
    } else {
        alert(result.message);
    }
}

// Dashboard Functions
async function updateDashboard() {
    const result = await fetchData('getDashboardData');
    if (result.status === 'success') {
        document.getElementById('totalCustomers').textContent = result.data.totalCustomers;
        document.getElementById('monthlyInvoices').textContent = result.data.monthlyInvoices;
        document.getElementById('totalItems').textContent = result.data.totalItems;
        document.getElementById('monthlyRevenue').textContent = `Rp ${parseInt(result.data.monthlyRevenue || 0).toLocaleString('id-ID')}`;
    }
}

async function updateRecentActivities() {
    const activitiesDiv = document.getElementById('recentActivities');
    const result = await fetchData('getRecentActivities');

    if (result.status === 'success' && result.data.length > 0) {
        activitiesDiv.innerHTML = result.data.map(activity => `
            <div class="flex items-center p-3 bg-gray-50 rounded-lg">
                <div class="text-blue-500 mr-3">•</div>
                <div class="flex-1">
                    <p class="text-sm text-gray-800">${activity.description}</p>
                    <p class="text-xs text-gray-500">${new Date(activity.created_at).toLocaleString('id-ID')}</p>
                </div>
            </div>
        `).join('');
    } else {
        activitiesDiv.innerHTML = '<p class="text-gray-500 text-center py-8">Belum ada aktivitas</p>';
    }
}

// Reports Functions
async function updateReports() {
    const result = await fetchData('getReportsData');
    if (result.status === 'success') {
        // Sales Report
        document.getElementById('todayRevenue').textContent = `Rp ${parseInt(result.data.salesReport.todayRevenue || 0).toLocaleString('id-ID')}`;
        document.getElementById('weekRevenue').textContent = `Rp ${parseInt(result.data.salesReport.weekRevenue || 0).toLocaleString('id-ID')}`;
        document.getElementById('monthRevenue').textContent = `Rp ${parseInt(result.data.salesReport.monthRevenue || 0).toLocaleString('id-ID')}`;
        document.getElementById('totalRevenue').textContent = `Rp ${parseInt(result.data.salesReport.totalRevenue || 0).toLocaleString('id-ID')}`;
                // Stock Report
                document.getElementById('reportTotalItems').textContent = result.data.stockReport.totalItems;
                document.getElementById('lowStockItems').textContent = result.data.stockReport.lowStockItemsCount;
                document.getElementById('outOfStockItems').textContent = result.data.stockReport.outOfStockItemsCount;
                
                const lowStockList = document.getElementById('lowStockList');
                const lowStockDetails = document.getElementById('lowStockDetails');
                
                if (result.data.stockReport.lowStockItems.length > 0) {
                    lowStockList.classList.remove('hidden');
                    lowStockDetails.innerHTML = result.data.stockReport.lowStockItems.map(item => 
                        `<div class="flex justify-between"><span>${item.name}</span><span class="text-yellow-600">${item.stock} unit</span></div>`
                    ).join('');
                } else {
                    lowStockList.classList.add('hidden');
                }
                
                // Stock transactions
                updateStockTransactionsList(result.data.recentStockTransactions);
            }
        }

        async function updateStockTransactionsList(transactions = null) {
            const tbody = document.getElementById('stockTransactionsList');
            let dataToRender = transactions;

            if (!dataToRender) {
                const result = await fetchData('getReportsData');
                if (result.status === 'success' && result.data && result.data.recentStockTransactions) {
                    dataToRender = result.data.recentStockTransactions;
                } else {
                    tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Belum ada transaksi stok</td></tr>';
                    return;
                }
            }
            
            if (dataToRender.length > 0) {
                tbody.innerHTML = dataToRender.map(transaction => `
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-500">${new Date(transaction.transaction_date).toLocaleDateString('id-ID')}</td>
                        <td class="px-4 py-2 whitespace-nowrap text-sm font-medium text-gray-900">${transaction.item_name}</td>
                        <td class="px-4 py-2 whitespace-nowrap text-sm">
                            <span class="px-2 py-1 text-xs rounded-full ${transaction.type === 'masuk' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">
                                ${transaction.type === 'masuk' ? 'Masuk' : 'Keluar'}
                            </span>
                        </td>
                        <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-500">${transaction.quantity}</td>
                        <td class="px-4 py-2 text-sm text-gray-500">${transaction.note || '-'}</td>
                    </tr>
                `).join('');
            } else {
                tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Belum ada transaksi stok</td></tr>';
            }
        }

        // Reports Functions
        async function printReport() {
            try {
                // Get the latest report data
                const result = await fetchData('getReportsData');
                
                if (result.status === 'success') {
                    const reportData = result.data;
                    const salesReport = reportData.salesReport;
                    const stockReport = reportData.stockReport;
                    // Initialize recentStockTransactions with a default empty array if not present
                    const recentStockTransactions = reportData.recentStockTransactions || [];
                    
                    const currentDate = new Date().toLocaleDateString('id-ID');
                    
                    const printContent = `
                        <div style="font-family: sans-serif; padding: 20px; max-width: 800px; margin: auto; border: 1px solid #eee; box-shadow: 0 0 10px rgba(0,0,0,.1);">
                            <h2 style="text-align: center; color: #333; margin-top: 0; border-bottom: 2px solid #4f46e5; padding-bottom: 10px;">LAPORAN SISTEM BENGKEL</h2>
                            <p style="text-align: center; color: #666; margin-top: 5px;">Tanggal Cetak: ${currentDate}</p>
                            
                            <div style="margin: 20px 0;">
                                <h3 style="color: #4f46e5; border-bottom: 1px solid #eee; padding-bottom: 5px;">📊 Laporan Penjualan</h3>
                                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-top: 15px;">
                                    <div style="background-color: #f8fafc; padding: 10px; border-radius: 5px; border-left: 4px solid #94a3b8;">
                                        <p style="margin: 0; font-weight: bold;">Hari Ini</p>
                                        <p style="margin: 5px 0 0 0; color: #374151;">Rp ${parseInt(salesReport.todayRevenue || 0).toLocaleString('id-ID')}</p>
                                    </div>
                                    <div style="background-color: #f8fafc; padding: 10px; border-radius: 5px; border-left: 4px solid #94a3b8;">
                                        <p style="margin: 0; font-weight: bold;">Minggu Ini</p>
                                        <p style="margin: 5px 0 0 0; color: #374151;">Rp ${parseInt(salesReport.weekRevenue || 0).toLocaleString('id-ID')}</p>
                                    </div>
                                    <div style="background-color: #f8fafc; padding: 10px; border-radius: 5px; border-left: 4px solid #94a3b8;">
                                        <p style="margin: 0; font-weight: bold;">Bulan Ini</p>
                                        <p style="margin: 5px 0 0 0; color: #374151;">Rp ${parseInt(salesReport.monthRevenue || 0).toLocaleString('id-ID')}</p>
                                    </div>
                                    <div style="background-color: #dbeafe; padding: 10px; border-radius: 5px; border-left: 4px solid #3b82f6;">
                                        <p style="margin: 0; font-weight: bold;">Total Keseluruhan</p>
                                        <p style="margin: 5px 0 0 0; color: #1d4ed8;">Rp ${parseInt(salesReport.totalRevenue || 0).toLocaleString('id-ID')}</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div style="margin: 30px 0;">
                                <h3 style="color: #4f46e5; border-bottom: 1px solid #eee; padding-bottom: 5px;">📦 Laporan Stok</h3>
                                <div style="margin-top: 15px;">
                                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
                                        <div style="background-color: #f8fafc; padding: 10px; border-radius: 5px; border-left: 4px solid #94a3b8;">
                                            <p style="margin: 0; font-weight: bold;">Total Item</p>
                                            <p style="margin: 5px 0 0 0; color: #374151;">${stockReport.totalItems}</p>
                                        </div>
                                        <div style="background-color: #fef3c7; padding: 10px; border-radius: 5px; border-left: 4px solid #f59e0b;">
                                            <p style="margin: 0; font-weight: bold;">Stok Menipis</p>
                                            <p style="margin: 5px 0 0 0; color: #d97706;">${stockReport.lowStockItemsCount}</p>
                                        </div>
                                        <div style="background-color: #fee2e2; padding: 10px; border-radius: 5px; border-left: 4px solid #ef4444;">
                                            <p style="margin: 0; font-weight: bold;">Stok Habis</p>
                                            <p style="margin: 5px 0 0 0; color: #dc2626;">${stockReport.outOfStockItemsCount}</p>
                                        </div>
                                    </div>
                                    
                                    ${stockReport.lowStockItems && stockReport.lowStockItems.length > 0 ? `
                                    <div style="margin-top: 20px;">
                                        <h4 style="font-weight: bold; color: #374151;">Barang Stok Menipis:</h4>
                                        <div style="margin-top: 10px;">
                                            ${stockReport.lowStockItems.map(item => 
                                                `<div style="display: flex; justify-content: space-between; padding: 5px 0; border-bottom: 1px solid #f1f5f9;">
                                                    <span>${item.name}</span>
                                                    <span style="color: #f59e0b; font-weight: bold;">${item.stock} unit</span>
                                                </div>`
                                            ).join('')}
                                        </div>
                                    </div>
                                    ` : ''}
                                </div>
                            </div>
                            
                            <div style="margin: 30px 0;">
                                <h3 style="color: #4f46e5; border-bottom: 1px solid #eee; padding-bottom: 5px;">📋 Transaksi Stok Terbaru</h3>
                                <div style="margin-top: 15px; overflow-x: auto;">
                                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                                        <thead>
                                            <tr style="background-color: #f1f5f9;">
                                                <th style="padding: 8px; text-align: left; border: 1px solid #cbd5e1;">Tanggal</th>
                                                <th style="padding: 8px; text-align: left; border: 1px solid #cbd5e1;">Barang</th>
                                                <th style="padding: 8px; text-align: left; border: 1px solid #cbd5e1;">Jenis</th>
                                                <th style="padding: 8px; text-align: left; border: 1px solid #cbd5e1;">Jumlah</th>
                                                <th style="padding: 8px; text-align: left; border: 1px solid #cbd5e1;">Keterangan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            ${Array.isArray(recentStockTransactions) && recentStockTransactions.length > 0 ? 
                                                recentStockTransactions.map(transaction => 
                                                    `<tr>
                                                        <td style="padding: 8px; border: 1px solid #cbd5e1;">${new Date(transaction.transaction_date).toLocaleDateString('id-ID')}</td>
                                                        <td style="padding: 8px; border: 1px solid #cbd5e1;">${transaction.item_name || transaction.name || 'N/A'}</td>
                                                        <td style="padding: 8px; border: 1px solid #cbd5e1;">
                                                            <span style="padding: 2px 8px; border-radius: 12px; font-size: 0.8em; background-color: ${transaction.type === 'masuk' ? '#dcfce7' : '#fee2e2'}; color: ${transaction.type === 'masuk' ? '#16a34a' : '#dc2626'};">
                                                                ${transaction.type === 'masuk' ? 'Masuk' : 'Keluar'}
                                                            </span>
                                                        </td>
                                                        <td style="padding: 8px; border: 1px solid #cbd5e1;">${transaction.quantity || 0}</td>
                                                        <td style="padding: 8px; border: 1px solid #cbd5e1;">${transaction.note || '-'}</td>
                                                    </tr>`
                                                ).join('') 
                                                : 
                                                `<tr><td colspan="5" style="padding: 15px; text-align: center; border: 1px solid #cbd5e1; color: #64748b;">Belum ada transaksi stok</td></tr>`
                                            }
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            
                            <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; text-align: center; color: #666; font-size: 0.9em;">
                                <p>Laporan ini dicetak dari Sistem Manajemen Bengkel</p>
                                <p>Terima kasih atas kepercayaan Anda.</p>
                            </div>
                        </div>
                    `;

                    const printWindow = window.open('', '_blank');
                    printWindow.document.write(`
                        <html>
                            <head>
                                <title>Laporan Sistem Bengkel</title>
                                <style>
                                    @media print {
                                        body { -webkit-print-color-adjust: exact; color-adjust: exact; }
                                    }
                                </style>
                            </head>
                            <body>${printContent}</body>
                        </html>
                    `);
                    printWindow.document.close();
                    printWindow.print();
                } else {
                    alert('Gagal mengambil data laporan: ' + result.message);
                }
            } catch (error) {
                console.error('Error in printReport:', error);
                alert('Terjadi kesalahan saat mencetak laporan: ' + error.message);
            }
        }

        // Initialize dashboard as default view
        showSection('dashboard');