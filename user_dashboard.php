<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/auth.php';
require_once 'includes/db.php';

// Redirect admins/librarians to their dashboard
if (isset($_SESSION['user_role']) && ($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'librarian')) {
    header('Location: dashboard.php');
    exit();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get member details
$stmt = $pdo->prepare("SELECT * FROM members WHERE email = ?");
$stmt->execute([$_SESSION['username']]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    // If no member found with this email, log out the user
    session_destroy();
    header('Location: login.php');
    exit();
}

// Get member's current loans
$stmt = $pdo->prepare("
    SELECT l.*, b.title, b.author, b.isbn
    FROM loans l
    JOIN books b ON l.book_id = b.id
    WHERE l.member_id = ? AND (l.status = 'borrowed' OR l.status = 'overdue')
    ORDER BY l.due_date
");
$stmt->execute([$member['id']]);
$current_loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get member's loan history
$stmt = $pdo->prepare("
    SELECT l.*, b.title, b.author, b.isbn
    FROM loans l
    JOIN books b ON l.book_id = b.id
    WHERE l.member_id = ? AND l.status = 'returned'
    ORDER BY l.return_date DESC
    LIMIT 10
");
$stmt->execute([$member['id']]);
$loan_history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available books
$available_books = $pdo->query("
    SELECT * FROM books 
    WHERE available_copies > 0 
    ORDER BY title 
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'includes/header.php'; ?>

<div class="row">
    <div class="col-md-3">
        <!-- User Sidebar -->
        <div class="card">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-user-circle fa-4x text-primary"></i>
                </div>
                <h5><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></h5>
                <p class="text-muted">Member ID: <?php echo htmlspecialchars($member['member_id']); ?></p>
                <p class="text-muted"><?php echo htmlspecialchars($member['email']); ?></p>
                <p class="text-muted">Member since: <?php echo date('M Y', strtotime($member['membership_date'])); ?></p>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card mt-3">
            <div class="card-header bg-primary text-white">
                <h6 class="mb-0">Quick Actions</h6>
            </div>
            <div class="card-body">
                <a href="catalog.php" class="btn btn-outline-primary w-100 mb-2">Browse Catalog</a>
                <a href="search.php" class="btn btn-outline-primary w-100">Search Books</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-9">
        <h2>My Library Dashboard</h2>
        
        <!-- Current Loans -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Current Loans</h5>
            </div>
            <div class="card-body">
                <?php if (count($current_loans) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Borrowed Date</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($current_loans as $loan): 
                                    $is_overdue = strtotime($loan['due_date']) < time();
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($loan['title']); ?></strong><br>
                                        <small class="text-muted">by <?php echo htmlspecialchars($loan['author']); ?></small>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($loan['loan_date'])); ?></td>
                                    <td>
                                        <?php echo date('M j, Y', strtotime($loan['due_date'])); ?>
                                        <?php if ($is_overdue): ?>
                                            <span class="badge bg-danger">Overdue</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $loan['status'] === 'borrowed' ? 'warning' : 'danger'; ?>">
                                            <?php echo ucfirst($loan['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center">You don't have any active loans.</p>
                    <div class="text-center">
                        <a href="catalog.php" class="btn btn-primary">Browse Books</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Recommended Books -->
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">Available Books</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($available_books as $book): ?>
                    <div class="col-md-4 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <h6 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h6>
                                <p class="card-text text-muted small">by <?php echo htmlspecialchars($book['author']); ?></p>
                                <p class="card-text small">
                                    <span class="badge bg-success"><?php echo $book['available_copies']; ?> available</span>
                                </p>
                            </div>
                            <div class="card-footer">
                                <a href="book_details.php?id=<?php echo $book['id']; ?>" class="btn btn-sm btn-outline-primary w-100">View Details</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="text-center mt-3">
                    <a href="catalog.php" class="btn btn-primary">View All Books</a>
                </div>
            </div>
        </div>
        
        <!-- Loan History -->
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0">Recent History</h5>
            </div>
            <div class="card-body">
                <?php if (count($loan_history) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Borrowed Date</th>
                                    <th>Returned Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($loan_history as $loan): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($loan['title']); ?></strong><br>
                                        <small class="text-muted">by <?php echo htmlspecialchars($loan['author']); ?></small>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($loan['loan_date'])); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($loan['return_date'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center">No recent history.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>