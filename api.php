<?php
session_start();

// Disable error display to prevent HTML output that interferes with JSON response
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json');
require_once 'db_connect.php';

$response = [];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// --- Authentication & Authorization Check ---
$public_actions = ['login', 'check_session'];
if (!in_array($action, $public_actions)) {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401); // Unauthorized
        echo json_encode(['status' => 'error', 'message' => 'Authentication required.']);
        exit();
    }

    $admin_only_actions = ['addItem', 'updateStock', 'deleteItem', 'getUsers', 'addUser', 'deleteUser'];
    if (in_array($action, $admin_only_actions) && $_SESSION['role'] !== 'admin') {
        http_response_code(403); // Forbidden
        echo json_encode(['status' => 'error', 'message' => 'You do not have permission to perform this action.']);
        exit();
    }
}

switch ($action) {
    // --- Authentication Actions ---
    case 'login':
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        if (!empty($username) && !empty($password)) {
            $stmt = $mysqli->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($user = $result->fetch_assoc()) {
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $response = ['status' => 'success', 'message' => 'Login successful.'];
                } else {
                    $response = ['status' => 'error', 'message' => 'Invalid username or password.'];
                }
            } else {
                $response = ['status' => 'error', 'message' => 'Invalid username or password.'];
            }
            $stmt->close();
        } else {
            $response = ['status' => 'error', 'message' => 'Username and password are required.'];
        }
        break;

    case 'logout':
        session_destroy();
        $response = ['status' => 'success', 'message' => 'Logout successful.'];
        break;

    case 'check_session':
        if (isset($_SESSION['user_id'])) {
            $response = ['status' => 'success', 'loggedIn' => true, 'username' => $_SESSION['username'], 'role' => $_SESSION['role']];
        } else {
            $response = ['status' => 'success', 'loggedIn' => false];
        }
        break;

    // --- User Management (Admin Only) ---
    case 'getUsers':
        $result = $mysqli->query("SELECT id, username, role, created_at FROM users ORDER BY created_at DESC");
        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        $response = ['status' => 'success', 'data' => $users];
        break;

    case 'addUser':
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'user';

        if (!empty($username) && !empty($password) && in_array($role, ['admin', 'user'])) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $mysqli->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $hashed_password, $role);
            if ($stmt->execute()) {
                $response = ['status' => 'success', 'message' => 'User added successfully.'];
            } else {
                $response = ['status' => 'error', 'message' => 'Failed to add user: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $response = ['status' => 'error', 'message' => 'Invalid user data provided.'];
        }
        break;

    case 'deleteUser':
        $id = $_POST['id'] ?? '';
        if (!empty($id) && is_numeric($id)) {
            // Prevent admin from deleting themselves
            if ($id == $_SESSION['user_id']) {
                $response = ['status' => 'error', 'message' => 'Cannot delete the currently logged-in user.'];
            } else {
                $stmt = $mysqli->prepare("DELETE FROM users WHERE id = ?");
                $stmt->bind_param("i", $id);
                if ($stmt->execute()) {
                    $response = ['status' => 'success', 'message' => 'User deleted successfully.'];
                } else {
                    $response = ['status' => 'error', 'message' => 'Failed to delete user: ' . $stmt->error];
                }
                $stmt->close();
            }
        } else {
            $response = ['status' => 'error', 'message' => 'Invalid user ID.'];
        }
        break;

    // Customer Actions
    case 'addCustomer':
        $name = $_POST['name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';

        if (!empty($name)) {
            $stmt = $mysqli->prepare("INSERT INTO customers (name, phone, address) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $name, $phone, $address);
            if ($stmt->execute()) {
                $response = ['status' => 'success', 'message' => 'Customer added successfully', 'id' => $stmt->insert_id];
            } else {
                $response = ['status' => 'error', 'message' => 'Failed to add customer: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $response = ['status' => 'error', 'message' => 'Customer name cannot be empty'];
        }
        break;

    case 'getCustomers':
        $result = $mysqli->query("SELECT * FROM customers ORDER BY created_at DESC");
        $customers = [];
        while ($row = $result->fetch_assoc()) {
            $customers[] = $row;
        }
        $response = ['status' => 'success', 'data' => $customers];
        break;

    case 'deleteCustomer':
        $id = $_POST['id'] ?? '';
        if (!empty($id)) {
            $stmt = $mysqli->prepare("DELETE FROM customers WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $response = ['status' => 'success', 'message' => 'Customer deleted successfully'];
            } else {
                $response = ['status' => 'error', 'message' => 'Failed to delete customer: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $response = ['status' => 'error', 'message' => 'Customer ID cannot be empty'];
        }
        break;

    case 'updateCustomer':
        $id = $_POST['id'] ?? '';
        $name = $_POST['name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';

        if (!empty($id) && !empty($name)) {
            $stmt = $mysqli->prepare("UPDATE customers SET name = ?, phone = ?, address = ? WHERE id = ?");
            $stmt->bind_param("sssi", $name, $phone, $address, $id);
            if ($stmt->execute()) {
                $response = ['status' => 'success', 'message' => 'Customer updated successfully'];
            } else {
                $response = ['status' => 'error', 'message' => 'Failed to update customer: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $response = ['status' => 'error', 'message' => 'Customer ID and name cannot be empty'];
        }
        break;

    case 'getInvoiceDetails':
        $id = $_GET['id'] ?? '';
        if (!empty($id) && is_numeric($id)) {
            $stmt = $mysqli->prepare("SELECT i.*, c.name as customer_name, c.phone as customer_phone, c.address as customer_address FROM invoices i JOIN customers c ON i.customer_id = c.id WHERE i.id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $invoiceDetails = $result->fetch_assoc();
                $response = ['status' => 'success', 'data' => $invoiceDetails];
            } else {
                $response = ['status' => 'error', 'message' => 'Invoice not found'];
            }
            $stmt->close();
        } else {
            $response = ['status' => 'error', 'message' => 'Invoice ID cannot be empty'];
        }
        break;

    // Inventory Actions
    case 'addItem':
        $name = $_POST['name'] ?? '';
        $category = $_POST['category'] ?? '';
        $price = $_POST['price'] ?? 0;

        if (!empty($name) && $price >= 0) {
            $stmt = $mysqli->prepare("INSERT INTO inventory_items (name, category, price) VALUES (?, ?, ?)");
            $stmt->bind_param("ssd", $name, $category, $price);
            if ($stmt->execute()) {
                $response = ['status' => 'success', 'message' => 'Item added successfully', 'id' => $stmt->insert_id];
            } else {
                $response = ['status' => 'error', 'message' => 'Failed to add item: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $response = ['status' => 'error', 'message' => 'Item name cannot be empty and price must be non-negative'];
        }
        break;

    case 'getItems':
        $result = $mysqli->query("SELECT * FROM inventory_items ORDER BY created_at DESC");
        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
        $response = ['status' => 'success', 'data' => $items];
        break;

    case 'updateStock':
        try {
            $itemId = $_POST['itemId'] ?? '';
            $type = $_POST['type'] ?? ''; // 'masuk' or 'keluar'
            $quantity = $_POST['quantity'] ?? 0;
            $transactionDate = $_POST['transactionDate'] ?? date('Y-m-d');
            $note = $_POST['note'] ?? '';

            // Validate and sanitize inputs
            $itemId = (int)$itemId;
            $quantity = (int)$quantity;
            $type = trim($type);
            $transactionDate = trim($transactionDate);
            
            if ($itemId > 0 && !empty($type) && $quantity > 0 && in_array($type, ['masuk', 'keluar'])) {
                // Check stock availability for outgoing transactions
                if ($type === 'keluar') {
                    // Get current stock
                    $check_stock_stmt = $mysqli->prepare("SELECT stock FROM inventory_items WHERE id = ?");
                    if ($check_stock_stmt) {
                        $check_stock_stmt->bind_param("i", $itemId);
                        $check_stock_stmt->execute();
                        $result = $check_stock_stmt->get_result();
                        
                        if ($result->num_rows > 0) {
                            $item = $result->fetch_assoc();
                            $current_stock = (int)$item['stock'];
                            
                            $check_stock_stmt->close();
                            
                            if ($current_stock < $quantity) {
                                $response = ['status' => 'error', 'message' => "Stok tidak mencukupi. Tersedia: {$current_stock}, diminta: {$quantity}"];
                            } else {
                                // Proceed with the update
                                $stmt_update_stock = $mysqli->prepare("UPDATE inventory_items SET stock = stock - ? WHERE id = ?");
                                if ($stmt_update_stock) {
                                    $stmt_update_stock->bind_param("ii", $quantity, $itemId);
                                    if ($stmt_update_stock->execute()) {
                                        $stmt_update_stock->close();
                                        
                                        // Record transaction in stock_transactions
                                        $stmt_record_transaction = $mysqli->prepare("INSERT INTO stock_transactions (item_id, type, quantity, transaction_date, note) VALUES (?, ?, ?, ?, ?)");
                                        if ($stmt_record_transaction) {
                                            $stmt_record_transaction->bind_param("isiss", $itemId, $type, $quantity, $transactionDate, $note);
                                            if ($stmt_record_transaction->execute()) {
                                                $response = ['status' => 'success', 'message' => 'Stock updated and transaction recorded successfully'];
                                            } else {
                                                $response = ['status' => 'error', 'message' => 'Failed to record stock transaction: ' . $stmt_record_transaction->error];
                                            }
                                            $stmt_record_transaction->close();
                                        } else {
                                            $response = ['status' => 'error', 'message' => 'Failed to prepare transaction statement: ' . $mysqli->error];
                                        }
                                    } else {
                                        $response = ['status' => 'error', 'message' => 'Failed to update stock: ' . $stmt_update_stock->error];
                                        $stmt_update_stock->close();
                                    }
                                } else {
                                    $response = ['status' => 'error', 'message' => 'Failed to prepare stock update statement: ' . $mysqli->error];
                                }
                            }
                        } else {
                            $response = ['status' => 'error', 'message' => 'Item tidak ditemukan'];
                            $check_stock_stmt->close();
                        }
                    } else {
                        $response = ['status' => 'error', 'message' => 'Failed to check current stock: ' . $mysqli->error];
                    }
                } else { // 'masuk' (incoming) transaction
                    // For incoming stock, just add the quantity
                    $stmt_update_stock = $mysqli->prepare("UPDATE inventory_items SET stock = stock + ? WHERE id = ?");
                    if ($stmt_update_stock) {
                        $stmt_update_stock->bind_param("ii", $quantity, $itemId);
                        if ($stmt_update_stock->execute()) {
                            $stmt_update_stock->close();
                            
                            // Record transaction in stock_transactions
                            $stmt_record_transaction = $mysqli->prepare("INSERT INTO stock_transactions (item_id, type, quantity, transaction_date, note) VALUES (?, ?, ?, ?, ?)");
                            if ($stmt_record_transaction) {
                                $stmt_record_transaction->bind_param("isiss", $itemId, $type, $quantity, $transactionDate, $note);
                                if ($stmt_record_transaction->execute()) {
                                    $response = ['status' => 'success', 'message' => 'Stock updated and transaction recorded successfully'];
                                } else {
                                    $response = ['status' => 'error', 'message' => 'Failed to record stock transaction: ' . $stmt_record_transaction->error];
                                }
                                $stmt_record_transaction->close();
                            } else {
                                $response = ['status' => 'error', 'message' => 'Failed to prepare transaction statement: ' . $mysqli->error];
                            }
                        } else {
                            $response = ['status' => 'error', 'message' => 'Failed to update stock: ' . $stmt_update_stock->error];
                            $stmt_update_stock->close();
                        }
                    } else {
                        $response = ['status' => 'error', 'message' => 'Failed to prepare stock update statement: ' . $mysqli->error];
                    }
                }
            } else {
                $response = ['status' => 'error', 'message' => 'Invalid stock update parameters'];
            }
        } catch (Exception $e) {
            $response = ['status' => 'error', 'message' => 'An error occurred: ' . $e->getMessage()];
        }
        break;

    case 'deleteItem':
        $id = $_POST['id'] ?? '';
        if (!empty($id)) {
            // First delete related stock transactions
            $stmt_delete_transactions = $mysqli->prepare("DELETE FROM stock_transactions WHERE item_id = ?");
            $stmt_delete_transactions->bind_param("i", $id);
            $stmt_delete_transactions->execute();
            $stmt_delete_transactions->close();

            // Then delete the item
            $stmt = $mysqli->prepare("DELETE FROM inventory_items WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $response = ['status' => 'success', 'message' => 'Item deleted successfully'];
            } else {
                $response = ['status' => 'error', 'message' => 'Failed to delete item: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $response = ['status' => 'error', 'message' => 'Item ID cannot be empty'];
        }
        break;

    // Invoice Actions
    case 'addInvoice':
        $customerId = $_POST['customerId'] ?? '';
        $invoiceDate = $_POST['invoiceDate'] ?? date('Y-m-d');
        $description = $_POST['description'] ?? '';
        $amount = $_POST['amount'] ?? 0;
        $status = $_POST['status'] ?? 'Dalam Proses';

        if (!empty($customerId) && $amount >= 0) {
            // Generate invoice number (simple example, consider more robust generation)
            $invoiceNumber = 'INV-' . date('YmdHis') . rand(100, 999);

            $stmt = $mysqli->prepare("INSERT INTO invoices (invoice_number, customer_id, invoice_date, description, amount, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sissds", $invoiceNumber, $customerId, $invoiceDate, $description, $amount, $status);
            if ($stmt->execute()) {
                $response = ['status' => 'success', 'message' => 'Invoice added successfully', 'id' => $stmt->insert_id, 'invoiceNumber' => $invoiceNumber];
            } else {
                $response = ['status' => 'error', 'message' => 'Failed to add invoice: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $response = ['status' => 'error', 'message' => 'Invalid invoice parameters'];
        }
        break;

    case 'updateInvoice':
        $id = $_POST['id'] ?? '';
        $customerId = $_POST['customerId'] ?? '';
        $invoiceDate = $_POST['invoiceDate'] ?? date('Y-m-d');
        $description = $_POST['description'] ?? '';
        $amount = $_POST['amount'] ?? 0;
        $status = $_POST['status'] ?? 'Dalam Proses';

        if (!empty($id) && !empty($customerId) && $amount >= 0) {
            $stmt = $mysqli->prepare("UPDATE invoices SET customer_id = ?, invoice_date = ?, description = ?, amount = ?, status = ? WHERE id = ?");
            $stmt->bind_param("issdsi", $customerId, $invoiceDate, $description, $amount, $status, $id);
            if ($stmt->execute()) {
                $response = ['status' => 'success', 'message' => 'Invoice updated successfully'];
            } else {
                $response = ['status' => 'error', 'message' => 'Failed to update invoice: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $response = ['status' => 'error', 'message' => 'Invalid invoice parameters'];
        }
        break;

    case 'getInvoices':
        $result = $mysqli->query("SELECT i.*, c.name as customer_name FROM invoices i JOIN customers c ON i.customer_id = c.id ORDER BY i.created_at DESC");
        $invoices = [];
        while ($row = $result->fetch_assoc()) {
            $invoices[] = $row;
        }
        $response = ['status' => 'success', 'data' => $invoices];
        break;

    case 'deleteInvoice':
        $id = $_POST['id'] ?? '';
        if (!empty($id)) {
            $stmt = $mysqli->prepare("DELETE FROM invoices WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $response = ['status' => 'success', 'message' => 'Invoice deleted successfully'];
            } else {
                $response = ['status' => 'error', 'message' => 'Failed to delete invoice: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $response = ['status' => 'error', 'message' => 'Invoice ID cannot be empty'];
        }
        break;

    // Reports and Dashboard Data
    case 'getDashboardData':
        $totalCustomers = $mysqli->query("SELECT COUNT(*) FROM customers")->fetch_row()[0];
        $totalItems = $mysqli->query("SELECT COUNT(*) FROM inventory_items")->fetch_row()[0];

        $currentMonth = date('Y-m-01');
        $nextMonth = date('Y-m-01', strtotime('+1 month'));
        $monthlyInvoicesResult = $mysqli->query("SELECT COUNT(*) as count, SUM(amount) as total_revenue FROM invoices WHERE invoice_date >= '{$currentMonth}' AND invoice_date < '{$nextMonth}'");
        $monthlyData = $monthlyInvoicesResult->fetch_assoc();
        $monthlyInvoices = $monthlyData['count'] ?? 0;
        $monthlyRevenue = $monthlyData['total_revenue'] ?? 0;

        $response = [
            'status' => 'success',
            'data' => [
                'totalCustomers' => $totalCustomers,
                'totalItems' => $totalItems,
                'monthlyInvoices' => $monthlyInvoices,
                'monthlyRevenue' => $monthlyRevenue
            ]
        ];
        break;

    case 'getReportsData':
        // Sales Report
        $today = date('Y-m-d');
        $weekStart = date('Y-m-d', strtotime('last sunday', strtotime($today)));
        $monthStart = date('Y-m-01');

        $todayRevenue = $mysqli->query("SELECT SUM(amount) FROM invoices WHERE invoice_date = '{$today}'")->fetch_row()[0] ?? 0;
        $weekRevenue = $mysqli->query("SELECT SUM(amount) FROM invoices WHERE invoice_date >= '{$weekStart}' AND invoice_date <= '{$today}'")->fetch_row()[0] ?? 0;
        $monthRevenue = $mysqli->query("SELECT SUM(amount) FROM invoices WHERE invoice_date >= '{$monthStart}' AND invoice_date <= '{$today}'")->fetch_row()[0] ?? 0;
        $totalRevenue = $mysqli->query("SELECT SUM(amount) FROM invoices")->fetch_row()[0] ?? 0;

        // Stock Report
        $totalInventoryItems = $mysqli->query("SELECT COUNT(*) FROM inventory_items")->fetch_row()[0];
        $lowStockItemsCount = $mysqli->query("SELECT COUNT(*) FROM inventory_items WHERE stock > 0 AND stock < 5")->fetch_row()[0];
        $outOfStockItemsCount = $mysqli->query("SELECT COUNT(*) FROM inventory_items WHERE stock = 0")->fetch_row()[0];
        
        $lowStockItems = [];
        $result_low_stock = $mysqli->query("SELECT name, stock FROM inventory_items WHERE stock > 0 AND stock < 5");
        while($row = $result_low_stock->fetch_assoc()) {
            $lowStockItems[] = $row;
        }

        // Recent Stock Transactions
        $recentStockTransactions = [];
        $result_transactions = $mysqli->query("SELECT st.*, ii.name as item_name FROM stock_transactions st JOIN inventory_items ii ON st.item_id = ii.id ORDER BY st.created_at DESC LIMIT 10");
        while($row = $result_transactions->fetch_assoc()) {
            $recentStockTransactions[] = $row;
        }

        $response = [
            'status' => 'success',
            'data' => [
                'salesReport' => [
                    'todayRevenue' => $todayRevenue,
                    'weekRevenue' => $weekRevenue,
                    'monthRevenue' => $monthRevenue,
                    'totalRevenue' => $totalRevenue
                ],
                'stockReport' => [
                    'totalItems' => $totalInventoryItems,
                    'lowStockItemsCount' => $lowStockItemsCount,
                    'outOfStockItemsCount' => $outOfStockItemsCount,
                    'lowStockItems' => $lowStockItems
                ],
                'recentStockTransactions' => $recentStockTransactions
            ]
        ];
        break;

    case 'getRecentActivities':
        // For simplicity, recent activities will be a mix of recent customer, invoice, and stock transactions
        // In a real app, you might have a dedicated activity log table
        $activities = [];

        $result_customers = $mysqli->query("SELECT 'customer' as type, name as description, created_at FROM customers ORDER BY created_at DESC LIMIT 5");
        while($row = $result_customers->fetch_assoc()) {
            $activities[] = $row;
        }

        $result_invoices = $mysqli->query("SELECT 'invoice' as type, CONCAT('Nota ', invoice_number, ' untuk ', c.name) as description, i.created_at FROM invoices i JOIN customers c ON i.customer_id = c.id ORDER BY i.created_at DESC LIMIT 5");
        while($row = $result_invoices->fetch_assoc()) {
            $activities[] = $row;
        }

        $result_stock = $mysqli->query("SELECT 'stock' as type, CONCAT('Stok ', type, ': ', ii.name, ' (', quantity, ' unit)') as description, st.created_at FROM stock_transactions st JOIN inventory_items ii ON st.item_id = ii.id ORDER BY st.created_at DESC LIMIT 5");
        while($row = $result_stock->fetch_assoc()) {
            $activities[] = $row;
        }

        // Sort activities by created_at in descending order
        usort($activities, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });

        // Limit to 5 most recent activities
        $activities = array_slice($activities, 0, 5);

        $response = ['status' => 'success', 'data' => $activities];
        break;

    default:
        $response = ['status' => 'error', 'message' => 'Invalid action'];
        break;
}

echo json_encode($response);

$mysqli->close();
?>