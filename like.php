<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Необходимо авторизоваться']);
    exit;
}

$type = isset($_POST['type']) ? $_POST['type'] : '';
$item_id = isset($_POST['item_id']) ? (int)$_POST['item_id'] : 0;

if (!in_array($type, ['post', 'comment']) || !$item_id) {
    echo json_encode(['success' => false, 'error' => 'Неверные параметры']);
    exit;
}

try {
    $table = ($type === 'post') ? 'post_likes' : 'comment_likes';
    $id_field = ($type === 'post') ? 'post_id' : 'comment_id';
    

    $stmt = $pdo->prepare("SELECT id FROM $table WHERE $id_field = ? AND user_id = ?");
    $stmt->execute([$item_id, $_SESSION['user_id']]);
    $exists = $stmt->fetch();
    
    if ($exists) {

        $stmt = $pdo->prepare("DELETE FROM $table WHERE $id_field = ? AND user_id = ?");
        $stmt->execute([$item_id, $_SESSION['user_id']]);
        $action = 'unliked';
    } else {

        $stmt = $pdo->prepare("INSERT INTO $table ($id_field, user_id) VALUES (?, ?)");
        $stmt->execute([$item_id, $_SESSION['user_id']]);
        $action = 'liked';
    }
    

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE $id_field = ?");
    $stmt->execute([$item_id]);
    $count = $stmt->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'action' => $action,
        'count' => $count
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Ошибка базы данных']);
}
?>