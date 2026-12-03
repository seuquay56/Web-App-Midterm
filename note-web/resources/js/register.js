const registerForm = document.getElementById('registerForm');
const messageElement = document.getElementById('message');

registerForm.addEventListener('submit', async function (event) {
    // Chặn reload trang
    event.preventDefault();

    const name = document.getElementById('name');
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const password_confirmation = document.getElementById('password_confirmation');
    messageElement.classList.add('d-none');

    // Lấy data từ form
    const data = {
        name: name.value,
        email: email.value,
        password: password.value,
        password_confirmation: password_confirmation.value
    };

    try {
        // Gửi data đến backend
        const respond = await fetch(
            '/api/register',
            {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },

                body: JSON.stringify(data)
            }
        );
        
        // Chuyển kết quả thành js object
        const result = await respond.json();

        if (!respond.ok) {
            throw result;
        }

        // Lưu token
        localStorage.setItem('token', result.token);

        // Lưu thông tin user
        localStorage.setItem('user', JSON.stringify(result.user));

        window.location.href = result.redirect;
        
    } catch (error) {
        console.error(error);

        messageElement.textContent = error.message || 'Register Failed!';
        messageElement.classList.remove('d-none');
    }
});