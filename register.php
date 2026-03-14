<?php
require_once 'config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

   
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Все поля обязательны для заполнения.';
    } elseif ($password !== $confirm) {
        $error = 'Пароли не совпадают.';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен быть не менее 6 символов.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Неверный формат email.';
    } else {
        
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $error = 'Пользователь с таким именем или email уже существует.';
        } else {
            
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            if ($stmt->execute([$username, $email, $hashed])) {
                $success = 'Регистрация прошла успешно! Теперь вы можете <a href="login.php">войти</a>.';
            } else {
                $error = 'Ошибка при регистрации. Попробуйте позже.';
            }
        }
    }
}

include 'includes/header.php';
?>

<h2>Регистрация</h2>
<?php if ($error): ?><p style="color: red;"><?php echo $error; ?></p><?php endif; ?>
<?php if ($success): ?><p style="color: green;"><?php echo $success; ?></p><?php endif; ?>

<form method="post" action="">
    <p>
        <label>Имя пользователя:<br>
            <input type="text" name="username" required>
        </label>
    </p>
    <p>
        <label>Email:<br>
            <input type="email" name="email" required>
        </label>
    </p>
    <p>
        <label>Пароль:<br>
            <input type="password" name="password" required>
        </label>
    </p>
    <p>
        <label>Подтверждение пароля:<br>
            <input type="password" name="confirm_password" required>
        </label>
    </p>
    <p>
        <button type="submit">Зарегистрироваться</button>
    </p>
</form>
