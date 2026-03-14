<?php
require_once 'config/db.php';


$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 5;
$offset = ($page - 1) * $limit;


$totalStmt = $pdo->query("SELECT COUNT(*) FROM posts");
$totalPosts = $totalStmt->fetchColumn();
$totalPages = ceil($totalPosts / $limit);


$stmt = $pdo->prepare("
    SELECT posts.*, users.username 
    FROM posts 
    JOIN users ON posts.user_id = users.id 
    ORDER BY posts.created_at DESC 
    LIMIT :limit OFFSET :offset
");
$stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

include 'includes/header.php';
?>

<h1>Последние статьи</h1>

<?php if (empty($posts)): ?>
    <p>Пока нет ни одной статьи.</p>
<?php else: ?>
    <?php foreach ($posts as $post): ?>
        <div style="border: 1px solid #ccc; padding: 15px; margin-bottom: 20px; background: #fff; border-radius: 5px;">
            <h2><a href="post.php?id=<?php echo $post['id']; ?>"><?php echo htmlspecialchars($post['title']); ?></a></h2>
            <?php if ($post['image_path']): ?>
                <img src="<?php echo htmlspecialchars($post['image_path']); ?>" alt="Превью" style="max-width: 100%; height: auto; max-height: 200px; object-fit: cover;">
            <?php endif; ?>
            <p><?php echo nl2br(htmlspecialchars(substr($post['content'], 0, 200))); ?>...</p>
            <p>
                <small>
                    Автор: <?php echo htmlspecialchars($post['username']); ?> | 
                    Дата: <?php echo date('d.m.Y H:i', strtotime($post['created_at'])); ?>
                </small>
            </p>
        </div>
    <?php endforeach; ?>

    
    <div style="margin-top: 20px;">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>">« Предыдущая</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i == $page): ?>
                <strong><?php echo $i; ?></strong>
            <?php else: ?>
                <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
            <a href="?page=<?php echo $page + 1; ?>">Следующая »</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>