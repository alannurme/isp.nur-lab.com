</main>

<!-- Mobile Bottom Navigation -->
<nav class="mobile-bottom-nav">
    <a href="<?= function_exists('base_url') ? base_url('reseller/dashboard') : 'dashboard.php' ?>" class="mobile-nav-item <?= ($active_page == 'dashboard') ? 'active' : '' ?>">
        <i class="fa fa-th-large"></i>
        <span>Home</span>
    </a>
    <a href="<?= function_exists('base_url') ? base_url('reseller/recharge') : 'recharge.php' ?>" class="mobile-nav-item <?= ($active_page == 'recharge') ? 'active' : '' ?>">
        <i class="fa fa-bolt"></i>
        <span>Recharge</span>
    </a>
    <a href="<?= function_exists('base_url') ? base_url('reseller/inventory') : 'inventory.php' ?>" class="mobile-nav-item <?= ($active_page == 'inventory') ? 'active' : '' ?>">
        <i class="fa fa-archive"></i>
        <span>Stock</span>
    </a>
    <a href="<?= function_exists('base_url') ? base_url('reseller/history') : 'history.php' ?>" class="mobile-nav-item <?= ($active_page == 'history') ? 'active' : '' ?>">
        <i class="fa fa-history"></i>
        <span>Sales</span>
    </a>
    <a href="<?= function_exists('base_url') ? base_url('reseller/manage_customers') : 'manage_customers.php' ?>" class="mobile-nav-item <?= ($active_page == 'manage_customers') ? 'active' : '' ?>">
        <i class="fa fa-users"></i>
        <span>Users</span>
    </a>
</nav>


<script>
    // Set default dark theme
    document.documentElement.setAttribute('data-theme', 'dark');

    // Mobile Menu Toggle
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');

    menuToggle.addEventListener('click', () => {
        sidebar.classList.toggle('open');
    });

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        }
    });

    // Close sidebar when clicking menu item on mobile
    document.querySelectorAll('.menu-item').forEach(item => {
        item.addEventListener('click', () => {
            if (window.innerWidth <= 768) {
                setTimeout(() => sidebar.classList.remove('open'), 200);
            }
        });
    });
</script>

<footer
    style="margin-top: 40px; padding: 20px; text-align: center; color: var(--text-muted); font-size: 12px; border-top: 1px solid var(--glass-border);">
    <?php
    $db_footer_reseller = Database::getInstance();
    $copy_row_reseller = $db_footer_reseller->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'copyright_text'");
    $copyright_reseller = $copy_row_reseller['setting_value'] ?? '© 2025 NUR LAB ISP';
    echo htmlspecialchars($copyright_reseller);
    ?>
</footer>
    


