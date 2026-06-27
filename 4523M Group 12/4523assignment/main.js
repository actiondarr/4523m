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
