<?php
header('Content-Type: text/html; charset=utf-8');
require_once '../config/db.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$message = '';
$error = '';


if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {

        $stmt = $pdo->prepare("SELECT image_path FROM posts WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $post = $stmt->fetch();
        

        if ($post && $post['image_path']) {
            $image_path = __DIR__ . '/../' . $post['image_path'];
            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }
        

        $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        
        $message = "Пост успешно удален!";
    } catch (PDOException $e) {
        $error = "Ошибка при удалении: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $post_id = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;
    
    if (empty($title) || empty($content)) {
        $error = "Заполните все поля!";
    } else {
       
        $imagePath = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/';
            
            
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            
            $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $fileName = time() . '_' . uniqid() . '.' . $extension;
            $targetPath = $uploadDir . $fileName;
            
            
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $fileType = $_FILES['image']['type'];
            
            if (!in_array($fileType, $allowedTypes)) {
                $error = "Можно загружать только изображения (JPEG, PNG, GIF, WEBP)";
            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) { 
                $error = "Файл слишком большой. Максимальный размер - 5MB";
            } elseif (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                $imagePath = 'uploads/' . $fileName;
            } else {
                $error = "Ошибка при загрузке файла";
            }
        }
        
        if (empty($error)) {
            try {
                if (isset($_POST['action']) && $_POST['action'] === 'edit' && $post_id > 0) {
                    
                    if ($imagePath) {
                        
                        $stmt = $pdo->prepare("UPDATE posts SET title = ?, content = ?, image_path = ? WHERE id = ?");
                        $stmt->execute([$title, $content, $imagePath, $post_id]);
                    } else {
                       
                        $stmt = $pdo->prepare("UPDATE posts SET title = ?, content = ? WHERE id = ?");
                        $stmt->execute([$title, $content, $post_id]);
                    }
                    $message = "Пост успешно обновлен!";
                } else {
                   
                    $stmt = $pdo->prepare("INSERT INTO posts (user_id, title, content, image_path) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$_SESSION['user_id'], $title, $content, $imagePath]);
                    $message = "Пост успешно добавлен!";
                }
            } catch (PDOException $e) {
                $error = "Ошибка базы данных: " . $e->getMessage();
            }
        }
    }
}


$editPost = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editPost = $stmt->fetch();
}

