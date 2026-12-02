<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');

$project_root = defined('ROOTPATH') ? ROOTPATH : realpath(FCPATH . '../') . '/';
if (!class_exists('Database')) {
    if (file_exists($project_root . 'includes/db.php')) {
        require_once $project_root . 'includes/db.php';
    } elseif (file_exists(__DIR__ . '/../../includes/db.php')) {
        require_once __DIR__ . '/../../includes/db.php';
    }
}

// 1. Authentication Check
if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['company_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$company_id = $_SESSION['company_id'] ?? 1;
$db = Database::getInstance();

// 2. Auto-Migration for Schema (Embedded for reliability)
// We ensure the tables and columns exist before processing any request.
try {
    // Check topology_nodes
    $db->exec("CREATE TABLE IF NOT EXISTS topology_nodes (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        label TEXT NOT NULL,
        type TEXT NOT NULL,
        x INTEGER DEFAULT 0,
        y INTEGER DEFAULT 0,
        metadata TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id)
    )");

    // Check topology_connections
    $db->exec("CREATE TABLE IF NOT EXISTS topology_connections (
        id INTEGER AUTO_INCREMENT PRIMARY KEY,
        company_id INTEGER NOT NULL,
        from_node_id INTEGER NOT NULL,
        to_node_id INTEGER NOT NULL,
        connection_type TEXT DEFAULT 'fiber',
        color TEXT DEFAULT '#97c2fc',
        metadata TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES companies(id),
        FOREIGN KEY (from_node_id) REFERENCES topology_nodes(id),
        FOREIGN KEY (to_node_id) REFERENCES topology_nodes(id)
    )");

    // Migration: Check for 'metadata' column
    $cols = $db->getTableColumns('topology_connections');
    if (!in_array('metadata', $cols)) {
        $db->exec("ALTER TABLE topology_connections ADD COLUMN metadata TEXT");
    }

} catch (Exception $e) {
    // If migration fails, we log it but try to continue (or exit if critical)
    error_log("Topology Migration Error: " . $e->getMessage());
}

// 3. Handle Request
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($method === 'GET') {
        if ($action === 'get_data') {
            $nodes = $db->fetchAll("SELECT * FROM topology_nodes WHERE company_id = ?", [$company_id]);
            $edges = $db->fetchAll("SELECT * FROM topology_connections WHERE company_id = ?", [$company_id]);
            echo json_encode(['nodes' => $nodes, 'edges' => $edges]);

        } elseif ($action === 'search_customer') {
            $q = $_GET['q'] ?? '';
            if (strlen($q) < 2) {
                echo json_encode([]);
                exit;
            }
            // Search by username, fullname, or phone
            $sql = "SELECT id, username, fullname, phone FROM users WHERE company_id = ? AND (username LIKE ? OR fullname LIKE ? OR phone LIKE ?) LIMIT 10";
            $customers = $db->fetchAll($sql, [$company_id, "%$q%", "%$q%", "%$q%"]);
            echo json_encode($customers);
        }
    } elseif ($method === 'POST') {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);

        if ($action === 'add_node') {
            $label = $data['label'] ?? 'New Node';
            $type = $data['type'] ?? 'switch';
            $x = $data['x'] ?? 0;
            $y = $data['y'] ?? 0;
            $metadata = isset($data['metadata']) ? json_encode($data['metadata']) : null;

            $db->exec(
                "INSERT INTO topology_nodes (company_id, label, type, x, y, metadata) VALUES (?, ?, ?, ?, ?, ?)",
                [$company_id, $label, $type, $x, $y, $metadata]
            );
            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);

        } elseif ($action === 'add_edge') {
            $from = $data['from'];
            $to = $data['to'];
            $type = $data['type'] ?? 'fiber';
            $color = ($type === 'fiber') ? '#ff0000' : '#0000ff';
            $metadata = isset($data['metadata']) ? json_encode($data['metadata']) : null;

            $db->exec(
                "INSERT INTO topology_connections (company_id, from_node_id, to_node_id, connection_type, color, metadata) VALUES (?, ?, ?, ?, ?, ?)",
                [$company_id, $from, $to, $type, $color, $metadata]
            );
            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);

        } elseif ($action === 'update_node') {
            // Updates label or metadata (for Attach Customer)
            $id = $data['id'];
            $label = $data['label'] ?? null;
            $metadata = isset($data['metadata']) ? json_encode($data['metadata']) : null;

            $fields = [];
            $params = [];
            if ($label !== null) {
                $fields[] = "label = ?";
                $params[] = $label;
            }
            if ($metadata !== null) {
                $fields[] = "metadata = ?";
                $params[] = $metadata;
            }

            if (!empty($fields)) {
                $params[] = $id;
                $params[] = $company_id;
                $sql = "UPDATE topology_nodes SET " . implode(', ', $fields) . " WHERE id = ? AND company_id = ?";
                $db->exec($sql, $params);
            }
            echo json_encode(['success' => true]);

        } elseif ($action === 'update_positions') {
            $nodes = $data['nodes'];
            $db->beginTransaction();
            foreach ($nodes as $node_id => $pos) {
                $db->exec(
                    "UPDATE topology_nodes SET x = ?, y = ? WHERE id = ? AND company_id = ?",
                    [$pos['x'], $pos['y'], $node_id, $company_id]
                );
            }
            $db->commit();
            echo json_encode(['success' => true]);

        } elseif ($action === 'delete_node') {
            $id = $data['id'];
            $db->beginTransaction();
            // Delete connected edges first
            $db->exec("DELETE FROM topology_connections WHERE (from_node_id = ? OR to_node_id = ?) AND company_id = ?", [$id, $id, $company_id]);
            // Delete node
            $db->exec("DELETE FROM topology_nodes WHERE id = ? AND company_id = ?", [$id, $company_id]);
            $db->commit();
            echo json_encode(['success' => true]);

        } elseif ($action === 'delete_edge') {
            $id = $data['id'];
            $db->exec("DELETE FROM topology_connections WHERE id = ? AND company_id = ?", [$id, $company_id]);
            echo json_encode(['success' => true]);
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>