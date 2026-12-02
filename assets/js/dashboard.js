/**
 * Company Dashboard JavaScript Helper Functions
 * NUR LAB ISP CORE
 */
function parseUptime(u) {
    if (!u || u === '---' || u === 'Offline') return 0;
    let s = 0;
    let w = u.match(/(\d+)w/); if (w) s += parseInt(w[1]) * 604800;
    let d = u.match(/(\d+)d/); if (d) s += parseInt(d[1]) * 86400;
    let hms = u.match(/(?:d|w)?(\d+):(\d+):(\d+)$/);
    if (hms) { s += parseInt(hms[1]) * 3600 + parseInt(hms[2]) * 60 + parseInt(hms[3]); }
    else {
        let h = u.match(/(\d+)h/); if (h) s += parseInt(h[1]) * 3600;
        let m = u.match(/(\d+)m/); if (m) s += parseInt(m[1]) * 60;
        let sec = u.match(/(\d+)s/); if (sec) s += parseInt(sec[1]);
    }
    return s;
}

function formatUptime(s) {
    let w = Math.floor(s / 604800); s %= 604800;
    let d = Math.floor(s / 86400); s %= 86400;
    let h = Math.floor(s / 3600); s %= 3600;
    let m = Math.floor(s / 60); let sec = s % 60;
    let r = ''; if (w > 0) r += w + 'w'; if (d > 0) r += d + 'd';
    r += (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m + ':' + (sec < 10 ? '0' : '') + sec;
    return r;
}

function cleanJsStr(str) {
    return String(str || '')
        .replace(/\\/g, '\\\\')
        .replace(/'/g, "\\'")
        .replace(/"/g, '&quot;')
        .replace(/[\r\n]+/g, ' ');
}

function showDashPortInfo(ifaceName, isRunning, mac = '', type = 'ethernet', mtu = '1500', linkDowns = '0', comment = '', lastLinkUp = '') {
    const modal = document.getElementById('dashPortInfoModal');
    if (!modal) return;
    document.getElementById('modalPortName').innerText = ifaceName || '--';
    
    const statusEl = document.getElementById('modalPortStatus');
    if (isRunning) {
        statusEl.innerText = 'Connected (Link Up)';
        statusEl.style.color = '#10b981';
    } else {
        statusEl.innerText = 'Disconnected (Link Down)';
        statusEl.style.color = '#ef4444';
    }

    const uptimeEl = document.getElementById('modalPortUptime');
    if (uptimeEl) {
        if (isRunning && lastLinkUp && lastLinkUp !== 'undefined' && lastLinkUp !== '') {
            uptimeEl.innerText = lastLinkUp;
            uptimeEl.style.color = '#38bdf8';
        } else if (isRunning) {
            uptimeEl.innerText = 'Active (Link Up)';
            uptimeEl.style.color = '#38bdf8';
        } else {
            uptimeEl.innerText = 'Down (Inactive)';
            uptimeEl.style.color = '#94a3b8';
        }
    }

    document.getElementById('modalPortType').innerText = type || 'Ethernet';
    document.getElementById('modalPortMac').innerText = (mac && mac !== 'undefined' && mac !== 'N/A') ? mac : 'N/A';
    document.getElementById('modalPortMtu').innerText = mtu || '1500';
    document.getElementById('modalPortLinkDowns').innerText = linkDowns || '0';

    const commentRow = document.getElementById('modalPortCommentRow');
    const commentEl = document.getElementById('modalPortComment');
    if (comment && comment !== 'undefined' && comment.trim() !== '') {
        commentEl.innerText = comment;
        commentRow.style.display = 'flex';
    } else {
        commentRow.style.display = 'none';
    }

    modal.style.display = 'flex';
}

function closeDashPortInfo() {
    const modal = document.getElementById('dashPortInfoModal');
    if (modal) modal.style.display = 'none';
}

function switchDashRouter(routerId) {
    if (!routerId) return;
    fetch('api/switch_router.php?router_id=' + routerId)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error switching router: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => console.error(err));
}
