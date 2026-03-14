<?php
require_once '../config/db.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$stmt = $pdo->query("
    SELECT 
        comments.*,
        users.username,
        posts.title as post_title,
        posts.id as post_id
    FROM comments 
    JOIN users ON comments.user_id = users.id 
    JOIN posts ON comments.post_id = posts.id 
    ORDER BY comments.created_at DESC
");
$comments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Управление комментариями</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f0f2f5;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h1 {
            color: #1a1a1a;
            margin-bottom: 30px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #1877f2;
            color: white;
            padding: 12px;
            text-align: left;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #e4e6eb;
        }
        tr:hover {
            background: #f8f9fa;
        }
        .comment-text {
            max-width: 400px;
        }
        .btn {
            display: inline-block;
            padding: 6px 12px;
            text-decoration: none;
            border-radius: 5px;
            font-size: 14px;
            margin: 0 5px;
            border: none;
            cursor: pointer;
        }
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .btn-primary {
            background: #1877f2;
            color: white;
        }
        .btn-primary:hover {
            background: #166fe5;
        }
        .nav {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        .nav a {
            padding: 8px 16px;
            background: #1877f2;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        .nav a:hover {
            background: #166fe5;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="posts_full.php">📝 Управление постами</a>
            <a href="../index.php">🏠 На сайт</a>
            <a href="../logout.php">🚪 Выйти</a>
        </div>
        
        <h1>💬 Управление комментариями</h1>
        
        <?php if (empty($comments)): ?>
            <p style="text-align: center; color: #666; padding: 40px;">Комментариев пока нет</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Автор</th>
                        <th>Комментарий</th>
                        <th>Пост</th>
                        <th>Дата</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($comments as $comment): ?>
                    <tr>
                        <td>#<?php echo $comment['id']; ?></td>
                        <td><?php echo htmlspecialchars($comment['username']); ?></td>
                        <td class="comment-text">
                            <?php echo nl2br(htmlspecialchars(substr($comment['comment'], 0, 100))); ?>
                            <?php if (strlen($comment['comment']) > 100): ?>...<?php endif; ?>
                        </td>
                        <td>
                            <a href="../post.php?id=<?php echo $comment['post_id']; ?>" target="_blank">
                                <?php echo htmlspecialchars(substr($comment['post_title'], 0, 30)); ?>...
                            </a>
                        </td>
                        <td><?php echo date('d.m.Y H:i', strtotime($comment['created_at'])); ?></td>
                        <td>
                            <a href="delete_comment.php?id=<?php echo $comment['id']; ?>" 
                               class="btn btn-danger"
                               onclick="return confirm('Удалить этот комментарий?')">
                                🗑️ Удалить
                            </a>
                            <a href="../post.php?id=<?php echo $comment['post_id']; ?>#comment-<?php echo $comment['id']; ?>" 
                               class="btn btn-primary"
                               target="_blank">
                                👁️ Просмотр
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>