$posts = $pdo->query("
    SELECT posts.*, users.username 
    FROM posts 
    JOIN users ON posts.user_id = users.id 
    ORDER BY posts.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Управление постами</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Arial', sans-serif; padding: 20px; background: #f4f4f4; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        
        h1 { color: #333; margin-bottom: 20px; }
        
        .message { padding: 12px; margin: 10px 0; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        
        .form-container { background: #f8f9fa; padding: 20px; margin: 20px 0; border-radius: 8px; border: 1px solid #dee2e6; }
        .form-container h2 { margin-top: 0; color: #495057; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; color: #495057; }
        .form-group input[type="text"], 
        .form-group textarea { 
            width: 100%; 
            padding: 10px; 
            border: 1px solid #ced4da; 
            border-radius: 4px; 
            font-size: 14px;
        }
        .form-group textarea { min-height: 200px; }
        .form-group input[type="file"] { padding: 10px 0; }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            text-decoration: none;
            color: white;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            transition: opacity 0.2s;
        }
        .btn:hover { opacity: 0.8; }
        .btn-primary { background: #007bff; }
        .btn-success { background: #28a745; }
        .btn-danger { background: #dc3545; }
        .btn-warning { background: #ffc107; color: #212529; }
        .btn-info { background: #17a2b8; }
        .btn-secondary { background: #6c757d; }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        
        th {
            background: #007bff;
            color: white;
            font-weight: normal;
        }
        
        tr:hover { background: #f8f9fa; }
        
        .post-image { max-width: 100px; max-height: 60px; object-fit: cover; border-radius: 4px; }
        .action-buttons { display: flex; gap: 5px; }
        .action-buttons .btn { padding: 5px 10px; font-size: 12px; }
        
        .preview-image {
            max-width: 200px;
            max-height: 150px;
            margin-top: 10px;
            border-radius: 4px;
            border: 1px solid #dee2e6;
        }
        
        .navigation { margin: 20px 0; display: flex; gap: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📝 Управление постами</h1>
        
        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="navigation">
            <a href="posts_full.php" class="btn btn-primary">➕ Новый пост</a>
            <a href="comments.php" class="btn btn-info">💬 Комментарии</a>
            <a href="../index.php" class="btn btn-secondary">🏠 На сайт</a>
            <a href="../logout.php" class="btn btn-danger">🚪 Выйти</a>
        </div>
        
        <div class="form-container">
            <h2><?php echo $editPost ? '✏️ Редактировать пост' : '➕ Добавить новый пост'; ?></h2>
            
            <form method="post" enctype="multipart/form-data">
                <?php if ($editPost): ?>
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="post_id" value="<?php echo $editPost['id']; ?>">
                <?php else: ?>
                    <input type="hidden" name="action" value="add">
                <?php endif; ?>
                
                <div class="form-group">
                    <label>Заголовок:</label>
                    <input type="text" name="title" value="<?php echo $editPost ? htmlspecialchars($editPost['title']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Содержание:</label>
                    <textarea name="content" required><?php echo $editPost ? htmlspecialchars($editPost['content']) : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Изображение:</label>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
                    <?php if ($editPost && $editPost['image_path']): ?>
                        <p>Текущее изображение:</p>
                        <img src="../<?php echo htmlspecialchars($editPost['image_path']); ?>" class="preview-image">
                        <p><small>Оставьте поле пустым, чтобы оставить текущее изображение</small></p>
                    <?php endif; ?>
                </div>
                
                <button type="submit" class="btn btn-success">
                    <?php echo $editPost ? '✏️ Обновить пост' : '➕ Создать пост'; ?>
                </button>
                
                <?php if ($editPost): ?>
                    <a href="posts_full.php" class="btn btn-secondary">Отмена</a>
                <?php endif; ?>
            </form>
        </div>
        
        <h2>📋 Список всех постов</h2>
        
        <?php if (empty($posts)): ?>
            <div style="text-align: center; padding: 40px; background: #f8f9fa; border-radius: 8px;">
                <p style="font-size: 16px; color: #6c757d;">Пока нет ни одного поста. Создайте первый пост!</p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Изображение</th>
                        <th>Заголовок</th>
                        <th>Автор</th>
                        <th>Дата</th>
                        <th>Комментарии</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $post): 
                       
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ?");
                        $stmt->execute([$post['id']]);
                        $commentsCount = $stmt->fetchColumn();
                    ?>
                    <tr>
                        <td>#<?php echo $post['id']; ?></td>
                        <td>
                            <?php if ($post['image_path']): ?>
                                <img src="../<?php echo htmlspecialchars($post['image_path']); ?>" class="post-image">
                            <?php else: ?>
                                <span style="color: #999;">Нет фото</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo htmlspecialchars($post['title']); ?></strong></td>
                        <td><?php echo htmlspecialchars($post['username']); ?></td>
                        <td><?php echo date('d.m.Y H:i', strtotime($post['created_at'])); ?></td>
                        <td style="text-align: center;"><?php echo $commentsCount; ?></td>
                        <td class="action-buttons">
                            <a href="?edit=<?php echo $post['id']; ?>" class="btn btn-warning">✏️</a>
                            <a href="?delete=<?php echo $post['id']; ?>" class="btn btn-danger" onclick="return confirm('Удалить пост «<?php echo htmlspecialchars($post['title']); ?>»? Это действие нельзя отменить!')">🗑️</a>
                            <a href="../post.php?id=<?php echo $post['id']; ?>" class="btn btn-info" target="_blank">👁️</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        

        <div style="margin-top: 20px; padding: 15px; background: #e9ecef; border-radius: 4px; font-size: 14px; color: #495057;">
            <strong>ℹ️ Информация:</strong> Всего постов: <?php echo count($posts); ?> | 
            Загруженные изображения сохраняются в папку /uploads/ | 
            Максимальный размер файла: 5MB | Поддерживаемые форматы: JPEG, PNG, GIF, WEBP
        </div>
    </div>
</body>
</html>