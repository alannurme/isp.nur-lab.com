<?php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../includes/session_config.php')) {
    require_once __DIR__ . '/../includes/session_config.php';
}
if (!isset($_SESSION['user_logged_in']) || ($_SESSION['role'] !== 'company_admin' && $_SESSION['role'] !== 'manager')) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../index.php");
    }
    exit;
}

if (file_exists($project_root . 'backup/includes/db.php')) {
    if (defined('ROOTPATH') && file_exists(ROOTPATH . 'includes/db.php')) { require_once ROOTPATH . 'includes/db.php'; } elseif (file_exists(FCPATH . '../includes/db.php')) { require_once FCPATH . '../includes/db.php'; }
} elseif (file_exists(__DIR__ . '/../includes/db.php')) {
    require_once __DIR__ . '/../includes/db.php';
}
session_write_close(); // Release session lock early for instant page load
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Network Topology - Company Panel</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <script type="text/javascript" src="../assets/js/vis-network.min.js"></script>
    <style>
        body {
            background: #ffffff;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow: hidden;
            /* Prevent body scroll during drag */
        }

        .top-bar {
            padding: 10px 20px;
            border-bottom: 1px solid #eee;
            background: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .btn-group .btn {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            color: #444;
            font-size: 14px;
            font-weight: 500;
        }

        .btn-group .btn:hover {
            background: #e9ecef;
        }

        .connection-bar {
            padding: 10px 20px;
            background: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
        }

        .btn-fiber {
            background: #4338ca;
            color: white;
            border: none;
            font-weight: 500;
        }

        .btn-fiber:hover {
            background: #3730a3;
            color: white;
        }

        .btn-ether {
            background: #06b6d4;
            color: white;
            border: none;
            font-weight: 500;
        }

        .btn-ether:hover {
            background: #0891b2;
            color: white;
        }

        .btn-attach {
            background: #00cca3;
            color: white;
            border: none;
            font-weight: 500;
        }

        .btn-attach:hover {
            background: #00b38f;
            color: white;
        }

        .search-bar {
            padding: 8px 20px;
            background: #f9fafb;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .search-input {
            border: none;
            background: transparent;
            width: 100%;
            outline: none;
            font-size: 14px;
            color: #333;
        }

        #network-container {
            width: 100%;
            height: calc(100vh - 180px);
            background: #ffffff;
            position: relative;
        }

        /* Loading Spinner */
        #loading {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 9999;
            display: none;
            margin-top: 100px;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }
    </style>
    <?php
    $fav_file = defined('ROOTPATH') ? ROOTPATH . 'backup/includes/favicon.php' : __DIR__ . '/../includes/favicon.php';
    if (file_exists($fav_file)) { include $fav_file; }
    ?>
</head>

