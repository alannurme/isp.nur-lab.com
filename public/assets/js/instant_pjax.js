/**
 * Instant PJAX Partial Page Swapper
 * NUR LAB ISP CORE - Instant 0-Reload SPA Navigation Engine
 */
(function() {
    'use strict';

    document.addEventListener('click', function(e) {
        const link = e.target.closest('a');
        if (!link || !link.href) return;

        const href = link.href;

        // Skip non-HTML, external, javascript, modal trigger, or logout links
        if (href.includes('javascript:') || 
            href.includes('#') || 
            href.includes('logout') || 
            href.includes('action=delete') || 
            link.target === '_blank' || 
            link.dataset.noPjax) {
            return;
        }

        try {
            const targetUrl = new URL(href, window.location.href);
            if (targetUrl.origin !== window.location.origin) return;

            // Only PJAX within same panel domain
            const currentContainer = document.querySelector('.main-content') || document.querySelector('.content-wrapper') || document.getElementById('mainContainer');
            if (!currentContainer) return;

            e.preventDefault();

            // Animate top progress line
            const bar = document.getElementById('instant-progress-bar');
            if (bar) {
                bar.style.opacity = '1';
                bar.style.width = '40%';
            }

            fetch(href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-PJAX': 'true' }
            })
            .then(response => {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.text();
            })
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newContainer = doc.querySelector('.main-content') || doc.querySelector('.content-wrapper') || doc.getElementById('mainContainer');

                if (newContainer && currentContainer) {
                    // Sync <head> stylesheets & styles from target page
                    const headElements = doc.querySelectorAll('head link[rel="stylesheet"], head style');
                    headElements.forEach(el => {
                        if (el.tagName.toLowerCase() === 'link') {
                            const hrefVal = el.getAttribute('href');
                            if (hrefVal && !document.querySelector(`head link[href="${hrefVal}"]`)) {
                                const newLink = document.createElement('link');
                                newLink.rel = 'stylesheet';
                                newLink.href = hrefVal;
                                document.head.appendChild(newLink);
                            }
                        } else if (el.tagName.toLowerCase() === 'style') {
                            const newStyle = document.createElement('style');
                            newStyle.textContent = el.textContent;
                            document.head.appendChild(newStyle);
                        }
                    });

                    currentContainer.innerHTML = newContainer.innerHTML;
                    
                    // Update document title
                    if (doc.title) {
                        document.title = doc.title;
                    }

                    // Update browser address bar URL without reload
                    window.history.pushState({ pjax: true, href: href }, doc.title, href);

                    // Update active state in sidebar
                    try {
                        const targetPath = new URL(href).pathname.replace(/\/$/, '');
                        document.querySelectorAll('.sidebar .nav-link, .sidebar .nav-nested').forEach(navItem => {
                            if (!navItem.href) return;
                            const navPath = new URL(navItem.href).pathname.replace(/\/$/, '');
                            if (navPath === targetPath || (navPath.length > 5 && targetPath.endsWith(navPath))) {
                                navItem.classList.add('active');
                            } else {
                                navItem.classList.remove('active');
                            }
                        });
                    } catch (navErr) {}

                    // Re-execute newly inserted inline scripts
                    const scripts = currentContainer.querySelectorAll('script');
                    scripts.forEach(oldScript => {
                        const newScript = document.createElement('script');
                        Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                        newScript.appendChild(document.createTextNode(oldScript.innerHTML));
                        oldScript.parentNode.replaceChild(newScript, oldScript);
                    });

                    // Scroll back to top smoothly
                    window.scrollTo({ top: 0, behavior: 'instant' });

                    // Complete progress bar
                    if (bar) {
                        bar.style.width = '100%';
                        setTimeout(() => {
                            bar.style.opacity = '0';
                            setTimeout(() => { bar.style.width = '0%'; }, 200);
                        }, 100);
                    }
                } else {
                    // Fallback to standard window navigation if structure differs
                    window.location.href = href;
                }
            })
            .catch(err => {
                console.warn('PJAX fallback:', err);
                window.location.href = href;
            });

        } catch (err) {}
    });

    // Handle Browser Back / Forward buttons
    window.addEventListener('popstate', function(e) {
        if (e.state && e.state.href) {
            window.location.href = e.state.href;
        }
    });

})();
