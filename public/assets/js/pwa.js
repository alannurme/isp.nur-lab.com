let deferredPrompt;

window.addEventListener('beforeinstallprompt', (e) => {
    console.log('PWA: beforeinstallprompt event fired');
    e.preventDefault();
    deferredPrompt = e;
    showInstallPromotion();
});

function showInstallPromotion() {
    const installBtns = document.querySelectorAll('.pwa-install-btn');
    installBtns.forEach(btn => {
        btn.style.display = 'inline-flex';
    });
}

window.addEventListener('appinstalled', (event) => {
    console.log('PWA: App installed successfully');
    hideInstallPromotion();
    if (typeof showBrowserNotification === 'function') {
        showBrowserNotification('App Installed', 'App has been added to your device successfully!');
    }
});

function hideInstallPromotion() {
    const installBtns = document.querySelectorAll('.pwa-install-btn');
    installBtns.forEach(btn => {
        btn.style.display = 'none';
    });
}

async function installPWA() {
    if (deferredPrompt) {
        deferredPrompt.prompt();
        const { outcome } = await deferredPrompt.userChoice;
        console.log(`User choice outcome: ${outcome}`);
        deferredPrompt = null;
        hideInstallPromotion();
    } else {
        showPWAInstructionModal();
    }
}

function showPWAInstructionModal() {
    let modal = document.getElementById('pwaInstallInstructionModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'pwaInstallInstructionModal';
        modal.style.cssText = 'position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.7); backdrop-filter:blur(10px); z-index:99999; display:flex; align-items:center; justify-content:center; padding:20px; font-family:sans-serif;';
        
        modal.innerHTML = `
            <div style="background:#1e293b; color:#fff; border-radius:24px; max-width:420px; width:100%; padding:28px; border:1px solid rgba(255,255,255,0.1); box-shadow:0 25px 50px -12px rgba(0,0,0,0.5); text-align:center; position:relative; animation: pwaPop 0.3s ease-out;">
                <button onclick="document.getElementById('pwaInstallInstructionModal').remove()" style="position:absolute; top:16px; right:16px; background:none; border:none; color:#94a3b8; font-size:20px; cursor:pointer;">&times;</button>
                <div style="width:64px; height:64px; background:rgba(99,102,241,0.15); color:#818cf8; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 16px; font-size:28px;">
                    <i class="fas fa-download"></i>
                </div>
                <h3 style="margin:0 0 10px; font-size:20px; font-weight:700;">Install Official App / অ্যাপ ইনস্টল</h3>
                <p style="color:#94a3b8; font-size:14px; margin:0 0 20px; line-height:1.5;">Follow these steps to install the app on your Home Screen or Desktop:</p>
                <div style="text-align:left; background:rgba(255,255,255,0.03); border-radius:14px; padding:14px; margin-bottom:20px; font-size:13px; color:#cbd5e1; line-height:1.6;">
                    <div style="margin-bottom:8px;"><strong>📱 Chrome / Android / Desktop:</strong> Click browser menu (⋮) and select <strong>"Install app"</strong> or <strong>"Add to Home screen"</strong>.</div>
                    <div><strong>🍎 Safari / iOS (iPhone):</strong> Tap the <strong>Share button (􀈂)</strong> at bottom and select <strong>"Add to Home Screen"</strong>.</div>
                </div>
                <button onclick="document.getElementById('pwaInstallInstructionModal').remove()" style="background:#6366f1; color:#fff; border:none; padding:12px 24px; border-radius:12px; font-weight:700; width:100%; cursor:pointer; font-size:14px;">Got It / ঠিক আছে</button>
            </div>
        `;
        document.body.appendChild(modal);
    } else {
        modal.style.display = 'flex';
    }
}

// Register Service Worker
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        const swPath = (window.PWA_BASE_PATH || '') + '/sw.js';
        console.log('PWA: Registering Service Worker:', swPath);
        navigator.serviceWorker.register(swPath)
            .then(reg => {
                console.log('PWA: Service Worker registered successfully');
            })
            .catch(err => {
                console.error('PWA: Service Worker registration failed:', err);
            });
    });
}

// --- Browser Notification Support ---
window.showBrowserNotification = function (title, message) {
    if (!('Notification' in window)) return;

    if (Notification.permission === 'granted') {
        const options = {
            body: message,
            icon: (window.PWA_BASE_PATH || '') + '/assets/img/logo.png',
            vibrate: [200, 100, 200],
            badge: (window.PWA_BASE_PATH || '') + '/assets/img/logo.png'
        };
        new Notification(title, options);
    } else if (Notification.permission !== 'denied') {
        Notification.requestPermission().then(permission => {
            if (permission === 'granted') {
                window.showBrowserNotification(title, message);
            }
        });
    }
};
