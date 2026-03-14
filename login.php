<?php

ob_start();


header('Content-Type: text/html; charset=utf-8');

require_once 'config/db.php';


if (isset($_SESSION['user_id'])) {
    ob_end_clean(); 
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login']);
    $password = $_POST['password'];

    if (empty($login) || empty($password)) {
        $error = 'Заполните все поля.';
    } else {
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            
            ob_end_clean();
            header('Location: index.php');
            exit;
        } else {
            $error = 'Неверный логин/email или пароль.';
        }
    }
}
include 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в блог</title>
<style>
        
        .bot {
            width: 120px;
            height: 30px;
            margin:5px;
        }
                .login-box {
            font-family: Arial, sans-serif;
            background: #f0f0f0;
            min-height: 100vh;
        }
        .leo {
            border-width: 1.5px; 
            height: 25px;

        }
        .dop {
            margin:5px;
        }
</style>
</head>
<body>
    <div class="login-box">
        <h1>🔐 Добро пожаловать</h1>
        <div class="dop" class="subtitle">Войдите, чтобы комментировать и ставить лайки</div>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="post" action="">
            <div class="dop" class="form-group">
                <label>Email или имя пользователя:</label>
                <br>
                <input class='leo' type="text" 
                       name="login" 
                       value="<?php echo isset($_POST['login']) ? htmlspecialchars($_POST['login']) : ''; ?>" 
                       required 
                       autofocus
                       placeholder="Введите email или логин">
            </div>
            
            <div class="dop" class="form-group">
                <label>Пароль:</label>
                <br>
                <input class='leo' type="password" 
                       name="password" 
                       required 
                       placeholder="Введите пароль">
            </div>
            
            <button class="dop" type="submit" class='bot'>Войти</button>
        </form>
        
        <div  class="links">
            <a href="register.php">Регистрация</a>
            
            <span class="divider">|</span>
            <a href="#">Забыли пароль?</a>
        </div>
        
        <a href="index.php" class="back-link"><button  class='bot'>Вернуться на главную</button></a>
    </div>

</body>
</html>

<?php 
include 'includes/footer.php'; ?>
