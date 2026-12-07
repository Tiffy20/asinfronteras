<?php
session_start();
if(isset($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true){
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Panel IA Amigos sin Fronteras</title>
    <!-- Fonts & CSS -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="login-page">

    <div class="login-card text-center">
        <img src="../images/logo-amigos-sin-fronteras.png" alt="Amigos sin Fronteras" class="img-fluid mb-4" style="max-height: 80px; object-fit: contain;">
        <h2 class="mb-2">Admin Panel IA</h2>
        <p class="text-muted mb-4">Amigos sin Fronteras</p>
        
        <div id="loginError" class="alert alert-danger d-none" style="font-size: 0.9rem;"></div>

        <form id="loginForm" onsubmit="doLogin(event)">
            <div class="form-floating mb-3">
                <input type="email" class="form-control" id="emailInput" placeholder="name@example.com" required>
                <label for="emailInput"><i class="fa-solid fa-envelope me-2"></i>Correo electrónico</label>
            </div>
            <div class="form-floating mb-4 position-relative">
                <input type="password" class="form-control" id="passwordInput" placeholder="Password" required style="padding-right: 50px;">
                <label for="passwordInput"><i class="fa-solid fa-lock me-2"></i>Contraseña</label>
                <button type="button" id="togglePassword" class="btn position-absolute end-0 top-50 translate-middle-y border-0" style="z-index: 10; padding: 0 15px; color: #6c757d;">
                    <i class="fa-solid fa-eye" id="eyeIcon"></i>
                </button>
            </div>
            <button class="btn btn-primary w-100 py-2" type="submit" style="font-weight: 600;">Entrar al Panel</button>
        </form>
    </div>

    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('passwordInput');
            const eyeIcon = document.getElementById('eyeIcon');
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            if (type === 'password') {
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            } else {
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            }
        });

        async function doLogin(e) {
            e.preventDefault();
            const email = document.getElementById('emailInput').value;
            const password = document.getElementById('passwordInput').value;
            const errorDiv = document.getElementById('loginError');
            
            try {
                const res = await fetch('api/login.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({email, password})
                });
                const data = await res.json();
                
                if (data.success) {
                    window.location.href = 'dashboard.php';
                } else {
                    errorDiv.textContent = data.message;
                    errorDiv.classList.remove('d-none');
                }
            } catch (err) {
                errorDiv.textContent = "Error de conexión.";
                errorDiv.classList.remove('d-none');
            }
        }
    </script>
</body>
</html>
