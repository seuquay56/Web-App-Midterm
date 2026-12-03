const loginForm = document.getElementById('loginForm');
const messageElement = document.getElementById('message');

loginForm.addEventListener('submit', async function(event) {
    event.preventDefault();

    const email = document.getElementById('email');
    const password = document.getElementById('password');
    messageElement.classList.add('d-none');

    const data = {
        email: email.value,
        password: password.value
    };

    try {
        const respond = await fetch(
            '/api/login',
            {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },

                body: JSON.stringify(data)
            }
        );

        const result = await respond.json();
        
        if (!respond.ok) {
            throw result;
        }

        localStorage.setItem('token', result.token);

        localStorage.setItem('user', JSON.stringify(result.user));

        window.location.href = result.redirect;
        
    } catch (error) {
        console.error(error);
        messageElement.textContent = error.message || 'Login failed.';
        messageElement.classList.remove('d-none');
    }
});