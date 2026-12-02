/**
 * Super-Fast Instant Navigation & Hover Prefetch Engine
 * NUR LAB ISP CORE - High Performance Desktop-like Responsiveness
 */
(function() {
    'use strict';

    // 1. Create Top Glowing Progress Bar for Desktop-like Feedback
    let bar = document.getElementById('instant-progress-bar');
    if (!bar) {
        bar = document.createElement('div');
        bar.id = 'instant-progress-bar';
        bar.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            height: 2.5px;
            width: 0%;
            background: linear-gradient(90deg, #6366f1, #10b981, #38bdf8);
            box-shadow: 0 0 10px rgba(99, 102, 241, 0.8), 0 0 5px rgba(16, 185, 129, 0.8);
            z-index: 999999;
            transition: width 0.2s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.3s ease;
            opacity: 0;
            pointer-events: none;
        `;
    }

    function startProgress() {
        if (!bar) return;
        bar.style.opacity = '1';
        bar.style.width = '35%';
        setTimeout(() => { if (bar) bar.style.width = '75%'; }, 100);
    }

    function completeProgress() {
        if (!bar) return;
        bar.style.width = '100%';
        setTimeout(() => {
            if (bar) bar.style.opacity = '0';
            setTimeout(() => { if (bar) bar.style.width = '0%'; }, 300);
        }, 150);
    }

    if (document.body) {
        if (!document.getElementById('instant-progress-bar')) {
            document.body.appendChild(bar);
        }
        completeProgress();
    } else {
        document.addEventListener('DOMContentLoaded', () => {
            if (!document.getElementById('instant-progress-bar')) {
                document.body.appendChild(bar);
            }
            completeProgress();
        });
    }

    window.addEventListener('load', completeProgress);
    window.addEventListener('beforeunload', startProgress);

    // 2. Hover Prefetch Engine
    const prefetchedUrls = new Set();

    function prefetchUrl(url) {
        if (!url || prefetchedUrls.has(url)) return;
        
        if (url.includes('javascript:') || 
            url.includes('#') || 
            url.includes('logout') || 
            url.includes('action=delete')) {
            return;
        }

        try {
            const parsed = new URL(url, window.location.href);
            if (parsed.origin !== window.location.origin) return;

            prefetchedUrls.add(url);
            
            const linkElem = document.createElement('link');
            linkElem.rel = 'prefetch';
            linkElem.href = url;
            linkElem.as = 'document';
            document.head.appendChild(linkElem);
        } catch (e) {}
    }

    // Hover delay trigger (40ms)
    let hoverTimer = null;

    document.addEventListener('mouseover', (e) => {
        const anchor = e.target.closest('a');
        if (!anchor || !anchor.href) return;

        clearTimeout(hoverTimer);
        hoverTimer = setTimeout(() => {
            prefetchUrl(anchor.href);
        }, 40);
    });

    document.addEventListener('mouseout', (e) => {
        const anchor = e.target.closest('a');
        if (anchor) {
            clearTimeout(hoverTimer);
        }
    });

    document.addEventListener('touchstart', (e) => {
        const anchor = e.target.closest('a');
        if (anchor && anchor.href) {
            prefetchUrl(anchor.href);
        }
    }, { passive: true });

    // Global helper exports
    window.startInstantProgress = startProgress;
    window.completeInstantProgress = completeProgress;

})();
