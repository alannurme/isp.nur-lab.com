<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Registration | <?= htmlspecialchars($site_name) ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="robots" content="noindex, follow">
    <meta name="description" content="Register your ISP company and start managing customers, billing, and MikroTik routers. Choose your plan and get started today.">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/fontawesome/css/all.min.css') ?>">
    <style>
        :root {
            --primary: #3b82f6;
            --dark: #020617;
            --dark-lighter: #0f172a;
            --glass: rgba(255, 255, 255, 0.03);
            --glass-border: rgba(255, 255, 255, 0.08);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: var(--dark);
            color: var(--text-main);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 40px 20px;
        }

        .reg-card {
            width: 100%;
            max-width: 600px;
            background: var(--glass);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            padding: 50px;
            border-radius: 30px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
        }

        .header h1 {
            font-size: 32px;
            font-weight: 800;
            letter-spacing: -1px;
            margin-bottom: 10px;
        }

        .header p {
            color: var(--text-muted);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--text-muted);
        }

        .input-field {
            width: 100%;
            padding: 14px 18px;
            background: rgba(15, 23, 42, 0.5);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            color: white;
            font-family: inherit;
            transition: 0.3s;
        }

        .input-field:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }

        select.input-field option {
            background: #0f172a;
            color: white;
        }

        .btn-submit {
            width: 100%;
            padding: 16px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 20px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
            box-shadow: 0 10px 25px -5px var(--primary);
        }

        .alert {
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #fca5a5;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: #34d399;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 25px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 14px;
        }

        .back-link:hover {
            color: white;
        }

        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>

