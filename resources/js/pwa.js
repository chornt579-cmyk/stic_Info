/**
 * STIC Info - Progressive Web App (PWA) Manager
 * Handles Service Worker registration, Android/Desktop A2HS prompt,
 * and iOS Safari "Add to Home Screen" install guidance.
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Register Service Worker
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js')
                .then(() => {
                    // Registration successful
                })
                .catch((err) => {
                    console.warn('PWA ServiceWorker registration failed:', err);
                });
        });
    }

    // 2. Mobile Install Prompt Handling (Android/Chrome + iOS Safari)
    let deferredInstallPrompt = null;
    const installBanner = document.getElementById('pwa-install-banner');
    const installBtn = document.getElementById('pwa-install-btn');
    const dismissBtn = document.getElementById('pwa-dismiss-btn');
    const iosGuide = document.getElementById('pwa-ios-guide');
    const iosGuideText = document.getElementById('pwa-ios-guide-text');
    const bannerDesc = document.getElementById('pwa-banner-desc');

    const isStandalone = window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;

    if (isStandalone || !installBanner) {
        return;
    }

    // Check if user previously dismissed within 24 hours
    let isDismissedRecently = false;
    try {
        const dismissedAt = localStorage.getItem('stic_pwa_dismissed');
        isDismissedRecently = Boolean(
            dismissedAt && (Date.now() - parseInt(dismissedAt, 10)) < (24 * 60 * 60 * 1000)
        );
    } catch (e) {
        isDismissedRecently = false;
    }

    // Detect iOS / iPadOS devices
    const ua = navigator.userAgent || '';
    const isIOS = /iPad|iPhone|iPod/.test(ua)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const isIOSSafari = isIOS && /Safari/i.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS/i.test(ua);

    if (isIOS && !isDismissedRecently) {
        if (installBtn) {
            installBtn.style.display = 'none';
        }
        if (bannerDesc) {
            bannerDesc.style.display = 'none';
        }
        if (iosGuide && iosGuideText) {
            iosGuideText.textContent = isIOSSafari
                ? (iosGuide.dataset.iosSafariText || iosGuideText.textContent)
                : (iosGuide.dataset.iosOtherText || iosGuideText.textContent);
            iosGuide.classList.remove('hidden');
            iosGuide.style.display = 'inline-flex';
        }

        setTimeout(() => {
            installBanner.classList.remove('hidden');
            installBanner.style.display = 'flex';
        }, 1200);
    }

    window.addEventListener('beforeinstallprompt', (e) => {
        // Prevent default mini-infobar on mobile Chrome/Edge
        e.preventDefault();
        deferredInstallPrompt = e;

        if (!isDismissedRecently) {
            if (installBtn) {
                installBtn.style.display = '';
            }
            if (bannerDesc) {
                bannerDesc.style.display = '';
            }
            if (iosGuide) {
                iosGuide.style.display = 'none';
                iosGuide.classList.add('hidden');
            }
            installBanner.classList.remove('hidden');
            installBanner.style.display = 'flex';
        }
    });

    if (installBtn) {
        installBtn.addEventListener('click', async () => {
            if (!deferredInstallPrompt) return;

            deferredInstallPrompt.prompt();
            const { outcome } = await deferredInstallPrompt.userChoice;

            if (outcome === 'accepted') {
                installBanner.style.display = 'none';
                installBanner.classList.add('hidden');
            }
            deferredInstallPrompt = null;
        });
    }

    if (dismissBtn) {
        dismissBtn.addEventListener('click', () => {
            installBanner.style.display = 'none';
            installBanner.classList.add('hidden');
            try {
                localStorage.setItem('stic_pwa_dismissed', Date.now().toString());
            } catch (e) {
                // Ignore storage errors
            }
        });
    }

    window.addEventListener('appinstalled', () => {
        installBanner.style.display = 'none';
        installBanner.classList.add('hidden');
        deferredInstallPrompt = null;
    });
});
