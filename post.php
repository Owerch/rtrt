<?php
require_once 'config/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Неверный ID поста.');
}
$post_id = (int)$_GET['id'];

// Получаем пост
$stmt = $pdo->prepare("
    SELECT posts.*, users.username 
    FROM posts 
    JOIN users ON posts.user_id = users.id 
    WHERE posts.id = ?
");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post) {
    die('Пост не найден.');
}

// Получаем комментарии
$stmtComments = $pdo->prepare("
    SELECT comments.*, users.username 
    FROM comments 
    JOIN users ON comments.user_id = users.id 
    WHERE comments.post_id = ? 
    ORDER BY comments.created_at DESC
");
$stmtComments->execute([$post_id]);
$comments = $stmtComments->fetchAll();

include 'includes/header.php';
?>

<article style="background: #fff; padding: 20px; border-radius: 5px;">
    <h1><?php echo htmlspecialchars($post['title']); ?></h1>
    <p><small>Автор: <?php echo htmlspecialchars($post['username']); ?> | Опубликовано: <?php echo date('d.m.Y H:i', strtotime($post['created_at'])); ?></small></p>
    <?php if ($post['image_path']): ?>
        <img src="<?php echo htmlspecialchars($post['image_path']); ?>" alt="Изображение" style="max-width: 100%; margin: 20px 0;">
    <?php endif; ?>
    <div style="line-height: 1.8;">
        <?php echo nl2br(htmlspecialchars($post['content'])); ?>
    </div>

    <!-- Кнопка лайка (просто для демонстрации JS) -->
    <button id="like-btn" data-post-id="<?php echo $post['id']; ?>" style="margin-top: 20px; padding: 10px 20px; background: #007bff; color: #fff; border: none; border-radius: 5px; cursor: pointer;">
        ❤️ Лайк (<span id="like-count">0</span>)
    </button>
</article>

<hr>

<h3>Комментарии</h3>
<div id="comments-list">
    <?php if (empty($comments)): ?>
        <p>Пока нет комментариев. Будьте первым!</p>
    <?php else: ?>
        <?php foreach ($comments as $comment): ?>
            <div style="border-bottom: 1px solid #eee; padding: 10px 0;" data-comment-id="<?php echo $comment['id']; ?>">
                <p><strong><?php echo htmlspecialchars($comment['username']); ?></strong> <small>(<?php echo date('d.m.Y H:i', strtotime($comment['created_at'])); ?>)</small></p>
                <p><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php if (isset($_SESSION['user_id'])): ?>
    <h4>Оставить комментарий</h4>
    <form id="comment-form">
        <textarea name="comment" id="comment-text" rows="4" style="width: 100%; padding: 10px;" required></textarea><br>
        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
        <button type="submit" style="margin-top: 10px; padding: 10px 20px;">Отправить</button>
    </form>
<?php else: ?>
    <p><a href="login.php">Войдите</a>, чтобы оставить комментарий.</p>
<?php endif; ?>

<script>
    // AJAX для комментариев
    const form = document.getElementById('comment-form');
    if (form) {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const commentText = document.getElementById('comment-text').value;
            const postId = form.querySelector('input[name="post_id"]').value;

            const response = await fetch('add_comment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ comment: commentText, post_id: postId })
            });

            const result = await response.json();
            if (result.success) {
                // Добавляем новый комментарий в список
                const commentsList = document.getElementById('comments-list');
                const newComment = document.createElement('div');
                newComment.style.borderBottom = '1px solid #eee';
                newComment.style.padding = '10px 0';
                newComment.innerHTML = `
                    <p><strong><?php echo $_SESSION['username'] ?? 'Вы'; ?></strong> <small>(только что)</small></p>
                    <p>${result.comment}</p>
                `;
                commentsList.prepend(newComment); // или append, как хочешь
                document.getElementById('comment-text').value = '';
            } else {
                alert('Ошибка: ' + result.error);
            }
        });
    }

    // Лайк (просто пример счётчика на фронте)
    document.getElementById('like-btn')?.addEventListener('click', function() {
        const countSpan = document.getElementById('like-count');
        let count = parseInt(countSpan.textContent);
        countSpan.textContent = count + 1;
        // Здесь можно отправить fetch на сервер для сохранения лайка, но пока просто демо
    });
</script>

<?php include 'includes/footer.php'; ?>