<?php
session_start();

if (!empty($_SESSION['login'])) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход в систему</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .login-container { max-width: 400px; margin: 100px auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .login-container h1 { text-align: center; color: #2d6a4f; margin-bottom: 30px; }
        .nav-links { text-align: center; margin-top: 20px; display: flex; gap: 15px; justify-content: center; }
        .btn-vacancies { background: #2d6a4f; color: white; padding: 8px 20px; border-radius: 30px; text-decoration: none; font-weight: 600; font-size: 14px; }
        .btn-vacancies:hover { background: #1b4d3e; }
        .back-link { color: #40916c; text-decoration: none; }
        .error-block { background: #ffe6e6; color: #c1121f; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="login-container">
        <h1>Вход для редактирования</h1>
        <div id="errorMsg"></div>
        
        <form id="loginForm">
            <div class="form-group">
                <label>Логин</label>
                <input type="text" name="login" id="login" required>
            </div>
            <div class="form-group">
                <label>Пароль</label>
                <input type="password" name="pass" id="pass" required>
            </div>
            <button type="submit" id="submitBtn">Войти</button>
        </form>
        
        <div class="nav-links">
            <a href="vacancies.php" class="btn-vacancies">Вакансии</a>
            <a href="index.php" class="back-link">Вернуться к форме</a>
        </div>
    </div>
    
    <script>
        document.getElementById('loginForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const submitBtn = document.getElementById('submitBtn');
            const errorDiv = document.getElementById('errorMsg');
            const login = document.getElementById('login').value;
            const pass = document.getElementById('pass').value;
            
            submitBtn.disabled = true;
            submitBtn.textContent = 'Вход...';
            errorDiv.innerHTML = '';
            
            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'login', login: login, pass: pass })
                });
                const result = await response.json();
                
                if (result.success) {
                    window.location.href = 'index.php';
                } else {
                    errorDiv.innerHTML = '<div class="error-block">' + (result.error || 'Неверный логин или пароль') + '</div>';
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Войти';
                }
            } catch (error) {
                errorDiv.innerHTML = '<div class="error-block">Ошибка соединения. Попробуйте позже.</div>';
                submitBtn.disabled = false;
                submitBtn.textContent = 'Войти';
            }
        });
    </script>
</body>
</html>