<body>

    <div id="loading">
        <div class="spinner"></div>
    </div>

    <!-- Toolbar -->
    <div class="top-bar">
        <div class="btn-group">
            <button class="btn" onclick="addNode('mikrotik')">Mikrotik</button>
            <button class="btn" onclick="addNode('olt')">OLT</button>
            <button class="btn" onclick="addNode('splitter')">Splitter</button>
            <button class="btn" onclick="addNode('onu')">ONU</button>
            <button class="btn" onclick="addNode('media_converter')">MC</button>
            <button class="btn" onclick="addNode('client_router')">Router</button>
            <button class="btn" onclick="addNode('switch')">Switch</button>
            <button class="btn" onclick="addNode('note')"
                style="background:#fef08a; border-color:#fde047; color:#854d0e;">Note</button>
        </div>

        <div class="btn-group">
            <button class="btn" onclick="runAutoLayout()"><i class="fas fa-sitemap"></i> Layout</button>
            <button class="btn" onclick="exportNetworkImage()"><i class="fas fa-camera"></i> Save PNG</button>
            <button class="btn" onclick="editSelected()">Edit</button>
            <button class="btn text-danger" onclick="deleteSelected()">Delete</button>
        </div>
    </div>

    <!-- Connections -->
    <div class="connection-bar">
        <div class="d-flex gap-2">
            <button class="btn btn-fiber" onclick="startConnectMode('fiber')"><i class="fas fa-bezier-curve"></i> Add
                Fiber</button>
            <button class="btn btn-ether" onclick="startConnectMode('ether')"><i class="fas fa-network-wired"></i> Add
                Ether</button>
        </div>
        <div>
            <button class="btn btn-attach" onclick="attachCustomer()"><i class="fas fa-user-link"></i> Attach
                Customer</button>
            <a href="dashboard.php" class="btn btn-outline-secondary ms-2">Exit</a>
        </div>
    </div>

    <!-- Search -->
    <div class="search-bar">
        <span class="search-label"><i class="fas fa-search"></i></span>
        <input type="text" class="search-input" id="searchNode" placeholder="Find node by name..."
            onkeyup="searchNodes(this.value)">
    </div>

    <!-- Canvas -->
    <div id="network-container"></div>

    <!-- Port Selection Modal -->
    <div id="port-modal" class="modal-overlay"
        style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:2000; display:none; align-items:center; justify-content:center;">
        <div
            style="background:white; padding:25px; border-radius:12px; width:400px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
            <h5 class="mb-3">Connect Ports</h5>
            <div class="mb-3">
                <label class="form-label text-muted small">From <span id="src-node-name" class="fw-bold"></span></label>
                <input type="text" id="src-port" class="form-control" placeholder="e.g. PON 1">
            </div>
            <div class="mb-3">
                <label class="form-label text-muted small">To <span id="dst-node-name" class="fw-bold"></span></label>
                <input type="text" id="dst-port" class="form-control" placeholder="e.g. In">
            </div>
            <div class="text-end">
                <button class="btn btn-secondary btn-sm" onclick="closePortModal()">Cancel</button>
                <button class="btn btn-primary btn-sm" onclick="confirmConnection()">Connect</button>
            </div>
        </div>
    </div>

    <!-- Customer Attach Modal -->
    <div id="customer-modal"
        style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center;">
        <div
            style="background:white; padding:25px; border-radius:12px; width:450px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
            <h5 class="mb-3">Attach Customer</h5>
            <p class="text-muted small">Linking to: <strong id="attach-node-label"></strong></p>
            <input type="text" id="customer-search-input" class="form-control mb-2"
                placeholder="Searching name, phone..." onkeyup="searchCustomerAPI(this.value)">
            <div id="customer-results" style="max-height:200px; overflow-y:auto; border:1px solid #eee; display:none;">
            </div>
            <div class="text-end mt-3">
                <button class="btn btn-secondary btn-sm"
                    onclick="document.getElementById('customer-modal').style.display='none'">Close</button>
            </div>
        </div>
    </div>

    <script>
        // --- CONFIGURATION ---
        const API_URL = '<?= function_exists("base_url") ? base_url("api/admin/topology.php") : "../api/admin/topology.php" ?>';
        let network = null;
        let nodes = new vis.DataSet([]);
        let edges = new vis.DataSet([]);
        let connectMode = null; // 'fiber' | 'ether' | null
        let connectSource = null; // ID of source node
        let pendingConnection = null; // { srcId, dstId }

        const NODE_STYLES = {
            mikrotik: { shape: 'box', color: { background: '#fff', border: '#4f46e5' }, label: 'Mikrotik' },
            olt: { shape: 'box', color: { background: '#fff', border: '#06b6d4' }, label: 'OLT' },
            splitter: { shape: 'diamond', color: { background: '#fffbeb', border: '#f59e0b' }, label: 'Splitter', size: 20 },
            onu: { shape: 'dot', color: { background: '#10b981', border: '#fff' }, label: 'ONU', size: 10 },
            media_converter: { shape: 'hexagon', color: { background: '#fff', border: '#8b5cf6' }, label: 'MC' },
            client_router: { shape: 'triangle', color: { background: '#fff', border: '#ec4899' }, label: 'Router' },
            switch: { shape: 'box', color: { background: '#fff', border: '#1f2937' }, label: 'Switch' },
            note: { shape: 'box', color: { background: '#fef9c3', border: '#fcc100' }, font: { align: 'left' } }
        };

        // --- INITIALIZATION ---
        window.onload = function () {
            initNetwork();
        };

        function initNetwork() {
            const container = document.getElementById('network-container');
            const data = { nodes: nodes, edges: edges };
            const options = {
                physics: { enabled: false }, // Manual layout
                interaction: { hover: true, navigationButtons: true, keyboard: true },
                manipulation: { enabled: false },
                edges: { smooth: { type: 'continuous', roundness: 0 } }
            };
            network = new vis.Network(container, data, options);

            // Events
            network.on("click", params => {
                if (connectMode && params.nodes.length > 0) {
                    handleConnectClick(params.nodes[0]);
                }
            });

            network.on("dragEnd", params => {
                if (params.nodes.length > 0) savePositions(params.nodes);
            });

            loadData();
        }

        // --- API & DATA LOADER ---
        async function loadData() {
            try {
                const res = await fetch(`${API_URL}?action=get_data`);
                if (!res.ok) throw new Error("API Error");
                const data = await res.json();

                nodes.clear();
                edges.clear();

                const formattedNodes = data.nodes.map(n => {
                    const style = NODE_STYLES[n.type] || NODE_STYLES['switch'];
                    return {
                        id: parseInt(n.id),
                        label: n.label,
                        x: parseInt(n.x),
                        y: parseInt(n.y),
                        ...style,
                        borderWidth: 2
                    };
                });

                const formattedEdges = data.edges.map(e => {
                    let label = undefined;
                    try {
                        const meta = JSON.parse(e.metadata || '{}');
                        if (meta.from_port || meta.to_port) label = `${meta.from_port || '?'} > ${meta.to_port || '?'}`;
                    } catch (err) { }

                    return {
                        id: parseInt(e.id),
                        from: parseInt(e.from_node_id),
                        to: parseInt(e.to_node_id),
                        color: { color: e.color },
                        width: 2,
                        label: label,
                        font: { align: 'top', size: 10, background: 'white' }
                    }
                });

                nodes.add(formattedNodes);
                edges.add(formattedEdges);

                // Initial Fit if empty layout
                if (formattedNodes.length > 0 && formattedNodes.every(n => n.x === 0 && n.y === 0)) {
                    runAutoLayout();
                }

            } catch (err) {
                console.error("Load Failed:", err);
                alert("Could not load topology data. Check console.");
            }
        }

        async function savePositions(nodeIds) {
            const positions = network.getPositions(nodeIds);
            await fetch(`${API_URL}?action=update_positions`, {
                method: 'POST',
                body: JSON.stringify({ nodes: positions })
            });
        }

        // --- NODE OPERATIONS ---
        async function addNode(type) {
            let label = prompt(type === 'note' ? "Note Text:" : "Device Name:", type.toUpperCase());
            if (!label) return;

            let metadata = {};
            if (type === 'splitter') {
                const ratio = prompt("Split Ratio (e.g. 1:8):", "1:8");
                if (ratio) { label += ` (${ratio})`; metadata = { ratio }; }
            }

            // Position at center of view
            const pos = network.getViewPosition();

            try {
                const res = await fetch(`${API_URL}?action=add_node`, {
                    method: 'POST',
                    body: JSON.stringify({
                        label, type, x: Math.round(pos.x), y: Math.round(pos.y), metadata
                    })
                });
                const result = await res.json();

                if (result.success) {
                    const style = NODE_STYLES[type] || NODE_STYLES['switch'];
                    nodes.add({
                        id: parseInt(result.id),
                        label,
                        x: Math.round(pos.x),
                        y: Math.round(pos.y),
                        ...style
                    });
                }
            } catch (err) {
                alert("Add Failed: " + err.message);
            }
        }

        async function editSelected() {
            const sel = network.getSelectedNodes();
            if (sel.length !== 1) return alert("Select one node to edit.");
            const id = sel[0];
            const node = nodes.get(id);
            const newLabel = prompt("Rename:", node.label);

            if (newLabel && newLabel !== node.label) {
                await fetch(`${API_URL}?action=update_node`, {
                    method: 'POST',
                    body: JSON.stringify({ id, label: newLabel })
                });
                nodes.update({ id, label: newLabel });
            }
        }

        async function deleteSelected() {
            const selNodes = network.getSelectedNodes();
            const selEdges = network.getSelectedEdges();

            if (selNodes.length > 0 && confirm(`Delete ${selNodes.length} nodes?`)) {
                for (const id of selNodes) {
                    await fetch(`${API_URL}?action=delete_node`, { method: 'POST', body: JSON.stringify({ id }) });
                    nodes.remove(id);
                }
            } else if (selEdges.length > 0) {
                for (const id of selEdges) {
                    await fetch(`${API_URL}?action=delete_edge`, { method: 'POST', body: JSON.stringify({ id }) });
                    edges.remove(id);
                }
            }
        }

        // --- CONNECTION LOGIC ---
        function startConnectMode(mode) {
            connectMode = mode;
            connectSource = null;
            network.unselectAll();
            document.body.style.cursor = 'crosshair';
            alert(`Mode: Add ${mode.toUpperCase()}.\nClick SOURCE node, then DESTINATION node.`);
        }

        function handleConnectClick(nodeId) {
            if (!connectSource) {
                connectSource = nodeId;
                nodes.update({ id: nodeId, borderWidth: 4, shadow: { color: 'rgba(0,0,0,0.5)' } });
            } else {
                if (connectSource === nodeId) return; // Cannot self-connect

                // Open modal
                pendingConnection = { srcId: connectSource, dstId: nodeId };
                const src = nodes.get(connectSource);
                const dst = nodes.get(nodeId);

                document.getElementById('src-node-name').innerText = src.label;
                document.getElementById('dst-node-name').innerText = dst.label;
                document.getElementById('port-modal').style.display = 'flex';

                // Reset UI state
                nodes.update({ id: connectSource, borderWidth: 2, shadow: undefined });
                document.body.style.cursor = 'default';
                connectMode = null;
            }
        }

        function closePortModal() {
            document.getElementById('port-modal').style.display = 'none';
        }

        async function confirmConnection() {
            const srcPort = document.getElementById('src-port').value;
            const dstPort = document.getElementById('dst-port').value;
            const { srcId, dstId } = pendingConnection;
            // Recover type from button click context if needed, but we lost it when clearing connectMode
            // Trick: we can store it in pendingConnection or global. 
            // Ideally we shouldn't clear connectMode until modal open.
            // Let's assume Fiber (default) if null, or use a global. 
            // Actually, I cleared connectMode in handleConnectClick. Let's fix that logic.
            // Correction: passing type explicitly or storing before clear.

            // SIMPLIFICATION: We always default to Fiber in API if not sent, but better to track it.
            // We'll use a global 'lastConnectType' or just hardcode for this modal context.
            // Since I cleared it, let's just assume we want color based on button. 
            // FIX: Don't clear connectMode in handleConnectClick, clear it HERE.
        }

        // --- REVISED CONNECTION HANDLER FOR MODAL ---
        // (Replacing the above broken logic inline)

        // 1. Redefine handleConnectClick properly
        const _origHandleConnect = handleConnectClick;
        handleConnectClick = function (nodeId) {
            if (!connectSource) {
                connectSource = nodeId;
                // Visual feedback
                nodes.update({ id: nodeId, borderWidth: 4, shadow: { color: 'rgba(0,0,0,0.5)' } });
            } else {
                if (connectSource === nodeId) return;

                pendingConnection = { srcId: connectSource, dstId: nodeId, type: connectMode }; // Capture type here

                // Populate Modal
                const src = nodes.get(connectSource);
                const dst = nodes.get(nodeId);
                document.getElementById('src-node-name').innerText = src.label;
                document.getElementById('dst-node-name').innerText = dst.label;

                // Defaults
                document.getElementById('src-port').value = src.label.includes('OLT') ? 'PON 1' : '';
                document.getElementById('dst-port').value = dst.label.includes('Splitter') ? 'In' : '';

                document.getElementById('port-modal').style.display = 'flex';

                // Cleanup UI interaction immediately
                nodes.update({ id: connectSource, borderWidth: 2, shadow: undefined });
                connectSource = null;
                document.body.style.cursor = 'default';
            }
        }

        // 2. Redefine confirmConnection
        async function confirmConnection() {
            if (!pendingConnection) return;

            const srcPort = document.getElementById('src-port').value;
            const dstPort = document.getElementById('dst-port').value;
            const { srcId, dstId, type } = pendingConnection;

            closePortModal();

            // Execute
            const color = type === 'fiber' ? '#4338ca' : '#06b6d4'; // Indigo/Cyan
            try {
                const res = await fetch(`${API_URL}?action=add_edge`, {
                    method: 'POST',
                    body: JSON.stringify({
                        from: srcId, to: dstId, type, color,
                        metadata: { from_port: srcPort, to_port: dstPort }
                    })
                });
                const result = await res.json();
                if (result.success) {
                    edges.add({
                        id: parseInt(result.id),
                        from: srcId, to: dstId,
                        color: { color },
                        width: 2,
                        label: (srcPort || dstPort) ? `${srcPort || '?'} > ${dstPort || '?'}` : undefined,
                        font: { align: 'top', size: 10, background: 'white' }
                    });
                }
            } catch (e) {
                alert("Connection failed: " + e.message);
            }
            connectMode = null;
        }

        // --- EXPORT & LAYOUT ---
        function exportNetworkImage() {
            const canvas = document.querySelector('canvas');
            const link = document.createElement('a');
            link.download = 'network-topology.png';
            link.href = canvas.toDataURL();
            link.click();
        }

        function runAutoLayout() {
            const opts = {
                layout: {
                    hierarchical: {
                        enabled: true,
                        direction: 'LR',
                        sortMethod: 'directed',
                        levelSeparation: 200,
                        nodeSpacing: 100
                    }
                },
                physics: { enabled: true, stabilization: true }
            };
            network.setOptions(opts);
            network.once("stabilized", () => {
                network.setOptions({ physics: { enabled: false }, layout: { hierarchical: { enabled: false } } });
                const ids = nodes.getIds();
                savePositions(ids);
            });
        }

        // --- SEARCH & ATTACH ---
        function searchNodes(query) {
            if (query.length < 2) return;
            const hits = nodes.get({ filter: n => n.label.toLowerCase().includes(query.toLowerCase()) });
            if (hits.length > 0) {
                network.focus(hits[0].id, { scale: 1.5, animation: true });
                network.selectNodes([hits[0].id]);
            }
        }

        // Attach Logic
        let attachNodeId = null;
        function attachCustomer() {
            const sel = network.getSelectedNodes();
            if (sel.length !== 1) return alert("Select 1 node (ONU) to attach.");
            attachNodeId = sel[0];
            const node = nodes.get(attachNodeId);
            document.getElementById('attach-node-label').innerText = node.label;
            document.getElementById('customer-modal').style.display = 'flex';
        }

        async function searchCustomerAPI(q) {
            const div = document.getElementById('customer-results');
            if (q.length < 2) { div.style.display = 'none'; return; }

            const res = await fetch(`${API_URL}?action=search_customer&q=${q}`);
            const data = await res.json();

            div.innerHTML = '';
            div.style.display = 'block';

            data.forEach(c => {
                const el = document.createElement('div');
                el.style.padding = '8px';
                el.style.borderBottom = '1px solid #eee';
                el.style.cursor = 'pointer';
                el.innerText = `${c.fullname} (${c.username})`;
                el.onclick = () => selectCustomer(c);
                el.onmouseover = () => el.style.background = '#f9f9f9';
                el.onmouseout = () => el.style.background = 'white';
                div.appendChild(el);
            });
        }

        async function selectCustomer(c) {
            if (!attachNodeId) return;
            const newLabel = nodes.get(attachNodeId).label.split('\n')[0] + `\n👤 ${c.username}`;

            await fetch(`${API_URL}?action=update_node`, {
                method: 'POST',
                body: JSON.stringify({ id: attachNodeId, label: newLabel, metadata: { customer_id: c.id } })
            });
            nodes.update({ id: attachNodeId, label: newLabel, color: { background: '#d1fae5', border: '#059669' } });

            document.getElementById('customer-modal').style.display = 'none';
        }

    </script>
</body>

</html>