(() => {
    'use strict';

    const form = document.getElementById('loginForm');
    const loginButton = document.getElementById('loginButton');
    const loginButtonText = document.getElementById('loginButtonText');
    const username = document.getElementById('username');
    const password = document.getElementById('password');
    const togglePassword = document.getElementById('togglePassword');

    // Event-driven login:
    // The submit event prepares the interface for a normal (synchronous)
    // form submission. No fetch(), Promise, async/await, or validation-mode
    // switching is used.
    form.addEventListener('submit', (event) => {
        if (!form.checkValidity()) {
            return;
        }

        // The browser performs the actual POST immediately after this handler.
        // The server validates the credentials in sequence.
        loginButton.disabled = true;
        loginButtonText.textContent = 'VALIDATING...';
        loginButton.querySelector('.button-icon').classList.add('button-spinner');
        form.setAttribute('aria-busy', 'true');
    });

    if (window.loginSuccessPending) {
        setTimeout(() => {
            window.location.href = window.loginDestination || 'dashboard.php';
        }, 1800);
    }

    togglePassword.addEventListener('click', () => {
        const visible = password.type === 'text';
        password.type = visible ? 'password' : 'text';
        togglePassword.textContent = visible ? '◉' : '◌';
        togglePassword.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
    });
})();
