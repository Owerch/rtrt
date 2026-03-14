<?php

$is_logged = isset($_SESSION['user_id']);
$is_admin = ($is_logged && isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мой Блог</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Arial', sans-serif; line-height: 1.6; background: #f4f4f4; }
        .container { max-width: 1100px; margin: 0 auto; padding: 0 20px; }
        header { background: #333; color: #fff; padding: 1rem 0; }
        header .container { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        header a { color: #fff; text-decoration: none; margin-left: 20px; }
        .logo { font-size: 1.5rem; font-weight: bold; }
        nav a:hover { text-decoration: underline; }
        .menu { display: flex; flex-wrap: wrap; }
        .menu-toggle { display: none; flex-direction: column; cursor: pointer; }
        .menu-toggle span { width: 25px; height: 3px; background: #fff; margin: 3px 0; }
        main { min-height: 70vh; padding: 2rem 0; }
        footer { background: #333; color: #fff; text-align: center; padding: 1rem 0; margin-top: 2rem; }

        
        @media (max-width: 768px) {
            .menu-toggle { display: flex; }
            nav .menu { display: none; width: 100%; flex-direction: column; text-align: center; margin-top: 1rem; }
            nav .menu.active { display: flex; }
            nav a { margin: 10px 0; }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <a href="index.php" class="logo">Мой Блог</a>
            <nav>
                <div class="menu-toggle" id="menu-toggle">
                    <span></span><span></span><span></span>
                </div>
                <div class="menu" id="menu">
                    <a href="index.php">Главная</a>
                    <?php if ($is_logged): ?>
                        <a href="logout.php">Выйти</a>
                        <?php if ($is_admin): ?>
                            <a href="admin/posts_full.php">Админка</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="login.php">Войти</a>
                        <a href="register.php">Регистрация</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>
    <main>
        <div class="container">
            <script>
                
                document.getElementById('menu-toggle')?.addEventListener('click', function() {
                    document.getElementById('menu').classList.toggle('active');
                });
            </script>