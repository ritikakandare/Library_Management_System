<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/auth.php';
require_once 'includes/db.php';

// Allow both admin and librarian roles
checkUserRole(['admin', 'librarian']);

// Set default date range (current month)
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// Get report data
// 1. Popular books
$popular_books = $pdo->prepare("
    SELECT b.title, b.author, b.isbn, COUNT(l.id) as loan_count
    FROM loans l
    JOIN books b ON l.book_id = b.id
    WHERE l.loan_date BETWEEN ? AND ?
    GROUP BY l.book_id
    ORDER BY loan_count DESC
    LIMIT 10
");
$popular_books->execute([$start_date, $end_date]);
$popular_books = $popular_books->fetchAll(PDO::FETCH_ASSOC);

// 2. Active members
$active_members = $pdo->prepare("
    SELECT m.first_name, m.last_name, m.member_id, COUNT(l.id) as loan_count
    FROM loans l
    JOIN members m ON l.member_id = m.id
    WHERE l.loan_date BETWEEN ? AND ?
    GROUP BY l.member_id
    ORDER BY loan_count DESC
    LIMIT 10
");
$active_members->execute([$start_date, $end_date]);
$active_members = $active_members->fetchAll(PDO::FETCH_ASSOC);

// 3. Overdue books
$overdue_books = $pdo->prepare("
    SELECT l.*, b.title, b.isbn, m.first_name, m.last_name, m.member_id,
           DATEDIFF(CURDATE(), l.due_date) as days_overdue
    FROM loans l
    JOIN books b ON l.book_id = b.id
    JOIN members m ON l.member_id = m.id
    WHERE l.status = 'borrowed' AND l.due_date < CURDATE()
    ORDER BY l.due_date
");
$overdue_books->execute();
$overdue_books = $overdue_books->fetchAll(PDO::FETCH_ASSOC);

// 4. Financial report (fines collected)
$fines_report = $pdo->prepare("
    SELECT DATE(l.return_date) as return_date, SUM(l.fine_amount) as daily_fines
    FROM loans l
    WHERE l.return_date BETWEEN ? AND ? AND l.fine_amount > 0
    GROUP BY DATE(l.return_date)
    ORDER BY l.return_date
");
$fines_report->execute([$start_date, $end_date]);
$fines_report = $fines_report->fetchAll(PDO::FETCH_ASSOC);

// Calculate total fines
$total_fines = 0;
foreach ($fines_report as $fine) {
    $total_fines += $fine['daily_fines'];
}

// 5. Monthly loan statistics
$monthly_stats = $pdo->prepare("
    SELECT 
        COUNT(*) as total_loans,
        SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) as borrowed_count,
        SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as returned_count,
        SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_count,
        SUM(fine_amount) as total_fines
    FROM loans 
    WHERE loan_date BETWEEN ? AND ?
");
$monthly_stats->execute([$start_date, $end_date]);
$monthly_stats = $monthly_stats->fetch(PDO::FETCH_ASSOC);
?>

<?php include 'includes/header.php'; ?>

<div class="row">
    <div class="col-md-3">
        <?php include 'includes/sidebar.php'; ?>
    </div>
    <div class="col-md-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Library Reports</h2>
        </div>
        
        <!-- Date Filter -->
        <div class="card mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0">Report Period</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" 
                               value="<?php echo $start_date; ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" 
                               value="<?php echo $end_date; ?>">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">Generate Report</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Summary Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <h5 class="card-title">Total Loans</h5>
                        <h2 class="mb-0"><?php echo $monthly_stats['total_loans']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-warning">
                    <div class="card-body">
                        <h5 class="card-title">Active Loans</h5>
                        <h2 class="mb-0"><?php echo $monthly_stats['borrowed_count']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h5 class="card-title">Returned</h5>
                        <h2 class="mb-0"><?php echo $monthly_stats['returned_count']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-danger">
                    <div class="card-body">
                        <h5 class="card-title">Fines Collected</h5>
                        <h2 class="mb-0">$<?php echo number_format($total_fines, 2); ?></h2>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Popular Books Report -->
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">Most Popular Books</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Title</th>
                                <th>Author</th>
                                <th>ISBN</th>
                                <th>Loans</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $rank = 1; ?>
                            <?php foreach ($popular_books as $book): ?>
                            <tr>
                                <td><?php echo $rank++; ?></td>
                                <td><?php echo htmlspecialchars($book['title']); ?></td>
                                <td><?php echo htmlspecialchars($book['author']); ?></td>
                                <td><?php echo htmlspecialchars($book['isbn']); ?></td>
                                <td><?php echo $book['loan_count']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (count($popular_books) === 0): ?>
                    <p class="text-center">No data available for the selected period.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Active Members Report -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Most Active Members</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Name</th>
                                <th>Member ID</th>
                                <th>Loans</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $rank = 1; ?>
                            <?php foreach ($active_members as $member): ?>
                            <tr>
                                <td><?php echo $rank++; ?></td>
                                <td><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($member['member_id']); ?></td>
                                <td><?php echo $member['loan_count']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (count($active_members) === 0): ?>
                    <p class="text-center">No data available for the selected period.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Overdue Books Report -->
        <div class="card mb-4">
            <div class="card-header bg-warning text-white">
                <h5 class="mb-0">Overdue Books</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Member</th>
                                <th>Due Date</th>
                                <th>Days Overdue</th>
                                <th>Estimated Fine</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($overdue_books as $loan): ?>
                            <tr>
                                <td>
                                    <div><strong><?php echo htmlspecialchars($loan['title']); ?></strong></div>
                                    <small class="text-muted">ISBN: <?php echo htmlspecialchars($loan['isbn']); ?></small>
                                </td>
                                <td>
                                    <div><?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?></div>
                                    <small class="text-muted">ID: <?php echo htmlspecialchars($loan['member_id']); ?></small>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($loan['due_date'])); ?></td>
                                <td>
                                    <span class="badge bg-danger"><?php echo $loan['days_overdue']; ?> days</span>
                                </td>
                                <td>$<?php echo number_format($loan['days_overdue'] * 1.00, 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (count($overdue_books) === 0): ?>
                    <p class="text-center">No overdue books at this time.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Fines Report -->
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">Fines Collection Report</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Fines Collected</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fines_report as $fine): ?>
                            <tr>
                                <td><?php echo date('M j, Y', strtotime($fine['return_date'])); ?></td>
                                <td>$<?php echo number_format($fine['daily_fines'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th>Total</th>
                                <th>$<?php echo number_format($total_fines, 2); ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <?php if (count($fines_report) === 0): ?>
                    <p class="text-center">No fines collected in the selected period.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Set default date range to current month if not set
    if (!document.getElementById('start_date').value) {
        const today = new Date();
        const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
        const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
        
        document.getElementById('start_date').value = firstDay.toISOString().split('T')[0];
        document.getElementById('end_date').value = lastDay.toISOString().split('T')[0];
    }
});
</script>