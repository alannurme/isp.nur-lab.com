<?php
// Helper to escape attributes securely
if (!function_exists('esc_attr')) {
    function esc_attr($str) {
        return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
    }
}

// Check if chat is enabled
try {
    $widget_db = Database::getInstance();
    $status_row = $widget_db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'local_chat_status'");
    $local_chat_status = $status_row ? $status_row['setting_value'] : 'on';
    if ($local_chat_status === 'off') {
        echo '<style>#local-chat-trigger, .local-chat { display: none !important; }</style>';
        return;
    }
} catch (Exception $e) {}


// Fetch logged-in details if available
$widget_client_id = '';
$widget_client_name = '';
$widget_client_phone = '';

if (isset($_SESSION['company_id'])) {
    $widget_client_id = $_SESSION['company_id'];
    try {
        $widget_db = Database::getInstance();
        $client_info = $widget_db->fetchOne("SELECT company_name, phone FROM companies WHERE id = ?", [$widget_client_id]);
        if ($client_info) {
            $widget_client_name = $client_info['company_name'];
            $widget_client_phone = $client_info['phone'];
        }
    } catch (Exception $e) {}
} elseif (isset($_SESSION['user_id']) || isset($_SESSION['client_id'])) {
    $widget_client_id = $_SESSION['user_id'] ?? $_SESSION['client_id'];
    try {
        $widget_db = Database::getInstance();
        $client_info = $widget_db->fetchOne("SELECT name, phone FROM users WHERE id = ?", [$widget_client_id]);
        if ($client_info) {
            $widget_client_name = $client_info['name'];
            $widget_client_phone = $client_info['phone'];
        }
    } catch (Exception $e) {}
}

