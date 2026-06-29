// Centralized Navigation and Logic
document.addEventListener('DOMContentLoaded', () => {
    console.log("Premium Living System Initialized");
});

function handleLogout() {
    window.location.href = 'logout.php';
}

function isLoggedIn() {
    return document.body.dataset.loggedIn === 'true';
}

function getCurrentUser() {
    try {
        return JSON.parse(document.body.dataset.user || 'null');
    } catch (e) {
        return null;
    }
}

function requireLogin(redirectUrl) {
    if (!isLoggedIn()) {
        window.location.href = 'login.php?redirect=' + encodeURIComponent(redirectUrl || window.location.href);
        return false;
    }
    return true;
}

function confirmOrderDeletion(orderId, deliveryDate) {
    const today = new Date();
    const delivery = new Date(deliveryDate);
    const diffDays = Math.ceil((delivery - today) / (1000 * 60 * 60 * 24));
    if (diffDays < 2) {
        return false;
    }
    return true;
}

const PLValidation = {
    minPasswordLength: 6,

    isValidEmail(email) {
        const value = (email || '').trim();
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
    },

    isValidHKPhone(phone) {
        const digits = (phone || '').replace(/\D/g, '');
        return /^\d{8}$/.test(digits);
    },

    validateRequired(value) {
        return (value || '').trim() !== '';
    },

    showFieldError(input, message) {
        if (!input) return;
        input.classList.add('border-red-400');
        const existing = input.parentElement.querySelector('.field-error');
        if (existing) existing.remove();
        const err = document.createElement('p');
        err.className = 'field-error text-red-600 text-xs mt-1';
        err.textContent = message;
        input.parentElement.appendChild(err);
    }
};
