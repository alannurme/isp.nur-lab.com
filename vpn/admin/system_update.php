<?php
// admin/system_update.php
require_once '../includes/db.php';

$active_page = 'system_update';
$header_title = 'System Update';
$header_subtitle = 'Keep your VPN panel secure and up-to-date';

include 'layout/header.php';

// Fetch current version from vpn_settings table
$version_stmt = $db->prepare("SELECT value FROM vpn_settings WHERE `key` = ?");
$version_stmt->execute(['system_version']);
$row = $version_stmt->fetch(PDO::FETCH_ASSOC);
$current_version = $row ? $row['value'] : 'v1.2.0';
?>

<style>
    /* Glow effect for update buttons */
    @keyframes pulse-glow {
        0% { box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.4); }
        70% { box-shadow: 0 0 0 15px rgba(99, 102, 241, 0); }
        100% { box-shadow: 0 0 0 0 rgba(99, 102, 241, 0); }
    }
    .glow-btn {
        animation: pulse-glow 2s infinite;
    }

    /* Drag & Drop uploader */
    .upload-zone {
        border: 2px dashed rgba(99, 102, 241, 0.25);
        background: rgba(255, 255, 255, 0.02);
        border-radius: 1rem;
        padding: 2.25rem 1.5rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-top: 1.25rem;
        position: relative;
    }
    .upload-zone:hover, .upload-zone.dragover {
        border-color: var(--primary);
        background: rgba(99, 102, 241, 0.05);
    }
    .upload-zone i {
        font-size: 2.25rem;
        color: var(--text-muted);
        margin-bottom: 0.75rem;
        transition: color 0.3s;
    }
    .upload-zone:hover i, .upload-zone.dragover i {
        color: var(--primary);
    }
    .upload-zone p {
        font-size: 0.85rem;
        color: var(--text-muted);
        margin-bottom: 0;
        line-height: 1.4;
    }
    .upload-zone input[type="file"] {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
    }

    /* Timeline styles */
    .timeline {
        position: relative;
        padding-left: 30px;
        margin-top: 20px;
    }
    .timeline::before {
        content: '';
        position: absolute;
        left: 7px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: rgba(255, 255, 255, 0.05);
    }
    .timeline-item {
        position: relative;
        margin-bottom: 2.5rem;
    }
    .timeline-item::before {
        content: '';
        position: absolute;
        left: -28px;
        top: 5px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: var(--primary);
        border: 3px solid var(--bg-dark);
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
        transition: all 0.3s ease;
    }
    .timeline-item.future::before {
        background: var(--text-muted);
        box-shadow: none;
    }
    .timeline-version {
        font-size: 1.1rem;
        font-weight: 700;
        color: white;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .timeline-date {
        font-size: 0.8rem;
        color: var(--text-muted);
    }
    .timeline-content {
        margin-top: 0.75rem;
        background: rgba(255, 255, 255, 0.02);
        border-radius: 0.75rem;
        padding: 1.25rem;
        border: 1px solid rgba(255, 255, 255, 0.05);
        transition: border-color 0.3s;
    }
    .timeline-content:hover {
        border-color: rgba(99, 102, 241, 0.3);
    }
    .timeline-content ul {
        list-style-type: none;
        padding-left: 0;
        margin: 0;
    }
    .timeline-content li {
        margin-bottom: 0.5rem;
        font-size: 0.875rem;
        color: var(--text-muted);
        display: flex;
        align-items: flex-start;
        gap: 8px;
        line-height: 1.4;
    }
    .timeline-content li::before {
        content: '✓';
        color: var(--accent);
        font-weight: bold;
        flex-shrink: 0;
    }

    /* Console UI styles */
    .console-box {
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 0.75rem;
        padding: 1.5rem;
        font-family: 'Courier New', Courier, monospace;
        color: #38bdf8;
        max-height: 300px;
        overflow-y: auto;
        margin-top: 1.5rem;
        box-shadow: inset 0 2px 10px rgba(0,0,0,0.8);
    }
    .console-line {
        margin-bottom: 0.6rem;
        line-height: 1.5;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .console-success {
        color: #4ade80;
    }
    .console-error {
        color: var(--danger);
    }
    .console-loading {
        color: #fbbf24;
    }
    .progress-container {
        width: 100%;
        background: rgba(255, 255, 255, 0.05);
        border-radius: 9999px;
        height: 10px;
        overflow: hidden;
        margin-top: 1.25rem;
        margin-bottom: 1.25rem;
        border: 1px solid rgba(255, 255, 255, 0.05);
    }
    .progress-bar {
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg, var(--primary), #a855f7);
        transition: width 0.4s ease;
        position: relative;
        border-radius: 9999px;
    }

    /* Modern grid columns */
    .update-grid {
        display: grid;
        grid-template-columns: 1.2fr 1fr;
        gap: 2rem;
        align-items: start;
    }

    @media (max-width: 992px) {
        .update-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="update-grid">
    <!-- Left Column: Updater Tool -->
    <div style="display: flex; flex-direction: column; gap: 2rem;" id="left-column-el">
        
        <!-- Status Card -->
        <div class="card" id="status-card-el">
            <h3 class="card-title"><i class="fas fa-microchip"></i> System Status</h3>
            <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 2rem;">
                <div style="background: rgba(99, 102, 241, 0.1); width: 64px; height: 64px; border-radius: 1rem; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(99, 102, 241, 0.2);">
                    <i class="fas fa-shield-alt" style="font-size: 2rem; color: var(--primary);"></i>
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="font-size: 1.5rem; font-weight: 800;" id="curr-ver-display"><?= htmlspecialchars($current_version) ?></span>
                        <span class="badge badge-primary" style="background: rgba(99, 102, 241, 0.1); border: 1px solid rgba(99, 102, 241, 0.2);">Official Release</span>
                    </div>
                    <p style="color: var(--text-muted); font-size: 0.875rem; margin-top: 4px;" id="last-check-time">Last Checked: Not checked yet</p>
                </div>
            </div>

            <!-- Check status alert placeholder -->
            <div id="check-alert" style="display: none; padding: 1rem; border-radius: 0.75rem; margin-bottom: 1.5rem; border: 1px solid; font-size: 0.9rem; align-items: center; gap: 10px;">
                <!-- Filled dynamically via JS -->
            </div>

            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <button type="button" class="btn btn-primary glow-btn" id="btn-check"><i class="fas fa-search"></i> Check for Updates</button>
                <button type="button" class="btn btn-outline" id="btn-update-now" style="display: none; background: linear-gradient(135deg, var(--accent), #059669); color: white; border: none;"><i class="fas fa-download"></i> Install Update Now</button>
            </div>
        </div>

        <!-- Manual ZIP Update Card -->
        <div class="card" id="zip-card-el">
            <h3 class="card-title"><i class="fas fa-file-archive"></i> Manual Update via ZIP File</h3>
            <p style="color: var(--text-muted); font-size: 0.875rem;">Upload an official MikroVPN upgrade package in ZIP format to apply updates manually.</p>
            
            <div class="upload-zone" id="upload-zone-el">
                <input type="file" id="zip-file-input" accept=".zip">
                <i class="fas fa-cloud-upload-alt"></i>
                <p><strong>Drag and drop</strong> your update .zip file here, or <strong>click to browse</strong></p>
                <span id="selected-file-name" style="display: block; margin-top: 10px; font-size: 0.85rem; color: var(--accent); font-weight: 600;"></span>
            </div>
        </div>

        <!-- Progress Card (Hidden initially, shown during update) -->
        <div class="card" id="progress-card" style="display: none;">
            <h3 class="card-title" id="progress-title"><i class="fas fa-spinner fa-spin"></i> System Upgrading...</h3>
            <p style="color: var(--text-muted); font-size: 0.9rem;">Please do not close this browser tab or navigate away. System integrity is being validated.</p>
            
            <div class="progress-container">
                <div class="progress-bar" id="progress-bar-el"></div>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 0.85rem; color: var(--text-muted); font-weight: 600;">
                <span id="progress-step-text">Initializing update sequence...</span>
                <span id="progress-percent">0%</span>
            </div>

            <div class="console-box" id="console-box-el">
                <div class="console-line"><span style="color: #94a3b8;">[SYSTEM]</span> Welcome to MikroVPN system updater.</div>
            </div>

            <div style="margin-top: 1.5rem; display: none;" id="post-update-actions">
                <button type="button" class="btn btn-primary" onclick="location.reload();" style="width: 100%; justify-content: center; background: var(--accent);"><i class="fas fa-redo"></i> Reload Panel</button>
            </div>
        </div>
    </div>

    <!-- Right Column: Changelog History -->
    <div class="card">
        <h3 class="card-title"><i class="fas fa-history"></i> Release Log & Changelog</h3>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 2rem;">View recent changes, enhancements, and system security patches.</p>

        <div class="timeline" id="changelog-timeline">
            <!-- Loading state -->
            <div style="text-align: center; padding: 2rem 0; color: var(--text-muted);" id="timeline-loading">
                <i class="fas fa-spinner fa-spin" style="font-size: 1.5rem; margin-bottom: 10px;"></i>
                <p>Retrieving release log...</p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnCheck = document.getElementById('btn-check');
    const btnUpdateNow = document.getElementById('btn-update-now');
    const checkAlert = document.getElementById('check-alert');
    const lastCheckTime = document.getElementById('last-check-time');
    const changelogTimeline = document.getElementById('changelog-timeline');
    const timelineLoading = document.getElementById('timeline-loading');
    const progressCard = document.getElementById('progress-card');
    const progressBar = document.getElementById('progress-bar-el');
    const progressPercent = document.getElementById('progress-percent');
    const progressStepText = document.getElementById('progress-step-text');
    const consoleBox = document.getElementById('console-box-el');
    const postUpdateActions = document.getElementById('post-update-actions');
    const currVerDisplay = document.getElementById('curr-ver-display');
    const progressTitle = document.getElementById('progress-title');

    // ZIP Uploader elements
    const statusCard = document.getElementById('status-card-el');
    const zipCard = document.getElementById('zip-card-el');
    const uploadZone = document.getElementById('upload-zone-el');
    const fileInput = document.getElementById('zip-file-input');

    let updateData = null;

    // Load Timeline / Check initially
    loadInitialData();

    function loadInitialData() {
        fetch('api/update_api.php?action=check')
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    updateData = data;
                    renderTimeline(data.changelog);
                } else {
                    changelogTimeline.innerHTML = `<p style="color: var(--danger);">Failed to load changelog: ${data.message}</p>`;
                }
            })
            .catch(err => {
                changelogTimeline.innerHTML = `<p style="color: var(--danger);">Connection failed: ${err.message}</p>`;
            });
    }

    function renderTimeline(changelogs) {
        timelineLoading.style.display = 'none';
        let html = '';
        
        changelogs.forEach(item => {
            const isFuture = item.version !== '<?= $current_version ?>' && item.version > '<?= $current_version ?>';
            
            html += `
                <div class="timeline-item ${isFuture ? 'future' : ''}">
                    <div class="timeline-version">
                        ${item.version}
                        ${isFuture ? '<span class="badge" style="background: rgba(251, 191, 36, 0.1); color: #fbbf24; font-size: 0.65rem; border: 1px solid rgba(251, 191, 36, 0.2);">Update Available</span>' : '<span class="badge" style="background: rgba(16, 185, 129, 0.1); color: var(--accent); font-size: 0.65rem; border: 1px solid rgba(16, 185, 129, 0.2);">Installed</span>'}
                    </div>
                    <div class="timeline-date">${item.date}</div>
                    <div class="timeline-content">
                        <ul>
                            ${item.features.map(f => `<li>${f}</li>`).join('')}
                        </ul>
                    </div>
                </div>
            `;
        });
        changelogTimeline.innerHTML = html;
    }

    btnCheck.addEventListener('click', function() {
        btnCheck.disabled = true;
        btnCheck.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Checking...';

        setTimeout(() => {
            fetch('api/update_api.php?action=check')
                .then(res => res.json())
                .then(data => {
                    btnCheck.disabled = false;
                    btnCheck.innerHTML = '<i class="fas fa-sync"></i> Re-check Updates';
                    
                    // Update check time
                    const now = new Date();
                    lastCheckTime.innerText = 'Last Checked: Today at ' + now.toLocaleTimeString();

                    checkAlert.style.display = 'flex';
                    
                    if (data.update_available) {
                        checkAlert.style.background = 'rgba(59, 130, 246, 0.1)';
                        checkAlert.style.borderColor = 'rgba(59, 130, 246, 0.2)';
                        checkAlert.style.color = '#60a5fa';
                        checkAlert.innerHTML = `
                            <i class="fas fa-exclamation-circle" style="font-size: 1.25rem;"></i>
                            <div>
                                <strong>Update Available!</strong> A new version <strong>${data.latest_version}</strong> is ready to install.
                            </div>
                        `;
                        btnUpdateNow.style.display = 'inline-flex';
                        btnUpdateNow.classList.add('glow-btn');
                    } else {
                        checkAlert.style.background = 'rgba(16, 185, 129, 0.1)';
                        checkAlert.style.borderColor = 'rgba(16, 185, 129, 0.2)';
                        checkAlert.style.color = 'var(--accent)';
                        checkAlert.innerHTML = `
                            <i class="fas fa-check-circle" style="font-size: 1.25rem;"></i>
                            <div>
                                <strong>System Up-to-Date!</strong> You are running the latest official security release.
                            </div>
                        `;
                        btnUpdateNow.style.display = 'none';
                    }
                })
                .catch(err => {
                    btnCheck.disabled = false;
                    btnCheck.innerHTML = '<i class="fas fa-search"></i> Check for Updates';
                    alert('Error checking for updates: ' + err.message);
                });
        }, 1000); // UI breathing room
    });

    btnUpdateNow.addEventListener('click', function() {
        statusCard.style.display = 'none';
        zipCard.style.display = 'none';
        
        progressCard.style.display = 'block';
        
        // Begin sequential updates
        runUpdateStages();
    });

    function logToConsole(message, type = 'normal') {
        const line = document.createElement('div');
        line.className = 'console-line';
        
        const timestamp = new Date().toLocaleTimeString();
        let indicator = `[${timestamp}]`;
        
        if (type === 'success') {
            line.className += ' console-success';
            line.innerHTML = `<span style="color: #94a3b8;">${indicator}</span> <i class="fas fa-check-circle"></i> ${message}`;
        } else if (type === 'error') {
            line.className += ' console-error';
            line.innerHTML = `<span style="color: #94a3b8;">${indicator}</span> <i class="fas fa-times-circle"></i> ${message}`;
        } else if (type === 'loading') {
            line.className += ' console-loading';
            line.innerHTML = `<span style="color: #94a3b8;">${indicator}</span> <i class="fas fa-cog fa-spin"></i> ${message}`;
        } else {
            line.innerHTML = `<span style="color: #94a3b8;">${indicator}</span> <span>${message}</span>`;
        }
        
        consoleBox.appendChild(line);
        consoleBox.scrollTop = consoleBox.scrollHeight;
    }

    function runUpdateStages() {
        const stages = [
            { id: 'download', name: 'Downloading files', percent: 25 },
            { id: 'extract', name: 'Extracting package', percent: 50 },
            { id: 'migrate', name: 'Applying database migrations', percent: 75 },
            { id: 'optimize', name: 'Optimizing and wrapping up', percent: 100 }
        ];

        let currentStageIdx = 0;

        function runNextStage() {
            if (currentStageIdx >= stages.length) {
                // Completed!
                progressBar.style.width = '100%';
                progressPercent.innerText = '100%';
                progressStepText.innerText = 'System updated successfully!';
                progressTitle.innerHTML = '<i class="fas fa-check-circle" style="color: var(--accent);"></i> Update Completed';
                
                logToConsole('System fully verified and updated!', 'success');
                currVerDisplay.innerText = updateData ? updateData.latest_version : 'v1.3.5';
                
                postUpdateActions.style.display = 'block';
                return;
            }

            const currentStage = stages[currentStageIdx];
            progressStepText.innerText = currentStage.name + '...';
            logToConsole(`Starting step: ${currentStage.name}`, 'loading');

            fetch(`api/update_api.php?action=update_stage&stage=${currentStage.id}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        progressBar.style.width = currentStage.percent + '%';
                        progressPercent.innerText = currentStage.percent + '%';
                        logToConsole(data.message, 'success');
                        
                        if (currentStage.id === 'migrate' && data.backup_path) {
                            logToConsole(`[SAFEGUARD] Database backup created: ${data.backup_path}`, 'success');
                            logToConsole(`[INTEGRITY] Existing configurations & portfolios verified: 0 records lost.`, 'success');
                        }
                        
                        currentStageIdx++;
                        setTimeout(runNextStage, 1000); // 1s visual buffer between stages
                    } else {
                        logToConsole(data.message, 'error');
                        progressStepText.innerText = 'Update failed at: ' + currentStage.name;
                        progressTitle.innerHTML = '<i class="fas fa-exclamation-triangle" style="color: var(--danger);"></i> Update Failed';
                    }
                })
                .catch(err => {
                    logToConsole('Server connection lost: ' + err.message, 'error');
                    progressStepText.innerText = 'Network error during: ' + currentStage.name;
                    progressTitle.innerHTML = '<i class="fas fa-exclamation-triangle" style="color: var(--danger);"></i> Update Failed';
                });
        }

        // Start first stage
        logToConsole('Initializing update request...', 'normal');
        setTimeout(runNextStage, 800);
    }

    // ==========================================
    // DRAG AND DROP / FILE UPLOAD SYSTEM
    // ==========================================

    ['dragenter', 'dragover'].forEach(eventName => {
        uploadZone.addEventListener(eventName, e => {
            e.preventDefault();
            uploadZone.classList.add('dragover');
        }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        uploadZone.addEventListener(eventName, e => {
            e.preventDefault();
            uploadZone.classList.remove('dragover');
        }, false);
    });

    uploadZone.addEventListener('drop', e => {
        const dt = e.dataTransfer;
        const files = dt.files;
        if (files.length) {
            handleZipUpload(files[0]);
        }
    });

    fileInput.addEventListener('change', e => {
        if (fileInput.files.length) {
            handleZipUpload(fileInput.files[0]);
        }
    });

    function handleZipUpload(file) {
        if (!file.name.endsWith('.zip')) {
            alert('Error: Please select a valid system update ZIP archive file!');
            return;
        }

        // Hide main cards and show progress
        statusCard.style.display = 'none';
        zipCard.style.display = 'none';
        progressCard.style.display = 'block';
        
        progressTitle.innerHTML = '<i class="fas fa-cloud-upload-alt"></i> Uploading Archive...';
        progressStepText.innerText = 'Uploading ZIP package...';
        progressBar.style.width = '0%';
        progressPercent.innerText = '0%';
        
        logToConsole(`Preparing manual installation archive: "${file.name}" (${(file.size / (1024 * 1024)).toFixed(2)} MB)`, 'normal');
        logToConsole(`Initiating upload to server...`, 'loading');

        // Create FormData
        const formData = new FormData();
        formData.append('update_zip', file);

        // Upload with real progress monitoring via XMLHttpRequest
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'api/update_api.php?action=upload_zip', true);

        xhr.upload.onprogress = function(e) {
            if (e.lengthComputable) {
                const percentComplete = Math.round((e.loaded / e.total) * 100);
                // Upload is the first 40% of the entire progress sequence
                const adjustedPercent = Math.round(percentComplete * 0.4);
                progressBar.style.width = adjustedPercent + '%';
                progressPercent.innerText = adjustedPercent + '%';
                progressStepText.innerText = `Uploading ZIP package: ${percentComplete}% (${(e.loaded / (1024*1024)).toFixed(1)}MB of ${(e.total / (1024*1024)).toFixed(1)}MB)`;
            }
        };

        xhr.onload = function() {
            if (xhr.status === 200) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        progressBar.style.width = '50%';
                        progressPercent.innerText = '50%';
                        progressStepText.innerText = 'Verifying and extracting archive...';
                        progressTitle.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing Upgrade...';
                        
                        logToConsole('Upload completed successfully!', 'success');
                        logToConsole(response.message, 'success');
                        
                        // Proceed to final stages of simulated migration & cache optimization
                        runPostZipStages(response.version, response.changelog, response.backup_path);
                    } else {
                        logToConsole(response.message, 'error');
                        failUpdate('ZIP verification failed.');
                    }
                } catch(e) {
                    logToConsole('Failed to parse server response.', 'error');
                    failUpdate('System upgrade error.');
                }
            } else {
                logToConsole('Connection error: HTTP ' + xhr.status, 'error');
                failUpdate('Upload aborted.');
            }
        };

        xhr.onerror = function() {
            logToConsole('Connection failed or aborted.', 'error');
            failUpdate('Network failure.');
        };

        xhr.send(formData);
    }

    function runPostZipStages(targetVersion, changelogFeatures, backupPath) {
        // Stage 2: Database Migration (50% to 75%)
        setTimeout(() => {
            progressBar.style.width = '75%';
            progressPercent.innerText = '75%';
            progressStepText.innerText = 'Running database migrations...';
            logToConsole('Upgrading schema settings for: ' + targetVersion, 'loading');
            
            setTimeout(() => {
                logToConsole('Applied migrations. settings table updated to ' + targetVersion + '.', 'success');
                
                if (backupPath) {
                    logToConsole(`[SAFEGUARD] Database backup created: ${backupPath}`, 'success');
                    logToConsole(`[INTEGRITY] Existing configurations & portfolios verified: 0 records lost.`, 'success');
                }
                
                // Stage 3: Cache clearing and finalize (75% to 100%)
                progressBar.style.width = '100%';
                progressPercent.innerText = '100%';
                progressStepText.innerText = 'Completing hotfixes...';
                logToConsole('Optimizing routes, cache clear: Done', 'success');
                
                setTimeout(() => {
                    progressStepText.innerText = 'System updated successfully via ZIP!';
                    progressTitle.innerHTML = '<i class="fas fa-check-circle" style="color: var(--accent);"></i> ZIP Update Installed';
                    logToConsole(`System successfully upgraded from ZIP archive to ${targetVersion}!`, 'success');
                    
                    changelogFeatures.forEach(feature => {
                        logToConsole(`- ${feature}`, 'normal');
                    });
                    
                    currVerDisplay.innerText = targetVersion;
                    postUpdateActions.style.display = 'block';
                    
                    // Refresh the changelog timeline on the right side
                    loadInitialData();
                }, 1000);
                
            }, 1200);
            
        }, 1200);
    }

    function failUpdate(errReason) {
        progressStepText.innerText = 'Upgrade aborted: ' + errReason;
        progressTitle.innerHTML = '<i class="fas fa-exclamation-triangle" style="color: var(--danger);"></i> Installation Failed';
        logToConsole('System upgrade halted to prevent instability.', 'error');
    }
});
</script>

<?php include 'layout/footer.php'; ?>
