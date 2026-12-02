<?php
// company/mikrotik/terminal.php
$router = $router ?? [];
$current_page = 'terminal.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terminal | MikroTik Manager</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) include ROOTPATH . 'includes/favicon.php'; ?>
    <style>
        :root {
            --term-bg: #0f172a;
            --term-text: #e2e8f0;
            --term-green: #10b981;
            --term-blue: #3b82f6;
            --term-red: #ef4444;
            --term-yellow: #f59e0b;
        }

        .terminal-window {
            background: var(--term-bg);
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: calc(100vh - 200px);
            min-height: 500px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }

        .terminal-header {
            background: rgba(255, 255, 255, 0.05);
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .terminal-dots {
            display: flex;
            gap: 8px;
        }

        .dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }

        .dot-red { background: #ff5f56; }
        .dot-yellow { background: #ffbd2e; }
        .dot-green { background: #27c93f; }

        .terminal-body {
            padding: 20px;
            flex-grow: 1;
            overflow-y: auto;
            font-family: 'Fira Code', monospace;
            font-size: 14px;
            line-height: 1.6;
            color: var(--term-text);
        }

        .terminal-body::-webkit-scrollbar {
            width: 8px;
        }

        .terminal-body::-webkit-scrollbar-track {
            background: transparent;
        }

        .terminal-body::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
        }

        .terminal-line {
            margin-bottom: 4px;
            white-space: pre-wrap;
            word-break: break-all;
        }

        .line-input { color: var(--term-green); font-weight: 600; }
        .line-error { color: var(--term-red); }
        .line-success { color: var(--term-blue); }
        .line-info { color: var(--term-yellow); }

        .terminal-input-container {
            background: rgba(255, 255, 255, 0.02);
            padding: 15px 20px;
            display: flex;
            gap: 10px;
            align-items: flex-start;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .terminal-prompt {
            color: var(--term-green);
            font-family: 'Fira Code', monospace;
            font-weight: 600;
            padding-top: 8px;
        }

        #command-input {
            flex-grow: 1;
            background: transparent;
            border: none;
            color: var(--term-text);
            font-family: 'Fira Code', monospace;
            font-size: 14px;
            outline: none;
            resize: none;
            min-height: 40px;
            max-height: 200px;
            padding: 8px 0;
        }

        #command-input::placeholder {
            color: rgba(255, 255, 255, 0.2);
        }

        .terminal-actions {
            display: flex;
            gap: 10px;
        }

        .term-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--term-text);
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .term-btn:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        .term-btn-primary {
            background: var(--term-blue);
            border-color: var(--term-blue);
            font-weight: 500;
        }

        .term-btn-primary:hover {
            background: #2563eb;
        }

        .loading-dots:after {
            content: ' .';
            animation: dots 1s steps(5, end) infinite;
        }

        @keyframes dots {
            0%, 20% { content: ' .'; }
            40% { content: ' ..'; }
            60% { content: ' ...'; }
            80%, 100% { content: ''; }
        }
    </style>
