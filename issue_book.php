<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/auth.php';
require_once 'includes/db.php';

checkUserRole('admin','librarian');

// Initialize variables
$error = '';
$success = '';

// Fetch all active members
$members = $pdo->query("SELECT * FROM members WHERE status = 'active' ORDER BY first_name, last_name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch all available books
$books = $pdo->query("SELECT * FROM books WHERE available_copies > 0 ORDER BY title")->fetchAll(PDO::FETCH_ASSOC);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $book_id = $_POST['book_id'];
    $member_id = $_POST['member_id'];
    $due_date = $_POST['due_date'];
    
    // Validate inputs
    if (empty($book_id) || empty($member_id) || empty($due_date)) {
        $error = "All fields are required.";
    } else {
        try {
            // Check if book is still available
            $stmt = $pdo->prepare("SELECT available_copies FROM books WHERE id = ?");
            $stmt->execute([$book_id]);
            $book = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($book && $book['available_copies'] > 0) {
                // Start transaction
                $pdo->beginTransaction();
                
                // Create loan record
                $stmt = $pdo->prepare("INSERT INTO loans (book_id, member_id, loan_date, due_date, status) 
                                      VALUES (?, ?, CURDATE(), ?, 'borrowed')");
                $stmt->execute([$book_id, $member_id, $due_date]);
                
                // Update book available copies
                $stmt = $pdo->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = ?");
                $stmt->execute([$book_id]);
                
                // Commit transaction
                $pdo->commit();
                
                $success = "Book issued successfully!";
            } else {
                $error = "The selected book is no longer available.";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error issuing book: " . $e->getMessage();
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="row">
    <div class="col-md-3">
        <?php include 'includes/sidebar.php'; ?>
    </div>
    <div class="col-md-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Issue Book</h2>
            <a href="transactions.php" class="btn btn-outline-primary">
                <i class="fas fa-list"></i> View Transactions
            </a>
        </div>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Issue Book to Member</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="issue_book.php">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="member_id" class="form-label">Select Member</label>
                                <select class="form-select" id="member_id" name="member_id" required>
                                    <option value="">Select a member</option>
                                    <?php foreach ($members as $member): ?>
                                        <option value="<?php echo $member['id']; ?>">
                                            <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name'] . ' (' . $member['member_id'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="book_id" class="form-label">Select Book</label>
                                <select class="form-select" id="book_id" name="book_id" required>
                                    <option value="">Select a book</option>
                                    <?php foreach ($books as $book): ?>
                                        <option value="<?php echo $book['id']; ?>">
                                            <?php echo htmlspecialchars($book['title'] . ' by ' . $book['author'] . ' (' . $book['available_copies'] . ' available)'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="due_date" class="form-label">Due Date</label>
                                <input type="date" class="form-control" id="due_date" name="due_date" 
                                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" 
                                       max="<?php echo date('Y-m-d', strtotime('+30 days')); ?>" 
                                       value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" required>
                                <small class="form-text text-muted">Default loan period is 14 days</small>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Issue Book</button>
                </form>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <div class="row mt-4">
            <div class="col-md-4">
                <div class="card text-white bg-info">
                    <div class="card-body">
                        <h5 class="card-title">Active Members</h5>
                        <h2 class="mb-0"><?php echo count($members); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h5 class="card-title">Available Books</h5>
                        <h2 class="mb-0"><?php echo count($books); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-warning">
                    <div class="card-body">
                        <h5 class="card-title">Active Loans</h5>
                        <?php
                        $active_loans = $pdo->query("SELECT COUNT(*) as count FROM loans WHERE status = 'borrowed'")->fetch(PDO::FETCH_ASSOC);
                        ?>
                        <h2 class="mb-0"><?php echo $active_loans['count']; ?></h2>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Set default due date to 14 days from now
    const today = new Date();
    const dueDate = new Date();
    dueDate.setDate(today.getDate() + 14);
    
    document.getElementById('due_date').value = dueDate.toISOString().split('T')[0];
});
</script>