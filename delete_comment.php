<?php

require_once '../config/db.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $comment_id = (int)$_GET['id'];
    
    try {

        $stmt = $pdo->prepare("SELECT post_id FROM comments WHERE id = ?");
        $stmt->execute([$comment_id]);
        $comment = $stmt->fetch();
        
        if ($comment) {
            $post_id = $comment['post_id'];
            

            $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
            $stmt->execute([$comment_id]);
            

            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                echo json_encode(['success' => true]);
                exit;
            }
            
            header('Location: ../post.php?id=' . $post_id);
            exit;
        }
    } catch (PDOException $e) {

        error_log("Ошибка удаления комментария: " . $e->getMessage());
    }
}


header('Location: ../admin/comments.php');
exit;
?>
?>