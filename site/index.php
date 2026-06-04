<?php
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = 'Пожалуйста, заполните все поля';
    } else {
        $db = new Database();
        $result = $db->loginUser($email, $password);
        
        if ($result['success']) {
    $_SESSION['user_id'] = $result['user']['id'];
    $_SESSION['username'] = $result['user']['email'];
    $_SESSION['full_name'] = $result['user']['full_name'] ?? $result['user']['email'];
    header("Location: dashboard.php");
    exit();
}
            $error = $result['error'] ?? 'Неверный email или пароль';
        }
    }

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в систему - ZTask</title>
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
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Email</label>
                    <input type="email" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn btn-block">Войти</button>
            </form>
            
            <div class="auth-link">
                Нет аккаунта? <a href="register.php">Зарегистрироваться</a>
            </div>
        </div>
    </div>

    <script src="js/script.js"></script>
</body>
</html>