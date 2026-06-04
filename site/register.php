<?php
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Пожалуйста, заполните все обязательные поля';
    } elseif ($password !== $confirm_password) {
        $error = 'Пароли не совпадают';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен содержать минимум 6 символов';
    } else {
        $db = new Database();
        $result = $db->createUser($email, $password, $username);
        
        if ($result['success']) {
            // Автоматический вход после успешной регистрации
            $loginResult = $db->loginUser($email, $password);
            
            if ($loginResult['success']) {
                $_SESSION['user_id'] = $loginResult['user']['id'];
                $_SESSION['username'] = $loginResult['user']['email'];
                $_SESSION['full_name'] = $loginResult['user']['full_name'] ?? $username;
                
                header("Location: dashboard.php");
                exit();
            } else {
                // Если автоматический вход не удался, перенаправляем на страницу входа
                header("Location: index.php?registered=1");
                exit();
            }
        } else {
            $error = $result['error'] ?? 'Ошибка регистрации';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - ZTask</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div style="position: absolute; top: 20px; right: 20px; z-index: 100;">
        <button class="theme-toggle" onclick="toggleTheme()" id="themeToggle">🌙 Темная</button>
    </div>

    <div class="auth-container">
        <div class="auth-box">
            <h2>⚡ ZTask</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="registerForm" onsubmit="return validateRegistrationForm()">
                <div class="form-group">
                    <label for="username">Имя пользователя *</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Пароль * (мин. 6 символов)</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Подтверждение пароля *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <button type="submit" class="btn btn-block">Зарегистрироваться</button>
            </form>
            
            <div class="auth-link">
                Уже есть аккаунт? <a href="index.php">Войти</a>
            </div>
        </div>
    </div>

    <script src="js/script.js"></script>
</body>
</html>