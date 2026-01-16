/**
 * BG Technologies Equipment Tracker
 * Main JavaScript File
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize components
    initMobileMenu();
    initFormValidation();
    initDeleteConfirmation();
    initFlashMessages();
    initStatusColorPreview();
});

/**
 * Mobile menu toggle
 */
function toggleMobileMenu() {
    const navMenu = document.getElementById('navMenu');
    if (navMenu) {
        navMenu.classList.toggle('active');
    }
}

function initMobileMenu() {
    // Close menu when clicking outside
    document.addEventListener('click', function(e) {
        const navMenu = document.getElementById('navMenu');
        const navToggle = document.querySelector('.nav-toggle');

        if (navMenu && navToggle) {
            if (!navMenu.contains(e.target) && !navToggle.contains(e.target)) {
                navMenu.classList.remove('active');
            }
        }
    });

    // Close menu when clicking a link
    const navLinks = document.querySelectorAll('.nav-links a');
    navLinks.forEach(function(link) {
        link.addEventListener('click', function() {
            const navMenu = document.getElementById('navMenu');
            if (navMenu) {
                navMenu.classList.remove('active');
            }
        });
    });
}

/**
 * Form validation
 */
function initFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');

    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            let isValid = true;

            // Clear previous errors
            form.querySelectorAll('.form-error').forEach(function(el) {
                el.remove();
            });
            form.querySelectorAll('.form-control').forEach(function(el) {
                el.classList.remove('error');
            });

            // Validate required fields
            const requiredFields = form.querySelectorAll('[required]');
            requiredFields.forEach(function(field) {
                if (!field.value.trim()) {
                    isValid = false;
                    showFieldError(field, 'This field is required');
                }
            });

            // Validate email fields
            const emailFields = form.querySelectorAll('input[type="email"]');
            emailFields.forEach(function(field) {
                if (field.value && !isValidEmail(field.value)) {
                    isValid = false;
                    showFieldError(field, 'Please enter a valid email address');
                }
            });

            // Validate password confirmation
            const password = form.querySelector('input[name="password"]');
            const confirmPassword = form.querySelector('input[name="confirm_password"]');
            if (password && confirmPassword && password.value !== confirmPassword.value) {
                isValid = false;
                showFieldError(confirmPassword, 'Passwords do not match');
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    });
}

function showFieldError(field, message) {
    field.classList.add('error');

    const errorEl = document.createElement('div');
    errorEl.className = 'form-error';
    errorEl.textContent = message;

    const parent = field.closest('.form-group');
    if (parent) {
        parent.appendChild(errorEl);
    } else {
        field.parentNode.insertBefore(errorEl, field.nextSibling);
    }
}

function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

/**
 * Delete confirmation
 */
function initDeleteConfirmation() {
    const deleteButtons = document.querySelectorAll('[data-confirm]');

    deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            const message = this.getAttribute('data-confirm') || 'Are you sure you want to delete this item?';

            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
}

/**
 * Confirm delete with custom message
 */
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this item? This action cannot be undone.');
}

/**
 * Flash messages auto-hide
 */
function initFlashMessages() {
    const flashMessage = document.getElementById('flashMessage');

    if (flashMessage) {
        // Auto-hide after 5 seconds
        setTimeout(function() {
            flashMessage.style.opacity = '0';
            flashMessage.style.transform = 'translateY(-10px)';
            setTimeout(function() {
                flashMessage.remove();
            }, 300);
        }, 5000);
    }
}

/**
 * Status color preview
 */
function initStatusColorPreview() {
    const statusSelect = document.querySelector('select[name="status"]');

    if (statusSelect) {
        updateStatusPreview(statusSelect);

        statusSelect.addEventListener('change', function() {
            updateStatusPreview(this);
        });
    }
}

function updateStatusPreview(select) {
    const selected = select.options[select.selectedIndex];
    if (selected && selected.getAttribute('data-color')) {
        select.style.borderColor = selected.getAttribute('data-color');
    }
}

/**
 * Table row click to view
 */
function makeRowClickable(row, url) {
    row.style.cursor = 'pointer';
    row.addEventListener('click', function(e) {
        // Don't trigger if clicking a button or link
        if (e.target.tagName === 'BUTTON' || e.target.tagName === 'A' || e.target.closest('button') || e.target.closest('a')) {
            return;
        }
        window.location.href = url;
    });
}

/**
 * Search/filter table
 */
function filterTable(inputId, tableId) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);

    if (!input || !table) return;

    input.addEventListener('keyup', function() {
        const filter = this.value.toLowerCase();
        const rows = table.querySelectorAll('tbody tr');

        rows.forEach(function(row) {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    });
}

/**
 * Toggle password visibility
 */
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    if (input) {
        input.type = input.type === 'password' ? 'text' : 'password';
    }
}

/**
 * Format date input
 */
function formatDateInput(input) {
    if (input && !input.value && input.type === 'date') {
        input.value = new Date().toISOString().split('T')[0];
    }
}

/**
 * Copy to clipboard
 */
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        showNotification('Copied to clipboard!', 'success');
    }).catch(function() {
        showNotification('Failed to copy', 'error');
    });
}

/**
 * Show notification toast
 */
function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = 'alert alert-' + type;
    notification.style.cssText = 'position: fixed; top: 80px; right: 20px; z-index: 9999; animation: slideIn 0.3s ease;';
    notification.innerHTML = message + '<button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button>';

    document.body.appendChild(notification);

    setTimeout(function() {
        notification.style.opacity = '0';
        setTimeout(function() {
            notification.remove();
        }, 300);
    }, 3000);
}

/**
 * Debounce function for search
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = function() {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * Print equipment details
 */
function printEquipment() {
    window.print();
}
