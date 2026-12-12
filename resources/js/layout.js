/**
 * STIC Info — Institutional Layout & Sidebar Controller
 * Accessible, responsive mobile drawer & desktop collapse
 */

document.addEventListener('DOMContentLoaded', function () {
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebar = document.getElementById('app-sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const appWrapper = document.getElementById('app-wrapper');
    const collapseToggle = document.getElementById('desktop-collapse-toggle');

    // 1. Mobile Drawer Toggle
    if (sidebarToggle && sidebar && overlay) {
        function openMobileSidebar() {
            sidebar.classList.add('mobile-open');
            overlay.classList.add('active');
            sidebarToggle.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
        }

        function closeMobileSidebar() {
            sidebar.classList.remove('mobile-open');
            overlay.classList.remove('active');
            sidebarToggle.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
        }

        sidebarToggle.addEventListener('click', function () {
            const isOpen = sidebar.classList.contains('mobile-open');
            if (isOpen) {
                closeMobileSidebar();
            } else {
                openMobileSidebar();
            }
        });

        overlay.addEventListener('click', closeMobileSidebar);

        // Close on ESC key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && sidebar.classList.contains('mobile-open')) {
                closeMobileSidebar();
            }
        });
    }

    // 2. Desktop Sidebar Collapse
    if (collapseToggle && appWrapper) {
        const STORAGE_KEY = 'stic_sidebar_collapsed';

        // Restore persisted desktop state
        if (window.innerWidth >= 1024) {
            const isCollapsed = localStorage.getItem(STORAGE_KEY) === 'true';
            if (isCollapsed) {
                appWrapper.classList.add('sidebar-collapsed');
            }
        }

        collapseToggle.addEventListener('click', function () {
            appWrapper.classList.toggle('sidebar-collapsed');
            const state = appWrapper.classList.contains('sidebar-collapsed');
            localStorage.setItem(STORAGE_KEY, state ? 'true' : 'false');
        });
    }

    // 3. Public Mobile Navigation Drawer Toggle
    const publicNavToggle = document.getElementById('public-nav-toggle');
    const publicMobileDrawer = document.getElementById('public-mobile-drawer');

    if (publicNavToggle && publicMobileDrawer) {
        publicNavToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            const isHidden = publicMobileDrawer.style.display === 'none' || !publicMobileDrawer.style.display;
            publicMobileDrawer.style.display = isHidden ? 'block' : 'none';
            publicNavToggle.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        });

        // Close drawer when any navigation link or action button inside it is clicked
        const drawerInteractiveElements = publicMobileDrawer.querySelectorAll('.mobile-drawer-link, .btn');
        drawerInteractiveElements.forEach(function (elem) {
            elem.addEventListener('click', function () {
                publicMobileDrawer.style.display = 'none';
                publicNavToggle.setAttribute('aria-expanded', 'false');
            });
        });

        // Close drawer when tapping anywhere outside
        document.addEventListener('click', function (e) {
            if (!publicMobileDrawer.contains(e.target) && !publicNavToggle.contains(e.target)) {
                publicMobileDrawer.style.display = 'none';
                publicNavToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // 4. Day / Night Theme Switcher (Light & Dark Mode)
    const themeToggleButtons = document.querySelectorAll('[data-theme-toggle]');
    let themeTransitionTimer = null;

    function applySticTheme(theme, persist) {
        const normalized = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', normalized);

        const themeMeta = document.getElementById('stic-theme-color');
        if (themeMeta) {
            themeMeta.setAttribute('content', normalized === 'dark' ? '#0b1120' : '#303A98');
        }

        themeToggleButtons.forEach(function (btn) {
            btn.setAttribute('aria-pressed', normalized === 'dark' ? 'true' : 'false');
        });

        if (persist) {
            try {
                localStorage.setItem('stic-theme', normalized);
            } catch (err) {
                // Ignore storage errors in restricted browsing modes
            }
        }
    }

    const initialTheme = document.documentElement.getAttribute('data-theme') || 'light';
    applySticTheme(initialTheme, false);

    themeToggleButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            const next = current === 'dark' ? 'light' : 'dark';

            document.documentElement.classList.add('theme-transitioning');
            clearTimeout(themeTransitionTimer);
            applySticTheme(next, true);
            themeTransitionTimer = setTimeout(function () {
                document.documentElement.classList.remove('theme-transitioning');
            }, 240);
        });
    });

    // 5. Profile Avatar Client-Side Crop/Resize & Live Preview
    document.querySelectorAll('[data-avatar-uploader]').forEach(function (uploader) {
        const fileInput = uploader.querySelector('[data-avatar-input]');
        const dataInput = uploader.querySelector('[data-avatar-data]');
        const removeCheckbox = uploader.querySelector('[data-avatar-remove]');
        const previewBox = uploader.querySelector('[data-avatar-preview]');
        if (!fileInput || !dataInput || !previewBox) return;

        const originalMarkup = previewBox.innerHTML;

        function setPreviewImage(src) {
            previewBox.innerHTML = '';
            const img = document.createElement('img');
            img.src = src;
            img.alt = 'Preview';
            img.className = 'p2-avatar-preview-img';
            previewBox.appendChild(img);
        }

        if (removeCheckbox) {
            removeCheckbox.addEventListener('change', function () {
                if (removeCheckbox.checked) {
                    fileInput.value = '';
                    dataInput.value = '';
                    previewBox.innerHTML = originalMarkup;
                }
            });
        }

        fileInput.addEventListener('change', function () {
            const file = fileInput.files && fileInput.files[0];
            if (!file) {
                dataInput.value = '';
                return;
            }
            if (removeCheckbox) {
                removeCheckbox.checked = false;
            }

            const reader = new FileReader();
            reader.onload = function (ev) {
                const img = new Image();
                img.onload = function () {
                    const size = 256;
                    const canvas = document.createElement('canvas');
                    canvas.width = size;
                    canvas.height = size;
                    const ctx = canvas.getContext('2d');
                    if (ctx) {
                        const minSide = Math.min(img.width, img.height);
                        const sx = (img.width - minSide) / 2;
                        const sy = (img.height - minSide) / 2;
                        ctx.drawImage(img, sx, sy, minSide, minSide, 0, 0, size, size);
                        const resized = canvas.toDataURL('image/jpeg', 0.85);
                        dataInput.value = resized;
                        setPreviewImage(resized);
                    }
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });
    });

    // 6. Auto-Dismiss Flash Success Alerts Smoothly
    document.querySelectorAll('.alert.alert-success[role="alert"]').forEach(function (alertEl) {
        let dismissTimer = null;

        function fadeAndRemove() {
            if (alertEl.dataset.dismissing === '1') return;
            alertEl.dataset.dismissing = '1';
            alertEl.style.maxHeight = alertEl.offsetHeight + 'px';
            // Force reflow before collapsing height
            void alertEl.offsetHeight;
            alertEl.classList.add('is-fading-out');
            setTimeout(function () {
                if (alertEl.parentNode) {
                    alertEl.parentNode.removeChild(alertEl);
                }
            }, 380);
        }

        function startTimer() {
            clearTimeout(dismissTimer);
            dismissTimer = setTimeout(fadeAndRemove, 4000);
        }

        alertEl.style.cursor = 'pointer';
        alertEl.addEventListener('mouseenter', function () {
            clearTimeout(dismissTimer);
        });
        alertEl.addEventListener('mouseleave', startTimer);
        alertEl.addEventListener('click', fadeAndRemove);

        startTimer();
    });
});
