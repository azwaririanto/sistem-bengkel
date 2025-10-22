async function handleLogin(event) {
    event.preventDefault();

    const form = document.getElementById('loginForm');
    const errorMessageDiv = document.getElementById('error-message');
    const username = form.username.value;
    const password = form.password.value;

    try {
        const response = await fetch('api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'login',
                username: username,
                password: password
            })
        });

        const result = await response.json();

        if (result.status === 'success') {
            // Redirect to the main application page on successful login
            window.location.href = 'index.php';
        } else {
            // Show error message
            errorMessageDiv.textContent = result.message || 'Login gagal. Silakan coba lagi.';
            errorMessageDiv.classList.remove('hidden');
        }
    } catch (error) {
        console.error('Login error:', error);
        errorMessageDiv.textContent = 'Terjadi kesalahan jaringan. Silakan coba lagi.';
        errorMessageDiv.classList.remove('hidden');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    // Check if the user is already logged in
    fetch('api.php?action=check_session')
        .then(response => response.json())
        .then(result => {
            if (result.status === 'success' && result.loggedIn) {
                window.location.href = 'index.php';
            }
        })
        .catch(error => {
            console.error('Session check failed:', error);
        });
});