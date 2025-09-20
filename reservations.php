<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/auth.php';
require_once 'includes/db.php';

// Allow both admin and librarian roles
checkUserRole(['admin', 'librarian']);

// Handle actions
$success = '';
$error = '';

if (isset($_GET['action']) && isset($_GET['id'])) {
    $reservation_id = $_GET['id'];
    
    if ($_GET['action'] === 'fulfill') {
        // Fulfill reservation
        $stmt = $pdo->prepare("UPDATE reservations SET status = 'fulfilled', fulfillment_date = CURDATE() WHERE id = ?");
        $stmt->execute([$reservation_id]);
        $success = "Reservation marked as fulfilled.";
    } elseif ($_GET['action'] === 'cancel') {
        // Cancel reservation
        $stmt = $pdo->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$reservation_id]);
        $success = "Reservation cancelled.";
    }
}

// Get all reservations with book and member details
$reservations = $pdo->query("
    SELECT r.*, 
           b.title as book_title, 
           b.isbn as book_isbn,
           m.first_name, 
           m.last_name,
           m.member_id
    FROM reservations r
    JOIN books b ON r.book_id = b.id
    JOIN members m ON r.member_id = m.id
    ORDER BY r.reservation_date DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Count reservations by status
$pending_count = 0;
$fulfilled_count = 0;
$cancelled_count = 0;

foreach ($reservations as $res) {
    if ($res['status'] === 'pending') $pending_count++;
    if ($res['status'] === 'fulfilled') $fulfilled_count++;
    if ($res['status'] === 'cancelled') $cancelled_count++;
}
?>

<?php include 'includes/header.php'; ?>

<div class="row">
    <div class="col-md-3">
        <?php include 'includes/sidebar.php'; ?>
    </div>
    <div class="col-md-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Book Reservations</h2>
        </div>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <h5 class="card-title">Total Reservations</h5>
                        <h2 class="mb-0"><?php echo count($reservations); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-warning">
                    <div class="card-body">
                        <h5 class="card-title">Pending</h5>
                        <h2 class="mb-0"><?php echo $pending_count; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h5 class="card-title">Fulfilled</h5>
                        <h2 class="mb-0"><?php echo $fulfilled_count; ?></h2>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Reservations Table -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">All Reservations</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped" id="reservationsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Book</th>
                                <th>Member</th>
                                <th>Reservation Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservations as $reservation): ?>
                            <tr>
                                <td><?php echo $reservation['id']; ?></td>
                                <td>
                                    <div><strong><?php echo htmlspecialchars($reservation['book_title']); ?></strong></div>
                                    <small class="text-muted">ISBN: <?php echo htmlspecialchars($reservation['book_isbn']); ?></small>
                                </td>
                                <td>
                                    <div><?php echo htmlspecialchars($reservation['first_name'] . ' ' . $reservation['last_name']); ?></div>
                                    <small class="text-muted">ID: <?php echo htmlspecialchars($reservation['member_id']); ?></small>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($reservation['reservation_date'])); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $reservation['status'] === 'pending' ? 'warning' : 
                                             ($reservation['status'] === 'fulfilled' ? 'success' : 'secondary'); 
                                    ?>">
                                        <?php echo ucfirst($reservation['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <?php if ($reservation['status'] === 'pending'): ?>
                                            <a href="reservations.php?action=fulfill&id=<?php echo $reservation['id']; ?>" 
                                               class="btn btn-sm btn-success" title="Fulfill Reservation">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            <a href="reservations.php?action=cancel&id=<?php echo $reservation['id']; ?>" 
                                               class="btn btn-sm btn-danger" title="Cancel Reservation">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" 
                                                data-bs-target="#reservationDetailsModal" 
                                                data-reservation-id="<?php echo $reservation['id']; ?>"
                                                title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (count($reservations) === 0): ?>
                    <div class="alert alert-info text-center mt-3">
                        <h5>No Reservations Found</h5>
                        <p>There are no book reservations in the system.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Reservation Details Modal -->
<div class="modal fade" id="reservationDetailsModal" tabindex="-1" aria-labelledby="reservationDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reservationDetailsModalLabel">Reservation Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="reservationDetails">
                <!-- Reservation details will be loaded here via JavaScript -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
// JavaScript for handling modals and DataTable
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTable for reservations table
    $('#reservationsTable').DataTable({
        "pageLength": 10,
        "order": [[0, 'desc']],
        "responsive": true
    });
    
    // Reservation Details Modal
    const reservationDetailsModal = document.getElementById('reservationDetailsModal');
    reservationDetailsModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const reservationId = button.getAttribute('data-reservation-id');
        
        // Fetch reservation details via AJAX
        fetch('get_reservation_details.php?id=' + reservationId)
            .then(response => response.json())
            .then(data => {
                document.getElementById('reservationDetails').innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Book Information</h6>
                            <p><strong>Title:</strong> ${data.book_title}</p>
                            <p><strong>ISBN:</strong> ${data.book_isbn}</p>
                            <p><strong>Author:</strong> ${data.book_author}</p>
                        </div>
                        <div class="col-md-6">
                            <h6>Member Information</h6>
                            <p><strong>Name:</strong> ${data.first_name} ${data.last_name}</p>
                            <p><strong>Member ID:</strong> ${data.member_id}</p>
                            <p><strong>Email:</strong> ${data.email || 'N/A'}</p>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Reservation Information</h6>
                            <p><strong>Reservation Date:</strong> ${new Date(data.reservation_date).toLocaleDateString()}</p>
                            <p><strong>Status:</strong> <span class="badge bg-${data.status === 'pending' ? 'warning' : (data.status === 'fulfilled' ? 'success' : 'secondary')}">${data.status}</span></p>
                        </div>
                        <div class="col-md-6">
                            <h6>Fulfillment Information</h6>
                            <p><strong>Fulfillment Date:</strong> ${data.fulfillment_date ? new Date(data.fulfillment_date).toLocaleDateString() : 'Not fulfilled yet'}</p>
                        </div>
                    </div>
                `;
            })
            .catch(error => {
                document.getElementById('reservationDetails').innerHTML = '<div class="alert alert-danger">Error loading reservation details.</div>';
            });
    });
});
</script>