</head>
<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>

    <main class="main-content">
        <header style="margin-bottom: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-end; width: 100%;">
                <div>
                    <h2 style="font-size: 24px; font-weight: 700; color: #fff;">
                        <a href="<?= function_exists('base_url') ? base_url('company/mikrotik/interfaces') : 'interfaces.php' ?>" style="color: var(--text-muted); text-decoration: none; margin-right: 10px;"><i class="fas fa-arrow-left"></i></a>
                        Router Terminal
                    </h2>
                    <p style="color: var(--text-muted); font-size: 14px; margin-top: 4px;">Connected to: <strong><?= htmlspecialchars($router['name'] ?? '') ?></strong> (<?= htmlspecialchars($router['ip_address'] ?? '') ?>)</p>
                </div>
                <div>
                    <button onclick="clearTerminal()" class="term-btn">
                        <i class="fas fa-trash-alt"></i> Clear
                    </button>
                </div>
            </div>
        </header>

        <div class="terminal-window">
            <div class="terminal-header">
                <div class="terminal-dots">
                    <span class="dot dot-red"></span>
                    <span class="dot dot-yellow"></span>
                    <span class="dot dot-green"></span>
                </div>
                <div style="font-size: 12px; color: var(--text-muted); font-family: 'Fira Code', monospace;">
                    mikrotik@<?= htmlspecialchars($router['name'] ?? 'router') ?>
                </div>
                <div style="width: 50px;"></div>
            </div>
            
            <div class="terminal-body" id="terminal-output">
                <div class="terminal-line line-info">MikroTik RouterOS Terminal v1.0. Read-only for interactive CLI, but supports API-style commands.</div>
                <div class="terminal-line line-info">Type commands starting with / (e.g., /system resource print) and press Ctrl+Enter or click Run.</div>
                <div class="terminal-line"> </div>
            </div>

            <div class="terminal-input-container">
                <div class="terminal-prompt">[admin@<?= htmlspecialchars($router['name'] ?? 'router') ?>] ></div>
                <textarea id="command-input" placeholder="Enter command here... (Supports multi-line commands)"></textarea>
                <div class="terminal-actions">
                    <button id="run-btn" class="term-btn term-btn-primary">
                        <i class="fas fa-play"></i> Run
                    </button>
                </div>
            </div>
        </div>
    </main>

    <script>
        const output = document.getElementById('terminal-output');
        const input = document.getElementById('command-input');
        const runBtn = document.getElementById('run-btn');

        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
                e.preventDefault();
                executeCommand();
            }
        });

        runBtn.addEventListener('click', executeCommand);

        function scrollToBottom() {
            output.scrollTop = output.scrollHeight;
        }

        function appendLine(text, type = '') {
            const line = document.createElement('div');
            line.className = 'terminal-line ' + type;
            line.textContent = text;
            output.appendChild(line);
            scrollToBottom();
        }

        function clearTerminal() {
            output.innerHTML = '<div class="terminal-line line-info">Terminal cleared.</div>';
        }

        async function executeCommand() {
            const command = input.value.trim();
            if (!command) return;

            const lines = command.split('\n');
            lines.forEach(l => {
                if (l.trim()) {
                    appendLine('[admin@<?= htmlspecialchars($router['name'] ?? 'router') ?>] > ' + l.trim(), 'line-input');
                }
            });

            input.value = '';
            input.disabled = true;
            runBtn.disabled = true;
            
            const loadingLine = document.createElement('div');
            loadingLine.className = 'terminal-line line-info';
            loadingLine.innerHTML = 'Executing<span class="loading-dots"></span>';
            output.appendChild(loadingLine);
            scrollToBottom();

            const apiUrl = '<?= function_exists('base_url') ? base_url('company/api/terminal_api.php') : 'terminal_api.php' ?>';

            try {
                const response = await fetch(apiUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ command: command })
                });

                const data = await response.json();
                if (loadingLine.parentNode) output.removeChild(loadingLine);

                if (data.error) {
                    appendLine('Error: ' + data.error, 'line-error');
                } else if (data.results) {
                    data.results.forEach(res => {
                        if (res.error) {
                            appendLine('! ' + res.error, 'line-error');
                        } else if (res.response) {
                            if (Array.isArray(res.response)) {
                                if (res.response.length === 0) {
                                    appendLine('(done)');
                                } else {
                                    res.response.forEach(item => {
                                        let text = '';
                                        for (const [key, value] of Object.entries(item)) {
                                            if (key !== '.id') {
                                                text += `${key}: ${value}  `;
                                            }
                                        }
                                        appendLine(text);
                                    });
                                }
                            } else {
                                appendLine(JSON.stringify(res.response, null, 2));
                            }
                        }
                    });
                }
            } catch (err) {
                if (loadingLine.parentNode) output.removeChild(loadingLine);
                appendLine('Network Error: ' + err.message, 'line-error');
            } finally {
                input.disabled = false;
                runBtn.disabled = false;
                input.focus();
            }
        }

        input.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });

        window.addEventListener('load', () => input.focus());
    </script>
</body>
</html>