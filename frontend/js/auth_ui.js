/**
 * Auth Form UI Interactions (Login & Registration)
 * File: frontend/js/auth_ui.js
 * 
 * Demonstrates:
 * - Theme B (Event-Driven Programming): Toggle password visibility & audio feedback.
 * - Code Reuse (Low Coupling): Shared between login.php and register.php without duplicating code.
 */

document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const eyeIcon = document.getElementById('eyeIcon');
    const passwordInput = document.querySelector('#login-password, #register-password');
    const authForm = document.querySelector('#loginForm, #registerForm');

    if (toggleBtn && passwordInput && eyeIcon) {
        toggleBtn.addEventListener('click', () => {
            if (window.soundEngine) {
                window.soundEngine.ensureContext();
                window.soundEngine.playClick();
            }
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');

            eyeIcon.innerHTML = isPassword
                ? '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" /><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" /><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61" /><line x1="2" x2="22" y1="2" y2="22" />'
                : '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" /><circle cx="12" cy="12" r="3" />';
        });
    }

    if (authForm) {
        authForm.addEventListener('submit', () => {
            if (window.soundEngine) {
                window.soundEngine.ensureContext();
                window.soundEngine.playClick();
            }
        });
    }
});
