<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/auth.php';
require_once 'includes/db.php';

checkUserRole(['admin', 'librarian']);

if (isset($_GET['id'])) {
    $member_id = $_GET['id'];
    
    // Get loan statistics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_loans,
            SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) as current_loans,
            SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_items,
            SUM(fine_amount) as total_fines
        FROM loans 
        WHERE member_id = ?
    ");
    $stmt->execute([$member_id]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode($stats);
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Member ID required']);
}
?>