<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../includes/session_config.php')) {
    require_once __DIR__ . '/../../includes/session_config.php';
}
if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../../index.php");
    }
    exit;
}

if (file_exists($project_root . 'backup/includes/db.php')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
} elseif (file_exists(ROOTPATH . 'includes/db.php')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
}

if (file_exists($project_root . 'backup/includes/schema.php')) {
    require_once $project_root . 'backup/includes/schema.php';
} elseif (file_exists(__DIR__ . '/../../includes/schema.php')) {
    require_once __DIR__ . '/../../includes/schema.php';
}

if (file_exists($project_root . 'backup/company/includes/subscription_check.php')) {
    require_once $project_root . 'backup/company/includes/subscription_check.php';
} elseif (file_exists(__DIR__ . '/../includes/subscription_check.php')) {
    require_once __DIR__ . '/../includes/subscription_check.php';
}

$db = Database::getInstance();
if (function_exists('initializeSchema')) {
    initializeSchema();
}

$company_id = $_SESSION['company_id'];
$company = $db->fetchOne("SELECT * FROM companies WHERE id = ?", [$company_id]);
$settings = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
$site_name = $settings ? $settings['setting_value'] : 'NUR LAB ISP';

function getSellFilterUrl($new_params) {
    $params = $_GET;
    $params['view'] = 'sells';
    foreach ($new_params as $k => $v) {
        $params[$k] = $v;
    }
    return "?" . http_build_query($params);
}

$is_light_mode = false;
if ($company) {
    $bg_dark = $company['panel_bg_color'] ?? '#0f172a';
    $is_light_mode = in_array($bg_dark, ['#f8fafc', '#fafafa', '#ffffff']);
}

$success = isset($_SESSION['success_msg']) ? $_SESSION['success_msg'] : "";
$error = isset($_SESSION['error_msg']) ? $_SESSION['error_msg'] : "";
unset($_SESSION['success_msg']);
unset($_SESSION['error_msg']);

// --- Handle Actions ---

// 0. Add Category
if (isset($_POST['action']) && $_POST['action'] === 'add_category') {
    try {
        $cat_name = trim($_POST['category_name']);
        $cat_icon = trim($_POST['category_icon'] ?? 'fa-tag');
        if (empty($cat_name)) throw new Exception("Category name is required.");
        
        // Check if category exists
        $exists = $db->fetchOne("SELECT id FROM inventory_categories WHERE name = ? AND company_id = ?", [$cat_name, $company_id]);
        if ($exists) throw new Exception("Category already exists.");
        
        $db->exec("INSERT INTO inventory_categories (company_id, name, icon) VALUES (?, ?, ?)", [$company_id, $cat_name, $cat_icon]);
        $success = "Category added successfully!";
    } catch (Exception $e) {
        $error = "Error adding category: " . $e->getMessage();
    }
}

// 0b. Edit Category
if (isset($_POST['action']) && $_POST['action'] === 'edit_category') {
    try {
        $cat_id = (int)$_POST['category_id'];
        $cat_name = trim($_POST['category_name']);
        $cat_icon = trim($_POST['category_icon'] ?? 'fa-tag');
        if (empty($cat_name)) throw new Exception("Category name is required.");
        
        $db->exec("UPDATE inventory_categories SET name = ?, icon = ? WHERE id = ? AND company_id = ?", [$cat_name, $cat_icon, $cat_id, $company_id]);
        $success = "Category updated successfully!";
    } catch (Exception $e) {
        $error = "Error updating category: " . $e->getMessage();
    }
}

// 0c. Delete Category
if (isset($_GET['delete_category_id'])) {
    try {
        $db->exec("DELETE FROM inventory_categories WHERE id = ? AND company_id = ?", [(int)$_GET['delete_category_id'], $company_id]);
        $success = "Category deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting category: " . $e->getMessage();
    }
}

// 0d. Bulk Delete Categories
if (isset($_POST['action']) && $_POST['action'] === 'bulk_delete_categories') {
    try {
        $ids = json_decode($_POST['category_ids'] ?? '[]');
        if (!empty($ids)) {
            $in = str_repeat('?,', count($ids) - 1) . '?';
            $params = array_merge([$company_id], $ids);
            $db->exec("DELETE FROM inventory_categories WHERE company_id = ? AND id IN ($in)", $params);
            $success = "Selected categories deleted successfully!";
        }
    } catch (Exception $e) {
        $error = "Error in bulk delete: " . $e->getMessage();
    }
}

