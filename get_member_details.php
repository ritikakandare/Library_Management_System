<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/auth.php';
require_once 'includes/db.php';

checkUserRole('admin','librarian');

if (isset($_GET['id'])) {
    $member_id = $_GET['id'];
    
    $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->execute([$member_id]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($member) {
        header('Content-Type: application/json');
        echo json_encode($member);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Member not found']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Member ID required']);
}
?>