document.getElementById('loginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData.entries());
    
    const errorMsg = document.getElementById('loginError');
    const submitBtn = document.querySelector('.login-btn');
    
    submitBtn.textContent = "Authenticating...";
    submitBtn.disabled = true;

    try {
        const res = await fetch('api/login.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await res.json();

        if (result.status === 'success') {
            window.location.href = result.redirect;
        } else {
            errorMsg.textContent = result.message;
            errorMsg.style.display = 'block';
            submitBtn.textContent = "Sign In";
            submitBtn.disabled = false;
        }
    } catch (err) {
        errorMsg.textContent = "Connection failed.";
        errorMsg.style.display = 'block';
        submitBtn.textContent = "Sign In";
        submitBtn.disabled = false;
    }
});