<!-- Global Recharge Wizard Modal -->
<div id="rechargeWizardOverlay" class="wizard-overlay">
    <div class="wizard-modal">
        <div class="wizard-header">
            <h3 class="card-title"><i class="fa fa-bolt" style="color: var(--accent-warning); margin-right: 10px;"></i>Recharge Wizard</h3>
            <button onclick="closeRechargeWizard()" style="background: none; border: none; color: var(--text-muted); font-size: 24px; cursor: pointer;">&times;</button>
        </div>

        <div class="wizard-body">
            <!-- Progress Steps -->
            <div class="wizard-progress" id="wizard-progress-bar">
                <div class="progress-step active" id="wizard-step-0">0</div>
                <div class="progress-step" id="wizard-step-1">1</div>
                <div class="progress-step" id="wizard-step-2">2</div>
                <div class="progress-step" id="wizard-step-3">3</div>
            </div>

            <!-- Step 0: Search Customer -->
            <div id="recharge-step-content-0" style="display: none;">
                <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 20px; text-align: center;">Who are we recharging today?</p>
                <div style="position: relative; margin-bottom: 20px;">
                    <input type="text" id="wizard-customer-search" placeholder="Enter username..." 
                        style="width: 100%; padding: 14px 16px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: var(--radius-md); color: var(--text-primary); font-size: 15px;">
                    <div id="wizard-search-results" style="margin-top: 10px;"></div>
                </div>
            </div>

            <!-- Step 1: Packages -->
            <div id="recharge-step-content-1" style="display: none;">
                <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 20px; text-align: center;">Choose a package for <b id="target-customer-name" style="color: var(--text-primary);">Customer</b></p>
                <div id="package-list" class="package-grid">
                    <div style="grid-column: 1 / -1; text-align: center; padding: 40px;">
                        <i class="fa fa-circle-o-notch fa-spin" style="font-size: 24px; color: var(--accent-primary);"></i>
                    </div>
                </div>
            </div>

            <!-- Step 2: Confirm -->
            <div id="recharge-step-content-2" style="display: none;">
                <div style="background: var(--bg-elevated); padding: 24px; border-radius: var(--radius-lg); text-align: center;">
                    <div style="font-size: 14px; color: var(--text-muted); margin-bottom: 5px;">You are recharging</div>
                    <div id="confirm-package-name" style="font-size: 24px; font-weight: 800; color: var(--text-primary); margin-bottom: 15px;">Package Name</div>
                    
                    <div style="display: flex; justify-content: center; gap: 40px; margin-top: 10px; padding-top: 15px; border-top: 1px solid var(--border-color);">
                        <div>
                            <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase;">Price</div>
                            <div id="confirm-package-price" style="font-weight: 800; color: var(--accent-success); font-size: 18px;">৳ 0</div>
                        </div>
                        <div>
                            <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase;">Validity</div>
                            <div id="confirm-package-validity" style="font-weight: 800; color: var(--accent-info); font-size: 18px;">--</div>
                        </div>
                    </div>
                </div>
                
                <div style="margin-top: 20px; padding: 15px; background: rgba(99, 102, 241, 0.05); border: 1px dashed var(--accent-primary); border-radius: var(--radius-md);">
                    <div style="display: flex; justify-content: space-between; font-size: 13px;">
                        <span style="color: var(--text-muted);">Your Current Balance:</span>
                        <span style="color: var(--text-primary); font-weight: 700;">৳ <span id="reseller-current-balance">0.00</span></span>
                    </div>
                </div>
            </div>

            <!-- Step 3: Result -->
            <div id="recharge-step-content-3" style="display: none; text-align: center; padding: 40px 0;">
                <div id="processing-state">
                    <i class="fa fa-refresh fa-spin" style="font-size: 48px; color: var(--accent-primary); margin-bottom: 20px;"></i>
                    <h4 style="margin-bottom: 10px;">Recharging...</h4>
                    <p style="color: var(--text-muted); font-size: 13px;">Updating router and database.</p>
                </div>
                <div id="success-state" style="display: none;">
                    <i class="fa fa-check-circle" style="font-size: 64px; color: var(--accent-success); margin-bottom: 20px;"></i>
                    <h3 style="margin-bottom: 10px;">Success!</h3>
                    <p id="success-message" style="color: var(--text-muted); font-size: 13px; margin-bottom: 24px;"></p>
                    <button onclick="closeRechargeWizard(true)" style="width: 100%; padding: 12px; background: var(--accent-success); color: white; border: none; border-radius: 8px; font-weight: 700; cursor: pointer;">Done</button>
                </div>
                <div id="error-state" style="display: none;">
                    <i class="fa fa-times-circle" style="font-size: 64px; color: var(--accent-danger); margin-bottom: 20px;"></i>
                    <h3 style="margin-bottom: 10px;">Failed</h3>
                    <p id="error-message" style="color: var(--text-muted); font-size: 13px; margin-bottom: 24px;"></p>
                    <button onclick="goToStep(0)" style="width: 100%; padding: 12px; background: var(--bg-elevated); color: var(--text-primary); border: 1px solid var(--border-color); border-radius: 8px; font-weight: 700; cursor: pointer;">Try Again</button>
                </div>
            </div>
        </div>

        <div class="wizard-footer" id="wizard-footer">
            <button onclick="closeRechargeWizard()" style="background: none; border: 1px solid var(--border-color); color: var(--text-muted); padding: 10px 20px; border-radius: var(--radius-md); font-weight: 600; cursor: pointer;">Cancel</button>
            <div id="footer-actions">
                <button id="btn-wizard-next" onclick="nextWizardStep()" style="display: none; padding: 10px 30px; background: var(--accent-primary); color: white; border: none; border-radius: var(--radius-md); font-weight: 700; cursor: pointer;">Next <i class="fa fa-arrow-right"></i></button>
            </div>
        </div>
    </div>
</div>

