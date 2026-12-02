<?php
// company/pppoe/active.php
$company = $company ?? [];
$router  = $router ?? [];
$success = $success ?? null;
$error   = $error ?? null;
$current_page = 'active';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['company_name'] ?? 'Company') ?> | PPPoE Active</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../../assets/css/dashboard.css' ?>?v=1.6">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../../assets/css/style.css' ?>?v=1.6">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) include ROOTPATH . 'includes/favicon.php'; ?>
    <style>
        .loading-overlay {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 10;
            border-radius: 12px;
        }
        .sync-btn {
            background: var(--primary, #6366f1);
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            border: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: opacity 0.2s;
        }
        .sync-btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .badge {
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
    </style>
</head>

<body>
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>
    <main class="main-content">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 15px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 700; color: #fff;">PPPoE Active Sessions</h2>
                <p style="color: var(--text-muted); font-size: 14px; margin-top: 4px;">Currently active PPPoE connections on <strong><?= htmlspecialchars($router['name'] ?? 'Router') ?></strong>. <span id="lastSyncedText"></span></p>
            </div>
            <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                <button id="syncBtn" class="sync-btn" onclick="syncData()">
                    <i class="fas fa-sync-alt"></i> Sync Live
                </button>
                <div id="activeCountBadge" style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 8px 16px; border-radius: 8px; font-weight: 600; border: 1px solid rgba(16, 185, 129, 0.2);">
                    <i class="fas fa-signal"></i> <span id="sessionCount">0</span> Active
                </div>
                <div class="search-box value" style="position: relative;">
                    <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                    <input type="text" id="tableSearch" placeholder="Search name or IP..." style="padding: 10px 10px 10px 36px; background: rgba(15, 23, 42, 0.4); border: 1px solid var(--glass-border); color: white; border-radius: 8px; width: 200px; outline: none;" onkeyup="filterTable()">
                </div>
            </div>
        </header>

        <div id="statusAlerts">
            <?php if ($success): ?>
                <div class="alert alert-success" style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2); font-weight: 500;">
                    <i class="fas fa-check-circle" style="margin-right: 8px;"></i> <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error" style="padding: 12px; background: rgba(239, 68, 68, 0.1); color: #f87171; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2); font-weight: 500;">
                    <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
        </div>

        <section class="table-container" style="position: relative; background: var(--card-bg, rgba(15, 23, 42, 0.75)); border: 1px solid var(--glass-border); border-radius: 16px; padding: 20px; box-shadow: 0 8px 32px rgba(0,0,0,0.08);">
            <div id="loadingOverlay" class="loading-overlay">
                <i class="fas fa-spinner fa-spin fa-2x" style="color: var(--primary, #6366f1);"></i>
            </div>
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--glass-border);">
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">Name</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">Address</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">Uptime</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">Lock Status</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left;">Caller ID (MAC)</th>
                        <th style="padding: 14px 18px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody id="sessionTableBody">
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 40px;">
                            <i class="fas fa-spinner fa-spin"></i> Loading sessions...
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </main>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        let autoLockInterval;
        let autoLockEnabled = true;
        let isFetchingPPPoE = false;
        
        function loadSessions(isRefresh = false) {
            if (isFetchingPPPoE) return;
            isFetchingPPPoE = true;
            let url = '<?= function_exists('base_url') ? base_url('company/api/get_pppoe_active') : '../../api/get_pppoe_active.php' ?>';
            if (isRefresh) {
                url += (url.indexOf('?') > -1 ? '&' : '?') + 'refresh=1';
            }
            $.get(url, function(data) {
                if(data.success) {
                    renderTable(data.sessions);
                    $('#sessionCount').text(data.count);
                    if(data.last_synced) {
                        $('#lastSyncedText').html('<small>(Last synced: ' + data.last_synced + ')</small>');
                    }
                } else {
                    console.error('Error loading sessions: ' + data.error);
                }
            }).always(function() {
                isFetchingPPPoE = false;
            });
        }

        function renderTable(sessions) {
            let html = '';
            if(sessions.length === 0) {
                html = '<tr><td colspan="6" style="text-align: center; color: var(--text-muted); padding: 3rem; font-style: italic;">No active sessions found.</td></tr>';
            } else {
                sessions.forEach(s => {
                    let lockStatus = '<span class="badge" style="font-size: 10px; background: rgba(148, 163, 184, 0.2); color: #94a3b8; border: 1px solid rgba(148, 163, 184, 0.3);"><i class="fas fa-user-slash"></i> Not in DB</span>';
                    if(s.is_locked) {
                        lockStatus = '<span class="badge badge-success" style="font-size: 10px; background: rgba(16, 185, 129, 0.2); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3);"><i class="fas fa-lock"></i> Locked</span>';
                    } else if(s.db_user_id) {
                        lockStatus = '<span class="badge" style="font-size: 10px; background: rgba(245, 158, 11, 0.2); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3);"><i class="fas fa-unlock"></i> Unlocked</span>';
                    }

                    let editCustUrl = '<?= function_exists('base_url') ? base_url('company/customers') : '../../customers/index.php' ?>?edit=' + s.db_user_id;
                    let removeUrl = '<?= function_exists('base_url') ? base_url('company/pppoe/active?action=remove&uid=') : 'index.php?action=remove&uid=' ?>' + encodeURIComponent(s.mikrotik_id);

                    let actions = '';
                    if(!s.is_locked && s.db_user_id) {
                        actions += `<a href="javascript:void(0)" onclick="lockDevice('${s.name}', '${s.caller_id}')" style="color: #10b981; margin-right: 10px;" title="Lock Device"><i class="fas fa-lock"></i></a>`;
                        actions += `<a href="${editCustUrl}" style="color: var(--primary, #6366f1); margin-right: 10px;" title="Edit Customer"><i class="fas fa-user-edit"></i></a>`;
                    }
                    actions += `<a href="${removeUrl}" style="color: #ef4444;" title="Disconnect" onclick="return confirm('Disconnect this session?');"><i class="fas fa-sign-out-alt"></i></a>`;

                    html += `<tr style="border-bottom: 1px solid rgba(255,255,255,0.03);">
                        <td style="padding: 16px 18px; font-weight: 600; color: var(--primary, #6366f1);">${s.name}</td>
                        <td style="padding: 16px 18px; font-family: monospace; color: #cbd5e1;">${s.address}</td>
                        <td style="padding: 16px 18px; color: #94a3b8; font-size: 0.85rem;" class="uptime-cell" data-uptime="${s.uptime}">${s.uptime}</td>
                        <td style="padding: 16px 18px;">${lockStatus}</td>
                        <td style="padding: 16px 18px; font-family: monospace; color: #cbd5e1;">${s.caller_id || '-'}</td>
                        <td style="padding: 16px 18px; text-align: right;">${actions}</td>
                    </tr>`;
                });
            }
            $('#sessionTableBody').html(html);
            if ($('#tableSearch').val()) { filterTable(); }
            startLiveUptime();
        }

        function parseUptime(uptime) {
            if (!uptime) return 0;
            let totalSeconds = 0;
            
            let weeks = uptime.match(/(\d+)w/);
            if (weeks) totalSeconds += parseInt(weeks[1]) * 604800;
            
            let days = uptime.match(/(\d+)d/);
            if (days) totalSeconds += parseInt(days[1]) * 86400;
            
            let hms = uptime.match(/(?:d|w)?(\d+):(\d+):(\d+)$/);
            if (hms) {
                totalSeconds += parseInt(hms[1]) * 3600;
                totalSeconds += parseInt(hms[2]) * 60;
                totalSeconds += parseInt(hms[3]);
            } else {
                let hours = uptime.match(/(\d+)h/);
                if (hours) totalSeconds += parseInt(hours[1]) * 3600;
                
                let mins = uptime.match(/(\d+)m/);
                if (mins) totalSeconds += parseInt(mins[1]) * 60;
                
                let secs = uptime.match(/(\d+)s/);
                if (secs) totalSeconds += parseInt(secs[1]);
            }
            
            return totalSeconds;
        }

        function formatUptime(seconds) {
            let w = Math.floor(seconds / 604800);
            seconds %= 604800;
            let d = Math.floor(seconds / 86400);
            seconds %= 86400;
            let h = Math.floor(seconds / 3600);
            seconds %= 3600;
            let m = Math.floor(seconds / 60);
            let s = seconds % 60;

            let res = '';
            if (w > 0) res += w + 'w';
            if (d > 0) res += d + 'd';
            
            if (w > 0 || d > 0 || h > 0 || m > 0 || s > 0) {
                res += (h < 10 ? '0' : '') + h + ':';
                res += (m < 10 ? '0' : '') + m + ':';
                res += (s < 10 ? '0' : '') + s;
            } else {
                res = '00:00:00';
            }
            return res;
        }

        let liveUptimeInterval;
        function startLiveUptime() {
            if (liveUptimeInterval) clearInterval(liveUptimeInterval);
            
            $('.uptime-cell').each(function() {
                let uptimeStr = $(this).attr('data-uptime');
                $(this).data('seconds', parseUptime(uptimeStr));
            });

            liveUptimeInterval = setInterval(() => {
                $('.uptime-cell').each(function() {
                    let s = ($(this).data('seconds') || 0) + 1;
                    $(this).data('seconds', s);
                    $(this).text(formatUptime(s));
                });
            }, 1000);
        }

        function autoLockCheck() {
            if (!autoLockEnabled) return;
            
            $.get('<?= function_exists('base_url') ? base_url('company/api/auto_lock_pppoe') : '../../api/auto_lock_pppoe.php' ?>', function(data) {
                if(data.success && data.disconnected > 0) {
                    console.log('Auto-lock PPPoE: ' + data.disconnected + ' unauthorized session(s) disconnected');
                    loadSessions();
                    showAutoLockNotification(data.disconnected, data.users);
                }
            }).fail(function() {
                // Silently fail for auto-check
            });
        }

        function showAutoLockNotification(count, users) {
            $('#autoLockToast').remove();
            
            let usersList = users ? users.join(', ') : 'Unknown';
            let html = `
                <div id="autoLockToast" style="
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: rgba(239, 68, 68, 0.95);
                    color: white;
                    padding: 16px 20px;
                    border-radius: 10px;
                    z-index: 10000;
                    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
                    animation: slideIn 0.3s ease;
                    max-width: 350px;
                ">
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                        <i class="fas fa-shield-alt" style="font-size: 20px;"></i>
                        <strong style="font-size: 14px;">PPPoE Auto-Lock!</strong>
                    </div>
                    <p style="margin: 0; font-size: 13px; opacity: 0.9;">
                        ${count} unauthorized PPPoE session(s) disconnected.
                    </p>
                    <p style="margin: 5px 0 0; font-size: 11px; opacity: 0.7;">Users: ${usersList}</p>
                    <button onclick="$('#autoLockToast').remove()" style="
                        position: absolute;
                        top: 8px;
                        right: 8px;
                        background: none;
                        border: none;
                        color: white;
                        cursor: pointer;
                        font-size: 16px;
                        opacity: 0.7;
                    ">×</button>
                </div>
            `;
            $('body').append(html);
            
            setTimeout(function() {
                $('#autoLockToast').fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);
        }

        function syncData() {
            $('#syncBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Syncing...');
            $('#loadingOverlay').css('display', 'flex');
            
            let url = '<?= function_exists('base_url') ? base_url('company/api/get_pppoe_active') : '../../api/get_pppoe_active.php' ?>?refresh=1';
            $.get(url, function(data) {
                if(data.success) {
                    renderTable(data.sessions);
                    $('#sessionCount').text(data.count);
                    if(data.last_synced) {
                        $('#lastSyncedText').html('<small>(Last synced: ' + data.last_synced + ')</small>');
                    }
                } else {
                    alert('Sync Error: ' + (data.error || 'Failed to sync'));
                }
                $('#syncBtn').prop('disabled', false).html('<i class="fas fa-sync-alt"></i> Sync Live');
                $('#loadingOverlay').css('display', 'none');
            }).fail(function() {
                $('#syncBtn').prop('disabled', false).html('<i class="fas fa-sync-alt"></i> Sync Live');
                $('#loadingOverlay').css('display', 'none');
            });
        }

        function filterTable() {
            const filter = $('#tableSearch').val().toUpperCase();
            $('#sessionTableBody tr').each(function() {
                const text = $(this).text().toUpperCase();
                $(this).toggle(text.indexOf(filter) > -1);
            });
        }

        function lockDevice(username, mac) {
            if (!confirm('Lock this device to MAC: ' + mac + '?')) return;
            
            $('#syncBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Locking...');
            $('#loadingOverlay').css('display', 'flex');
            
            $.get('<?= function_exists('base_url') ? base_url('company/api/get_pppoe_active') : '../../api/get_pppoe_active.php' ?>?lock_action=1&user=' + encodeURIComponent(username) + '&mac=' + encodeURIComponent(mac), function(data) {
                if(data.success) {
                    alert(data.message);
                    loadSessions();
                } else {
                    alert('Error: ' + data.error);
                }
                $('#syncBtn').prop('disabled', false).html('<i class="fas fa-sync-alt"></i> Sync Live');
                $('#loadingOverlay').css('display', 'none');
            });
        }

        $(document).ready(function() {
            loadSessions(true);
            setInterval(function() {
                loadSessions(true);
            }, 2000);
            
            autoLockInterval = setInterval(autoLockCheck, 30000);
            setTimeout(autoLockCheck, 2000);
        });
        
        $(window).on('beforeunload', function() {
            clearInterval(autoLockInterval);
        });
    </script>
    <style>
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    </style>
</body>

</html>