<body>
    <div class="reg-card">
        <div class="header">
            <h1>Start Your ISP Today</h1>
            <p>Fill in the details to register your company.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
            <a href="<?= base_url('login') ?>" class="btn-submit" style="text-decoration: none; display: block; text-align: center;">Go to Login</a>
        <?php else: ?>
            <form action="<?= base_url('register') ?>" method="POST">
                <?= csrf_field() ?>

                <div class="input-group">
                    <label>Selected Package</label>
                    <select name="package_id" id="package_id" class="input-field" required onchange="updateSetupFeeVisibility()">
                        <?php foreach ($packages as $pkg): ?>
                            <option value="<?= $pkg['id'] ?>" 
                                    data-setup-fee="<?= $pkg['setup_fee'] ?? 0 ?>" 
                                    data-description="<?= htmlspecialchars($pkg['description'] ?? '') ?>"
                                    <?= ($pkg['id'] == ($package_id ?? 0)) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($pkg['name']) ?> - ৳<?= number_format($pkg['price']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="package_description" style="font-size: 13px; color: var(--text-muted); margin-top: 10px; line-height: 1.5; min-height: 1.2em;"></div>
                </div>

                <div class="input-group" id="setup_fee_group" style="display: none;">
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; background: rgba(59, 130, 246, 0.05); padding: 12px; border-radius: 12px; border: 1px solid rgba(59, 130, 246, 0.1);">
                        <input type="checkbox" name="include_setup" style="width: 20px; height: 20px; cursor: pointer;">
                        <span style="font-size: 14px;">Include Setup Service (+৳<span id="setup_fee_text">0</span> setup fee)</span>
                    </label>
                    <p style="font-size: 12px; color: var(--text-muted); margin-top: 8px; margin-left: 30px;">Choose this if you need professional assistance for initial network setup.</p>
                </div>

                <div class="form-row">
                    <div class="input-group">
                        <label>Company Name</label>
                        <input type="text" name="company_name" class="input-field" placeholder="e.g. Dream Net" value="<?= old('company_name') ?>" required>
                    </div>
                    <div class="input-group">
                        <label>Contact Person</label>
                        <input type="text" name="contact_person" class="input-field" placeholder="Full Name" value="<?= old('contact_person') ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="input-group">
                        <label>Email Address</label>
                        <input type="email" name="email" class="input-field" placeholder="contact@company.com" value="<?= old('email') ?>" required>
                    </div>
                    <div class="input-group">
                        <label>Phone Number</label>
                        <div style="display: flex; gap: 8px;">
                            <input type="text" name="phone" id="phone" class="input-field" placeholder="017xxxxxxxx" value="<?= old('phone') ?>" required style="flex: 1;">
                            <button type="button" id="btnSendOtp" class="btn-submit" onclick="sendOtp()" style="width: auto; padding: 0 16px; margin-top: 0; font-size: 13px; white-space: nowrap;">Send OTP</button>
                        </div>
                    </div>
                </div>

                <div class="input-group" id="otpGroup" style="display: none; background: rgba(59, 130, 246, 0.05); padding: 15px; border-radius: 12px; border: 1px dashed rgba(59, 130, 246, 0.3); margin-bottom: 20px;">
                    <label style="color: #60a5fa; font-weight: 600;">Enter OTP Code</label>
                    <div style="display: flex; gap: 10px; margin-top: 6px;">
                        <input type="text" id="otpCode" class="input-field" placeholder="6-digit OTP" maxlength="6" style="letter-spacing: 4px; font-weight: 700; font-size: 16px;">
                        <button type="button" id="btnVerifyOtp" class="btn-submit" onclick="verifyOtp()" style="width: auto; padding: 0 20px; margin-top: 0; font-size: 13px; background: #10b981;">Verify OTP</button>
                    </div>
                    <div id="otpStatusMsg" style="font-size: 12px; margin-top: 8px;"></div>
                </div>

                <div class="input-group">
                    <label>Company Address</label>
                    <textarea name="address" class="input-field" rows="2" placeholder="Full Address"><?= old('address') ?></textarea>
                </div>

                <div style="margin-top: 30px; border-top: 1px solid var(--glass-border); padding-top: 30px;">
                    <p style="font-weight: 700; margin-bottom: 20px; font-size: 14px; text-transform: uppercase; color: var(--primary);">Login Credentials</p>
                    <div class="form-row">
                        <div class="input-group">
                            <label>Admin Username</label>
                            <input type="text" name="username" class="input-field" placeholder="admin" value="<?= old('username') ?>" required>
                        </div>
                        <div class="input-group">
                            <label>Admin Password</label>
                            <input type="password" name="password" class="input-field" placeholder="••••••••" required>
                        </div>
                    </div>
                </div>

                <button type="submit" id="btnRegister" class="btn-submit" disabled style="opacity: 0.5; cursor: not-allowed;">Register Company (Verify Phone First)</button>
            </form>
        <?php endif; ?>

        <a href="<?= base_url('login') ?>" class="back-link"><i class="fas fa-arrow-left"></i> Back to Login</a>
    </div>

    <script>
        let isPhoneVerified = false;

        function updateSetupFeeVisibility() {
            const select = document.getElementById('package_id');
            if (!select || !select.options.length) return;
            const selectedOption = select.options[select.selectedIndex];
            const setupFee = parseFloat(selectedOption.getAttribute('data-setup-fee') || 0);
            const group = document.getElementById('setup_fee_group');
            const text = document.getElementById('setup_fee_text');
            
            if (setupFee > 0) {
                group.style.display = 'block';
                text.textContent = setupFee.toLocaleString();
            } else {
                group.style.display = 'none';
                const includeSetup = document.querySelector('input[name="include_setup"]');
                if (includeSetup) includeSetup.checked = false;
            }

            const descDiv = document.getElementById('package_description');
            const description = selectedOption.getAttribute('data-description');
            if (descDiv) {
                descDiv.textContent = description || '';
                descDiv.style.display = description ? 'block' : 'none';
            }
        }

        async function sendOtp() {
            const phone = document.getElementById('phone').value.trim();
            const btnSend = document.getElementById('btnSendOtp');
            const otpStatus = document.getElementById('otpStatusMsg');
            
            if (!phone) {
                alert('Please enter your phone number first.');
                return;
            }

            btnSend.disabled = true;
            btnSend.textContent = 'Sending...';
            otpStatus.style.color = '#94a3b8';
            otpStatus.textContent = 'Sending OTP...';

            try {
                const formData = new FormData();
                formData.append('phone', phone);
                formData.append('<?php echo csrf_token(); ?>', '<?php echo csrf_hash(); ?>');

                const res = await fetch('<?php echo base_url('send-register-otp'); ?>', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    document.getElementById('otpGroup').style.display = 'block';
                    otpStatus.style.color = '#34d399';
                    otpStatus.textContent = data.message;
                    btnSend.textContent = 'Resend OTP';
                } else {
                    otpStatus.style.color = '#f87171';
                    otpStatus.textContent = data.message || 'Failed to send OTP.';
                    btnSend.textContent = 'Send OTP';
                }
            } catch (err) {
                otpStatus.style.color = '#f87171';
                otpStatus.textContent = 'Connection error. Please try again.';
                btnSend.textContent = 'Send OTP';
            } finally {
                btnSend.disabled = false;
            }
        }

        async function verifyOtp() {
            const phone = document.getElementById('phone').value.trim();
            const otp = document.getElementById('otpCode').value.trim();
            const btnVerify = document.getElementById('btnVerifyOtp');
            const otpStatus = document.getElementById('otpStatusMsg');

            if (!otp) {
                alert('Please enter the OTP code.');
                return;
            }

            btnVerify.disabled = true;
            btnVerify.textContent = 'Verifying...';

            try {
                const formData = new FormData();
                formData.append('phone', phone);
                formData.append('otp', otp);
                formData.append('<?php echo csrf_token(); ?>', '<?php echo csrf_hash(); ?>');

                const res = await fetch('<?php echo base_url('verify-register-otp'); ?>', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    isPhoneVerified = true;
                    otpStatus.style.color = '#34d399';
                    otpStatus.innerHTML = '<i class="fas fa-check-circle"></i> ' + data.message;
                    
                    // Enable register button & lock phone field
                    document.getElementById('phone').readOnly = true;
                    document.getElementById('btnSendOtp').style.display = 'none';
                    document.getElementById('btnVerifyOtp').disabled = true;
                    document.getElementById('btnVerifyOtp').textContent = 'Verified ✓';
                    document.getElementById('otpCode').readOnly = true;

                    const btnReg = document.getElementById('btnRegister');
                    btnReg.disabled = false;
                    btnReg.style.opacity = '1';
                    btnReg.style.cursor = 'pointer';
                    btnReg.textContent = 'Register Company';
                } else {
                    otpStatus.style.color = '#f87171';
                    otpStatus.textContent = data.message || 'Verification failed.';
                    btnVerify.textContent = 'Verify OTP';
                    btnVerify.disabled = false;
                }
            } catch (err) {
                otpStatus.style.color = '#f87171';
                otpStatus.textContent = 'Connection error. Please try again.';
                btnVerify.textContent = 'Verify OTP';
                btnVerify.disabled = false;
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            updateSetupFeeVisibility();
        });
    </script>
</body>

</html>