// Calculate absolute base URL for API path dynamically
$script_name = $_SERVER['SCRIPT_NAME'];
$project_folder = '';
if (strpos($script_name, '/isp.nur-lab.com/') !== false) {
    $project_folder = '/isp.nur-lab.com';
}
$api_url = $project_folder . '/api/local_chat_handler.php';
?>
<!-- In-House Live Chat Window -->
<div id="local-chat-window" style="display: none; position: fixed; bottom: 105px; right: 30px; width: 340px; height: 450px; background: #0f172a; border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 16px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5); overflow: hidden; flex-direction: column; z-index: 10000; font-family: 'Plus Jakarta Sans', sans-serif;">
    
    <!-- Header -->
    <div style="background: #1e293b; padding: 15px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h4 style="margin: 0; font-size: 14px; color: #fff; font-weight: 700;">NUR-LAB Support Agent</h4>
            <p style="margin: 3px 0 0; font-size: 11px; color: #34d399;"><i class="fas fa-circle" style="font-size: 6px; margin-right: 4px; vertical-align: middle;"></i>Online</p>
        </div>
        <button id="local-chat-close" style="background: none; border: none; color: #94a3b8; font-size: 16px; cursor: pointer;"><i class="fas fa-times"></i></button>
    </div>

    <!-- Chat Container -->
    <div id="local-chat-content" style="flex: 1; display: flex; flex-direction: column; overflow: hidden;">
        <!-- Register Screen -->
        <div id="local-chat-register" style="padding: 25px; display: flex; flex-direction: column; justify-content: center; height: 100%; box-sizing: border-box;">
            <h4 style="margin: 0 0 10px; color: #fff; font-size: 15px; text-align: center;">Start conversation with support</h4>
            <p style="margin: 0 0 20px; color: #94a3b8; font-size: 12px; text-align: center;">Please provide your name and phone number to start chatting.</p>
            
            <input type="text" id="local-chat-reg-name" placeholder="Your Name" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; padding: 10px 12px; color: #fff; margin-bottom: 15px; outline: none; font-size: 13px;" value="<?= htmlspecialchars($widget_client_name) ?>">
            <input type="text" id="local-chat-reg-phone" placeholder="Your Phone Number" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; padding: 10px 12px; color: #fff; margin-bottom: 20px; outline: none; font-size: 13px;" value="<?= htmlspecialchars($widget_client_phone) ?>">
            
            <button id="local-chat-btn-start" style="background: #3b82f6; border: none; color: #fff; font-weight: 600; padding: 12px; border-radius: 8px; cursor: pointer; transition: background 0.2s; font-size: 13px;">Start Chat</button>
        </div>

        <!-- Messages Stream -->
        <div id="local-chat-messages" style="display: none; flex: 1; padding: 15px; overflow-y: auto; flex-direction: column; gap: 12px;">
            <!-- Dynamically loaded messages -->
        </div>

        <!-- Footer Input -->
        <div id="local-chat-input-area" style="display: none; padding: 15px; border-top: 1px solid rgba(255, 255, 255, 0.05); background: #1e293b;">
            <div style="display: flex; gap: 8px;">
                <input type="text" id="local-chat-input-msg" placeholder="Type message..." style="flex: 1; background: #0f172a; border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 8px; padding: 10px 12px; color: #fff; font-size: 13px; outline: none;">
                <button id="local-chat-btn-send" style="background: #3b82f6; border: none; color: #fff; border-radius: 8px; padding: 0 14px; cursor: pointer;"><i class="fas fa-paper-plane"></i></button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const trigger = document.getElementById('local-chat-trigger');
        const windowPane = document.getElementById('local-chat-window');
        const closeBtn = document.getElementById('local-chat-close');
        const registerScreen = document.getElementById('local-chat-register');
        const messagesScreen = document.getElementById('local-chat-messages');
        const inputArea = document.getElementById('local-chat-input-area');
        const btnStart = document.getElementById('local-chat-btn-start');
        const btnSend = document.getElementById('local-chat-btn-send');
        const inputMsg = document.getElementById('local-chat-input-msg');

        const regName = document.getElementById('local-chat-reg-name');
        const regPhone = document.getElementById('local-chat-reg-phone');

        let sessionKey = localStorage.getItem('local_chat_session_key');
        let clientName = localStorage.getItem('local_chat_client_name');
        let lastMsgId = 0;
        let isInitialLoad = true;

        // Dynamic absolute API url from PHP
        const apiPath = '<?= $api_url ?>';

        // Auto-initialize if details are predefined from backend session
        const hasSessionDetails = <?= ($widget_client_id) ? 'true' : 'false' ?>;
        const backendClientId = '<?= $widget_client_id ?>';
        const backendClientName = '<?= esc_attr($widget_client_name) ?>';
        const backendClientPhone = '<?= esc_attr($widget_client_phone) ?>';

        // Toast Container setup
        const toastContainer = document.createElement('div');
        toastContainer.style = 'position: fixed; bottom: 105px; right: 30px; z-index: 100001; display: flex; flex-direction: column; gap: 10px; max-width: 320px;';
        document.body.appendChild(toastContainer);

        function showChatToast(message) {
            const toast = document.createElement('div');
            toast.style = 'background: #1e293b; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 12px 16px; color: #fff; font-family: sans-serif; box-shadow: 0 5px 15px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: space-between; gap: 12px; cursor: pointer; transition: all 0.3s ease; transform: translateY(20px); opacity: 0;';
            toast.innerHTML = `
                <div style="flex: 1; overflow: hidden;">
                    <strong style="color: #3b82f6; font-size: 12px; display: block;">New message from Support</strong>
                    <span style="font-size: 13px; color: #cbd5e1; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${escapeHtml(message)}</span>
                </div>
                <button style="background:none; border:none; color:#94a3b8; font-size: 16px; cursor:pointer; padding: 5px;">&times;</button>
            `;
            toastContainer.appendChild(toast);
            
            setTimeout(() => {
                toast.style.transform = 'translateY(0)';
                toast.style.opacity = '1';
            }, 50);

            // Play notification sound
            try {
                const audio = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-84.wav');
                audio.volume = 0.3;
                audio.play();
            } catch(e) {}

            toast.addEventListener('click', (e) => {
                if (e.target.tagName !== 'BUTTON') {
                    if (trigger) trigger.click();
                    toast.remove();
                }
            });

            toast.querySelector('button').addEventListener('click', (e) => {
                e.stopPropagation();
                toast.remove();
            });

            setTimeout(() => {
                toast.style.transform = 'translateY(-20px)';
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 300);
            }, 5000);
        }

        function showChatScreen() {
            registerScreen.style.display = 'none';
            messagesScreen.style.display = 'flex';
            inputArea.style.display = 'block';
            loadMessages();
        }

        function initializeSession(name, phone, clientId = null) {
            const formData = new FormData();
            formData.append('name', name);
            formData.append('phone', phone);
            if (clientId) {
                formData.append('client_id', clientId);
            }

            fetch(apiPath + '?action=init_session', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    sessionKey = data.session_key;
                    clientName = data.name;
                    localStorage.setItem('local_chat_session_key', sessionKey);
                    localStorage.setItem('local_chat_client_name', clientName);
                    showChatScreen();
                } else {
                    alert(data.error || 'Initialization failed');
                }
            });
        }

        function loadMessages() {
            if (!sessionKey) return;

            fetch(`${apiPath}?action=get_messages&session_key=${sessionKey}&last_id=${lastMsgId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        data.messages.forEach(msg => {
                            const isMe = msg.sender_type === 'client';
                            const justify = isMe ? 'flex-end' : 'flex-start';
                            const bg = isMe ? '#3b82f6' : '#334155';
                            const border = isMe ? 'border-bottom-right-radius: 2px;' : 'border-bottom-left-radius: 2px;';

                            const msgDiv = document.createElement('div');
                            msgDiv.style = `max-width: 75%; background: ${bg}; padding: 8px 12px; border-radius: 10px; ${border} color: #fff; font-size: 13px; align-self: ${justify}; box-shadow: 0 2px 5px rgba(0,0,0,0.15); margin-bottom: 5px;`;
                            msgDiv.innerHTML = `
                                <div>${escapeHtml(msg.message)}</div>
                                <span style="font-size: 9px; color: #cbd5e1; display: block; text-align: right; margin-top: 4px;">${msg.time}</span>
                            `;
                            messagesScreen.appendChild(msgDiv);
                            lastMsgId = msg.id;

                            // Dispatch notifications to client
                            if (!isInitialLoad && !isMe && windowPane.style.display === 'none') {
                                showChatToast(msg.message);
                            }
                        });
                        isInitialLoad = false;
                        if (data.messages.length > 0) {
                            messagesScreen.scrollTop = messagesScreen.scrollHeight;
                        }
                    } else {
                        localStorage.removeItem('local_chat_session_key');
                        sessionKey = null;
                        registerScreen.style.display = 'flex';
                        messagesScreen.style.display = 'none';
                        inputArea.style.display = 'none';
                    }
                });
        }

        let isSending = false;
        function sendMessage() {
            const message = inputMsg.value.trim();
            if (message === '' || !sessionKey || isSending) return;

            isSending = true;
            inputMsg.value = '';
            btnSend.disabled = true;
            btnSend.style.opacity = '0.6';

            // Optimistic bubble
            const optimistic = document.createElement('div');
            optimistic.style = 'max-width: 75%; background: #3b82f6; padding: 8px 12px; border-radius: 10px; border-bottom-right-radius: 2px; color: #fff; font-size: 13px; align-self: flex-end; opacity: 0.7; margin-bottom: 5px;';
            optimistic.innerHTML = `<div>${escapeHtml(message)}</div>`;
            messagesScreen.appendChild(optimistic);
            messagesScreen.scrollTop = messagesScreen.scrollHeight;

            const formData = new FormData();
            formData.append('session_key', sessionKey);
            formData.append('message', message);

            fetch(apiPath + '?action=send_message', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                optimistic.remove();
                if (data.success) {
                    loadMessages();
                }
            })
            .catch(() => {
                optimistic.remove();
            })
            .finally(() => {
                isSending = false;
                btnSend.disabled = false;
                btnSend.style.opacity = '1';
                inputMsg.focus();
            });
        }

        // Event Listeners
        if (trigger) {
            trigger.addEventListener('click', function(e) {
                e.preventDefault();
                const noticeContainer = document.querySelector('.popup-notifications-container');
                const isHidden = windowPane.style.display === 'none' || windowPane.style.display === '' || getComputedStyle(windowPane).display === 'none';
                if (isHidden) {
                    windowPane.style.display = 'flex';
                    trigger.style.transform = 'scale(0.9) rotate(45deg)';
                    if (noticeContainer) noticeContainer.style.display = 'none';
                    
                    if (sessionKey) {
                        showChatScreen();
                    } else if (hasSessionDetails) {
                        initializeSession(backendClientName, backendClientPhone, backendClientId);
                    }
                } else {
                    windowPane.style.display = 'none';
                    trigger.style.transform = 'none';
                    if (noticeContainer) noticeContainer.style.display = '';
                }
            });
        }

        closeBtn.addEventListener('click', function() {
            windowPane.style.display = 'none';
            if (trigger) trigger.style.transform = 'none';
            const noticeContainer = document.querySelector('.popup-notifications-container');
            if (noticeContainer) noticeContainer.style.display = '';
        });

        btnStart.addEventListener('click', function() {
            const name = regName.value.trim();
            const phone = regPhone.value.trim();
            if (name === '' || phone === '') {
                alert('Please fill in your details.');
                return;
            }
            initializeSession(name, phone);
        });

        btnSend.addEventListener('click', sendMessage);
        inputMsg.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') sendMessage();
        });

        function escapeHtml(text) {
            return text
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        // Background poll every 4s for real-time notifications
        if (sessionKey) {
            loadMessages();
            setInterval(loadMessages, 4000);
        }
    });
</script>