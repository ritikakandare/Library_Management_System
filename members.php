<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/auth.php';
require_once 'includes/db.php';

// Allow both admin and librarian roles
checkUserRole(['admin', 'librarian']);

// Handle search and filters
$search_query = isset($_GET['search']) ? $_GET['search'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build SQL query with filters
$sql = "SELECT * FROM members WHERE 1=1";
$params = [];

if (!empty($search_query)) {
    $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR member_id LIKE ?)";
    $search_term = "%$search_query%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($status_filter !== 'all') {
    $sql .= " AND status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY first_name, last_name";

// Prepare and execute the query
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count members by status
$active_count = 0;
$inactive_count = 0;

foreach ($members as $member) {
    if ($member['status'] === 'active') $active_count++;
    if ($member['status'] === 'inactive') $inactive_count++;
}
?>

<?php include 'includes/header.php'; ?>

<div class="row">
    <div class="col-md-3">
        <?php include 'includes/sidebar.php'; ?>
    </div>
    <div class="col-md-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Library Members</h2>
            <a href="manage_members.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New Member
            </a>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <h5 class="card-title">Total Members</h5>
                        <h2 class="mb-0"><?php echo count($members); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h5 class="card-title">Active Members</h5>
                        <h2 class="mb-0"><?php echo $active_count; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-secondary">
                    <div class="card-body">
                        <h5 class="card-title">Inactive Members</h5>
                        <h2 class="mb-0"><?php echo $inactive_count; ?></h2>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0">Search & Filters</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <label for="search" class="form-label">Search Members</label>
                        <input type="text" class="form-control" id="search" name="search" 
                               value="<?php echo htmlspecialchars($search_query); ?>" 
                               placeholder="Search by name, email, or member ID...">
                    </div>
                    <div class="col-md-4">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Members Table -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">All Members</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped" id="membersTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Join Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($members as $member): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($member['member_id']); ?></td>
                                <td><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($member['email']); ?></td>
                                <td><?php echo htmlspecialchars($member['phone']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $member['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($member['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($member['membership_date'])); ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" 
                                                data-bs-target="#memberDetailsModal" 
                                                data-member-id="<?php echo $member['id']; ?>"
                                                title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <a href="manage_members.php?edit=<?php echo $member['id']; ?>" class="btn btn-sm btn-warning" title="Edit Member">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="member_loans.php?member_id=<?php echo $member['id']; ?>" class="btn btn-sm btn-primary" title="View Loans">
                                            <i class="fas fa-book"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (count($members) === 0): ?>
                    <div class="alert alert-info text-center mt-3">
                        <h5>No Members Found</h5>
                        <p>No members match your search criteria.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Member Details Modal -->
<div class="modal fade" id="memberDetailsModal" tabindex="-1" aria-labelledby="memberDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="memberDetailsModalLabel">Member Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="memberDetails">
                <!-- Member details will be loaded here via JavaScript -->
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
    // Initialize DataTable for members table
    $('#membersTable').DataTable({
        "pageLength": 10,
        "order": [[1, 'asc']],
        "responsive": true
    });
    
    // Member Details Modal
    const memberDetailsModal = document.getElementById('memberDetailsModal');
    memberDetailsModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const memberId = button.getAttribute('data-member-id');
        
        // Fetch member details via AJAX
        fetch('get_member_details.php?id=' + memberId)
            .then(response => response.json())
            .then(data => {
                document.getElementById('memberDetails').innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Personal Information</h6>
                            <p><strong>Member ID:</strong> ${data.member_id}</p>
                            <p><strong>Name:</strong> ${data.first_name} ${data.last_name}</p>
                            <p><strong>Email:</strong> ${data.email}</p>
                            <p><strong>Phone:</strong> ${data.phone || 'N/A'}</p>
                        </div>
                        <div class="col-md-6">
                            <h6>Membership Information</h6>
                            <p><strong>Status:</strong> <span class="badge bg-${data.status === 'active' ? 'success' : 'secondary'}">${data.status}</span></p>
                            <p><strong>Join Date:</strong> ${new Date(data.membership_date).toLocaleDateString()}</p>
                            <p><strong>Address:</strong> ${data.address || 'N/A'}</p>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-12">
                            <h6>Loan Statistics</h6>
                            <p>Loading loan statistics...</p>
                        </div>
                    </div>
                `;
                
                // Fetch loan statistics
                fetch('get_member_loan_stats.php?id=' + memberId)
                    .then(response => response.json())
                    .then(loanData => {
                        document.querySelector('#memberDetails .row:last-child .col-md-12').innerHTML = `
                            <h6>Loan Statistics</h6>
                            <div class="row">
                                <div class="col-md-3">
                                    <p><strong>Total Loans:</strong> ${loanData.total_loans || 0}</p>
                                </div>
                                <div class="col-md-3">
                                    <p><strong>Current Loans:</strong> ${loanData.current_loans || 0}</p>
                                </div>
                                <div class="col-md-3">
                                    <p><strong>Overdue Items:</strong> ${loanData.overdue_items || 0}</p>
                                </div>
                                <div class="col-md-3">
                                    <p><strong>Total Fines:</strong> $${parseFloat(loanData.total_fines || 0).toFixed(2)}</p>
                                </div>
                            </div>
                        `;
                    })
                    .catch(error => {
                        document.querySelector('#memberDetails .row:last-child .col-md-12').innerHTML = `
                            <h6>Loan Statistics</h6>
                            <p>Error loading loan statistics.</p>
                        `;
                    });
            })
            .catch(error => {
                document.getElementById('memberDetails').innerHTML = '<div class="alert alert-danger">Error loading member details.</div>';
            });
    });
});
</script>