<script>
    let currentWizardData = {
        username: '',
        type: '',
        fullname: '',
        selectedProfile: null,
        resellerBalance: 0
    };

    function openRechargeWizard(username, type, fullname) {
        currentWizardData = { username: username || '', type: type || '', fullname: fullname || '', selectedProfile: null };
        document.getElementById('rechargeWizardOverlay').style.display = 'flex';
        
        if (!username) {
            goToStep(0);
        } else {
            document.getElementById('target-customer-name').innerText = fullname;
            goToStep(1);
            loadPackages(type);
        }
    }

    function closeRechargeWizard(refresh = false) {
        document.getElementById('rechargeWizardOverlay').style.display = 'none';
        if (refresh) window.location.reload();
    }

    function goToStep(stepNum) {
        for (let i = 0; i <= 3; i++) {
            const content = document.getElementById('recharge-step-content-' + i);
            const step = document.getElementById('wizard-step-' + i);
            if (content) content.style.display = (i === stepNum) ? 'block' : 'none';
            if (step) {
                step.classList.remove('active', 'done');
                if (i === stepNum) step.classList.add('active');
                if (i < stepNum) step.classList.add('done');
            }
        }
        
        const footer = document.getElementById('wizard-footer');
        const nextBtn = document.getElementById('btn-wizard-next');
        
        footer.style.display = (stepNum === 3) ? 'none' : 'flex';
        nextBtn.style.display = 'none';
        
        if (stepNum === 2) {
            nextBtn.innerText = 'CONFIRM & RECHARGE';
            nextBtn.style.display = 'block';
        } else {
            nextBtn.innerText = 'Next';
            if (stepNum === 1 && currentWizardData.selectedProfile) nextBtn.style.display = 'block';
        }
    }

    function nextWizardStep() {
        const activeStep = document.querySelector('.progress-step.active').id;
        if (activeStep === 'wizard-step-0') {
            // Step 0 is handled by search selection
        } else if (activeStep === 'wizard-step-1') {
            goToStep(2);
        } else if (activeStep === 'wizard-step-2') {
            goToStep(3);
            executeWizardRecharge();
        }
    }

    // Step 0: Search Logic
    let wizardSearchTimer;
    document.getElementById('wizard-customer-search').addEventListener('input', function() {
        clearTimeout(wizardSearchTimer);
        const q = this.value;
        const results = document.getElementById('wizard-search-results');
        if (q.length < 2) { results.innerHTML = ''; return; }
        
        wizardSearchTimer = setTimeout(() => {
            results.innerHTML = '<div style="text-align:center; padding:10px;"><i class="fa fa-spinner fa-spin"></i></div>';
            const checkUrl = '<?= function_exists("base_url") ? base_url("reseller/ajax_check_customer") : "ajax_check_customer.php" ?>';
            $.post(checkUrl, { username: q }, function(res) {
                if (res && res.status === 'found') {
                    results.innerHTML = `
                        <div onclick="selectWizardCustomer('${res.username}', '${res.type}', '${res.fullname.replace(/'/g, "\\'")}')" 
                            style="padding:15px; background:var(--bg-elevated); border:1px solid var(--accent-primary); border-radius:var(--radius-md); cursor:pointer; color:var(--text-primary);">
                            <div style="font-weight:700;">${res.fullname} (${res.username})</div>
                            <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase;">${res.type} Customer</div>
                        </div>`;
                } else {
                    results.innerHTML = '<div style="padding:10px; color:var(--accent-danger); font-size:12px; text-align:center;">Customer not found</div>';
                }
            }, 'json');
        }, 300);
    });

    function selectWizardCustomer(uname, type, fullname) {
        currentWizardData.username = uname;
        currentWizardData.type = type;
        currentWizardData.fullname = fullname;
        document.getElementById('target-customer-name').innerText = fullname;
        goToStep(1);
        loadPackages(type);
    }

    function loadPackages(type) {
        const list = document.getElementById('package-list');
        list.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 40px;"><i class="fa fa-circle-o-notch fa-spin" style="font-size: 24px; color: var(--accent-primary);"></i></div>';
        $.get('api/recharge_wizard_data.php', { type: type }, function(res) {
            if (res.status === 'success') {
                currentWizardData.resellerBalance = parseFloat(res.balance);
                document.getElementById('reseller-current-balance').innerText = currentWizardData.resellerBalance.toFixed(2);
                list.innerHTML = '';
                if (res.profiles.length === 0) {
                    list.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 20px; color: var(--text-muted);">No packages for ' + type.toUpperCase() + '</div>';
                    return;
                }
                res.profiles.forEach(p => {
                    const outOfStock = parseInt(p.stock) === 0;
                    const card = document.createElement('div');
                    card.className = 'package-card' + (outOfStock ? ' out-of-stock' : '');
                    card.onclick = outOfStock ? null : () => selectWizardPackage(p);
                    card.innerHTML = `<div class="package-name">${p.name}</div><div class="package-price">৳ ${p.price}</div><div class="package-stock">${p.stock} In Stock</div>`;
                    card.id = 'wp-card-' + p.id;
                    list.appendChild(card);
                });
            } else {
                list.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 20px; color: var(--accent-danger);">Error: ' + res.message + '</div>';
            }
        }, 'json');
    }

    function selectWizardPackage(profile) {
        document.querySelectorAll('.package-card').forEach(c => c.classList.remove('active'));
        document.getElementById('wp-card-' + profile.id).classList.add('active');
        currentWizardData.selectedProfile = profile;
        document.getElementById('confirm-package-name').innerText = profile.name;
        document.getElementById('confirm-package-price').innerText = '৳ ' + profile.price;
        document.getElementById('confirm-package-validity').innerText = profile.validity;
        document.getElementById('btn-wizard-next').style.display = 'block';
    }

    function executeWizardRecharge() {
        document.getElementById('processing-state').style.display = 'block';
        document.getElementById('success-state').style.display = 'none';
        document.getElementById('error-state').style.display = 'none';
        $.post('api/process_recharge_ajax.php', { customer_user: currentWizardData.username, profile_name: currentWizardData.selectedProfile.name }, function(res) {
            document.getElementById('processing-state').style.display = 'none';
            if (res.status === 'success') {
                document.getElementById('success-state').style.display = 'block';
                document.getElementById('success-message').innerText = res.message;
            } else {
                document.getElementById('error-state').style.display = 'block';
                document.getElementById('error-message').innerText = res.message;
            }
        }, 'json');
    }
</script>

</body>

</html>