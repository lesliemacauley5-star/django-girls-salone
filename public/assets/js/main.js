/**
 * Django Girls Salone – Main Frontend Script
 * Handles UI enhancements, placeholder navigation notices, and form feedback.
 */

document.addEventListener('DOMContentLoaded', () => {
    // Show a friendly toast message when clicking navigation placeholders
    // for pages that will be built in upcoming phases.
    const placeholderLinks = document.querySelectorAll('[data-placeholder-page]');
    placeholderLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            const pageName = link.getAttribute('data-placeholder-page') || 'This page';
            showBrandNotice(`${pageName} is scheduled for an upcoming build phase.`);
        });
    });

    // Auto-dismiss flash alerts after 6 seconds if marked with data-auto-dismiss
    const autoAlerts = document.querySelectorAll('.alert[data-auto-dismiss]');
    autoAlerts.forEach((alertEl) => {
        setTimeout(() => {
            if (window.bootstrap && window.bootstrap.Alert) {
                const bsAlert = window.bootstrap.Alert.getOrCreateInstance(alertEl);
                bsAlert.close();
            }
        }, 6000);
    });
});

/**
 * Displays a small non-blocking notification banner at the bottom-right.
 */
function showBrandNotice(message) {
    let container = document.getElementById('dg-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'dg-toast-container';
        container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        container.style.zIndex = '1080';
        document.body.appendChild(container);
    }

    const toastEl = document.createElement('div');
    toastEl.className = 'toast align-items-center border-0 shadow';
    toastEl.style.backgroundColor = '#1A1A1A';
    toastEl.style.color = '#FFFFFF';
    toastEl.setAttribute('role', 'status');
    toastEl.setAttribute('aria-live', 'polite');

    toastEl.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${escapeHtml(message)}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    `;

    container.appendChild(toastEl);

    if (window.bootstrap && window.bootstrap.Toast) {
        const toast = new window.bootstrap.Toast(toastEl, { delay: 3500 });
        toast.show();
        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    } else {
        setTimeout(() => toastEl.remove(), 3500);
    }
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}
