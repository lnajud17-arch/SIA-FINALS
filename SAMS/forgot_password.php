<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Account Recovery - SAMS-PE</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <div class="auth-container">
        <div class="auth-card">
            <h1 class="auth-title">Account Recovery</h1>
            <p class="auth-subtitle">Request a password reset ticket. A system administrator (superadmin) will review and process your request.</p>
            <form id="recovery-form">
                <div class="input-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-input" required>
                </div>
                <button type="submit" class="auth-btn btn-primary">Request Password Reset Ticket</button>
            </form>
            <div class="auth-footer"><a href="login.php">Back to Login</a></div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('recovery-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = this.querySelector('.auth-btn');
            btn.textContent = 'Requesting...';
            btn.disabled = true;
            try {
                const formData = new FormData(this);
                // Request a managed ticket instead of sending the email immediately
                formData.append('action', 'request_ticket');

                const res = await fetch('send_reset_link.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    Swal.fire({ icon: 'success', title: 'Request Submitted', text: data.message });
                } else {
                    throw new Error(data.message || 'Request failed.');
                }
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Request Failed', text: error.message });
            } finally {
                btn.textContent = 'Request Password Reset Ticket';
                btn.disabled = false;
            }
        });
    </script>
</body>

</html>