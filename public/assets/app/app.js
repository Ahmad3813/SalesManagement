document.addEventListener('DOMContentLoaded', () => {
    // 1. Select Form Elements
    const form = document.getElementById('loginForm');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const togglePasswordBtn = document.getElementById('togglePassword');
    const submitBtn = document.getElementById('submitBtn');
    const btnText = submitBtn ? submitBtn.querySelector('.btn-text') : null;

    const emailClientError = document.getElementById('email-client-error');
    const passwordClientError = document.getElementById('password-client-error');
    const emailServerError = document.getElementById('email-server-error');
    const passwordServerError = document.getElementById('password-server-error');

    let isSubmitting = false;

    // 2. Show / Hide Password Functionality
    if (togglePasswordBtn && passwordInput) {
        togglePasswordBtn.addEventListener('click', () => {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            const toggleText = togglePasswordBtn.querySelector('.toggle-text');

            if (isPassword) {
                passwordInput.setAttribute('type', 'text');
                togglePasswordBtn.setAttribute('aria-label', 'Hide password');
                togglePasswordBtn.setAttribute('aria-pressed', 'true');
                if (toggleText) toggleText.textContent = 'Hide';
            } else {
                passwordInput.setAttribute('type', 'password');
                togglePasswordBtn.setAttribute('aria-label', 'Show password');
                togglePasswordBtn.setAttribute('aria-pressed', 'false');
                if (toggleText) toggleText.textContent = 'Show';
            }
        });
    }

    // 3. Validation Helpers
    const isValidEmail = (email) => {
        // Simple and reliable standard pattern for client-side check
        const pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return pattern.test(email.trim());
    };

    const setFieldError = (input, clientErrorElem, serverErrorElem, message) => {
        input.classList.add('is-invalid');
        input.setAttribute('aria-invalid', 'true');
        input.setAttribute('aria-describedby', clientErrorElem.id);
        clientErrorElem.textContent = message;

        // Hide server error if user triggered a fresh client validation
        if (serverErrorElem) {
            serverErrorElem.style.display = 'none';
        }
    };

    const clearFieldError = (input, clientErrorElem, serverErrorElem) => {
        input.classList.remove('is-invalid');
        input.removeAttribute('aria-invalid');
        clientErrorElem.textContent = '';

        if (serverErrorElem) {
            serverErrorElem.style.display = 'none';
        }
    };

    // 4. Clear errors on input
    if (emailInput && emailClientError) {
        emailInput.addEventListener('input', () => {
            clearFieldError(emailInput, emailClientError, emailServerError);
        });
    }

    if (passwordInput && passwordClientError) {
        passwordInput.addEventListener('input', () => {
            clearFieldError(passwordInput, passwordClientError, passwordServerError);
        });
    }

    // 5. Form Submission & Client-Side Validation
    if (form) {
        form.addEventListener('submit', (event) => {
            // Prevent duplicate submissions if already submitting
            if (isSubmitting) {
                event.preventDefault();
                return;
            }

            let isValid = true;
            let firstInvalidField = null;

            // Email check
            const emailValue = emailInput ? emailInput.value.trim() : '';
            if (!emailValue) {
                isValid = false;
                setFieldError(emailInput, emailClientError, emailServerError, 'Please enter your email address.');
                if (!firstInvalidField) firstInvalidField = emailInput;
            } else if (!isValidEmail(emailValue)) {
                isValid = false;
                setFieldError(emailInput, emailClientError, emailServerError, 'Please enter a valid email address.');
                if (!firstInvalidField) firstInvalidField = emailInput;
            } else {
                clearFieldError(emailInput, emailClientError, emailServerError);
            }

            // Password check
            const passwordValue = passwordInput ? passwordInput.value : '';
            if (!passwordValue) {
                isValid = false;
                setFieldError(passwordInput, passwordClientError, passwordServerError, 'Please enter your password.');
                if (!firstInvalidField) firstInvalidField = passwordInput;
            } else {
                clearFieldError(passwordInput, passwordClientError, passwordServerError);
            }

            // If invalid, halt submission and focus the first invalid field
            if (!isValid) {
                event.preventDefault();
                if (firstInvalidField) {
                    firstInvalidField.focus();
                }
                // Ensure submit button remains active and ready
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('is-loading');
                }
                return;
            }

            // If valid: set loading state and prevent repeated submission
            isSubmitting = true;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('is-loading');
                if (btnText) {
                    btnText.textContent = 'Signing in...';
                }
            }
        });
    }

    // 6. Sidebar & Submenu Interactions
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const dashboardSubmenuBtn = document.getElementById('dashboardSubmenuBtn');
    const dashboardTreeItem = document.getElementById('dashboardTreeItem');
    const dashboardSubmenu = document.getElementById('dashboardSubmenu');

    if (sidebar && sidebarToggle) {
        // Restore saved preference if exists
        const isCollapsedSaved = localStorage.getItem('sidebar_collapsed') === 'true';
        if (isCollapsedSaved) {
            sidebar.classList.add('collapsed');
            sidebarToggle.setAttribute('aria-expanded', 'false');
            sidebarToggle.setAttribute('aria-label', 'Expand sidebar');
        }

        sidebarToggle.addEventListener('click', () => {
            const isCurrentlyCollapsed = sidebar.classList.toggle('collapsed');
            sidebarToggle.setAttribute('aria-expanded', (!isCurrentlyCollapsed).toString());
            sidebarToggle.setAttribute(
                'aria-label',
                isCurrentlyCollapsed ? 'Expand sidebar' : 'Collapse sidebar'
            );
            localStorage.setItem('sidebar_collapsed', isCurrentlyCollapsed.toString());

            // Close any open popover when toggling sidebar
            if (dashboardTreeItem) {
                dashboardTreeItem.classList.remove('popover-open');
            }
        });

        // Keyboard Shortcut: Cmd/Ctrl + B to toggle sidebar smoothly
        document.addEventListener('keydown', (e) => {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'b') {
                e.preventDefault();
                sidebarToggle.click();
            }
        });
    }

    // 7. Mobile Drawer Interaction
    if (sidebar && mobileMenuToggle) {
        let backdrop = document.querySelector('.sidebar-backdrop');
        if (!backdrop) {
            backdrop = document.createElement('div');
            backdrop.className = 'sidebar-backdrop';
            document.body.appendChild(backdrop);
        }

        const closeMobileSidebar = () => {
            sidebar.classList.remove('mobile-open');
            backdrop.classList.remove('active');
            mobileMenuToggle.setAttribute('aria-expanded', 'false');
        };

        mobileMenuToggle.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('mobile-open');
            backdrop.classList.toggle('active', isOpen);
            mobileMenuToggle.setAttribute('aria-expanded', isOpen.toString());
        });

        backdrop.addEventListener('click', closeMobileSidebar);
    }

    // 8. Submenu Toggle on Click (Accordion only when expanded)
    if (dashboardSubmenuBtn && dashboardTreeItem) {
        dashboardSubmenuBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();

            const isSidebarCollapsed = sidebar && sidebar.classList.contains('collapsed');

            if (!isSidebarCollapsed) {
                // Only toggle accordion when sidebar is expanded
                const isClosed = dashboardTreeItem.classList.toggle('collapsed-submenu');
                dashboardSubmenuBtn.setAttribute('aria-expanded', (!isClosed).toString());
            }
        });
    }

    // 9. Prevent sub-links with '#' from reloading or jumping to top
    document.querySelectorAll('.tree-sub-link').forEach((link) => {
        link.addEventListener('click', (e) => {
            if (link.getAttribute('href') === '#') {
                e.preventDefault();
            }
            document.querySelectorAll('.tree-sub-link').forEach((l) => l.classList.remove('active'));
            link.classList.add('active');
        });
    });

    document.querySelectorAll('[data-project-tab]').forEach((tab) => {
        tab.addEventListener('click', () => {
            const selectedTab = tab.dataset.projectTab;

            document.querySelectorAll('[data-project-tab]').forEach((projectTab) => {
                const isSelected = projectTab === tab;
                projectTab.classList.toggle('is-active', isSelected);
                projectTab.setAttribute('aria-selected', isSelected.toString());
            });

            document.querySelectorAll('[data-project-panel]').forEach((panel) => {
                const isSelected = panel.dataset.projectPanel === selectedTab;
                panel.classList.toggle('is-active', isSelected);
                panel.hidden = !isSelected;
            });
        });
    });
});

