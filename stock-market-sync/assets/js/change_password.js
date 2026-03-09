document.getElementById('changePasswordForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData.entries());

    const errorMsg = document.getElementById('changeError');
    const submitBtn = document.querySelector('.login-btn');

    submitBtn.textContent = "Updating...";
    submitBtn.disabled = true;

    try {
        const res = await fetch('api/change_password.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await res.json();

        if (result.status === 'success') {
            alert(result.message);
            window.location.href = result.redirect;
        } else {
            errorMsg.textContent = result.message;
            errorMsg.className = 'error-msg';
            errorMsg.style.display = 'block';
            submitBtn.textContent = "Update Password";
            submitBtn.disabled = false;
        }
    } catch (err) {
        errorMsg.textContent = "Connection failed.";
        errorMsg.className = 'error-msg';
        errorMsg.style.display = 'block';
        submitBtn.textContent = "Update Password";
        submitBtn.disabled = false;
    }
});