// 1. Add Item
if (isset($_POST['action']) && $_POST['action'] === 'add_item') {
    try {
        // Validate
        $type = $_POST['type'] ?? 'consumable'; // serialized or consumable
        $name = $_POST['item_name'] ?? '';
        $qty = ($type === 'consumable') ? (int)($_POST['quantity'] ?? 1) : 1;
        $serial = ($type === 'serialized') ? ($_POST['serial_no'] ?? null) : null;
        $unit = $_POST['unit'] ?? 'pcs';
        
        $db->exec("INSERT INTO inventory_stock 
            (company_id, item_name, type, category, brand, model, serial_no, barcode, quantity, unit, min_quantity, supplier, purchase_date, notes, price, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 
            [
                $company_id, 
                $name, 
                $type, 
                $_POST['category'] ?? null, 
                $_POST['brand'] ?? null, 
                $_POST['model'] ?? null, 
                $serial, 
                $_POST['barcode'] ?? null,
                $qty,
                $unit,
                $_POST['min_quantity'] ?? 5, 
                $_POST['supplier'] ?? null, 
                $_POST['purchase_date'] ?? null, 
                $_POST['notes'] ?? null, 
                (float)($_POST['price'] ?? 0),
                'in_stock'
            ]
        );
        $success = "Item added successfully!";
    } catch (Exception $e) {
        $error = "Error adding item: " . $e->getMessage();
    }
}

// 2. Sell / Assign Item
if (isset($_POST['action']) && $_POST['action'] === 'sell_item') {
    try {
        $db->beginTransaction();
        
        $user_id = !empty($_POST['user_id']) ? $_POST['user_id'] : null;
        $customer_name = $user_id ? null : (!empty($_POST['customer_name']) ? trim($_POST['customer_name']) : null);
        $customer_phone = $user_id ? null : (!empty($_POST['customer_phone']) ? trim($_POST['customer_phone']) : null);
        $payment_status = !empty($_POST['payment_status']) ? $_POST['payment_status'] : 'paid';
        $invoice_no = "INV-SAL-" . date('Ymd') . "-" . strtoupper(substr(md5(uniqid()), 0, 6));
        $notes = $_POST['notes'] ?? '';
        $type = 'sold';

        $items_to_sell = [];
        if (!empty($_POST['cart_data'])) {
            $items_to_sell = json_decode($_POST['cart_data'], true);
            if (empty($items_to_sell)) throw new Exception("Please select at least one item to sell.");
        } else {
            // Fallback for single item
            $items_to_sell[] = [
                'id' => $_POST['stock_id'],
                'quantity' => (int)($_POST['quantity'] ?? 1),
                'sale_price' => (float)($_POST['sale_price'] ?? 0)
            ];
        }

        foreach ($items_to_sell as $sell_info) {
            $stock_id = $sell_info['id'];
            $qty = (int)($sell_info['quantity'] ?? 1);
            $price = (float)($sell_info['sale_price'] ?? 0);

            // Check Stock
            $item = $db->fetchOne("SELECT * FROM inventory_stock WHERE id=? AND company_id=?", [$stock_id, $company_id]);
            if (!$item) throw new Exception("Item not found");

            if ($item['type'] === 'serialized') {
                if ($item['status'] !== 'in_stock') throw new Exception("Item '" . $item['item_name'] . "' is already " . $item['status']);
                if ($item['quantity'] > $qty) {
                    $db->exec("UPDATE inventory_stock SET quantity = quantity - ? WHERE id=?", [$qty, $stock_id]);
                } else {
                    $db->exec("UPDATE inventory_stock SET status='sold', quantity=0 WHERE id=?", [$stock_id]);
                }
            } else {
                // Consumable
                if ($item['quantity'] < $qty) throw new Exception("Not enough stock for '" . $item['item_name'] . "'. Available: " . $item['quantity']);
                // Deduct Qty
                $db->exec("UPDATE inventory_stock SET quantity = quantity - ? WHERE id=?", [$qty, $stock_id]);
            }

            // Log Sale
            $db->exec("INSERT INTO customer_inventory (company_id, user_id, customer_name, customer_phone, stock_id, quantity, sale_price, type, payment_status, invoice_no, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 
                [$company_id, $user_id, $customer_name, $customer_phone, $stock_id, $qty, $price, $type, $payment_status, $invoice_no, $notes]);
        }

        $db->commit();
        $_SESSION['success_msg'] = "Sale registered successfully!";
        header("Location: sells.php");
        exit;
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Error selling item: " . $e->getMessage();
    }
}

// Adjust Stock
if (isset($_POST['action']) && $_POST['action'] === 'adjust_stock') {
    try {
        $id = $_POST['item_id'];
        $adj_type = $_POST['adjustment_type']; // add, remove
        $amount = (int)$_POST['amount'];
        
        $curr = $db->fetchOne("SELECT quantity FROM inventory_stock WHERE id=? AND company_id=?", [$id, $company_id]);
        if (!$curr) throw new Exception("Item not found");
        
        $new_qty = $curr['quantity'];
        if ($adj_type === 'add') $new_qty += $amount;
        if ($adj_type === 'remove') $new_qty -= $amount;
        
        if ($new_qty < 0) throw new Exception("Cannot remove more items than available.");
        
        $status = ($new_qty > 0) ? 'in_stock' : 'sold';
        $db->exec("UPDATE inventory_stock SET quantity = ?, status = ? WHERE id=?", [$new_qty, $status, $id]);
        $success = "Stock quantity updated.";
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Delete Invoice (Restores Stock)
if (isset($_GET['delete_invoice'])) {
    try {
        $db->beginTransaction();
        $inv_no = $_GET['delete_invoice'];
        
        // Fetch all items inside this invoice
        $items = $db->fetchAll("SELECT * FROM customer_inventory WHERE invoice_no = ? AND company_id = ?", [$inv_no, $company_id]);
        if (!empty($items)) {
            foreach ($items as $itm) {
                // Restore stock
                $stock_item = $db->fetchOne("SELECT * FROM inventory_stock WHERE id = ?", [$itm['stock_id']]);
                if ($stock_item) {
                    if ($stock_item['type'] === 'serialized') {
                        $db->exec("UPDATE inventory_stock SET status = 'in_stock', quantity = quantity + ? WHERE id = ?", [$itm['quantity'], $itm['stock_id']]);
                    } else {
                        $db->exec("UPDATE inventory_stock SET quantity = quantity + ? WHERE id = ?", [$itm['quantity'], $itm['stock_id']]);
                    }
                }
            }
            // Delete invoice logs
            $db->exec("DELETE FROM customer_inventory WHERE invoice_no = ? AND company_id = ?", [$inv_no, $company_id]);
        }
        
        $db->commit();
        $_SESSION['success_msg'] = "Invoice deleted successfully and stock restored!";
        header("Location: sells.php");
        exit;
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Error deleting invoice: " . $e->getMessage();
    }
}

// Edit Invoice Summary
if (isset($_POST['action']) && $_POST['action'] === 'edit_invoice') {
    try {
        $inv_no = $_POST['invoice_no'];
        $user_id = !empty($_POST['user_id']) ? $_POST['user_id'] : null;
        $customer_name = $user_id ? null : (!empty($_POST['customer_name']) ? trim($_POST['customer_name']) : null);
        $customer_phone = $user_id ? null : (!empty($_POST['customer_phone']) ? trim($_POST['customer_phone']) : null);
        $payment_status = $_POST['payment_status'];
        $notes = $_POST['notes'];
        
        $db->exec("UPDATE customer_inventory SET 
            user_id = ?, customer_name = ?, customer_phone = ?, payment_status = ?, notes = ? 
            WHERE invoice_no = ? AND company_id = ?", 
            [$user_id, $customer_name, $customer_phone, $payment_status, $notes, $inv_no, $company_id]);
            
        $_SESSION['success_msg'] = "Invoice updated successfully!";
        header("Location: sells.php");
        exit;
    } catch (Exception $e) {
        $error = "Error updating invoice: " . $e->getMessage();
    }
}

// Update Sale (Full Edit POS style)
if (isset($_POST['action']) && $_POST['action'] === 'update_sale') {
    try {
        $db->beginTransaction();
        
        $invoice_no = $_POST['invoice_no'];
        $user_id = !empty($_POST['user_id']) ? $_POST['user_id'] : null;
        $customer_name = $user_id ? null : (!empty($_POST['customer_name']) ? trim($_POST['customer_name']) : null);
        $customer_phone = $user_id ? null : (!empty($_POST['customer_phone']) ? trim($_POST['customer_phone']) : null);
        $payment_status = !empty($_POST['payment_status']) ? $_POST['payment_status'] : 'paid';
        $notes = $_POST['notes'] ?? '';
        $type = 'sold';

        // 1. Get original items in the invoice to restore their stock first
        $old_items = $db->fetchAll("SELECT * FROM customer_inventory WHERE invoice_no = ? AND company_id = ?", [$invoice_no, $company_id]);
        foreach ($old_items as $old_itm) {
            $stock_item = $db->fetchOne("SELECT * FROM inventory_stock WHERE id = ?", [$old_itm['stock_id']]);
            if ($stock_item) {
                if ($stock_item['type'] === 'serialized') {
                    $db->exec("UPDATE inventory_stock SET status = 'in_stock', quantity = quantity + ? WHERE id = ?", [$old_itm['quantity'], $old_itm['stock_id']]);
                } else {
                    $db->exec("UPDATE inventory_stock SET quantity = quantity + ? WHERE id = ?", [$old_itm['quantity'], $old_itm['stock_id']]);
                }
            }
        }

        // Delete old invoice records from customer_inventory
        $db->exec("DELETE FROM customer_inventory WHERE invoice_no = ? AND company_id = ?", [$invoice_no, $company_id]);

        // 2. Process new cart items
        $items_to_sell = [];
        if (!empty($_POST['cart_data'])) {
            $items_to_sell = json_decode($_POST['cart_data'], true);
            if (empty($items_to_sell)) throw new Exception("Please select at least one item to sell.");
        } else {
            throw new Exception("Please select at least one item to sell.");
        }

        foreach ($items_to_sell as $sell_info) {
            $stock_id = $sell_info['id'];
            $qty = (int)($sell_info['quantity'] ?? 1);
            $price = (float)($sell_info['sale_price'] ?? 0);

            // Check Stock
            $item = $db->fetchOne("SELECT * FROM inventory_stock WHERE id=? AND company_id=?", [$stock_id, $company_id]);
            if (!$item) throw new Exception("Item not found");

            if ($item['type'] === 'serialized') {
                if ($item['status'] !== 'in_stock') throw new Exception("Item '" . $item['item_name'] . "' is already " . $item['status']);
                if ($item['quantity'] > $qty) {
                    $db->exec("UPDATE inventory_stock SET quantity = quantity - ? WHERE id=?", [$qty, $stock_id]);
                } else {
                    $db->exec("UPDATE inventory_stock SET status='sold', quantity=0 WHERE id=?", [$stock_id]);
                }
            } else {
                // Consumable
                if ($item['quantity'] < $qty) throw new Exception("Not enough stock for '" . $item['item_name'] . "'. Available: " . $item['quantity']);
                // Deduct Qty
                $db->exec("UPDATE inventory_stock SET quantity = quantity - ? WHERE id=?", [$qty, $stock_id]);
            }

            // Log Sale
            $db->exec("INSERT INTO customer_inventory (company_id, user_id, customer_name, customer_phone, stock_id, quantity, sale_price, type, payment_status, invoice_no, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 
                [$company_id, $user_id, $customer_name, $customer_phone, $stock_id, $qty, $price, $type, $payment_status, $invoice_no, $notes]);
        }

        $db->commit();
        $_SESSION['success_msg'] = "Invoice updated successfully!";
        header("Location: sells.php");
        exit;
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Error updating invoice: " . $e->getMessage();
    }
}

// 3. Edit Item
if (isset($_POST['action']) && $_POST['action'] === 'edit_item') {
    try {
        $qty = (int)$_POST['quantity'];
        $status = ($qty > 0) ? 'in_stock' : 'sold';
        $db->exec("UPDATE inventory_stock SET 
            item_name=?, type=?, category=?, brand=?, model=?, serial_no=?, barcode=?, quantity=?, unit=?, min_quantity=?, supplier=?, notes=?, price=?, status=?
            WHERE id=? AND company_id=?", 
            [
                $_POST['item_name'], 
                $_POST['type'], 
                $_POST['category'], 
                $_POST['brand'], 
                $_POST['model'], 
                null, // serial_no (removed)
                null, // barcode (removed)
                $qty,
                $_POST['unit'],
                $_POST['min_quantity'], 
                $_POST['supplier'], 
                $_POST['notes'], 
                (float)($_POST['price'] ?? 0),
                $status,
                $_POST['item_id'], 
                $company_id
            ]
        );
        $success = "Item updated successfully.";
    } catch(Exception $e) {
        $error = $e->getMessage();
    }
}


// 4. Delete Item
if (isset($_GET['delete_id'])) {
    try {
        $db->beginTransaction();
        $delete_id = (int)$_GET['delete_id'];
        $db->exec("DELETE FROM customer_inventory WHERE stock_id=?", [$delete_id]);
        $db->exec("DELETE FROM inventory_stock WHERE id=? AND company_id=?", [$delete_id, $company_id]);
        $db->commit();
        $success = "Item and its sales history deleted successfully.";
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Cannot delete: " . $e->getMessage();
    }
}


// --- Fetch Data ---

// Stats
$stats = [
    'total_items' => $db->fetchOne("SELECT COUNT(*) as c FROM inventory_stock WHERE company_id=?", [$company_id])['c'],
    'low_stock' => $db->fetchOne("SELECT COUNT(*) as c FROM inventory_stock WHERE company_id=? AND quantity <= min_quantity AND type='consumable'", [$company_id])['c'],
    'assigned' => $db->fetchOne("SELECT COUNT(*) as c FROM inventory_stock WHERE company_id=? AND status='assigned'", [$company_id])['c'],
    'total_value' => 0 // If we had price
];

// Inventory List
$view = $_GET['view'] ?? 'products';
$filter_type = $_GET['type'] ?? 'all';
$search = $_GET['search'] ?? '';

$stock = [];
$categories_data = [];
$sells_data = [];

if ($view === 'products') {
    $sql = "SELECT s.*, 
            (SELECT u.username FROM customer_inventory ci 
             LEFT JOIN users u ON ci.user_id = u.id 
             WHERE ci.stock_id = s.id 
             ORDER BY ci.id DESC LIMIT 1) as assigned_to
            FROM inventory_stock s
            WHERE s.company_id = ?";

    $params = [$company_id];

    if ($filter_type !== 'all') {
        $sql .= " AND s.type = ?";
        $params[] = $filter_type;
    }

    if ($search) {
        $sql .= " AND (s.item_name LIKE ? OR s.model LIKE ? OR s.serial_no LIKE ? OR s.barcode LIKE ? OR s.category LIKE ?)";
        $term = "%$search%";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    $sql .= " ORDER BY s.id DESC LIMIT 100";
    $stock = $db->fetchAll($sql, $params);
} elseif ($view === 'categories') {
    $cat_search = $_GET['category_search'] ?? '';
    $cat_sql = "
        SELECT c.id, c.name as category_name, c.icon as category_icon,
               COUNT(s.id) as total_items,
               SUM(CASE WHEN s.type = 'serialized' THEN 1 ELSE 0 END) as serialized_count,
               SUM(CASE WHEN s.type = 'consumable' THEN s.quantity ELSE 0 END) as consumable_count
        FROM inventory_categories c
        LEFT JOIN inventory_stock s ON c.name = s.category AND c.company_id = s.company_id
        WHERE c.company_id = ?";
    $cat_params = [$company_id];
    if (!empty($cat_search)) {
        $cat_sql .= " AND c.name LIKE ?";
        $cat_params[] = "%$cat_search%";
    }
    $cat_sql .= " GROUP BY c.id, c.name, c.icon ORDER BY c.name ASC";
    $categories_data = $db->fetchAll($cat_sql, $cat_params);
} elseif ($view === 'sells') {
    $sell_search = $_GET['sell_search'] ?? '';
    $sell_payment_status = $_GET['sell_payment_status'] ?? 'all';
    $sell_type = $_GET['sell_type'] ?? 'all';
    $sell_date_filter = $_GET['sell_date_filter'] ?? 'all';
    $sell_start_date = $_GET['sell_start_date'] ?? null;
    $sell_end_date = $_GET['sell_end_date'] ?? null;

    $sells_cond = "WHERE ci.company_id = ?";
    $sells_params = [$company_id];

    if ($sell_search) {
        $sells_cond .= " AND (ci.invoice_no LIKE ? OR ci.customer_name LIKE ? OR ci.customer_phone LIKE ? OR u.fullname LIKE ? OR u.username LIKE ? OR s.item_name LIKE ?)";
        $term = "%$sell_search%";
        $sells_params[] = $term;
        $sells_params[] = $term;
        $sells_params[] = $term;
        $sells_params[] = $term;
        $sells_params[] = $term;
        $sells_params[] = $term;
    }

    if ($sell_payment_status !== 'all') {
        $sells_cond .= " AND ci.payment_status = ?";
        $sells_params[] = $sell_payment_status;
    }

    if ($sell_type !== 'all') {
        $sells_cond .= " AND ci.type = ?";
        $sells_params[] = $sell_type;
    }

    if ($sell_date_filter === 'today') {
        $sells_cond .= " AND ci.assigned_at >= CURDATE()";
    } elseif ($sell_date_filter === 'month') {
        $sells_cond .= " AND ci.assigned_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01 00:00:00')";
    } elseif ($sell_date_filter === 'custom' && $sell_start_date && $sell_end_date) {
        $sells_cond .= " AND ci.assigned_at >= ? AND ci.assigned_at <= ?";
        $sells_params[] = $sell_start_date . " 00:00:00";
        $sells_params[] = $sell_end_date . " 23:59:59";
    }

    $raw_sells = $db->fetchAll("
        SELECT ci.*, s.item_name, s.brand, s.model, s.serial_no, s.category, s.type as item_type, u.fullname, u.username
        FROM customer_inventory ci
        LEFT JOIN inventory_stock s ON ci.stock_id = s.id
        LEFT JOIN users u ON ci.user_id = u.id
        $sells_cond
        ORDER BY ci.assigned_at DESC LIMIT 500
    ", $sells_params);
    
    // Group by invoice_no.
    $sells_data = [];
    foreach ($raw_sells as $row) {
        $inv_key = $row['invoice_no'] ?: 'LEGACY-TEMP-' . $row['id'];
        if (!isset($sells_data[$inv_key])) {
            $sells_data[$inv_key] = [
                'invoice_no' => $inv_key,
                'assigned_at' => $row['assigned_at'],
                'username' => $row['username'],
                'fullname' => $row['fullname'],
                'customer_name' => $row['customer_name'],
                'customer_phone' => $row['customer_phone'],
                'payment_status' => $row['payment_status'] ?? 'paid',
                'type' => $row['type'],
                'notes' => $row['notes'],
                'items' => [],
                'total_amount' => 0
            ];
        }
        $sells_data[$inv_key]['items'][] = $row;
        $sells_data[$inv_key]['total_amount'] += ($row['quantity'] * $row['sale_price']);
    }
} elseif ($view === 'edit_sale') {
    $edit_invoice_no = $_GET['invoice_no'] ?? '';
    $edit_invoice_items = $db->fetchAll("
        SELECT ci.*, s.item_name, s.brand, s.model, s.unit, s.type as item_type, s.price as original_price
        FROM customer_inventory ci
        LEFT JOIN inventory_stock s ON ci.stock_id = s.id
        WHERE ci.invoice_no = ? AND ci.company_id = ?
    ", [$edit_invoice_no, $company_id]);
    if (empty($edit_invoice_items)) {
        $_SESSION['error_msg'] = "Invoice not found.";
        header("Location: sells.php");
        exit;
    }
    $edit_inv_meta = $edit_invoice_items[0];
} elseif ($view === 'reports') {
    $rep_category = $_GET['rep_category'] ?? 'all';
    $rep_supplier = $_GET['rep_supplier'] ?? 'all';
    $rep_date_filter = $_GET['rep_date_filter'] ?? 'all';
    $rep_start_date = $_GET['rep_start_date'] ?? '';
    $rep_end_date = $_GET['rep_end_date'] ?? '';

    // Date conditions
    $stock_date_cond = "";
    $stock_date_params = [];
    $sales_date_cond = "";
    $sales_date_params = [];

    if ($rep_date_filter === 'today') {
        $stock_date_cond = " AND purchase_date >= CURDATE()";
        $sales_date_cond = " AND ci.assigned_at >= CURDATE()";
    } elseif ($rep_date_filter === 'yesterday') {
        $stock_date_cond = " AND purchase_date >= SUBDATE(CURDATE(), 1) AND purchase_date < CURDATE()";
        $sales_date_cond = " AND ci.assigned_at >= SUBDATE(CURDATE(), 1) AND ci.assigned_at < CURDATE()";
    } elseif ($rep_date_filter === 'this_week') {
        $stock_date_cond = " AND YEARWEEK(purchase_date, 1) = YEARWEEK(CURDATE(), 1)";
        $sales_date_cond = " AND YEARWEEK(ci.assigned_at, 1) = YEARWEEK(CURDATE(), 1)";
    } elseif ($rep_date_filter === 'this_month') {
        $stock_date_cond = " AND purchase_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01 00:00:00')";
        $sales_date_cond = " AND ci.assigned_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01 00:00:00')";
    } elseif ($rep_date_filter === 'last_month') {
        $stock_date_cond = " AND MONTH(purchase_date) = MONTH(SUBDATE(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(purchase_date) = YEAR(SUBDATE(CURDATE(), INTERVAL 1 MONTH))";
        $sales_date_cond = " AND MONTH(ci.assigned_at) = MONTH(SUBDATE(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(ci.assigned_at) = YEAR(SUBDATE(CURDATE(), INTERVAL 1 MONTH))";
    } elseif ($rep_date_filter === 'this_year') {
        $stock_date_cond = " AND YEAR(purchase_date) = YEAR(CURDATE())";
        $sales_date_cond = " AND YEAR(ci.assigned_at) = YEAR(CURDATE())";
    } elseif ($rep_date_filter === 'custom' && !empty($rep_start_date) && !empty($rep_end_date)) {
        $stock_date_cond = " AND purchase_date >= ? AND purchase_date <= ?";
        $stock_date_params[] = $rep_start_date . " 00:00:00";
        $stock_date_params[] = $rep_end_date . " 23:59:59";

        $sales_date_cond = " AND ci.assigned_at >= ? AND ci.assigned_at <= ?";
        $sales_date_params[] = $rep_start_date . " 00:00:00";
        $sales_date_params[] = $rep_end_date . " 23:59:59";
    }

    $cond = "WHERE company_id = ? AND status='in_stock'";
    $params = [$company_id];

    if ($rep_category !== 'all') {
        $cond .= " AND category = ?";
        $params[] = $rep_category;
    }
    if ($rep_supplier !== 'all') {
        $cond .= " AND supplier = ?";
        $params[] = $rep_supplier;
    }
    if ($stock_date_cond !== "") {
        $cond .= $stock_date_cond;
        $params = array_merge($params, $stock_date_params);
    }

    // 1. Inventory Summary stats
    $report_stats = [
        'total_items_qty' => $db->fetchOne("SELECT SUM(quantity) as s FROM inventory_stock $cond", $params)['s'] ?? 0,
        'serialized_qty' => $db->fetchOne("SELECT COUNT(*) as c FROM inventory_stock $cond AND type='serialized'", $params)['c'] ?? 0,
        'consumable_qty' => $db->fetchOne("SELECT SUM(quantity) as s FROM inventory_stock $cond AND type='consumable'", $params)['s'] ?? 0,
        'total_value' => $db->fetchOne("SELECT SUM(quantity * price) as s FROM inventory_stock $cond", $params)['s'] ?? 0.0,
        'total_assigned_qty' => $db->fetchOne("SELECT SUM(ci.quantity) as s FROM customer_inventory ci JOIN inventory_stock s ON ci.stock_id = s.id WHERE ci.company_id = ? AND ci.type='assigned' " . ($rep_category !== 'all' ? " AND s.category = ?" : "") . ($rep_supplier !== 'all' ? " AND s.supplier = ?" : "") . $sales_date_cond, array_merge([$company_id], ($rep_category !== 'all' ? [$rep_category] : []), ($rep_supplier !== 'all' ? [$rep_supplier] : []), $sales_date_params))['s'] ?? 0,
        'total_sold_qty' => $db->fetchOne("SELECT SUM(ci.quantity) as s FROM customer_inventory ci JOIN inventory_stock s ON ci.stock_id = s.id WHERE ci.company_id = ? AND ci.type='sold' " . ($rep_category !== 'all' ? " AND s.category = ?" : "") . ($rep_supplier !== 'all' ? " AND s.supplier = ?" : "") . $sales_date_cond, array_merge([$company_id], ($rep_category !== 'all' ? [$rep_category] : []), ($rep_supplier !== 'all' ? [$rep_supplier] : []), $sales_date_params))['s'] ?? 0,
        'total_sales_amount' => $db->fetchOne("SELECT SUM(ci.quantity * ci.sale_price) as s FROM customer_inventory ci JOIN inventory_stock s ON ci.stock_id = s.id WHERE ci.company_id = ? AND ci.type='sold' " . ($rep_category !== 'all' ? " AND s.category = ?" : "") . ($rep_supplier !== 'all' ? " AND s.supplier = ?" : "") . $sales_date_cond, array_merge([$company_id], ($rep_category !== 'all' ? [$rep_category] : []), ($rep_supplier !== 'all' ? [$rep_supplier] : []), $sales_date_params))['s'] ?? 0.0
    ];

    // 2. Category wise valuation and breakdown
    $category_reports = $db->fetchAll("
        SELECT c.name as category_name, c.icon as category_icon,
               COUNT(s.id) as unique_items,
               SUM(CASE WHEN s.status='in_stock' " . ($rep_supplier !== 'all' ? " AND s.supplier = ?" : "") . $stock_date_cond . " THEN s.quantity ELSE 0 END) as total_qty,
               SUM(CASE WHEN s.type = 'serialized' AND s.status='in_stock' " . ($rep_supplier !== 'all' ? " AND s.supplier = ?" : "") . $stock_date_cond . " THEN s.quantity ELSE 0 END) as serialized_qty,
               SUM(CASE WHEN s.type = 'consumable' AND s.status='in_stock' " . ($rep_supplier !== 'all' ? " AND s.supplier = ?" : "") . $stock_date_cond . " THEN s.quantity ELSE 0 END) as consumable_qty,
               SUM(CASE WHEN s.status='in_stock' " . ($rep_supplier !== 'all' ? " AND s.supplier = ?" : "") . $stock_date_cond . " THEN s.quantity * s.price ELSE 0 END) as valuation
        FROM inventory_categories c
        LEFT JOIN inventory_stock s ON c.name = s.category AND c.company_id = s.company_id
        WHERE c.company_id = ? " . ($rep_category !== 'all' ? " AND c.name = ?" : "") . "
        GROUP BY c.id, c.name, c.icon
        ORDER BY valuation DESC
    ", array_merge(
        ($rep_supplier !== 'all' ? [$rep_supplier] : []), $stock_date_params,
        ($rep_supplier !== 'all' ? [$rep_supplier] : []), $stock_date_params,
        ($rep_supplier !== 'all' ? [$rep_supplier] : []), $stock_date_params,
        ($rep_supplier !== 'all' ? [$rep_supplier] : []), $stock_date_params,
        [$company_id], ($rep_category !== 'all' ? [$rep_category] : [])
    ));

    // 3. Low stock warning list (we show low stock warning regardless of dates, to be safe, but filter by category/supplier)
    $low_stock_items = $db->fetchAll("
        SELECT id, item_name, category, brand, model, quantity, min_quantity, unit, price
        FROM inventory_stock
        WHERE company_id = ? AND status='in_stock' " . ($rep_category !== 'all' ? " AND category = ?" : "") . ($rep_supplier !== 'all' ? " AND supplier = ?" : "") . " AND type='consumable' AND quantity <= min_quantity
        ORDER BY quantity ASC
    ", array_merge([$company_id], ($rep_category !== 'all' ? [$rep_category] : []), ($rep_supplier !== 'all' ? [$rep_supplier] : [])));

    // 4. Sales performance by category (how much of each category has been sold)
    $sales_by_category = $db->fetchAll("
        SELECT s.category, 
               SUM(ci.quantity) as sold_qty, 
               SUM(ci.quantity * ci.sale_price) as sold_amount
        FROM customer_inventory ci
        JOIN inventory_stock s ON ci.stock_id = s.id
        WHERE ci.company_id = ? AND ci.type = 'sold' " . ($rep_category !== 'all' ? " AND s.category = ?" : "") . ($rep_supplier !== 'all' ? " AND s.supplier = ?" : "") . $sales_date_cond . "
        GROUP BY s.category
        ORDER BY sold_amount DESC
    ", array_merge([$company_id], ($rep_category !== 'all' ? [$rep_category] : []), ($rep_supplier !== 'all' ? [$rep_supplier] : []), $sales_date_params));

    // 5. Recent Sales / Assignments list
    $raw_recent_sales = $db->fetchAll("
        SELECT ci.*, s.item_name, s.brand, s.model, s.serial_no, s.category, u.fullname, u.username
        FROM customer_inventory ci
        LEFT JOIN inventory_stock s ON ci.stock_id = s.id
        LEFT JOIN users u ON ci.user_id = u.id
        WHERE ci.company_id = ? " . ($rep_category !== 'all' ? " AND s.category = ?" : "") . ($rep_supplier !== 'all' ? " AND s.supplier = ?" : "") . $sales_date_cond . "
        ORDER BY ci.assigned_at DESC
        LIMIT 100
    ", array_merge([$company_id], ($rep_category !== 'all' ? [$rep_category] : []), ($rep_supplier !== 'all' ? [$rep_supplier] : []), $sales_date_params));

    $recent_sales_grouped = [];
    foreach ($raw_recent_sales as $row) {
        $inv_key = $row['invoice_no'] ?: 'LEGACY-TEMP-' . $row['id'];
        if (!isset($recent_sales_grouped[$inv_key])) {
            $recent_sales_grouped[$inv_key] = [
                'invoice_no' => $inv_key,
                'assigned_at' => $row['assigned_at'],
                'username' => $row['username'],
                'fullname' => $row['fullname'],
                'customer_name' => $row['customer_name'],
                'customer_phone' => $row['customer_phone'],
                'payment_status' => $row['payment_status'] ?? 'paid',
                'type' => $row['type'],
                'notes' => $row['notes'],
                'items' => [],
                'total_amount' => 0
            ];
        }
        $recent_sales_grouped[$inv_key]['items'][] = $row;
        $recent_sales_grouped[$inv_key]['total_amount'] += ($row['quantity'] * $row['sale_price']);
    }
}

$all_categories = $db->fetchAll("SELECT name FROM inventory_categories WHERE company_id=? ORDER BY name ASC", [$company_id]);
$customers = $db->fetchAll("SELECT id, username, fullname FROM users WHERE company_id=? AND role='customer'", [$company_id]);

$in_stock_items = [];
if (isset($_GET['stock_id']) || $view === 'add_sale' || $view === 'edit_sale') {
    $in_stock_items = $db->fetchAll("SELECT id, item_name, brand, model, type, category, quantity, unit, price, serial_no FROM inventory_stock WHERE company_id=? AND ((type='serialized' AND status='in_stock') OR (type='consumable' AND quantity > 0)) ORDER BY item_name ASC", [$company_id]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    session_write_close(); // Release session lock early for GET page renders
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Inventory Management | <?= htmlspecialchars($site_name) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/css/dashboard.css?v=1.6">
    <link rel="stylesheet" href="../../assets/css/style.css?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <script src="https://cdn.jsdelivr.net/npm/quagga@0.12.1/dist/quagga.min.js"></script>
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
    <style>
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; align-items: center; justify-content: center; backdrop-filter: blur(5px); }
        .modal-content { background: #1f2937; padding: 25px; border-radius: 12px; width: 100%; max-width: 600px; border: 1px solid rgba(255,255,255,0.1); color: white; overflow-y: auto; max-height: 90vh; }
        .stat-card {
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.7), rgba(15, 23, 42, 0.8));
            border: 1px solid rgba(255, 255, 255, 0.05);
            padding: 22px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            border-color: rgba(129, 140, 248, 0.2);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
        }
        .stat-card-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        .stat-card h3 { font-size: 26px; font-weight: 700; margin: 0; color: #fff; }
        .stat-card p { color: var(--text-muted); font-size: 13px; margin: 2px 0 0 0; }
        
        .tab-btn { background: none; border: none; color: var(--text-muted); padding: 12px 20px; cursor: pointer; border-bottom: 2px solid transparent; font-size: 14px; transition: all 0.2s ease; }
        .tab-btn:hover { color: #fff; }
        .tab-btn.active { color: var(--primary); border-bottom-color: var(--primary); font-weight: 600; }
        #interactive.viewport { position: relative; width: 100%; height: 300px; overflow: hidden; border-radius: 8px; margin-bottom: 15px; border: 2px solid var(--primary); }
        #interactive.viewport > canvas, #interactive.viewport > video { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; }

        /* eCommerce Grid Style */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 24px;
            margin-bottom: 30px;
        }
        .product-card {
            background: linear-gradient(145deg, #1e293b, #0f172a);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            padding: 22px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.25);
            backdrop-filter: blur(10px);
        }
        .product-card:hover {
            transform: translateY(-6px);
            border-color: rgba(129, 140, 248, 0.4);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4), 0 10px 10px -5px rgba(129, 140, 248, 0.15);
        }
        .product-badge-group {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .product-category {
            background: rgba(129, 140, 248, 0.12);
            color: #a5b4fc;
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            border: 1px solid rgba(129, 140, 248, 0.2);
            letter-spacing: 0.5px;
        }
        .action-icon-btn {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: #9ca3af;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .action-icon-btn:hover {
            background: rgba(129, 140, 248, 0.25);
            color: #ffffff;
            border-color: rgba(129, 140, 248, 0.4);
        }
        .action-icon-btn.delete-btn:hover {
            background: rgba(239, 68, 68, 0.25);
            color: #fca5a5;
            border-color: rgba(239, 68, 68, 0.4);
        }
        .product-img-box {
            height: 110px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.02), rgba(255, 255, 255, 0));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
            border: 1px dashed rgba(255, 255, 255, 0.08);
            color: #64748b;
            font-size: 38px;
            transition: all 0.3s ease;
        }
        .product-card:hover .product-img-box {
            background: linear-gradient(135deg, rgba(129, 140, 248, 0.12), rgba(129, 140, 248, 0.02));
            border-color: rgba(129, 140, 248, 0.3);
            color: #818cf8;
            transform: scale(1.02);
        }
        .product-info {
            flex-grow: 1;
        }
        .product-name {
            font-size: 18px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 4px;
            letter-spacing: -0.3px;
        }
        .product-brand {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 18px;
            font-weight: 500;
        }
        .product-details-list {
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            padding-top: 14px;
            margin-bottom: 18px;
            font-size: 13px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .details-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .detail-label {
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
        }
        .detail-value {
            font-weight: 600;
            color: #cbd5e1;
        }
        .badge {
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-serial {
            background: rgba(56, 189, 248, 0.12);
            color: #38bdf8;
            border: 1px solid rgba(56, 189, 248, 0.2);
        }
        .badge-in-stock {
            background: rgba(16, 185, 129, 0.12);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }
        .badge-low-stock {
            background: rgba(239, 68, 68, 0.12);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        .code-styled {
            background: rgba(0,0,0,0.2);
            padding: 2px 6px;
            border-radius: 4px;
            color: #94a3b8;
            font-family: monospace;
            font-size: 11px;
        }
        .product-cta-group {
            display: flex;
            gap: 10px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            padding-top: 16px;
            margin-top: auto;
        }
        /* ── Modern Button Design System ── */
        .btn-prime {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.15);
            padding: 9px 18px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 14px rgba(99, 102, 241, 0.35);
            line-height: 1.4;
        }
        .btn-prime:hover {
            background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.45);
            color: #ffffff !important;
        }
        .btn-prime:active {
            transform: translateY(0);
        }

        .btn-action-sell {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #ffffff !important;
            border: none;
            padding: 7px 13px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 3px 10px rgba(16, 185, 129, 0.25);
        }
        .btn-action-sell:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-1.5px);
            box-shadow: 0 6px 14px rgba(16, 185, 129, 0.35);
        }

        .btn-action-adjust {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #ffffff !important;
            border: none;
            padding: 7px 13px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 3px 10px rgba(245, 158, 11, 0.25);
        }
        .btn-action-adjust:hover {
            background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
            transform: translateY(-1.5px);
            box-shadow: 0 6px 14px rgba(245, 158, 11, 0.35);
        }

        .btn-action-edit {
            background: rgba(255, 255, 255, 0.07);
            color: #e2e8f0 !important;
            border: 1px solid rgba(255, 255, 255, 0.12);
            padding: 7px 13px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            transition: all 0.2s ease;
            backdrop-filter: blur(4px);
        }
        .btn-action-edit:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.25);
            color: #ffffff !important;
            transform: translateY(-1.5px);
        }

        .btn-action-delete {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: #ffffff !important;
            border: none;
            padding: 7px 13px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 3px 10px rgba(239, 68, 68, 0.25);
        }
        .btn-action-delete:hover {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            transform: translateY(-1.5px);
            box-shadow: 0 6px 14px rgba(239, 68, 68, 0.35);
        }

        .cta-btn {
            flex-grow: 1;
            padding: 9px 15px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s ease;
            border: none;
        }
        .sell-cta {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }
        .sell-cta:hover {
            background: linear-gradient(135deg, #4f46e5, #4338ca);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(99, 102, 241, 0.4);
        }
        .adjust-cta {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #cbd5e1;
            flex-grow: 0;
            width: auto;
        }
        .adjust-cta:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
        }
        .assigned-status-banner {
            width: 100%;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.05);
            color: #64748b;
            padding: 9px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        /* ── Filter Bar ── */
        .filter-bar {
            background: rgba(30, 41, 59, 0.4);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            padding: 24px 30px;
            margin-bottom: 24px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .filter-row {
            display: flex;
            gap: 14px;
            align-items: center;
            flex-wrap: wrap;
        }
        .filter-label {
            font-size: 11px;
            font-weight: 700;
            color: #a5b4fc;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            width: 85px;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .filter-btn {
            padding: 8px 16px;
            background: rgba(15, 23, 42, 0.45);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            color: var(--text-muted);
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .filter-btn:hover {
            background: rgba(99, 102, 241, 0.12);
            border-color: rgba(99, 102, 241, 0.35);
            color: #fff;
            transform: translateY(-1px);
        }
        .filter-btn.active {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            border-color: #4f46e5;
            color: #fff !important;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
        }
        
        /* ── Modern Search Group ── */
        .search-group {
            display: flex;
            align-items: center;
            background: rgba(15, 23, 42, 0.45);
            border: 1.5px solid rgba(99, 102, 241, 0.15);
            border-radius: 12px;
            padding: 3px 6px 3px 14px;
            flex-grow: 1;
            transition: all 0.25s ease;
        }
        .search-group:focus-within {
            border-color: #6366f1;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.12);
            background: rgba(15, 23, 42, 0.6);
        }
        .search-input {
            background: transparent !important;
            border: none !important;
            color: #fff !important;
            padding: 8px 0;
            outline: none !important;
            font-family: 'Inter', sans-serif;
            font-size: 13.5px;
            width: 100%;
            box-shadow: none !important;
        }
        .search-btn {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            border: none;
            border-radius: 8px;
            color: #fff;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .search-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(99, 102, 241, 0.2);
        }

        /* ── Date Inputs ── */
        .date-input {
            background: rgba(15, 23, 42, 0.45);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            color: #fff;
            padding: 7px 12px;
            font-size: 12.5px;
            outline: none;
            transition: all 0.2s;
            color-scheme: dark;
        }
        .date-input:focus {
            border-color: #6366f1;
            background: rgba(15, 23, 42, 0.65);
        }

        @media (max-width: 1024px) {
            .main-content { padding: 80px 15px 15px !important; }
        }

        @media (max-width: 768px) {
            header { flex-direction: column; align-items: stretch !important; gap: 15px; }
            header .login-btn { width: 100% !important; }
            .admin-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 10px !important; }
            .stat-card { padding: 15px; }
            .stat-card h3 { font-size: 18px; }
            
            div[style*="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.05);"] {
                flex-direction: column;
                align-items: stretch !important;
            }
            div[style*="display: flex; gap: 10px;"] {
                overflow-x: auto;
                white-space: nowrap;
                padding-bottom: 5px;
            }
            form[style*="display: flex; gap: 10px; padding-bottom: 10px;"] {
                flex-direction: column;
            }
            form[style*="display: flex; gap: 10px; padding-bottom: 10px;"] input {
                width: 100% !important;
                margin-bottom: 5px;
            }
            form[style*="display: flex; gap: 10px; padding-bottom: 10px;"] .login-btn {
                width: 100% !important;
            }
            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .modal-content { width: 95% !important; padding: 15px !important; }
            .modal-content div[style*="display: grid;"] {
                grid-template-columns: 1fr !important;
                gap: 10px !important;
            }
        }

        @media (max-width: 480px) {
            .admin-grid { grid-template-columns: 1fr !important; }
        }
        /* Toggle Switch Styling */
        .switch {
            position: relative;
            display: inline-block;
            width: 38px;
            height: 20px;
        }
        .switch input { 
            opacity: 0;
            width: 0;
            height: 0;
        }
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(255,255,255,0.1);
            transition: .4s;
            border-radius: 20px;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 14px;
            width: 14px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        input:checked + .slider {
            background-color: var(--primary);
        }
        input:checked + .slider:before {
            transform: translateX(18px);
        }

        /* Three dots options menu */
        .dropdown-dots {
            position: relative;
            display: inline-block;
        }
        .dropdown-dots-btn {
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 16px;
            padding: 8px;
            border-radius: 4px;
            transition: background 0.2s;
        }
        .dropdown-dots-btn:hover {
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
        }
        .dropdown-dots-content {
            display: none;
            position: absolute;
            right: 0;
            background-color: #1e293b;
            min-width: 160px;
            box-shadow: 0px 10px 25px rgba(0,0,0,0.5);
            z-index: 100;
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 8px;
            overflow: hidden;
        }
        .dropdown-dots-content a, .dropdown-dots-content button {
            color: #d1d5db;
            padding: 10px 15px;
            text-decoration: none;
            display: block;
            text-align: left;
            background: none;
            border: none;
            width: 100%;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.2s;
        }
        .dropdown-dots-content a:hover, .dropdown-dots-content button:hover {
            background-color: #4f46e5 !important;
            color: #ffffff !important;
        }
        .dropdown-dots:hover .dropdown-dots-content {
            display: block;
        }

        /* Product Table Custom Styling */
        .prod-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .prod-table th {
            padding: 14px 16px;
            font-size: 12px;
            color: var(--text-muted);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            background: rgba(15, 23, 42, 0.4);
        }
        .prod-table td {
            padding: 16px;
            vertical-align: middle;
            border-bottom: 1px solid rgba(255,255,255,0.03);
        }
        .prod-thumb-box {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            background: rgba(255,255,255,0.02);
            border: 1px solid rgba(255,255,255,0.05);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: var(--primary);
        }
        .input-with-icon {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-with-icon i, .input-with-icon span.curr {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 14px;
            pointer-events: none;
            z-index: 2;
        }
        .input-with-icon .input-field {
            padding-left: 40px !important;
        }
        select.input-field {
            padding-top: 0 !important;
            padding-bottom: 0 !important;
        }

        /* ── Light Mode overrides ── */
        <?php if ($is_light_mode): ?>
        .stat-card {
            background: #ffffff !important;
            border: 1px solid rgba(99, 102, 241, 0.15) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03) !important;
        }
        .stat-card h3 {
            color: #0f172a !important;
        }
        .stat-card p {
            color: #64748b !important;
        }
        .product-card {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03) !important;
        }
        .product-name {
            color: #0f172a !important;
        }
        .prod-table {
            background: #ffffff !important;
        }
        .prod-table th {
            background: rgba(99, 102, 241, 0.06) !important;
            color: #4f46e5 !important;
            border-bottom: 1px solid rgba(99, 102, 241, 0.12) !important;
        }
        .prod-table td {
            color: #334155 !important;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05) !important;
        }
        .prod-table tr:hover {
            background: rgba(99, 102, 241, 0.03) !important;
        }
        .tab-btn {
            color: #64748b !important;
        }
        .tab-btn.active {
            color: #4f46e5 !important;
            border-bottom-color: #4f46e5 !important;
        }
        .input-field {
            background: #ffffff !important;
            border: 1.5px solid rgba(99, 102, 241, 0.3) !important;
            color: #0f172a !important;
        }
        .input-field:focus {
            background: #ffffff !important;
            border-color: #4f46e5 !important;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15) !important;
        }
        .modal-content {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
            color: #0f172a !important;
        }
        .modal-content label {
            color: #4f46e5 !important;
        }
        .modal-content h3, .modal-content h4 {
            color: #0f172a !important;
        }
        .dropdown-dots-content {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08) !important;
        }
        .dropdown-dots-content a, .dropdown-dots-content button {
            color: #334155 !important;
        }
        .dropdown-dots-content a:hover, .dropdown-dots-content button:hover {
            background-color: #4f46e5 !important;
            color: #ffffff !important;
        }

        /* Target all outer wrappers with hardcoded dark backgrounds */
        div[style*="background: #1f2937"],
        div[style*="background:#1f2937"] {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03) !important;
        }

        /* Target inline white text */
        [style*="color: #fff"],
        [style*="color:#fff"],
        [style*="color: #ffffff"],
        [style*="color:#ffffff"] {
            color: #0f172a !important;
        }

        /* Ensure special statuses/badges keep their color but standard text stays dark */
        .badge, .status-pill, .status-pill *, .badge * {
            color: inherit !important;
        }

        .prod-thumb-box {
            background: rgba(99, 102, 241, 0.06) !important;
            border: 1px solid rgba(99, 102, 241, 0.15) !important;
            color: #4f46e5 !important;
        }
        
        .prod-table td code {
            background: rgba(0, 0, 0, 0.05) !important;
            color: #334155 !important;
        }

        /* Fix border lines */
        div[style*="border-bottom: 1px solid rgba(255,255,255,0.05)"],
        tr[style*="border-bottom: 1px solid rgba(255,255,255,0.05)"],
        tr[style*="border-bottom: 1px solid rgba(255,255,255,0.02)"] {
            border-bottom-color: rgba(0, 0, 0, 0.06) !important;
        }

        .filter-bar {
            background: #ffffff !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03) !important;
        }
        .filter-label {
            color: #4f46e5 !important;
        }
        .filter-btn {
            background: #ffffff !important;
            border: 1px solid rgba(99, 102, 241, 0.2) !important;
            color: #4f46e5 !important;
        }
        .filter-btn:hover {
            background: #4f46e5 !important;
            color: #ffffff !important;
        }
        .filter-btn.active {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%) !important;
            color: #ffffff !important;
        }
        .search-group {
            background: #ffffff !important;
            border: 1.5px solid rgba(99, 102, 241, 0.3) !important;
        }
        .search-input {
            color: #0f172a !important;
        }
        .date-input {
            background: #ffffff !important;
            border: 1px solid rgba(99, 102, 241, 0.3) !important;
            color: #0f172a !important;
            color-scheme: light;
        }
        <?php endif; ?>
    </style>
</head>
<body>
    <?php
    $side_file = APPPATH . 'Views/company/includes/sidebar.php';
    if (file_exists($side_file)) { include $side_file; }
    ?>
    
    <main class="main-content">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <div>
                <?php if ($view === 'categories'): ?>
                    <h2 style="font-size: 24px; font-weight: 700;">Inventory Categories</h2>
                    <p style="color: var(--text-muted); font-size: 14px;">Grouped inventory items and statistics.</p>
                <?php elseif ($view === 'reports'): ?>
                    <h2 style="font-size: 24px; font-weight: 700;">Stock Valuation & Reports</h2>
                    <p style="color: var(--text-muted); font-size: 14px;">Complete overview of inventory stock, valuation, and sales metrics.</p>
                <?php elseif ($view === 'sells'): ?>
                    <h2 style="font-size: 24px; font-weight: 700;">Sales & Assignments History</h2>
                    <p style="color: var(--text-muted); font-size: 14px;">View log of sold and assigned inventory items.</p>
                <?php elseif ($view === 'add_sale'): ?>
                    <h2 style="font-size: 24px; font-weight: 700;">New Sale Assignment</h2>
                    <p style="color: var(--text-muted); font-size: 14px;">Sell or assign items to customers/resellers.</p>
                <?php elseif ($view === 'edit_sale'): ?>
                    <h2 style="font-size: 24px; font-weight: 700;">Edit Sale / Invoice</h2>
                    <p style="color: var(--text-muted); font-size: 14px;">Update sales details, quantities, and items.</p>
                <?php else: ?>
                    <h2 style="font-size: 24px; font-weight: 700;">Inventory Management</h2>
                    <p style="color: var(--text-muted); font-size: 14px;">Track assets, consumables, and assignments.</p>
                <?php endif; ?>
            </div>
            <?php if ($view === 'categories'): ?>
            <button class="btn-prime" onclick="openAddCategoryModal()">
                <i class="fas fa-plus"></i> Add Category
            </button>
            <?php elseif ($view === 'sells'): ?>
            <a href="sells.php?view=add_sale" class="btn-prime" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); box-shadow: 0 4px 14px rgba(16, 185, 129, 0.35);">
                <i class="fas fa-cart-plus" style="font-size: 14px;"></i> Add Sale
            </a>
            <?php elseif ($view === 'reports'): ?>
            <button onclick="window.print()" class="btn-prime" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); box-shadow: 0 4px 14px rgba(59, 130, 246, 0.35);">
                <i class="fas fa-print"></i> Print Report
            </button>
            <?php elseif ($view !== 'add_sale' && $view !== 'edit_sale'): ?>
            <button class="btn-prime" onclick="openAddModal()">
                <i class="fas fa-plus"></i> Add New Item
            </button>
            <?php endif; ?>
        </header>

        <!-- Stats Grid -->
        <?php if ($view !== 'reports'): ?>
        <div class="admin-grid" style="grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px;">
            <div class="stat-card">
                <div class="stat-card-icon" style="background: rgba(96, 165, 250, 0.12); color: #60a5fa;">
                    <i class="fas fa-boxes"></i>
                </div>
                <div>
                    <h3><?= $stats['total_items'] ?></h3>
                    <p>Total Items</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon" style="background: rgba(245, 158, 11, 0.12); color: #f59e0b;">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div>
                    <h3><?= $stats['low_stock'] ?></h3>
                    <p>Low Stock Items</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon" style="background: rgba(16, 185, 129, 0.12); color: #10b981;">
                    <i class="fas fa-user-tag"></i>
                </div>
                <div>
                    <h3><?= $stats['assigned'] ?></h3>
                    <p>Assigned to Users</p>
                </div>
            </div>
            <a href="sells.php" class="stat-card" style="text-decoration: none;">
                <div class="stat-card-icon" style="background: rgba(129, 140, 248, 0.12); color: #818cf8;">
                    <i class="fas fa-history"></i>
                </div>
                <div>
                    <h3>History</h3>
                    <p>View Sells / Logs</p>
                </div>
            </a>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div style="padding: 12px; background: rgba(239, 68, 68, 0.1); color: #fca5a5; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2);">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($view === 'products'): ?>
        <!-- Filters -->
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.05); margin-bottom: 20px; padding-bottom: 0;">
            <div style="display: flex; gap: 10px;">
                <a href="products.php?type=all" class="tab-btn <?= $filter_type=='all'?'active':'' ?>">All Items</a>
                <a href="products.php?type=serialized" class="tab-btn <?= $filter_type=='serialized'?'active':'' ?>">Assets (Serialized)</a>
                <a href="products.php?type=consumable" class="tab-btn <?= $filter_type=='consumable'?'active':'' ?>">Consumables</a>
            </div>
            <form style="display: flex; gap: 10px; padding-bottom: 10px;" method="GET">
                <input type="hidden" name="view" value="products">
                <input type="hidden" name="type" value="<?= htmlspecialchars($filter_type) ?>">
                <input type="text" name="search" id="inventorySearch" placeholder="Search products..." class="input-field" value="<?= htmlspecialchars($search) ?>" style="padding: 8px 15px; width: 250px;">
                <button type="submit" class="btn-prime" style="padding: 8px 16px;"><i class="fas fa-search"></i></button>
            </form>
        </div>

        <!-- Premium List Table View -->
        <div style="background: #1f2937; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05); overflow: hidden; box-shadow: 0 4px 30px rgba(0, 0, 0, 0.25); margin-bottom: 30px;">
            <div style="overflow-x: auto; overflow-y: hidden;">
                <table class="prod-table">
                    <thead>
                        <tr>
                            <th style="width: 40px; padding: 16px;"><input type="checkbox" style="cursor: pointer;"></th>
                            <th>Thumb</th>
                            <th>Name / Brand</th>
                            <th>Price Details</th>
                            <th>Info</th>
                            <th>Status / Stock</th>
                            <th style="text-align: right;">Options</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($stock)): ?>
                            <tr>
                                <td colspan="7" style="padding: 40px; text-align: center; color: var(--text-muted);">
                                    <i class="fas fa-box-open" style="font-size: 40px; margin-bottom: 10px; display: block; opacity: 0.5;"></i>
                                    No products found.
                                </td>
                            </tr>
                        <?php else: foreach($stock as $index => $s): 
                            $is_low = ($s['type'] === 'consumable' && $s['quantity'] <= $s['min_quantity']);
                            
                            // Determine icon based on category
                            $cat_icon = 'fa-box';
                            $cat_lower = strtolower($s['category'] ?? '');
                            if (strpos($cat_lower, 'router') !== false) {
                                $cat_icon = 'fa-wifi';
                            } elseif (strpos($cat_lower, 'onu') !== false) {
                                $cat_icon = 'fa-network-wired';
                            } elseif (strpos($cat_lower, 'cable') !== false) {
                                $cat_icon = 'fa-ethernet';
                            } elseif (strpos($cat_lower, 'connector') !== false) {
                                $cat_icon = 'fa-circle-nodes';
                            } elseif (strpos($cat_lower, 'switch') !== false) {
                                $cat_icon = 'fa-server';
                            } elseif (strpos($cat_lower, 'tool') !== false) {
                                $cat_icon = 'fa-tools';
                            }
                        ?>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.02); transition: background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.01)'" onmouseout="this.style.background='transparent'">
                                <td style="padding: 16px;"><input type="checkbox" style="cursor: pointer;"></td>
                                <td>
                                    <div class="prod-thumb-box">
                                        <i class="fas <?= $cat_icon ?>"></i>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size: 14px; font-weight: 600; color: #fff;">
                                        <?= htmlspecialchars($s['item_name'] ?? '') ?>
                                        <?php if (!empty($s['model'])): ?>
                                            <span style="font-size: 12px; color: var(--text-muted); font-weight: 400; display: block; margin-top: 2px;">
                                                Model: <?= htmlspecialchars($s['model']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                                        <?= htmlspecialchars($s['brand'] ?: 'No Brand') ?>
                                    </div>
                                </td>
                                <td>
                                    <span style="font-size: 11px; color: var(--text-muted); display: block;">Price</span>
                                    <span style="font-size: 14px; font-weight: 700; color: #fff;">৳<?= number_format($s['price'] ?? 0, 2) ?></span>
                                </td>
                                <td>
                                    <div style="font-size: 12px; color: var(--text-muted);">
                                        Supplier: <strong style="color: #fff;"><?= htmlspecialchars($s['supplier'] ?: 'N/A') ?></strong>
                                    </div>
                                    <?php if ($s['type'] === 'serialized' && $s['serial_no']): ?>
                                        <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">
                                            S/N: <code style="background: rgba(255,255,255,0.05); padding: 1px 4px; border-radius: 4px;"><?= htmlspecialchars($s['serial_no']) ?></code>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($s['type'] === 'serialized'): ?>
                                        <span class="badge badge-serial" style="padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600;">
                                            <?= ucfirst(str_replace('_', ' ', $s['status'])) ?>
                                        </span>
                                        <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px; font-weight: 600;">
                                            Qty: <?= $s['quantity'] . ' ' . htmlspecialchars($s['unit'] ?? 'pcs') ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge <?= $is_low ? 'badge-low-stock' : 'badge-in-stock' ?>" style="padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600;">
                                            <?= $s['quantity'] . ' ' . htmlspecialchars($s['unit'] ?? 'pcs') ?>
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if ($s['status'] == 'assigned'): ?>
                                        <div style="font-size: 11px; color: #60a5fa; margin-top: 4px; font-weight: 600;">
                                            @<?= htmlspecialchars($s['assigned_to'] ?? '') ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right; padding: 16px;">
                                    <div style="display: flex; gap: 8px; justify-content: flex-end; align-items: center; flex-wrap: wrap;">
                                        <?php if ($s['status'] == 'in_stock'): ?>
                                            <a href="sells.php?view=add_sale&stock_id=<?= $s['id'] ?>" class="btn-action-sell">
                                                <i class="fas fa-shopping-cart"></i> Sell / Assign
                                            </a>
                                        <?php endif; ?>
                                        
                                        <button onclick='openStockModal(<?= json_encode($s) ?>)' class="btn-action-adjust">
                                            <i class="fas fa-boxes"></i> Adjust Stock
                                        </button>
                                        
                                        <button onclick='openEditModal(<?= json_encode($s) ?>)' class="btn-action-edit">
                                            <i class="fas fa-edit"></i> Edit Product
                                        </button>
                                        
                                        <a href="?delete_id=<?= $s['id'] ?>" onclick="return confirm('Delete this item?')" class="btn-action-delete">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php elseif ($view === 'categories'): ?>
        <!-- Category Filters & Bulk Actions -->
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.05); margin-bottom: 25px; padding-bottom: 15px; flex-wrap: wrap; gap: 15px;">
            <form style="display: flex; gap: 10px;" method="GET" action="categories.php">
                <div class="search-group" style="width: 280px; max-width: 100%;">
                    <i class="fas fa-search" style="color: #64748b; font-size: 14px;"></i>
                    <input type="text" name="category_search" value="<?= htmlspecialchars($cat_search ?? '') ?>" placeholder="Search Categories..." class="search-input" style="padding-left: 10px;">
                    <button type="submit" class="search-btn"><i class="fas fa-arrow-right"></i></button>
                </div>
            </form>
            
            <div style="display: flex; gap: 15px; align-items: center;">
                <label style="display: inline-flex; align-items: center; gap: 8px; color: var(--text-muted); cursor: pointer; font-size: 12px; font-weight: 700; user-select: none; letter-spacing: 0.5px; text-transform: uppercase;">
                    <input type="checkbox" id="selectAllCategories" style="cursor: pointer; width: 16px; height: 16px; accent-color: var(--primary);">
                    Select All
                </label>
                <div class="dropdown-dots" style="position: relative;">
                    <button class="login-btn dropdown-dots-btn" style="width: auto; padding: 8px 15px; white-space: nowrap; height: 38px; display: inline-flex; align-items: center; gap: 6px; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #f87171;">
                        Bulk Action <i class="fas fa-chevron-down" style="font-size: 11px;"></i>
                    </button>
                    <div class="dropdown-dots-content" style="min-width: 150px; right: 0; top: 100%;">
                        <button onclick="bulkDeleteCategories()" style="color: #ef4444; width: 100%; text-align: left; background: none; border: none; padding: 10px 15px; cursor: pointer; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-trash"></i> Delete Selected
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modern Category Cards Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-bottom: 40px;">
            <?php if (empty($categories_data)): ?>
                <div style="grid-column: 1 / -1; background: rgba(15,23,42,0.4); border: 1px dashed rgba(255,255,255,0.08); border-radius: 16px; padding: 60px; text-align: center; color: var(--text-muted);">
                    <i class="fas fa-tags" style="font-size: 48px; margin-bottom: 15px; display: block; opacity: 0.4; color: var(--primary);"></i>
                    <p style="font-size: 16px; font-weight: 500;">No categories found.</p>
                </div>
            <?php else: foreach($categories_data as $index => $cat): 
                $cat_icon = !empty($cat['category_icon']) ? $cat['category_icon'] : 'fa-tag';
                if (empty($cat['category_icon'])) {
                    $cat_lower = strtolower($cat['category_name']);
                    if (strpos($cat_lower, 'router') !== false) {
                        $cat_icon = 'fa-wifi';
                    } elseif (strpos($cat_lower, 'onu') !== false) {
                        $cat_icon = 'fa-network-wired';
                    } elseif (strpos($cat_lower, 'cable') !== false) {
                        $cat_icon = 'fa-ethernet';
                    } elseif (strpos($cat_lower, 'connector') !== false) {
                        $cat_icon = 'fa-circle-nodes';
                    } elseif (strpos($cat_lower, 'switch') !== false) {
                        $cat_icon = 'fa-server';
                    } elseif (strpos($cat_lower, 'tool') !== false) {
                        $cat_icon = 'fa-tools';
                    }
                }
            ?>
                <div class="product-card" style="padding: 24px; display: flex; flex-direction: column; justify-content: space-between; min-height: 230px;">
                    <!-- Top Section with Checkbox and Icon -->
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div class="prod-thumb-box" style="width: 46px; height: 46px; font-size: 18px; border-radius: 10px; background: rgba(129, 140, 248, 0.1); border: 1px solid rgba(129, 140, 248, 0.2); color: var(--primary); display: flex; align-items: center; justify-content: center;">
                            <i class="fas <?= $cat_icon ?>"></i>
                        </div>
                        <input type="checkbox" class="cat-select" value="<?= $cat['id'] ?>" style="cursor: pointer; width: 18px; height: 18px; accent-color: var(--primary); margin-top: 4px;">
                    </div>

                    <!-- Middle Section with Name and Stats -->
                    <div style="flex-grow: 1; margin-bottom: 15px;">
                        <h4 style="font-size: 16px; font-weight: 700; color: #fff; text-transform: uppercase; margin: 0 0 10px 0; letter-spacing: 0.5px;"><?= htmlspecialchars($cat['category_name']) ?></h4>
                        
                        <div style="display: flex; flex-direction: column; gap: 8px; background: rgba(0,0,0,0.15); padding: 10px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.02);">
                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12px;">
                                <span style="color: var(--text-muted);"><i class="fas fa-boxes" style="margin-right: 6px; width: 14px; color: #818cf8;"></i> Total Items</span>
                                <span style="font-weight: 600; color: #34d399;"><?= (int)$cat['total_items'] ?> Items</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12px;">
                                <span style="color: var(--text-muted);"><i class="fas fa-barcode" style="margin-right: 6px; width: 14px; color: #818cf8;"></i> Assets (Serialized)</span>
                                <span style="font-weight: 600; color: #38bdf8;"><?= (int)$cat['serialized_count'] ?> Serialized</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12px;">
                                <span style="color: var(--text-muted);"><i class="fas fa-tags" style="margin-right: 6px; width: 14px; color: #818cf8;"></i> Consumables</span>
                                <span style="font-weight: 600; color: #f59e0b;"><?= (int)$cat['consumable_count'] ?> Pcs</span>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Action Buttons -->
                    <div style="display: flex; gap: 8px; border-top: 1px solid rgba(255, 255, 255, 0.05); padding-top: 12px;">
                        <a href="products.php?search=<?= urlencode($cat['category_name']) ?>" class="btn-action-sell" style="flex-grow: 1; justify-content: center;">
                            <i class="fas fa-eye"></i> View
                        </a>
                        <button onclick='openEditCategoryModal(<?= json_encode(['id' => $cat['id'], 'name' => $cat['category_name'], 'icon' => $cat_icon]) ?>)' class="btn-action-edit">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <a href="categories.php?delete_category_id=<?= $cat['id'] ?>" onclick="return confirm('Delete this category?')" class="btn-action-delete">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
        <?php elseif ($view === 'sells'): ?>
        <!-- Sells View Filters -->
        <div class="filter-bar">
            <!-- Type Filter -->
            <div class="filter-row">
                <span class="filter-label"><i class="fas fa-sliders-h" style="font-size:12px; color:#818cf8; width: 14px;"></i> Type</span>
                <a href="<?= getSellFilterUrl(['sell_type' => 'all']) ?>" class="filter-btn <?= $sell_type === 'all' ? 'active' : '' ?>">All</a>
                <a href="<?= getSellFilterUrl(['sell_type' => 'sold']) ?>" class="filter-btn <?= $sell_type === 'sold' ? 'active' : '' ?>">Sold</a>
                <a href="<?= getSellFilterUrl(['sell_type' => 'assigned']) ?>" class="filter-btn <?= $sell_type === 'assigned' ? 'active' : '' ?>">Assigned</a>
            </div>
            
        <!-- Sells View Filters -->
        <div class="filter-bar" style="background: rgba(30, 41, 59, 0.35); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 16px; padding: 20px; margin-bottom: 25px; display: flex; flex-direction: column; gap: 15px;">
            <!-- Filter Top Row: Search and Type -->
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <form method="GET" action="sells.php" style="display: flex; gap: 10px; align-items: center; flex-grow: 1; max-width: 500px;">
                    <?php if (isset($_GET['sell_payment_status'])): ?><input type="hidden" name="sell_payment_status" value="<?= htmlspecialchars($_GET['sell_payment_status']) ?>"><?php endif; ?>
                    <?php if (isset($_GET['sell_type'])): ?><input type="hidden" name="sell_type" value="<?= htmlspecialchars($_GET['sell_type']) ?>"><?php endif; ?>
                    <?php if (isset($_GET['sell_date_filter'])): ?><input type="hidden" name="sell_date_filter" value="<?= htmlspecialchars($_GET['sell_date_filter']) ?>"><?php endif; ?>
                    <?php if (isset($_GET['sell_start_date'])): ?><input type="hidden" name="sell_start_date" value="<?= htmlspecialchars($_GET['sell_start_date']) ?>"><?php endif; ?>
                    <?php if (isset($_GET['sell_end_date'])): ?><input type="hidden" name="sell_end_date" value="<?= htmlspecialchars($_GET['sell_end_date']) ?>"><?php endif; ?>

                    <div class="search-group" style="width: 100%;">
                        <i class="fas fa-search" style="color: #64748b; font-size: 14px;"></i>
                        <input type="text" name="sell_search" value="<?= htmlspecialchars($sell_search) ?>" placeholder="Search Invoice, Customer Name, Phone..." class="search-input" style="padding-left: 10px;">
                        <button type="submit" class="search-btn"><i class="fas fa-search"></i></button>
                        <?php if ($sell_search !== ''): ?>
                            <a href="sells.php?<?= http_build_query(array_diff_key($_GET, ['sell_search' => ''])) ?>" class="search-btn" style="background:transparent; border: 1px solid var(--glass-border); color:var(--text-muted); padding: 8px 12px; margin-left: 6px; text-decoration: none;"><i class="fas fa-times"></i></a>
                        <?php endif; ?>
                    </div>
                </form>

                <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                    <a href="<?= getSellFilterUrl(['sell_type' => 'all']) ?>" class="filter-btn <?= $sell_type === 'all' ? 'active' : '' ?>" style="padding: 7px 14px; font-size: 12px; height: 36px; border-radius: 8px;">All Types</a>
                    <a href="<?= getSellFilterUrl(['sell_type' => 'sold']) ?>" class="filter-btn <?= $sell_type === 'sold' ? 'active' : '' ?>" style="padding: 7px 14px; font-size: 12px; height: 36px; border-radius: 8px;"><i class="fas fa-receipt" style="margin-right: 5px;"></i> Sold</a>
                    <a href="<?= getSellFilterUrl(['sell_type' => 'assigned']) ?>" class="filter-btn <?= $sell_type === 'assigned' ? 'active' : '' ?>" style="padding: 7px 14px; font-size: 12px; height: 36px; border-radius: 8px;"><i class="fas fa-user-check" style="margin-right: 5px;"></i> Assigned</a>
                </div>
            </div>

            <!-- Filter Bottom Row: Date and Payment -->
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 15px;">
                <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                    <span style="font-size: 11px; font-weight: 700; color: #a5b4fc; text-transform: uppercase; letter-spacing: 0.5px; display: inline-flex; align-items: center; gap: 6px;"><i class="fas fa-calendar-alt"></i> Date Range</span>
                    <a href="<?= getSellFilterUrl(['sell_date_filter' => 'all']) ?>" class="filter-btn <?= $sell_date_filter === 'all' ? 'active' : '' ?>" style="padding: 6px 12px; font-size: 12px; border-radius: 6px;">All</a>
                    <a href="<?= getSellFilterUrl(['sell_date_filter' => 'today']) ?>" class="filter-btn <?= $sell_date_filter === 'today' ? 'active' : '' ?>" style="padding: 6px 12px; font-size: 12px; border-radius: 6px;">Today</a>
                    <a href="<?= getSellFilterUrl(['sell_date_filter' => 'month']) ?>" class="filter-btn <?= $sell_date_filter === 'month' ? 'active' : '' ?>" style="padding: 6px 12px; font-size: 12px; border-radius: 6px;">This Month</a>
                    <a href="<?= getSellFilterUrl(['sell_date_filter' => 'custom']) ?>" class="filter-btn <?= $sell_date_filter === 'custom' ? 'active' : '' ?>" style="padding: 6px 12px; font-size: 12px; border-radius: 6px;" onclick="document.getElementById('sell_custom_dates').style.display='flex'; return false;">Custom</a>
                    
                    <div id="sell_custom_dates" style="display: <?= $sell_date_filter === 'custom' ? 'flex' : 'none' ?>; gap: 8px; align-items: center;">
                        <input type="date" id="sell_start_date" value="<?= $sell_start_date ?? '' ?>" class="date-input" style="height: 32px; padding: 4px 10px; font-size: 12px;">
                        <span style="color: var(--text-muted); font-size: 12px;">to</span>
                        <input type="date" id="sell_end_date" value="<?= $sell_end_date ?? '' ?>" class="date-input" style="height: 32px; padding: 4px 10px; font-size: 12px;">
                        <button onclick="applySellCustomFilter()" class="search-btn" style="padding: 5px 12px; font-size: 12px; border-radius: 6px; height: 32px;">Apply</button>
                    </div>
                </div>

                <div style="display: flex; gap: 12px; align-items: center;">
                    <span style="font-size: 11px; font-weight: 700; color: #a5b4fc; text-transform: uppercase; letter-spacing: 0.5px; display: inline-flex; align-items: center; gap: 6px;"><i class="fas fa-credit-card"></i> Payment</span>
                    <a href="<?= getSellFilterUrl(['sell_payment_status' => 'all']) ?>" class="filter-btn <?= $sell_payment_status === 'all' ? 'active' : '' ?>" style="padding: 6px 12px; font-size: 12px; border-radius: 6px;">All</a>
                    <a href="<?= getSellFilterUrl(['sell_payment_status' => 'paid']) ?>" class="filter-btn <?= $sell_payment_status === 'paid' ? 'active' : '' ?>" style="padding: 6px 12px; font-size: 12px; border-radius: 6px;">Paid</a>
                    <a href="<?= getSellFilterUrl(['sell_payment_status' => 'unpaid']) ?>" class="filter-btn <?= $sell_payment_status === 'unpaid' ? 'active' : '' ?>" style="padding: 6px 12px; font-size: 12px; border-radius: 6px;">Unpaid</a>
                </div>
            </div>
        </div>

        <!-- Premium List Table View -->
        <div style="background: rgba(30, 41, 59, 0.4); border-radius: 16px; border: 1px solid rgba(255,255,255,0.05); overflow: hidden; box-shadow: 0 4px 30px rgba(0, 0, 0, 0.25); margin-top: 15px; overflow-x: auto;">
            <table class="prod-table">
                <thead>
                    <tr style="background: rgba(15, 23, 42, 0.55); border-bottom: 1px solid rgba(255,255,255,0.05);">
                        <th style="padding: 18px 16px; font-size: 12.5px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Invoice No</th>
                        <th style="padding: 18px 16px; font-size: 12.5px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Date & Time</th>
                        <th style="padding: 18px 16px; font-size: 12.5px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Customer Details</th>
                        <th style="padding: 18px 16px; font-size: 12.5px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; text-align: center;">Items Count</th>
                        <th style="padding: 18px 16px; font-size: 12.5px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; text-align: right;">Total Amount</th>
                        <th style="padding: 18px 16px; font-size: 12.5px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; text-align: center;">Payment Status</th>
                        <th style="padding: 18px 16px; font-size: 12.5px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; text-align: right;">Options</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sells_data)): ?>
                        <tr>
                            <td colspan="7" style="padding: 50px; text-align: center; color: var(--text-muted);">
                                <i class="fas fa-file-invoice-dollar" style="font-size: 44px; margin-bottom: 12px; display: block; opacity: 0.4; color: var(--primary);"></i>
                                <span style="font-size: 14px; font-weight: 500;">No sales or assignment invoices found.</span>
                            </td>
                        </tr>
                    <?php else: foreach($sells_data as $inv_key => $inv): 
                        $date_str = date('M d, Y h:i A', strtotime($inv['assigned_at']));
                        $items_count = 0;
                        $sale_items = [];
                        foreach ($inv['items'] as $it) {
                            $items_count += $it['quantity'];
                            $sale_items[] = "{$it['quantity']} x {$it['item_name']}" . ($it['model'] ? " ({$it['model']})" : "");
                        }
                        $sale_items_str = implode("\n", $sale_items);
                    ?>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.02); transition: background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.015)'" onmouseout="this.style.background='transparent'">
                            <td style="padding: 16px; font-size: 13.5px; color: #fff; font-weight: 600;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-file-invoice" style="color: var(--primary); font-size: 14px;"></i>
                                    <a href="javascript:void(0)" onclick="openInvoiceDetailsModal('<?= htmlspecialchars($inv_key) ?>')" title="<?= htmlspecialchars($sale_items_str) ?>" style="color: #fff; text-decoration: none; border-bottom: 1px dotted rgba(255,255,255,0.3); padding-bottom: 1px;">
                                        <?= htmlspecialchars($inv['invoice_no']) ?>
                                    </a>
                                </div>
                            </td>
                            <td style="padding: 16px; font-size: 13px; color: #cbd5e1;">
                                <?= $date_str ?>
                            </td>
                            <td style="padding: 16px; font-size: 13px;">
                                <?php if ($inv['username']): ?>
                                    <div style="display: flex; flex-direction: column; gap: 2px;">
                                        <span style="font-weight: 600; color: #60a5fa; font-size: 13px; display: inline-flex; align-items: center; gap: 4px;">
                                            <i class="fas fa-user-circle" style="font-size: 12px;"></i> @<?= htmlspecialchars($inv['username']) ?>
                                        </span>
                                        <span style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($inv['fullname'] ?? '') ?></span>
                                    </div>
                                <?php elseif (!empty($inv['customer_name']) || !empty($inv['customer_phone'])): ?>
                                    <div style="display: flex; flex-direction: column; gap: 2px;">
                                        <span style="font-weight: 600; color: #fb7185; font-size: 13px; display: inline-flex; align-items: center; gap: 4px;">
                                            <i class="fas fa-user-tag" style="font-size: 12px;"></i> <?= htmlspecialchars($inv['customer_name'] ?: 'Guest') ?>
                                        </span>
                                        <?php if (!empty($inv['customer_phone'])): ?>
                                            <span style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($inv['customer_phone']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color: var(--text-muted); font-style: italic; font-size: 12.5px;">Walk-in Customer</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 16px; font-size: 13px; color: #fff; text-align: center; font-weight: 500;">
                                <span class="badge" style="background: rgba(255,255,255,0.05); color: #cbd5e1; border: 1px solid rgba(255,255,255,0.08); padding: 4px 8px; border-radius: 6px;">
                                    <?= $items_count ?> Pcs
                                </span>
                            </td>
                            <td style="padding: 16px; font-size: 14px; color: #34d399; font-weight: 700; text-align: right; letter-spacing: -0.3px;">
                                ৳<?= number_format($inv['total_amount'], 2) ?>
                            </td>
                            <td style="padding: 16px; font-size: 13px; text-align: center;">
                                <?php if ($inv['payment_status'] === 'paid'): ?>
                                    <span class="badge" style="background: rgba(16, 185, 129, 0.12); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; letter-spacing: 0.3px; text-transform: uppercase;">Paid</span>
                                <?php else: ?>
                                    <span class="badge" style="background: rgba(239, 68, 68, 0.12); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; letter-spacing: 0.3px; text-transform: uppercase;">Unpaid</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 16px; font-size: 13px; text-align: right;">
                                <div style="display: flex; gap: 8px; justify-content: flex-end; align-items: center; flex-wrap: wrap;">
                                    <button onclick="openInvoiceDetailsModal('<?= htmlspecialchars($inv_key) ?>')" class="login-btn" style="width: auto; padding: 6px 10px; font-size: 12px; height: 32px; width: 32px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; background: rgba(96, 165, 250, 0.12); border: 1px solid rgba(96, 165, 250, 0.2); color: #60a5fa; cursor: pointer;" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="view_sale_invoice.php?invoice_no=<?= urlencode($inv['invoice_no']) ?>" target="_blank" class="login-btn" style="width: auto; padding: 6px 10px; font-size: 12px; height: 32px; width: 32px; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.2); color: #34d399; cursor: pointer;" title="Print Invoice">
                                        <i class="fas fa-print"></i>
                                    </a>
                                    <button onclick="copySaleShareLink('<?= htmlspecialchars($inv['invoice_no']) ?>')" class="login-btn" style="width: auto; padding: 6px 10px; font-size: 12px; height: 32px; width: 32px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.2); color: #fbbf24; cursor: pointer;" title="Copy Link">
                                        <i class="fas fa-share-alt"></i>
                                    </button>
                                    <a href="sells.php?view=edit_sale&invoice_no=<?= urlencode($inv['invoice_no']) ?>" class="login-btn" style="width: auto; padding: 6px 10px; font-size: 12px; height: 32px; width: 32px; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; background: rgba(129, 140, 248, 0.12); border: 1px solid rgba(129, 140, 248, 0.2); color: #a5b4fc; cursor: pointer;" title="Edit Invoice">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="sells.php?delete_invoice=<?= urlencode($inv['invoice_no']) ?>" onclick="return confirm('Are you sure you want to delete this invoice? The stock will be restored.')" class="login-btn" style="width: auto; padding: 6px 10px; font-size: 12px; height: 32px; width: 32px; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; background: rgba(239, 68, 68, 0.12); border: 1px solid rgba(239, 68, 68, 0.2); color: #f87171; cursor: pointer;" title="Delete Invoice">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php elseif ($view === 'reports'): ?>
        <!-- Reports Filter Bar -->
        <div class="filter-bar" style="background: rgba(30, 41, 59, 0.35); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 16px; padding: 20px; margin-bottom: 25px;">
            <form method="GET" action="reports.php" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <!-- Category Select -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-size: 11px; font-weight: 700; color: #a5b4fc; text-transform: uppercase; letter-spacing: 0.5px;">Filter by Category</label>
                    <select name="rep_category" class="date-input" style="height: 38px; min-width: 180px; background: rgba(15, 23, 42, 0.6);">
                        <option value="all">-- All Categories --</option>
                        <?php foreach($all_categories as $c): ?>
                            <option value="<?= htmlspecialchars($c['name']) ?>" <?= $rep_category === $c['name'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Supplier Select -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-size: 11px; font-weight: 700; color: #a5b4fc; text-transform: uppercase; letter-spacing: 0.5px;">Filter by Supplier</label>
                    <select name="rep_supplier" class="date-input" style="height: 38px; min-width: 180px; background: rgba(15, 23, 42, 0.6);">
                        <option value="all">-- All Suppliers --</option>
                        <?php foreach($all_suppliers as $s): ?>
                            <option value="<?= htmlspecialchars($s['supplier']) ?>" <?= $rep_supplier === $s['supplier'] ? 'selected' : '' ?>><?= htmlspecialchars($s['supplier']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Date Filter Select -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-size: 11px; font-weight: 700; color: #a5b4fc; text-transform: uppercase; letter-spacing: 0.5px;">Date Range</label>
                    <select name="rep_date_filter" id="rep_date_filter" class="date-input" style="height: 38px; min-width: 150px; background: rgba(15, 23, 42, 0.6);" onchange="toggleRepCustomDates()">
                        <option value="all" <?= $rep_date_filter === 'all' ? 'selected' : '' ?>>-- All Time --</option>
                        <option value="today" <?= $rep_date_filter === 'today' ? 'selected' : '' ?>>Today</option>
                        <option value="yesterday" <?= $rep_date_filter === 'yesterday' ? 'selected' : '' ?>>Yesterday</option>
                        <option value="this_week" <?= $rep_date_filter === 'this_week' ? 'selected' : '' ?>>This Week</option>
                        <option value="this_month" <?= $rep_date_filter === 'this_month' ? 'selected' : '' ?>>This Month</option>
                        <option value="last_month" <?= $rep_date_filter === 'last_month' ? 'selected' : '' ?>>Last Month</option>
                        <option value="this_year" <?= $rep_date_filter === 'this_year' ? 'selected' : '' ?>>This Year</option>
                        <option value="custom" <?= $rep_date_filter === 'custom' ? 'selected' : '' ?>>Custom Range</option>
                    </select>
                </div>

                <!-- Custom Dates Wrapper -->
                <div id="rep_custom_date_inputs" style="display: <?= $rep_date_filter === 'custom' ? 'flex' : 'none' ?>; gap: 10px; align-items: center;">
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <label style="font-size: 11px; font-weight: 700; color: #a5b4fc; text-transform: uppercase; letter-spacing: 0.5px;">Start Date</label>
                        <input type="date" name="rep_start_date" class="date-input" style="height: 38px; background: rgba(15, 23, 42, 0.6); color: #fff; border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; padding: 0 10px;" value="<?= htmlspecialchars($rep_start_date) ?>">
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <label style="font-size: 11px; font-weight: 700; color: #a5b4fc; text-transform: uppercase; letter-spacing: 0.5px;">End Date</label>
                        <input type="date" name="rep_end_date" class="date-input" style="height: 38px; background: rgba(15, 23, 42, 0.6); color: #fff; border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; padding: 0 10px;" value="<?= htmlspecialchars($rep_end_date) ?>">
                    </div>
                </div>

                <!-- Action Buttons -->
                <div style="display: flex; gap: 10px; align-self: flex-end; height: 38px;">
                    <button type="submit" class="search-btn" style="padding: 0 20px; font-size: 13px; font-weight: 600; border-radius: 10px; height: 100%;">
                        <i class="fas fa-filter" style="margin-right: 5px;"></i> Apply Filters
                    </button>
                    <?php if ($rep_category !== 'all' || $rep_supplier !== 'all' || $rep_date_filter !== 'all'): ?>
                        <a href="reports.php" class="search-btn" style="background: rgba(255, 255, 255, 0.05); border: 1px solid var(--glass-border); color: #fff; padding: 0 15px; border-radius: 10px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; height: 100%;">
                            <i class="fas fa-times" style="margin-right: 5px;"></i> Reset
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Premium Stock Report Dashboard -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div class="stat-card" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.15), rgba(79, 70, 229, 0.2)); border-color: rgba(99, 102, 241, 0.3);">
                <div class="stat-card-icon" style="background: rgba(99, 102, 241, 0.2); color: #818cf8; font-size: 22px;">
                    <i class="fas fa-coins"></i>
                </div>
                <div>
                    <h3 style="font-size: 22px;">৳<?= number_format($report_stats['total_value'], 2) ?></h3>
                    <p style="text-transform: uppercase; font-size: 10px; font-weight: 700; letter-spacing: 0.5px; color: #a5b4fc;">Current Stock Value</p>
                </div>
            </div>

            <div class="stat-card" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.15), rgba(5, 150, 105, 0.2)); border-color: rgba(16, 185, 129, 0.3);">
                <div class="stat-card-icon" style="background: rgba(16, 185, 129, 0.2); color: #34d399; font-size: 22px;">
                    <i class="fas fa-hand-holding-usd"></i>
                </div>
                <div>
                    <h3 style="font-size: 22px;">৳<?= number_format($report_stats['total_sales_amount'], 2) ?></h3>
                    <p style="text-transform: uppercase; font-size: 10px; font-weight: 700; letter-spacing: 0.5px; color: #34d399;">Total Sales Revenue</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-card-icon" style="background: rgba(56, 189, 248, 0.12); color: #38bdf8; font-size: 22px;">
                    <i class="fas fa-boxes"></i>
                </div>
                <div>
                    <h3 style="font-size: 22px;"><?= (int)$report_stats['total_items_qty'] ?></h3>
                    <p style="text-transform: uppercase; font-size: 10px; font-weight: 700; letter-spacing: 0.5px;">Items in Stock</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-card-icon" style="background: rgba(251, 191, 36, 0.12); color: #fbbf24; font-size: 22px;">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div>
                    <h3 style="font-size: 22px;"><?= (int)$report_stats['total_sold_qty'] ?></h3>
                    <p style="text-transform: uppercase; font-size: 10px; font-weight: 700; letter-spacing: 0.5px;">Total Sold Units</p>
                </div>
            </div>
        </div>

        <!-- Two Columns Layout for Reports -->
        <div style="display: grid; grid-template-columns: 1.3fr 1fr; gap: 25px; margin-bottom: 40px; align-items: start;">
            <!-- Column 1: Category Valuation Table -->
            <div style="background: rgba(30, 41, 59, 0.4); border-radius: 16px; border: 1px solid rgba(255,255,255,0.05); overflow: hidden; box-shadow: 0 4px 30px rgba(0,0,0,0.15);">
                <div style="padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.05); background: rgba(15,23,42,0.3); display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="margin: 0; font-size: 16px; font-weight: 600; color: #fff;"><i class="fas fa-chart-pie" style="color: var(--primary); margin-right: 8px;"></i> Category-wise Stock Valuation</h3>
                </div>
                <div style="overflow-x: auto;">
                    <table class="prod-table">
                        <thead>
                            <tr style="background: rgba(0,0,0,0.15);">
                                <th style="padding: 14px 16px; font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Category</th>
                                <th style="padding: 14px 16px; font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; text-align: center;">Stock Qty</th>
                                <th style="padding: 14px 16px; font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; text-align: center;">Assets / Consumables</th>
                                <th style="padding: 14px 16px; font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; text-align: right;">Valuation</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($category_reports)): ?>
                                <tr>
                                    <td colspan="4" style="padding: 30px; text-align: center; color: var(--text-muted);">No category data.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($category_reports as $cat): ?>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.02);">
                                    <td style="padding: 14px 16px;">
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div style="width: 32px; height: 32px; border-radius: 6px; background: rgba(129, 140, 248, 0.1); border: 1px solid rgba(129, 140, 248, 0.2); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 13px;">
                                                <i class="fas <?= !empty($cat['category_icon']) ? $cat['category_icon'] : 'fa-tag' ?>"></i>
                                            </div>
                                            <span style="font-weight: 600; color: #fff; text-transform: uppercase; font-size: 13px;"><?= htmlspecialchars($cat['category_name']) ?></span>
                                        </div>
                                    </td>
                                    <td style="padding: 14px 16px; text-align: center; font-size: 13px; color: #fff; font-weight: 500;">
                                        <?= (int)$cat['total_qty'] ?>
                                    </td>
                                    <td style="padding: 14px 16px; text-align: center; font-size: 12px;">
                                        <span class="badge badge-serial" style="margin-right: 4px;"><?= (int)$cat['serialized_qty'] ?> Ast</span>
                                        <span class="badge" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.2);"><?= (int)$cat['consumable_qty'] ?> Con</span>
                                    </td>
                                    <td style="padding: 14px 16px; text-align: right; font-weight: 700; color: #34d399; font-size: 13.5px;">
                                        ৳<?= number_format($cat['valuation'], 2) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Column 2: Right Side Cards -->
            <div style="display: flex; flex-direction: column; gap: 25px;">
                <!-- Section 2.1: Low Stock Warnings -->
                <div style="background: rgba(30, 41, 59, 0.4); border-radius: 16px; border: 1px solid rgba(255,255,255,0.05); overflow: hidden; box-shadow: 0 4px 30px rgba(0,0,0,0.15);">
                    <div style="padding: 16px 20px; border-bottom: 1px solid rgba(255,255,255,0.05); background: rgba(239, 68, 68, 0.05); display: flex; justify-content: space-between; align-items: center;">
                        <h3 style="margin: 0; font-size: 15px; font-weight: 600; color: #fca5a5; display: flex; align-items: center; gap: 8px;"><i class="fas fa-exclamation-triangle"></i> Low Stock Warnings</h3>
                        <span class="badge" style="background: rgba(239, 68, 68, 0.2); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.3);"><?= count($low_stock_items) ?> Items</span>
                    </div>
                    <div style="padding: 10px 20px; max-height: 280px; overflow-y: auto;">
                        <?php if (empty($low_stock_items)): ?>
                            <div style="padding: 30px; text-align: center; color: var(--text-muted); font-size: 13px;">
                                <i class="fas fa-check-circle" style="color: #34d399; font-size: 32px; margin-bottom: 8px; display: block;"></i> All stocks are healthy!
                            </div>
                        <?php else: ?>
                            <?php foreach ($low_stock_items as $item): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid rgba(255,255,255,0.02);">
                                <div>
                                    <h4 style="margin: 0; font-size: 13.5px; color: #fff; font-weight: 600; text-transform: capitalize;"><?= htmlspecialchars($item['item_name']) ?></h4>
                                    <span style="font-size: 11px; color: var(--text-muted); text-transform: uppercase;"><?= htmlspecialchars($item['category']) ?> <?= $item['brand'] ? ' - ' . htmlspecialchars($item['brand']) : '' ?></span>
                                </div>
                                <div style="text-align: right;">
                                    <span class="badge badge-low-stock" style="padding: 3px 8px; font-size: 11px; font-weight: 700;"><?= $item['quantity'] ?> <?= htmlspecialchars($item['unit']) ?></span>
                                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 3px;">Min Required: <?= $item['min_quantity'] ?></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Section 2.2: Sales Revenue by Category -->
                <div style="background: rgba(30, 41, 59, 0.4); border-radius: 16px; border: 1px solid rgba(255,255,255,0.05); overflow: hidden; box-shadow: 0 4px 30px rgba(0,0,0,0.15);">
                    <div style="padding: 16px 20px; border-bottom: 1px solid rgba(255,255,255,0.05); background: rgba(16, 185, 129, 0.05); display: flex; justify-content: space-between; align-items: center;">
                        <h3 style="margin: 0; font-size: 15px; font-weight: 600; color: #a7f3d0; display: flex; align-items: center; gap: 8px;"><i class="fas fa-hand-holding-usd"></i> Revenue by Category</h3>
                    </div>
                    <div style="padding: 10px 20px; max-height: 280px; overflow-y: auto;">
                        <?php if (empty($sales_by_category)): ?>
                            <div style="padding: 30px; text-align: center; color: var(--text-muted); font-size: 13px;">No sales recorded yet.</div>
                        <?php else: ?>
                            <?php foreach ($sales_by_category as $sale): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid rgba(255,255,255,0.02);">
                                <div>
                                    <h4 style="margin: 0; font-size: 13.5px; color: #fff; font-weight: 600; text-transform: uppercase;"><?= htmlspecialchars($sale['category'] ?: 'Other') ?></h4>
                                    <span style="font-size: 11px; color: var(--text-muted);"><?= (int)$sale['sold_qty'] ?> Units Sold</span>
                                </div>
                                <div style="text-align: right; font-weight: 700; color: #34d399; font-size: 13px;">
                                    ৳<?= number_format($sale['sold_amount'], 2) ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Customer Sales & Assignments Table -->
        <div style="background: rgba(30, 41, 59, 0.4); border-radius: 16px; border: 1px solid rgba(255,255,255,0.05); overflow: hidden; box-shadow: 0 4px 30px rgba(0,0,0,0.15); margin-bottom: 35px;">
            <div style="padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.05); background: rgba(15,23,42,0.3); display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; font-size: 16px; font-weight: 600; color: #fff;"><i class="fas fa-history" style="color: var(--primary); margin-right: 8px;"></i> Recent Customer Sales & Assignments</h3>
                <span style="font-size: 12px; color: var(--text-muted);">Showing last 100 entries matching filter</span>
            </div>
            <div style="overflow-x: auto;">
                <table class="prod-table" style="width: 100%;">
                    <thead>
                        <tr style="background: rgba(0,0,0,0.15);">
                            <th style="padding: 14px 16px; font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Invoice No</th>
                            <th style="padding: 14px 16px; font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Date</th>
                            <th style="padding: 14px 16px; font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Customer</th>
                            <th style="padding: 14px 16px; font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; text-align: center;">Items Qty</th>
                            <th style="padding: 14px 16px; font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; text-align: right;">Total Amount</th>
                            <th style="padding: 14px 16px; font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; text-align: center;">Type / Payment</th>
                            <th style="padding: 14px 16px; font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_sales_grouped)): ?>
                            <tr>
                                <td colspan="7" style="padding: 40px; text-align: center; color: var(--text-muted);">No sales or assignments found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_sales_grouped as $inv_key => $inv): 
                                $items_count = 0;
                                foreach($inv['items'] as $it) {
                                    $items_count += $it['quantity'];
                                }
                            ?>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.02);">
                                <td style="padding: 14px 16px; font-weight: 700; color: #fff;">
                                    <?= htmlspecialchars($inv['invoice_no']) ?>
                                </td>
                                <td style="padding: 14px 16px; font-size: 13px; color: var(--text-muted);">
                                    <?= date('d M Y, h:i A', strtotime($inv['assigned_at'])) ?>
                                </td>
                                <td style="padding: 14px 16px;">
                                    <?php if ($inv['username']): ?>
                                        <div style="display: flex; flex-direction: column;">
                                            <span style="font-weight: 600; color: #60a5fa; font-size: 13px;">@<?= htmlspecialchars($inv['username']) ?></span>
                                            <span style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($inv['fullname']) ?></span>
                                        </div>
                                    <?php elseif ($inv['customer_name'] || $inv['customer_phone']): ?>
                                        <div style="display: flex; flex-direction: column;">
                                            <span style="font-weight: 600; color: #fb7185; font-size: 13px; display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-user-tag" style="font-size: 12px;"></i> <?= htmlspecialchars($inv['customer_name'] ?: 'Guest') ?>
                                            </span>
                                            <?php if (!empty($inv['customer_phone'])): ?>
                                                <span style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($inv['customer_phone']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-style: italic; font-size: 12.5px;">Walk-in Customer</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 14px 16px; font-size: 13px; color: #fff; text-align: center; font-weight: 500;">
                                    <span class="badge" style="background: rgba(255,255,255,0.05); color: #cbd5e1; border: 1px solid rgba(255,255,255,0.08); padding: 4px 8px; border-radius: 6px;">
                                        <?= $items_count ?> Pcs
                                    </span>
                                </td>
                                <td style="padding: 14px 16px; font-size: 14px; color: #34d399; font-weight: 700; text-align: right;">
                                    ৳<?= number_format($inv['total_amount'], 2) ?>
                                </td>
                                <td style="padding: 14px 16px; text-align: center;">
                                    <div style="display: flex; flex-direction: column; gap: 4px; align-items: center;">
                                        <?php if ($inv['type'] === 'sold'): ?>
                                            <span class="badge" style="background: rgba(16, 185, 129, 0.12); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); padding: 2px 8px; border-radius: 6px; font-size: 10px; font-weight: 600; text-transform: uppercase;">Sold</span>
                                        <?php else: ?>
                                            <span class="badge badge-serial" style="padding: 2px 8px; border-radius: 6px; font-size: 10px; font-weight: 600; text-transform: uppercase;">Assigned</span>
                                        <?php endif; ?>

                                        <?php if ($inv['payment_status'] === 'paid'): ?>
                                            <span class="badge" style="background: rgba(16, 185, 129, 0.12); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); padding: 2px 8px; border-radius: 6px; font-size: 10px; font-weight: 600; text-transform: uppercase;">Paid</span>
                                        <?php else: ?>
                                            <span class="badge" style="background: rgba(239, 68, 68, 0.12); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); padding: 2px 8px; border-radius: 6px; font-size: 10px; font-weight: 600; text-transform: uppercase;">Unpaid</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td style="padding: 14px 16px; text-align: right;">
                                    <button onclick="openInvoiceDetailsModal('<?= htmlspecialchars($inv_key) ?>')" class="login-btn" style="width: auto; padding: 6px 10px; font-size: 12px; height: 32px; border-radius: 6px; display: inline-flex; align-items: center; gap: 6px; background: rgba(96, 165, 250, 0.12); border: 1px solid rgba(96, 165, 250, 0.2); color: #60a5fa; cursor: pointer;">
                                        <i class="fas fa-eye"></i> View Details
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php elseif ($view === 'add_sale'): ?>
        <!-- Back Button -->
        <div style="margin-bottom: 20px;">
            <a href="sells.php" class="tab-btn" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none; padding: 8px 16px; border: 1px solid rgba(255,255,255,0.08); background: rgba(255,255,255,0.02); border-radius: 6px; font-size: 13px; color: #fff;">
                <i class="fas fa-arrow-left"></i> Back to Sales History
            </a>
        </div>

        <div style="display: grid; grid-template-columns: 1.2fr 1fr; gap: 25px; align-items: start;">
            <!-- Left Side: Cart & Details -->
            <div style="background: #1f2937; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05); padding: 25px; box-shadow: 0 4px 30px rgba(0, 0, 0, 0.25);">
                <h3 style="margin-top: 0; margin-bottom: 20px; font-size: 18px; color: #fff; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-shopping-cart" style="color: var(--primary);"></i> Sales Cart
                </h3>
                <form method="POST" action="sells.php?view=add_sale" id="posSaleForm">
                    <input type="hidden" name="action" value="sell_item">
                    <input type="hidden" name="cart_data" id="cart_data_input">

                    <div style="margin-bottom: 20px;">
                        <label style="font-weight: 600; display: block; margin-bottom: 8px;">Select Customer (Optional)</label>
                        <div class="input-with-icon" style="margin-bottom: 15px;">
                            <i class="fas fa-user"></i>
                            <select name="user_id" id="pos_user_id" class="input-field" style="height: 42px;" onchange="toggleCustomCustomerFields()">
                                <option value="">-- None (Walk-in / Guest Sale) --</option>
                                <?php foreach($customers as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['username']) . ' (' . htmlspecialchars($c['fullname']) . ')' ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Custom Customer Fields -->
                        <div id="custom_customer_fields" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px; transition: all 0.3s ease;">
                            <div class="input-group">
                                <label style="font-weight: 600; display: block; margin-bottom: 6px;">Customer Name</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-user-tag"></i>
                                    <input type="text" name="customer_name" class="input-field" placeholder="e.g. John Doe" style="height: 42px;">
                                </div>
                            </div>
                            <div class="input-group">
                                <label style="font-weight: 600; display: block; margin-bottom: 6px;">Phone Number</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-phone"></i>
                                    <input type="text" name="customer_phone" class="input-field" placeholder="e.g. 017XXXXXXXX" style="height: 42px;">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cart Table -->
                    <div style="margin-bottom: 20px; border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; overflow: hidden; background: rgba(0,0,0,0.15);">
                        <table style="width: 100%; border-collapse: collapse; text-align: left;">
                            <thead>
                                <tr style="background: rgba(255,255,255,0.02); border-bottom: 1px solid rgba(255,255,255,0.05);">
                                    <th style="padding: 10px; font-size: 12px; color: var(--text-muted);">Item</th>
                                    <th style="padding: 10px; font-size: 12px; color: var(--text-muted); width: 80px;">Qty</th>
                                    <th style="padding: 10px; font-size: 12px; color: var(--text-muted); width: 100px;">Price (৳)</th>
                                    <th style="padding: 10px; font-size: 12px; color: var(--text-muted); width: 100px; text-align: right;">Total</th>
                                    <th style="padding: 10px; font-size: 12px; color: var(--text-muted); width: 40px; text-align: center;"></th>
                                </tr>
                            </thead>
                            <tbody id="cartTableBody">
                                <!-- Dynamic rows via JS -->
                            </tbody>
                        </table>
                        <div id="cartEmptyMessage" style="padding: 30px; text-align: center; color: var(--text-muted); font-size: 13px;">
                            <i class="fas fa-shopping-basket" style="font-size: 24px; margin-bottom: 8px; display: block; opacity: 0.5;"></i>
                            Cart is empty. Click products on the right to add.
                        </div>
                    </div>

                    <!-- Cart Summary -->
                    <div style="border-top: 1px solid rgba(255,255,255,0.05); padding-top: 15px; margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span style="color: var(--text-muted); font-size: 14px;">Total Items:</span>
                            <span id="summaryTotalItems" style="font-weight: 600; color: #fff;">0</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 16px; font-weight: 700;">
                            <span style="color: #fff;">Total Price:</span>
                            <span style="color: #10b981;">৳<span id="summaryTotalPrice">0.00</span></span>
                        </div>
                    </div>

                    <div class="input-group" style="margin-bottom: 20px;">
                        <label style="font-weight: 600; display: block; margin-bottom: 8px;">Payment Status</label>
                        <div class="input-with-icon">
                            <i class="fas fa-money-bill-wave"></i>
                            <select name="payment_status" class="input-field" style="height: 42px;">
                                <option value="paid">Paid</option>
                                <option value="unpaid">Unpaid / Due</option>
                            </select>
                        </div>
                    </div>

                    <div class="input-group" style="margin-bottom: 20px;">
                        <label style="font-weight: 600;">Notes</label>
                        <div class="input-with-icon">
                            <i class="fas fa-sticky-note" style="top: 18px;"></i>
                            <textarea name="notes" class="input-field" placeholder="Optional sales notes..." style="padding-left: 40px; padding-top: 10px; height: 60px;"></textarea>
                        </div>
                    </div>

                    <div style="display: flex; gap: 15px;">
                        <button type="submit" class="login-btn" style="width: auto; padding: 0 30px; height: 42px; font-weight: 600; background: linear-gradient(135deg, var(--primary), #4f46e5);">
                            <i class="fas fa-check" style="margin-right: 6px;"></i> Complete Sale
                        </button>
                        <a href="sells.php" class="tab-btn" style="text-decoration: none; line-height: 40px; height: 40px; padding: 0 20px; display: inline-block;">Cancel</a>
                    </div>
                </form>
            </div>

            <!-- Right Side: Product Catalog Grid -->
            <div style="background: #1f2937; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05); padding: 25px; box-shadow: 0 4px 30px rgba(0, 0, 0, 0.25); max-height: 80vh; display: flex; flex-direction: column;">
                <h3 style="margin-top: 0; margin-bottom: 15px; font-size: 18px; color: #fff; font-weight: 600;">
                    <i class="fas fa-boxes" style="color: #60a5fa; margin-right: 6px;"></i> Product Catalog
                </h3>
                <!-- Search bar -->
                <div style="position: relative; margin-bottom: 15px;">
                    <i class="fas fa-search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #9ca3af; pointer-events: none;"></i>
                    <input type="text" id="posSearch" placeholder="Search products by name, brand, model..." class="input-field" style="padding-left: 40px; height: 40px;" oninput="filterCatalog()">
                </div>
                <!-- Catalog Grid Container with scroll -->
                <div id="posCatalog" style="overflow-y: auto; flex-grow: 1; display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; padding-right: 5px;">
                    <?php foreach($in_stock_items as $item): 
                        $brand_model = trim(($item['brand'] ?? '') . ' ' . ($item['model'] ?? ''));
                        $label = htmlspecialchars($item['item_name']);
                        $sub = htmlspecialchars($brand_model);
                        $type_label = $item['type'] === 'serialized' ? 'Asset' : 'Consumable';
                        $color = $item['type'] === 'serialized' ? '#38bdf8' : '#34d399';
                        $json_data = json_encode($item);
                    ?>
                        <div class="pos-item-card" onclick='posAddToCart(<?= htmlspecialchars($json_data, ENT_QUOTES, 'UTF-8') ?>)' style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 12px; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.05)'; this.style.borderColor='rgba(129, 140, 248, 0.3)';" onmouseout="this.style.background='rgba(255,255,255,0.02)'; this.style.borderColor='rgba(255,255,255,0.05)';">
                            <div style="font-size: 11px; font-weight: 600; color: <?= $color ?>; text-transform: uppercase; margin-bottom: 5px; display: flex; justify-content: space-between;">
                                <span><?= $type_label ?></span>
                                <span><?= $item['quantity'] ?> <?= htmlspecialchars($item['unit'] ?? 'pcs') ?></span>
                            </div>
                            <div style="font-weight: 600; color: #fff; font-size: 14px; margin-bottom: 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= $label ?></div>
                            <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 10px; height: 15px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                <?= $sub ?: 'N/A' ?>
                                <?php if ($item['type'] === 'serialized' && !empty($item['serial_no'])): ?>
                                    | S/N: <?= htmlspecialchars($item['serial_no']) ?>
                                <?php endif; ?>
                            </div>
                            <div style="font-weight: 700; color: #10b981; font-size: 14px;">৳<?= number_format($item['price'], 2) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php elseif ($view === 'edit_sale'): ?>
        <!-- Back Button -->
        <div style="margin-bottom: 20px;">
            <a href="sells.php" class="tab-btn" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none; padding: 8px 16px; border: 1px solid rgba(255,255,255,0.08); background: rgba(255,255,255,0.02); border-radius: 6px; font-size: 13px; color: #fff;">
                <i class="fas fa-arrow-left"></i> Back to Sales History
            </a>
        </div>

        <div style="display: grid; grid-template-columns: 1.2fr 1fr; gap: 25px; align-items: start;">
            <!-- Left Side: Cart & Details -->
            <div style="background: #1f2937; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05); padding: 25px; box-shadow: 0 4px 30px rgba(0, 0, 0, 0.25);">
                <h3 style="margin-top: 0; margin-bottom: 20px; font-size: 18px; color: #fff; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-edit" style="color: var(--primary);"></i> Edit Invoice: <?= htmlspecialchars($edit_invoice_no) ?>
                </h3>
                <form method="POST" action="sells.php?view=edit_sale&invoice_no=<?= urlencode($edit_invoice_no) ?>" id="posSaleForm">
                    <input type="hidden" name="action" value="update_sale">
                    <input type="hidden" name="invoice_no" value="<?= htmlspecialchars($edit_invoice_no) ?>">
                    <input type="hidden" name="cart_data" id="cart_data_input">

                    <div style="margin-bottom: 20px;">
                        <label style="font-weight: 600; display: block; margin-bottom: 8px;">Select Customer (Optional)</label>
                        <div class="input-with-icon" style="margin-bottom: 15px;">
                            <i class="fas fa-user"></i>
                            <select name="user_id" id="pos_user_id" class="input-field" style="height: 42px;" onchange="toggleCustomCustomerFields()">
                                <option value="">-- None (Walk-in / Guest Sale) --</option>
                                <?php foreach($customers as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= (isset($edit_inv_meta['user_id']) && $edit_inv_meta['user_id'] == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['username']) . ' (' . htmlspecialchars($c['fullname']) . ')' ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Custom Customer Fields -->
                        <div id="custom_customer_fields" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px; transition: all 0.3s ease;">
                            <div class="input-group">
                                <label style="font-weight: 600; display: block; margin-bottom: 6px;">Customer Name</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-user-tag"></i>
                                    <input type="text" name="customer_name" class="input-field" placeholder="e.g. John Doe" style="height: 42px;" value="<?= htmlspecialchars($edit_inv_meta['customer_name'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="input-group">
                                <label style="font-weight: 600; display: block; margin-bottom: 6px;">Phone Number</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-phone"></i>
                                    <input type="text" name="customer_phone" class="input-field" placeholder="e.g. 017XXXXXXXX" style="height: 42px;" value="<?= htmlspecialchars($edit_inv_meta['customer_phone'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cart Table -->
                    <div style="margin-bottom: 20px; border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; overflow: hidden; background: rgba(0,0,0,0.15);">
                        <table style="width: 100%; border-collapse: collapse; text-align: left;">
                            <thead>
                                <tr style="background: rgba(255,255,255,0.02); border-bottom: 1px solid rgba(255,255,255,0.05);">
                                    <th style="padding: 10px; font-size: 12px; color: var(--text-muted);">Item</th>
                                    <th style="padding: 10px; font-size: 12px; color: var(--text-muted); width: 80px;">Qty</th>
                                    <th style="padding: 10px; font-size: 12px; color: var(--text-muted); width: 100px;">Price (৳)</th>
                                    <th style="padding: 10px; font-size: 12px; color: var(--text-muted); width: 100px; text-align: right;">Total</th>
                                    <th style="padding: 10px; font-size: 12px; color: var(--text-muted); width: 40px; text-align: center;"></th>
                                </tr>
                            </thead>
                            <tbody id="cartTableBody">
                                <!-- Dynamic rows via JS -->
                            </tbody>
                        </table>
                        <div id="cartEmptyMessage" style="padding: 30px; text-align: center; color: var(--text-muted); font-size: 13px;">
                            <i class="fas fa-shopping-basket" style="font-size: 24px; margin-bottom: 8px; display: block; opacity: 0.5;"></i>
                            Cart is empty. Click products on the right to add.
                        </div>
                    </div>

                    <!-- Cart Summary -->
                    <div style="border-top: 1px solid rgba(255,255,255,0.05); padding-top: 15px; margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span style="color: var(--text-muted); font-size: 14px;">Total Items:</span>
                            <span id="summaryTotalItems" style="font-weight: 600; color: #fff;">0</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 16px; font-weight: 700;">
                            <span style="color: #fff;">Total Price:</span>
                            <span style="color: #10b981;">৳<span id="summaryTotalPrice">0.00</span></span>
                        </div>
                    </div>

                    <div class="input-group" style="margin-bottom: 20px;">
                        <label style="font-weight: 600; display: block; margin-bottom: 8px;">Payment Status</label>
                        <div class="input-with-icon">
                            <i class="fas fa-money-bill-wave"></i>
                            <select name="payment_status" class="input-field" style="height: 42px;">
                                <option value="paid" <?= ($edit_inv_meta['payment_status'] === 'paid') ? 'selected' : '' ?>>Paid</option>
                                <option value="unpaid" <?= ($edit_inv_meta['payment_status'] === 'unpaid') ? 'selected' : '' ?>>Unpaid / Due</option>
                            </select>
                        </div>
                    </div>

                    <div class="input-group" style="margin-bottom: 20px;">
                        <label style="font-weight: 600;">Notes</label>
                        <div class="input-with-icon">
                            <i class="fas fa-sticky-note" style="top: 18px;"></i>
                            <textarea name="notes" class="input-field" placeholder="Optional sales notes..." style="padding-left: 40px; padding-top: 10px; height: 60px;"><?= htmlspecialchars($edit_inv_meta['notes'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div style="display: flex; gap: 15px;">
                        <button type="submit" class="login-btn" style="width: auto; padding: 0 30px; height: 42px; font-weight: 600; background: linear-gradient(135deg, var(--primary), #4f46e5);">
                            <i class="fas fa-check" style="margin-right: 6px;"></i> Update Invoice
                        </button>
                        <a href="sells.php" class="tab-btn" style="text-decoration: none; line-height: 40px; height: 40px; padding: 0 20px; display: inline-block;">Cancel</a>
                    </div>
                </form>
            </div>

            <!-- Right Side: Product Catalog Grid -->
            <div style="background: #1f2937; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05); padding: 25px; box-shadow: 0 4px 30px rgba(0, 0, 0, 0.25); max-height: 80vh; display: flex; flex-direction: column;">
                <h3 style="margin-top: 0; margin-bottom: 15px; font-size: 18px; color: #fff; font-weight: 600;">
                    <i class="fas fa-boxes" style="color: #60a5fa; margin-right: 6px;"></i> Product Catalog
                </h3>
                <!-- Search bar -->
                <div style="position: relative; margin-bottom: 15px;">
                    <i class="fas fa-search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #9ca3af; pointer-events: none;"></i>
                    <input type="text" id="posSearch" placeholder="Search products by name, brand, model..." class="input-field" style="padding-left: 40px; height: 40px;" oninput="filterCatalog()">
                </div>
                <!-- Catalog Grid Container with scroll -->
                <div id="posCatalog" style="overflow-y: auto; flex-grow: 1; display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; padding-right: 5px;">
                    <?php foreach($in_stock_items as $item): 
                        $brand_model = trim(($item['brand'] ?? '') . ' ' . ($item['model'] ?? ''));
                        $label = htmlspecialchars($item['item_name']);
                        $sub = htmlspecialchars($brand_model);
                        $type_label = $item['type'] === 'serialized' ? 'Asset' : 'Consumable';
                        $color = $item['type'] === 'serialized' ? '#38bdf8' : '#34d399';
                        $json_data = json_encode($item);
                    ?>
                        <div class="pos-item-card" onclick='posAddToCart(<?= htmlspecialchars($json_data, ENT_QUOTES, 'UTF-8') ?>)' style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 12px; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.05)'; this.style.borderColor='rgba(129, 140, 248, 0.3)';" onmouseout="this.style.background='rgba(255,255,255,0.02)'; this.style.borderColor='rgba(255,255,255,0.05)';">
                            <div style="font-size: 11px; font-weight: 600; color: <?= $color ?>; text-transform: uppercase; margin-bottom: 5px; display: flex; justify-content: space-between;">
                                <span><?= $type_label ?></span>
                                <span><?= $item['quantity'] ?> <?= htmlspecialchars($item['unit'] ?? 'pcs') ?></span>
                            </div>
                            <div style="font-weight: 600; color: #fff; font-size: 14px; margin-bottom: 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= $label ?></div>
                            <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 10px; height: 15px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                <?= $sub ?: 'N/A' ?>
                                <?php if ($item['type'] === 'serialized' && !empty($item['serial_no'])): ?>
                                    | S/N: <?= htmlspecialchars($item['serial_no']) ?>
                                <?php endif; ?>
                            </div>
                            <div style="font-weight: 700; color: #10b981; font-size: 14px;">৳<?= number_format($item['price'], 2) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </main>

    <!-- Add Item Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content" style="max-width: 1050px; background: rgba(30, 41, 59, 0.95); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.08); box-shadow: 0 20px 40px rgba(0,0,0,0.5);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 12px;">
                <h3 style="margin: 0; font-size: 20px; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-boxes" style="color: var(--primary);"></i> Add Inventory Item
                </h3>
                <span onclick="closeModal('addModal')" style="cursor: pointer; color: var(--text-muted); font-size: 18px;"><i class="fas fa-times"></i></span>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="add_item">
                
                <!-- Segmented Control for Item Type -->
                <div class="input-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 12px; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.5px;">Item Type</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <label id="type_btn_serialized" style="border: 1px solid var(--primary); background: rgba(99, 102, 241, 0.15); padding: 12px; border-radius: 8px; cursor: pointer; text-align: center; display: block; transition: all 0.2s;" onclick="selectAddType('serialized')">
                            <input type="radio" name="type" id="add_type_serialized" value="serialized" checked style="display: none;">
                            <i class="fas fa-barcode" style="display: block; font-size: 18px; margin-bottom: 6px; color: var(--primary);"></i>
                            <span style="font-size: 12px; font-weight: 600; color: #fff; display: block;">Asset (Serialized - Router, ONU)</span>
                        </label>
                        <label id="type_btn_consumable" style="border: 1px solid rgba(255,255,255,0.08); background: rgba(255,255,255,0.02); padding: 12px; border-radius: 8px; cursor: pointer; text-align: center; display: block; transition: all 0.2s;" onclick="selectAddType('consumable')">
                            <input type="radio" name="type" id="add_type_consumable" value="consumable" style="display: none;">
                            <i class="fas fa-boxes" style="display: block; font-size: 18px; margin-bottom: 6px; color: #9ca3af;"></i>
                            <span style="font-size: 12px; font-weight: 600; color: #9ca3af; display: block;">Consumable (Cable, Connector)</span>
                        </label>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 20px;">
                    <!-- Column 1 -->
                    <div class="input-group">
                        <label>Item Name</label>
                        <div class="input-with-icon">
                            <i class="fas fa-box-open"></i>
                            <input type="text" name="item_name" class="input-field" required placeholder="e.g. WiFi Router" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                        </div>
                    </div>
                    <!-- Column 2 -->
                    <div class="input-group">
                        <label>Category</label>
                        <div class="input-with-icon">
                            <i class="fas fa-folder-open"></i>
                            <select name="category" class="input-field" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                                <option value="General">General</option>
                                <?php foreach ($all_categories as $c): ?>
                                    <option value="<?= htmlspecialchars($c['name']) ?>"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <!-- Column 3 -->
                    <div class="input-group">
                        <label>Brand</label>
                        <div class="input-with-icon">
                            <i class="fas fa-copyright"></i>
                            <input type="text" name="brand" class="input-field" placeholder="e.g. TP-Link" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                        </div>
                    </div>
                    
                    <!-- Row 2 -->
                    <div class="input-group">
                        <label>Model</label>
                        <div class="input-with-icon">
                            <i class="fas fa-sliders-h"></i>
                            <input type="text" name="model" class="input-field" placeholder="e.g. Archer C6" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                        </div>
                    </div>
                    <div class="input-group">
                        <label>Supplier (Optional)</label>
                        <div class="input-with-icon">
                            <i class="fas fa-truck"></i>
                            <input type="text" name="supplier" class="input-field" placeholder="Vendor Name" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                        </div>
                    </div>
                    <div class="input-group">
                        <label>Price Details (৳)</label>
                        <div class="input-with-icon">
                            <span class="curr" style="font-weight: bold;">৳</span>
                            <input type="number" name="price" class="input-field" placeholder="0.00" step="0.01" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                        </div>
                    </div>

                    <!-- Row 3 -->
                    <div class="input-group">
                        <label>Purchase Date</label>
                        <div class="input-with-icon">
                            <i class="fas fa-calendar-alt"></i>
                            <input type="date" name="purchase_date" class="input-field" value="<?= date('Y-m-d') ?>" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                        </div>
                    </div>
                    
                    <!-- Serialized Fields (Empty placeholder to prevent JS errors) -->
                    <div id="add_serialized_fields" style="display: none;"></div>

                    <!-- Consumable Fields (Grid Span 2) -->
                    <div id="add_consumable_fields" style="display: none; grid-column: span 2;">
                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
                            <div class="input-group">
                                <label>Quantity</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-hashtag"></i>
                                    <input type="number" name="quantity" class="input-field" value="1" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                                </div>
                            </div>
                            <div class="input-group">
                                <label>Unit</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-ruler"></i>
                                    <select name="unit" class="input-field" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                                        <option value="pcs">Pcs</option>
                                        <option value="m">Meter</option>
                                        <option value="ft">Feet</option>
                                        <option value="box">Box</option>
                                        <option value="kg">Kg</option>
                                        <option value="pair">Pair</option>
                                    </select>
                                </div>
                            </div>
                            <div class="input-group">
                                <label>Alert At</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-bell"></i>
                                    <input type="number" name="min_quantity" class="input-field" value="5" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="login-btn" style="width: 100%; height: 42px; font-weight: 600; font-size: 14px;">Add Item to Inventory</button>
                <div style="text-align: center; margin-top: 12px; cursor: pointer; color: var(--text-muted); font-size: 13px;" onclick="closeModal('addModal')">Cancel</div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content" style="max-width: 1050px; background: rgba(30, 41, 59, 0.95); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.08); box-shadow: 0 20px 40px rgba(0,0,0,0.5);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 12px;">
                <h3 style="margin: 0; font-size: 20px; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-edit" style="color: var(--primary);"></i> Edit Inventory Item
                </h3>
                <span onclick="closeModal('editModal')" style="cursor: pointer; color: var(--text-muted); font-size: 18px;"><i class="fas fa-times"></i></span>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="edit_item">
                <input type="hidden" name="item_id" id="edit_id">
                
                <!-- Segmented Control for Item Type in Edit -->
                <div class="input-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 12px; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.5px;">Item Type</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <label id="edit_type_btn_serialized" style="border: 1px solid rgba(255,255,255,0.08); background: rgba(255,255,255,0.02); padding: 12px; border-radius: 8px; cursor: pointer; text-align: center; display: block; transition: all 0.2s;" onclick="selectEditType('serialized')">
                            <input type="radio" name="type" id="edit_type_serialized" value="serialized" style="display: none;">
                            <i class="fas fa-barcode" style="display: block; font-size: 18px; margin-bottom: 6px; color: #9ca3af;"></i>
                            <span style="font-size: 12px; font-weight: 600; color: #9ca3af; display: block;">Asset (Serialized - Router, ONU)</span>
                        </label>
                        <label id="edit_type_btn_consumable" style="border: 1px solid rgba(255,255,255,0.08); background: rgba(255,255,255,0.02); padding: 12px; border-radius: 8px; cursor: pointer; text-align: center; display: block; transition: all 0.2s;" onclick="selectEditType('consumable')">
                            <input type="radio" name="type" id="edit_type_consumable" value="consumable" style="display: none;">
                            <i class="fas fa-boxes" style="display: block; font-size: 18px; margin-bottom: 6px; color: #9ca3af;"></i>
                            <span style="font-size: 12px; font-weight: 600; color: #9ca3af; display: block;">Consumable (Cable, Connector)</span>
                        </label>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 20px;">
                    <!-- Column 1 -->
                    <div class="input-group">
                        <label>Item Name</label>
                        <div class="input-with-icon">
                            <i class="fas fa-box-open"></i>
                            <input type="text" name="item_name" id="edit_name" class="input-field" required style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                        </div>
                    </div>
                    <!-- Column 2 -->
                    <div class="input-group">
                        <label>Category</label>
                        <div class="input-with-icon">
                            <i class="fas fa-folder-open"></i>
                            <select name="category" id="edit_category" class="input-field" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                                <option value="General">General</option>
                                <?php foreach ($all_categories as $c): ?>
                                    <option value="<?= htmlspecialchars($c['name']) ?>"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <!-- Column 3 -->
                    <div class="input-group">
                        <label>Brand</label>
                        <div class="input-with-icon">
                            <i class="fas fa-copyright"></i>
                            <input type="text" name="brand" id="edit_brand" class="input-field" placeholder="e.g. TP-Link" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                        </div>
                    </div>
                    
                    <!-- Row 2 -->
                    <div class="input-group">
                        <label>Model</label>
                        <div class="input-with-icon">
                            <i class="fas fa-sliders-h"></i>
                            <input type="text" name="model" id="edit_model" class="input-field" placeholder="e.g. Archer C6" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                        </div>
                    </div>
                    <div class="input-group">
                        <label>Supplier (Optional)</label>
                        <div class="input-with-icon">
                            <i class="fas fa-truck"></i>
                            <input type="text" name="supplier" id="edit_supplier" class="input-field" placeholder="Vendor Name" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                        </div>
                    </div>
                    <div class="input-group">
                        <label>Price Details (৳)</label>
                        <div class="input-with-icon">
                            <span class="curr" style="font-weight: bold;">৳</span>
                            <input type="number" name="price" id="edit_price" class="input-field" placeholder="0.00" step="0.01" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                        </div>
                    </div>

                    <!-- Row 3 -->
                    <div class="input-group">
                        <label>Notes</label>
                        <div class="input-with-icon">
                            <i class="fas fa-sticky-note"></i>
                            <input type="text" name="notes" id="edit_notes" class="input-field" placeholder="Notes" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                        </div>
                    </div>

                    <!-- Serialized Fields (Empty placeholder to prevent JS errors) -->
                    <div id="edit_serialized_fields" style="display: none;"></div>

                    <!-- Consumable Fields (Grid Span 2) -->
                    <div id="edit_consumable_fields" style="display: none; grid-column: span 2;">
                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
                            <div class="input-group">
                                <label>Quantity</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-hashtag"></i>
                                    <input type="number" name="quantity" id="edit_qty" class="input-field" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                                </div>
                            </div>
                            <div class="input-group">
                                <label>Unit</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-ruler"></i>
                                    <select name="unit" id="edit_unit" class="input-field" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                                        <option value="pcs">Pcs</option>
                                        <option value="m">Meter</option>
                                        <option value="ft">Feet</option>
                                        <option value="box">Box</option>
                                        <option value="kg">Kg</option>
                                        <option value="pair">Pair</option>
                                    </select>
                                </div>
                            </div>
                            <div class="input-group">
                                <label>Alert At</label>
                                <div class="input-with-icon">
                                    <i class="fas fa-bell"></i>
                                    <input type="number" name="min_quantity" id="edit_min" class="input-field" style="padding-top: 10px; padding-bottom: 10px; height: 42px;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="login-btn" style="width: 100%;">Update Item</button>
                <div style="text-align: center; margin-top: 10px; cursor: pointer; color: var(--text-muted);" onclick="closeModal('editModal')">Cancel</div>
            </form>
        </div>
    </div>

    <!-- Stock Adjustment Modal -->
    <div id="stockModal" class="modal">
        <div class="modal-content" style="max-width: 400px;">
            <h3 style="margin-bottom: 20px;">Adjust Stock</h3>
            <p id="stockItemLabel" style="margin-bottom: 15px; color: var(--primary);"></p>
            <form method="POST">
                <input type="hidden" name="action" value="adjust_stock">
                <input type="hidden" name="item_id" id="stock_id">
                
                <div class="input-group">
                    <label>Action</label>
                    <select name="adjustment_type" class="input-field">
                        <option value="add">Add Stock (+)</option>
                        <option value="remove">Remove Stock (-)</option>
                    </select>
                </div>
                
                <div class="input-group">
                    <label>Quantity</label>
                    <input type="number" name="amount" class="input-field" required min="1">
                </div>

                <button type="submit" class="login-btn" style="width: 100%;">Update Stock</button>
                <div style="text-align: center; margin-top: 10px; cursor: pointer; color: var(--text-muted);" onclick="closeModal('stockModal')">Cancel</div>
            </form>
        </div>
    </div>



    <!-- Add Category Modal -->
    <div id="addCategoryModal" class="modal">
        <div class="modal-content" style="max-width: 450px;">
            <h3 style="margin-bottom: 20px;">Add New Category</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add_category">
                
                <div class="input-group">
                    <label>Category Name</label>
                    <input type="text" name="category_name" class="input-field" required placeholder="e.g. Router, Switch">
                </div>

                <div class="input-group">
                    <label>Category Icon</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <select name="category_icon_select" id="add_cat_icon_select" class="input-field" onchange="toggleCustomIcon('add')">
                            <option value="fa-tag">🏷️ Default Tag</option>
                            <option value="fa-wifi">📶 Wifi</option>
                            <option value="fa-network-wired">🌐 Network Wired</option>
                            <option value="fa-ethernet">🔌 Ethernet</option>
                            <option value="fa-circle-nodes">🔵 Circle Nodes</option>
                            <option value="fa-server">🖥️ Server</option>
                            <option value="fa-tools">🛠️ Tools</option>
                            <option value="fa-plug">🔌 Plug</option>
                            <option value="fa-laptop">💻 Laptop</option>
                            <option value="fa-route">🗺️ Router</option>
                            <option value="custom">✍️ Custom Icon Class...</option>
                        </select>
                        <input type="text" name="category_icon_custom" id="add_cat_icon_custom" class="input-field" placeholder="e.g. fa-heart" style="display: none;">
                    </div>
                    <input type="hidden" name="category_icon" id="add_cat_icon_value" value="fa-tag">
                </div>

                <button type="submit" class="login-btn" style="width: 100%;">Add Category</button>
                <div style="text-align: center; margin-top: 10px; cursor: pointer; color: var(--text-muted);" onclick="closeModal('addCategoryModal')">Cancel</div>
            </form>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div id="editCategoryModal" class="modal">
        <div class="modal-content" style="max-width: 450px;">
            <h3 style="margin-bottom: 20px;">Edit Category</h3>
            <form method="POST">
                <input type="hidden" name="action" value="edit_category">
                <input type="hidden" name="category_id" id="edit_cat_id">
                
                <div class="input-group">
                    <label>Category Name</label>
                    <input type="text" name="category_name" id="edit_cat_name" class="input-field" required>
                </div>

                <div class="input-group">
                    <label>Category Icon</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <select name="category_icon_select" id="edit_cat_icon_select" class="input-field" onchange="toggleCustomIcon('edit')">
                            <option value="fa-tag">🏷️ Default Tag</option>
                            <option value="fa-wifi">📶 Wifi</option>
                            <option value="fa-network-wired">🌐 Network Wired</option>
                            <option value="fa-ethernet">🔌 Ethernet</option>
                            <option value="fa-circle-nodes">🔵 Circle Nodes</option>
                            <option value="fa-server">🖥️ Server</option>
                            <option value="fa-tools">🛠️ Tools</option>
                            <option value="fa-plug">🔌 Plug</option>
                            <option value="fa-laptop">💻 Laptop</option>
                            <option value="fa-route">🗺️ Router</option>
                            <option value="custom">✍️ Custom Icon Class...</option>
                        </select>
                        <input type="text" name="category_icon_custom" id="edit_cat_icon_custom" class="input-field" placeholder="e.g. fa-heart" style="display: none;">
                    </div>
                    <input type="hidden" name="category_icon" id="edit_cat_icon_value" value="fa-tag">
                </div>

                <button type="submit" class="login-btn" style="width: 100%;">Update Category</button>
                <div style="text-align: center; margin-top: 10px; cursor: pointer; color: var(--text-muted);" onclick="closeModal('editCategoryModal')">Cancel</div>
            </form>
        </div>
    </div>



    <!-- Scanner Modal Removed -->

    <!-- Invoice Details Modal -->
    <div id="invoiceDetailsModal" class="modal">
        <div class="modal-content" style="max-width: 800px; background: rgba(30, 41, 59, 0.95); backdrop-filter: blur(15px); border: 1px solid rgba(255,255,255,0.08); box-shadow: 0 20px 40px rgba(0,0,0,0.5);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 12px;">
                <h3 style="margin: 0; font-size: 20px; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-file-invoice" style="color: var(--primary);"></i> Invoice Details
                </h3>
                <span onclick="closeModal('invoiceDetailsModal')" style="cursor: pointer; color: var(--text-muted); font-size: 18px;"><i class="fas fa-times"></i></span>
            </div>
            
            <div id="invoiceDetailsContent">
                <!-- Loaded dynamically via JS -->
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 25px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 15px;">
                <button class="login-btn" onclick="printActiveInvoice()" style="width: auto; padding: 8px 16px; background: var(--primary); display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fas fa-print"></i> Print
                </button>
                <button class="login-btn" onclick="shareActiveInvoice()" style="width: auto; padding: 8px 16px; background: #10b981; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fas fa-share-alt"></i> Share Link
                </button>
                <button class="login-btn" onclick="closeModal('invoiceDetailsModal')" style="width: auto; padding: 8px 16px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: #fff;">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Edit Invoice Modal -->
    <div id="editInvoiceModal" class="modal">
        <div class="modal-content" style="max-width: 500px; background: rgba(30, 41, 59, 0.95); backdrop-filter: blur(15px); border: 1px solid rgba(255,255,255,0.08); box-shadow: 0 20px 40px rgba(0,0,0,0.5);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 12px;">
                <h3 style="margin: 0; font-size: 20px; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-edit" style="color: var(--primary);"></i> Edit Invoice
                </h3>
                <span onclick="closeModal('editInvoiceModal')" style="cursor: pointer; color: var(--text-muted); font-size: 18px;"><i class="fas fa-times"></i></span>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="edit_invoice">
                <input type="hidden" name="invoice_no" id="edit_inv_no">
                
                <div style="margin-bottom: 20px;">
                    <label style="font-weight: 600; display: block; margin-bottom: 8px;">Select Customer (Optional)</label>
                    <div class="input-with-icon" style="margin-bottom: 15px;">
                        <i class="fas fa-user"></i>
                        <select name="user_id" id="edit_inv_user_id" class="input-field" style="height: 42px;" onchange="toggleEditCustomCustomerFields()">
                            <option value="">-- None (Walk-in / Guest Sale) --</option>
                            <?php foreach($customers as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['username']) . ' (' . htmlspecialchars($c['fullname']) . ')' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Custom Customer Fields -->
                    <div id="edit_inv_custom_customer_fields" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;">
                        <div class="input-group">
                            <label style="font-weight: 600; display: block; margin-bottom: 6px;">Customer Name</label>
                            <div class="input-with-icon">
                                <i class="fas fa-user-tag"></i>
                                <input type="text" name="customer_name" id="edit_inv_cust_name" class="input-field" style="height: 42px;">
                            </div>
                        </div>
                        <div class="input-group">
                            <label style="font-weight: 600; display: block; margin-bottom: 6px;">Phone Number</label>
                            <div class="input-with-icon">
                                <i class="fas fa-phone"></i>
                                <input type="text" name="customer_phone" id="edit_inv_cust_phone" class="input-field" style="height: 42px;">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="input-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 600; display: block; margin-bottom: 8px;">Payment Status</label>
                    <div class="input-with-icon">
                        <i class="fas fa-money-bill-wave"></i>
                        <select name="payment_status" id="edit_inv_payment_status" class="input-field" style="height: 42px;">
                            <option value="paid">Paid</option>
                            <option value="unpaid">Unpaid / Due</option>
                        </select>
                    </div>
                </div>

                <div class="input-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 600;">Notes</label>
                    <div class="input-with-icon">
                        <i class="fas fa-sticky-note" style="top: 18px;"></i>
                        <textarea name="notes" id="edit_inv_notes" class="input-field" placeholder="Sales notes..." style="padding-left: 40px; padding-top: 10px; height: 60px;"></textarea>
                    </div>
                </div>

                <button type="submit" class="login-btn" style="width: 100%;">Update Invoice</button>
            </form>
        </div>
    </div>

    <script>
        function selectAddType(type) {
            const btnSer = document.getElementById('type_btn_serialized');
            const btnCon = document.getElementById('type_btn_consumable');
            const radioSer = document.getElementById('add_type_serialized');
            const radioCon = document.getElementById('add_type_consumable');
            const fieldsSer = document.getElementById('add_serialized_fields');
            const fieldsCon = document.getElementById('add_consumable_fields');
            
            if (type === 'serialized') {
                radioSer.checked = true;
                btnSer.style.border = '1px solid var(--primary)';
                btnSer.style.background = 'rgba(99, 102, 241, 0.15)';
                btnSer.querySelector('i').style.color = 'var(--primary)';
                btnSer.querySelector('span').style.color = '#fff';
                
                btnCon.style.border = '1px solid rgba(255,255,255,0.08)';
                btnCon.style.background = 'rgba(255,255,255,0.02)';
                btnCon.querySelector('i').style.color = '#9ca3af';
                btnCon.querySelector('span').style.color = '#9ca3af';
                
                fieldsSer.style.display = 'block';
                fieldsCon.style.display = 'none';
            } else {
                radioCon.checked = true;
                btnCon.style.border = '1px solid var(--primary)';
                btnCon.style.background = 'rgba(99, 102, 241, 0.15)';
                btnCon.querySelector('i').style.color = 'var(--primary)';
                btnCon.querySelector('span').style.color = '#fff';
                
                btnSer.style.border = '1px solid rgba(255,255,255,0.08)';
                btnSer.style.background = 'rgba(255,255,255,0.02)';
                btnSer.querySelector('i').style.color = '#9ca3af';
                btnSer.querySelector('span').style.color = '#9ca3af';
                
                fieldsSer.style.display = 'none';
                fieldsCon.style.display = 'block';
            }
        }

        function selectEditType(type) {
            const btnSer = document.getElementById('edit_type_btn_serialized');
            const btnCon = document.getElementById('edit_type_btn_consumable');
            const radioSer = document.getElementById('edit_type_serialized');
            const radioCon = document.getElementById('edit_type_consumable');
            const fieldsSer = document.getElementById('edit_serialized_fields');
            const fieldsCon = document.getElementById('edit_consumable_fields');
            
            if (type === 'serialized') {
                radioSer.checked = true;
                btnSer.style.border = '1px solid var(--primary)';
                btnSer.style.background = 'rgba(99, 102, 241, 0.15)';
                btnSer.querySelector('i').style.color = 'var(--primary)';
                btnSer.querySelector('span').style.color = '#fff';
                
                btnCon.style.border = '1px solid rgba(255,255,255,0.08)';
                btnCon.style.background = 'rgba(255,255,255,0.02)';
                btnCon.querySelector('i').style.color = '#9ca3af';
                btnCon.querySelector('span').style.color = '#9ca3af';
                
                fieldsSer.style.display = 'block';
                fieldsCon.style.display = 'none';
            } else {
                radioCon.checked = true;
                btnCon.style.border = '1px solid var(--primary)';
                btnCon.style.background = 'rgba(99, 102, 241, 0.15)';
                btnCon.querySelector('i').style.color = 'var(--primary)';
                btnCon.querySelector('span').style.color = '#fff';
                
                btnSer.style.border = '1px solid rgba(255,255,255,0.08)';
                btnSer.style.background = 'rgba(255,255,255,0.02)';
                btnSer.querySelector('i').style.color = '#9ca3af';
                btnSer.querySelector('span').style.color = '#9ca3af';
                
                fieldsSer.style.display = 'none';
                fieldsCon.style.display = 'block';
            }
        }

        function toggleFields(mode) {
            const typeSelect = document.getElementById(mode + '_type');
            if (!typeSelect) return;
            const type = typeSelect.value;
            const serialized = document.getElementById(mode + '_serialized_fields');
            const consumable = document.getElementById(mode + '_consumable_fields');
            if (type === 'serialized') {
                if (serialized) serialized.style.display = 'block';
                if (consumable) consumable.style.display = 'none';
            } else {
                if (serialized) serialized.style.display = 'none';
                if (consumable) consumable.style.display = 'block';
            }
        }

        function openSellModal(data) {
            document.getElementById('sell_stock_id').value = data.id;
            document.getElementById('sellItemLabel').textContent = data.item_name + ' (' + (data.brand || '') + ')';
            
            if (data.type === 'serialized') {
                document.getElementById('sell_qty_group').style.display = 'none';
                document.getElementById('sell_qty').value = 1;
            } else {
                document.getElementById('sell_qty_group').style.display = 'block';
                document.getElementById('sell_qty').max = data.quantity;
                document.getElementById('sell_stock_info').textContent = 'Available: ' + data.quantity + ' ' + (data.unit || 'pcs');
            }
            
            document.getElementById('sellModal').style.display = 'flex';
        }

        function openAddCategoryModal() {
            document.getElementById('addCategoryModal').style.display = 'flex';
        }

        function openAddModal() {
            document.getElementById('addModal').style.display = 'flex';
        }

        function openEditModal(data) {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_name').value = data.item_name;
            
            // Set type and toggle fields
            selectEditType(data.type);
            
            document.getElementById('edit_brand').value = data.brand;
            document.getElementById('edit_model').value = data.model;
            document.getElementById('edit_category').value = data.category;
            document.getElementById('edit_supplier').value = data.supplier;
            document.getElementById('edit_price').value = data.price || 0;
            document.getElementById('edit_min').value = data.min_quantity;
            document.getElementById('edit_notes').value = data.notes;

            // New fields
            document.getElementById('edit_qty').value = data.quantity;
            document.getElementById('edit_unit').value = data.unit || 'pcs';
            
            document.getElementById('editModal').style.display = 'flex';
        }

        function openStockModal(data) {
            document.getElementById('stock_id').value = data.id;
            document.getElementById('stockItemLabel').textContent = data.item_name + ' (Current: ' + data.quantity + ')';
            document.getElementById('stockModal').style.display = 'flex';
        }

        function openAddSaleModalDirect() {
            document.getElementById('direct_sale_stock_id').value = '';
            document.getElementById('direct_qty_group').style.display = 'none';
            document.getElementById('direct_sale_price').value = '';
            document.getElementById('directSaleModal').style.display = 'flex';
        }

        function updateDirectSaleDetails() {
            const select = document.getElementById('direct_sale_stock_id');
            const selectedOpt = select.options[select.selectedIndex];
            if (!selectedOpt || select.value === '') {
                document.getElementById('direct_qty_group').style.display = 'none';
                return;
            }
            
            const type = selectedOpt.getAttribute('data-type');
            const qty = selectedOpt.getAttribute('data-qty');
            const unit = selectedOpt.getAttribute('data-unit');
            const price = selectedOpt.getAttribute('data-price');
            
            document.getElementById('direct_sale_price').value = price || '';
            
            if (type === 'serialized') {
                document.getElementById('direct_qty_group').style.display = 'none';
                document.getElementById('direct_qty').value = 1;
            } else {
                document.getElementById('direct_qty_group').style.display = 'block';
                document.getElementById('direct_qty').max = qty;
                document.getElementById('direct_qty').value = 1;
                document.getElementById('direct_stock_info').textContent = 'Available: ' + qty + ' ' + unit;
            }
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        let currentScanTarget = null;

        function startScanner(targetId) {
            currentScanTarget = targetId;
            document.getElementById('scannerModal').style.display = 'flex';
            document.getElementById('scanner_status').textContent = 'Initializing camera...';
            
            Quagga.init({
                inputStream: {
                    name: "Live",
                    type: "LiveStream",
                    target: document.querySelector('#interactive'),
                    constraints: {
                        facingMode: "environment"
                    }
                },
                decoder: {
                    readers: ["code_128_reader", "ean_reader", "ean_8_reader", "code_39_reader"]
                }
            }, function(err) {
                if (err) {
                    console.error(err);
                    document.getElementById('scanner_status').textContent = 'Camera Error: ' + err;
                    return;
                }
                Quagga.start();
                document.getElementById('scanner_status').textContent = 'Scanner Active - Aim at Barcode';
            });

            Quagga.onDetected(function(result) {
                const code = result.codeResult.code;
                if (currentScanTarget) {
                    document.getElementById(currentScanTarget).value = code;
                    // Provide feedback
                    document.getElementById('scanner_status').textContent = 'Detected: ' + code;
                    setTimeout(() => {
                        stopScanner();
                        // If it's the search field, auto-submit
                        if (currentScanTarget === 'inventorySearch') {
                            document.getElementById('inventorySearch').closest('form').submit();
                        }
                    }, 500);
                }
            });
        }

        function stopScanner() {
            Quagga.stop();
            document.getElementById('scannerModal').style.display = 'none';
            currentScanTarget = null;
        }

        function openEditCategoryModal(data) {
            document.getElementById('edit_cat_id').value = data.id;
            document.getElementById('edit_cat_name').value = data.name;
            
            const predefined = ['fa-tag', 'fa-wifi', 'fa-network-wired', 'fa-ethernet', 'fa-circle-nodes', 'fa-server', 'fa-tools', 'fa-plug', 'fa-laptop', 'fa-route'];
            const select = document.getElementById('edit_cat_icon_select');
            const customInput = document.getElementById('edit_cat_icon_custom');
            const hiddenVal = document.getElementById('edit_cat_icon_value');
            
            if (predefined.includes(data.icon)) {
                select.value = data.icon;
                customInput.style.display = 'none';
                customInput.value = '';
                hiddenVal.value = data.icon;
            } else {
                select.value = 'custom';
                customInput.style.display = 'block';
                customInput.value = data.icon || '';
                hiddenVal.value = data.icon || 'fa-tag';
            }
            
            document.getElementById('editCategoryModal').style.display = 'flex';
        }

        function toggleCustomIcon(mode) {
            const select = document.getElementById(mode + '_cat_icon_select');
            const customInput = document.getElementById(mode + '_cat_icon_custom');
            const hiddenVal = document.getElementById(mode + '_cat_icon_value');
            
            if (select.value === 'custom') {
                customInput.style.display = 'block';
                customInput.required = true;
                hiddenVal.value = customInput.value || 'fa-tag';
            } else {
                customInput.style.display = 'none';
                customInput.required = false;
                hiddenVal.value = select.value;
            }
        }

        // POS Cart State
        let posCart = [];

        function posAddToCart(item) {
            const existing = posCart.find(i => i.id === item.id);
            if (existing) {
                if (item.type === 'serialized' && parseInt(item.quantity) <= 1) {
                    alert('Serialized asset is already in the cart (limit 1).');
                    return;
                }
                if (existing.quantity >= item.quantity) {
                    alert('Cannot add more. Exceeds available stock quantity of ' + item.quantity + ' ' + item.unit);
                    return;
                }
                existing.quantity++;
            } else {
                posCart.push({
                    id: item.id,
                    item_name: item.item_name,
                    brand: item.brand,
                    model: item.model,
                    type: item.type,
                    max_qty: parseInt(item.quantity) || 1,
                    unit: item.unit || 'pcs',
                    price: parseFloat(item.price) || 0,
                    quantity: 1,
                    sale_price: parseFloat(item.price) || 0
                });
            }
            renderPosCart();
        }

        function posRemoveFromCart(itemId) {
            posCart = posCart.filter(i => i.id !== itemId);
            renderPosCart();
        }

        function posUpdateQty(itemId, val) {
            const item = posCart.find(i => i.id === itemId);
            if (!item) return;
            let qty = parseInt(val) || 1;
            if (qty < 1) qty = 1;
            if (qty > item.max_qty) {
                alert('Cannot exceed available stock of ' + item.max_qty + ' ' + item.unit);
                qty = item.max_qty;
                const inputEl = document.getElementById('qty_input_' + itemId);
                if (inputEl) inputEl.value = qty;
            }
            item.quantity = qty;
            
            const subtotal = item.quantity * item.sale_price;
            const subEl = document.getElementById('subtotal_' + itemId);
            if (subEl) subEl.textContent = '৳' + subtotal.toFixed(2);
            
            updateCartTotals();
        }

        function posUpdatePrice(itemId, val) {
            const item = posCart.find(i => i.id === itemId);
            if (!item) return;
            item.sale_price = parseFloat(val) || 0;
            
            const subtotal = item.quantity * item.sale_price;
            const subEl = document.getElementById('subtotal_' + itemId);
            if (subEl) subEl.textContent = '৳' + subtotal.toFixed(2);
            
            updateCartTotals();
        }

        function updateCartTotals() {
            const totalItemsSpan = document.getElementById('summaryTotalItems');
            const totalPriceSpan = document.getElementById('summaryTotalPrice');
            const hiddenInput = document.getElementById('cart_data_input');
            
            let totalItems = 0;
            let totalPrice = 0;
            
            posCart.forEach(item => {
                totalItems += item.quantity;
                totalPrice += item.quantity * item.sale_price;
            });
            
            if (totalItemsSpan) totalItemsSpan.textContent = totalItems;
            if (totalPriceSpan) totalPriceSpan.textContent = totalPrice.toFixed(2);
            if (hiddenInput) {
                hiddenInput.value = JSON.stringify(posCart.map(item => ({
                    id: item.id,
                    quantity: item.quantity,
                    sale_price: item.sale_price
                })));
            }
        }

        function renderPosCart() {
            const body = document.getElementById('cartTableBody');
            const emptyMsg = document.getElementById('cartEmptyMessage');
            const totalItemsSpan = document.getElementById('summaryTotalItems');
            const totalPriceSpan = document.getElementById('summaryTotalPrice');
            const hiddenInput = document.getElementById('cart_data_input');
            
            if (!body) return; // not on add_sale page

            body.innerHTML = '';
            
            if (posCart.length === 0) {
                emptyMsg.style.display = 'block';
                totalItemsSpan.textContent = '0';
                totalPriceSpan.textContent = '0.00';
                hiddenInput.value = '';
                return;
            }
            
            emptyMsg.style.display = 'none';
            let totalItems = 0;
            let totalPrice = 0;
            
            posCart.forEach(item => {
                const subtotal = item.quantity * item.sale_price;
                totalItems += item.quantity;
                totalPrice += subtotal;
                
                const row = document.createElement('tr');
                row.style.borderBottom = '1px solid rgba(255,255,255,0.02)';
                
                // Qty field editability
                const qtyInput = (item.type === 'serialized' && item.max_qty <= 1) 
                    ? `<span>1 ${item.unit}</span>` 
                    : `<input type="number" id="qty_input_${item.id}" min="1" max="${item.max_qty}" value="${item.quantity}" oninput="posUpdateQty(${item.id}, this.value)" style="width: 60px; height: 28px; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-radius: 4px; color: #fff; padding: 2px 5px; text-align: center;">`;
                
                row.innerHTML = `
                    <td style="padding: 10px; font-size: 13px;">
                        <div style="font-weight: 600; color: #fff;">${item.item_name}</div>
                        <div style="font-size: 11px; color: var(--text-muted);">${item.brand || ''} ${item.model || ''}</div>
                    </td>
                    <td style="padding: 10px; font-size: 13px;">
                        ${qtyInput}
                    </td>
                    <td style="padding: 10px; font-size: 13px;">
                        <input type="number" step="0.01" value="${item.sale_price}" oninput="posUpdatePrice(${item.id}, this.value)" style="width: 80px; height: 28px; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-radius: 4px; color: #fff; padding: 2px 5px; text-align: center;">
                    </td>
                    <td id="subtotal_${item.id}" style="padding: 10px; font-size: 13px; text-align: right; color: #fff; font-weight: 600;">
                        ৳${subtotal.toFixed(2)}
                    </td>
                    <td style="padding: 10px; font-size: 13px; text-align: center;">
                        <button type="button" onclick="posRemoveFromCart(${item.id})" style="background: none; border: none; color: #ef4444; cursor: pointer; font-size: 14px;"><i class="fas fa-trash-alt"></i></button>
                    </td>
                `;
                body.appendChild(row);
            });
            
            totalItemsSpan.textContent = totalItems;
            totalPriceSpan.textContent = totalPrice.toFixed(2);
            hiddenInput.value = JSON.stringify(posCart.map(item => ({
                id: item.id,
                quantity: item.quantity,
                sale_price: item.sale_price
            })));
        }

        function filterCatalog() {
            const query = document.getElementById('posSearch').value.toLowerCase();
            const cards = document.querySelectorAll('.pos-item-card');
            cards.forEach(card => {
                const name = card.querySelector('div:nth-child(2)').textContent.toLowerCase();
                const brandModel = card.querySelector('div:nth-child(3)').textContent.toLowerCase();
                if (name.includes(query) || brandModel.includes(query)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        function toggleRepCustomDates() {
            const filter = document.getElementById('rep_date_filter');
            const customDiv = document.getElementById('rep_custom_date_inputs');
            if (filter && customDiv) {
                if (filter.value === 'custom') {
                    customDiv.style.display = 'flex';
                } else {
                    customDiv.style.display = 'none';
                }
            }
        }

        function toggleCustomCustomerFields() {
            const select = document.getElementById('pos_user_id');
            const customFields = document.getElementById('custom_customer_fields');
            if (select && customFields) {
                if (select.value === '') {
                    customFields.style.display = 'grid';
                } else {
                    customFields.style.display = 'none';
                    customFields.querySelectorAll('input').forEach(input => input.value = '');
                }
            }
        }

        const sellsInvoices = <?php echo json_encode($sells_data); ?>;
        let activeInvoiceNo = '';

        function copySaleShareLink(invoiceNo) {
            const currentPath = window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/'));
            const url = window.location.origin + currentPath + '/view_sale_invoice.php?invoice_no=' + encodeURIComponent(invoiceNo);
            navigator.clipboard.writeText(url).then(() => {
                alert('Share link copied to clipboard!');
            });
        }

        function printActiveInvoice() {
            if (activeInvoiceNo) {
                window.open('view_sale_invoice.php?invoice_no=' + encodeURIComponent(activeInvoiceNo) + '&print=1', '_blank');
            }
        }

        function shareActiveInvoice() {
            if (activeInvoiceNo) {
                copySaleShareLink(activeInvoiceNo);
            }
        }

        function openInvoiceDetailsModal(invKey) {
            const inv = sellsInvoices[invKey];
            if (!inv) return;
            activeInvoiceNo = inv.invoice_no;
            
            const dateStr = new Date(inv.assigned_at).toLocaleString('en-US', {
                month: 'short', day: '2-digit', year: 'numeric',
                hour: '2-digit', minute: '2-digit', hour12: true
            });
            
            let customerHtml = '';
            if (inv.username) {
                customerHtml = `<strong style="color: #60a5fa;">@${inv.username}</strong><div style="color: var(--text-muted); margin-top: 2px;">${inv.fullname || ''}</div>`;
            } else if (inv.customer_name || inv.customer_phone) {
                customerHtml = `<strong style="color: #f43f5e;"><i class="fas fa-user-tag" style="margin-right: 4px;"></i>${inv.customer_name || 'Guest'}</strong>`;
                if (inv.customer_phone) {
                    customerHtml += `<div style="color: var(--text-muted); margin-top: 2px;"><i class="fas fa-phone-alt" style="font-size: 9px; margin-right: 4px;"></i>${inv.customer_phone}</div>`;
                }
            } else {
                customerHtml = `<span style="color: var(--text-muted); font-style: italic;">Walk-in Customer</span>`;
            }

            const paymentBadge = inv.payment_status === 'paid'
                ? `<span class="badge badge-in-stock" style="padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600;">Paid</span>`
                : `<span class="badge badge-low-stock" style="padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600;">Unpaid</span>`;
            
            const typeBadge = inv.type === 'sold'
                ? `<span class="badge badge-in-stock" style="padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600;">Sold</span>`
                : `<span class="badge badge-serial" style="padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600;">Assigned</span>`;

            let itemsRows = '';
            inv.items.forEach(item => {
                const sub = item.quantity * item.sale_price;
                const serial = (item.item_type === 'serialized' && item.serial_no) 
                    ? `<div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">S/N: <code style="background: rgba(255,255,255,0.05); padding: 1px 4px; border-radius: 4px;">${item.serial_no}</code></div>`
                    : '';
                itemsRows += `
                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.02); font-size: 13px;">
                        <td style="padding: 10px 0; color: #fff;">
                            <div style="font-weight: 600;">${item.item_name}</div>
                            <div style="font-size: 11px; color: var(--text-muted);">${item.brand || ''} ${item.model || ''}</div>
                            ${serial}
                        </td>
                        <td style="padding: 10px 0; text-align: center; color: #fff;">${item.quantity} ${item.unit || 'pcs'}</td>
                        <td style="padding: 10px 0; text-align: right; color: var(--text-muted);">৳${parseFloat(item.sale_price).toFixed(2)}</td>
                        <td style="padding: 10px 0; text-align: right; color: #fff; font-weight: 600;">৳${sub.toFixed(2)}</td>
                    </tr>
                `;
            });

            const notesHtml = inv.notes 
                ? `<div style="margin-top: 15px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 12px;">
                     <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px; font-weight: 600; text-transform: uppercase;">Notes</div>
                     <div style="color: var(--text-muted); font-style: italic; white-space: pre-wrap; font-size: 12px;">${inv.notes}</div>
                   </div>`
                : '';

            document.getElementById('invoiceDetailsContent').innerHTML = `
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px;">
                    <div>
                        <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 4px; font-weight: 600; text-transform: uppercase;">Invoice Details</div>
                        <div style="font-size: 15px; font-weight: 700; color: #fff; margin-bottom: 2px;">${inv.invoice_no}</div>
                        <div style="font-size: 12px; color: var(--text-muted);">${dateStr}</div>
                        <div style="margin-top: 10px; display: flex; gap: 8px;">
                            ${paymentBadge}
                            ${typeBadge}
                        </div>
                    </div>
                    <div style="background: rgba(0,0,0,0.12); border-radius: 8px; padding: 12px 15px; border: 1px solid rgba(255,255,255,0.02);">
                        <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px; font-weight: 600; text-transform: uppercase;">Bill To Customer</div>
                        <div>${customerHtml}</div>
                    </div>
                </div>

                <div style="max-height: 250px; overflow-y: auto; margin-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.05);">
                    <table style="width: 100%; border-collapse: collapse; text-align: left;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 11px; color: var(--text-muted);">
                                <th style="padding: 8px 0; font-weight: 600;">Item Name & Model</th>
                                <th style="padding: 8px 0; font-weight: 600; text-align: center; width: 80px;">Qty</th>
                                <th style="padding: 8px 0; font-weight: 600; text-align: right; width: 100px;">Price</th>
                                <th style="padding: 8px 0; font-weight: 600; text-align: right; width: 100px;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${itemsRows}
                        </tbody>
                    </table>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 15px; font-weight: 700; margin-top: 10px;">
                    <span style="color: #fff;">Grand Total:</span>
                    <span style="color: #10b981; font-size: 18px;">৳${parseFloat(inv.total_amount).toFixed(2)}</span>
                </div>
                ${notesHtml}
            `;
            
            document.getElementById('invoiceDetailsModal').style.display = 'flex';
        }

        function toggleEditCustomCustomerFields() {
            const select = document.getElementById('edit_inv_user_id');
            const customFields = document.getElementById('edit_inv_custom_customer_fields');
            if (select && customFields) {
                if (select.value === '') {
                    customFields.style.display = 'grid';
                } else {
                    customFields.style.display = 'none';
                }
            }
        }

        function openEditInvoiceModal(invKey) {
            const inv = sellsInvoices[invKey];
            if (!inv) return;
            
            document.getElementById('edit_inv_no').value = inv.invoice_no;
            
            const userSelect = document.getElementById('edit_inv_user_id');
            let userFound = '';
            if (inv.username) {
                for (let i = 0; i < userSelect.options.length; i++) {
                    if (userSelect.options[i].text.includes('@' + inv.username)) {
                        userFound = userSelect.options[i].value;
                        break;
                    }
                }
            }
            userSelect.value = userFound;
            
            document.getElementById('edit_inv_cust_name').value = inv.customer_name || '';
            document.getElementById('edit_inv_cust_phone').value = inv.customer_phone || '';
            document.getElementById('edit_inv_payment_status').value = inv.payment_status || 'paid';
            document.getElementById('edit_inv_notes').value = inv.notes || '';
            
            toggleEditCustomCustomerFields();
            document.getElementById('editInvoiceModal').style.display = 'flex';
        }

        // Select all / Toggle checkboxes
        document.addEventListener('DOMContentLoaded', () => {
            toggleCustomCustomerFields();
            // If stock_id is in URL, add it to POS cart automatically
            const urlParams = new URLSearchParams(window.location.search);
            const stockId = urlParams.get('stock_id');
            if (stockId) {
                const phpInStockItems = <?php echo json_encode($in_stock_items); ?>;
                const match = phpInStockItems.find(i => i.id == stockId);
                if (match) {
                    posAddToCart(match);
                }
            }

            // Pre-populate cart if in edit_sale view
            <?php if ($view === 'edit_sale' && !empty($edit_invoice_items)): ?>
                posCart = <?php echo json_encode(array_map(function($itm) {
                    return [
                        'id' => (int)$itm['stock_id'],
                        'item_name' => $itm['item_name'],
                        'brand' => $itm['brand'],
                        'model' => $itm['model'],
                        'type' => $itm['item_type'],
                        'max_qty' => 999999, // placeholder, will be updated below
                        'unit' => $itm['unit'] ?: 'pcs',
                        'price' => (float)$itm['original_price'],
                        'quantity' => (int)$itm['quantity'],
                        'sale_price' => (float)$itm['sale_price']
                    ];
                }, $edit_invoice_items)); ?>;
                
                // Now set the correct max_qty based on current in-stock item limits (already adjusted on PHP side)
                const catalogItems = <?php echo json_encode($in_stock_items); ?>;
                posCart.forEach(cartItem => {
                    const catalogItem = catalogItems.find(c => c.id === cartItem.id);
                    if (catalogItem) {
                        cartItem.max_qty = catalogItem.type === 'serialized' ? 1 : parseInt(catalogItem.quantity);
                    }
                });
                
                renderPosCart();
            <?php endif; ?>
            const selectAll = document.getElementById('selectAllCategories');
            if (selectAll) {
                selectAll.addEventListener('change', function() {
                    const checkboxes = document.querySelectorAll('.cat-select');
                    checkboxes.forEach(cb => cb.checked = this.checked);
                });
            }
            
            // Custom input change listeners
            const addCustom = document.getElementById('add_cat_icon_custom');
            if (addCustom) {
                addCustom.addEventListener('input', function() {
                    document.getElementById('add_cat_icon_value').value = this.value || 'fa-tag';
                });
            }
            
            const editCustom = document.getElementById('edit_cat_icon_custom');
            if (editCustom) {
                editCustom.addEventListener('input', function() {
                    document.getElementById('edit_cat_icon_value').value = this.value || 'fa-tag';
                });
            }
        });

        function bulkDeleteCategories() {
            const selected = [];
            document.querySelectorAll('.cat-select:checked').forEach(cb => {
                selected.push(cb.value);
            });
            if (selected.length === 0) {
                alert('Please select at least one category.');
                return;
            }
            if (confirm('Are you sure you want to delete ' + selected.length + ' selected categories?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'bulk_delete_categories';
                form.appendChild(actionInput);
                
                const idsInput = document.createElement('input');
                idsInput.type = 'hidden';
                idsInput.name = 'category_ids';
                idsInput.value = JSON.stringify(selected);
                form.appendChild(idsInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        function applySellCustomFilter() {
            const start = document.getElementById('sell_start_date').value;
            const end = document.getElementById('sell_end_date').value;
            if (start && end) {
                // Preserve other query parameters
                const params = new URLSearchParams(window.location.search);
                params.set('view', 'sells');
                params.set('sell_date_filter', 'custom');
                params.set('sell_start_date', start);
                params.set('sell_end_date', end);
                window.location.href = '?' + params.toString();
            }
        }
    </script>
</body>
</html>
