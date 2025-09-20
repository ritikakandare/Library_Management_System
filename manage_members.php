<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/auth.php';
require_once 'includes/db.php';

checkUserRole('admin');

// Handle form submissions
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_member'])) {
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $address = $_POST['address'];
        
        // Generate unique member ID
        $member_id = 'M' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT * FROM members WHERE email = ?");
        $stmt->execute([$email]);
        $existing_member = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing_member) {
            $error = "A member with this email already exists.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO members (member_id, first_name, last_name, email, phone, address, membership_date) 
                                  VALUES (?, ?, ?, ?, ?, ?, CURDATE())");
            $stmt->execute([$member_id, $first_name, $last_name, $email, $phone, $address]);
            
            $success = "Member added successfully! Member ID: " . $member_id;
        }
    }
    
    if (isset($_POST['delete_member'])) {
        $member_id = $_POST['member_id'];
        
        // Check if member has active loans
        $stmt = $pdo->prepare("SELECT COUNT(*) as active_loans FROM loans WHERE member_id = ? AND status = 'borrowed'");
        $stmt->execute([$member_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['active_loans'] > 0) {
            $error = "Cannot delete member with active book loans.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM members WHERE id = ?");
            $stmt->execute([$member_id]);
            
            $success = "Member deleted successfully!";
        }
    }
    
    if (isset($_POST['update_status'])) {
        $member_id = $_POST['member_id'];
        $status = $_POST['status'];
        
        $stmt = $pdo->prepare("UPDATE members SET status = ? WHERE id = ?");
        $stmt->execute([$status, $member_id]);
        
        $success = "Member status updated successfully!";
    }
}

// Fetch all members
$stmt = $pdo->query("SELECT * FROM members ORDER BY first_name, last_name");
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'includes/header.php'; ?>

<div class="row">
    <div class="col-md-3">
        <?php include 'includes/sidebar.php'; ?>
    </div>
    <div class="col-md-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Manage Members</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMemberModal">
                <i class="fas fa-plus"></i> Add New Member
            </button>
        </div>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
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
                                    <span class="badge bg-<?php echo $member['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($member['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($member['membership_date'])); ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" 
                                                data-bs-target="#viewMemberModal" 
                                                data-member-id="<?php echo $member['id']; ?>"
                                                title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" 
                                                data-bs-target="#editMemberModal" 
                                                data-member-id="<?php echo $member['id']; ?>"
                                                title="Edit Member">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="member_id" value="<?php echo $member['id']; ?>">
                                            <button type="submit" name="delete_member" class="btn btn-sm btn-danger" 
                                                    onclick="return confirm('Are you sure you want to delete this member?')"
                                                    title="Delete Member">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="member_id" value="<?php echo $member['id']; ?>">
                                            <input type="hidden" name="status" value="<?php echo $member['status'] === 'active' ? 'inactive' : 'active'; ?>">
                                            <button type="submit" name="update_status" class="btn btn-sm btn-<?php echo $member['status'] === 'active' ? 'warning' : 'success'; ?>"
                                                    title="<?php echo $member['status'] === 'active' ? 'Deactivate' : 'Activate'; ?> Member">
                                                <i class="fas fa-<?php echo $member['status'] === 'active' ? 'times' : 'check'; ?>"></i>
                                            </button>
                                        </form>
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
                        <p>Start by adding your first library member.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Member Modal -->
<div class="modal fade" id="addMemberModal" tabindex="-1" aria-labelledby="addMemberModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addMemberModalLabel">Add New Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="first_name" class="form-label">First Name</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone</label>
                        <input type="tel" class="form-control" id="phone" name="phone">
                    </div>
                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_member" class="btn btn-primary">Add Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Member Modal -->
<div class="modal fade" id="viewMemberModal" tabindex="-1" aria-labelledby="viewMemberModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewMemberModalLabel">Member Details</h5>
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

<!-- Edit Member Modal -->
<div class="modal fade" id="editMemberModal" tabindex="-1" aria-labelledby="editMemberModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editMemberModalLabel">Edit Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="editMemberForm">
                <div class="modal-body">
                    <input type="hidden" name="member_id" id="edit_member_id">
                    <div class="mb-3">
                        <label for="edit_first_name" class="form-label">First Name</label>
                        <input type="text" class="form-control" id="edit_first_name" name="first_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_last_name" class="form-label">Last Name</label>
                        <input type="text" class="form-control" id="edit_last_name" name="last_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="edit_email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_phone" class="form-label">Phone</label>
                        <input type="tel" class="form-control" id="edit_phone" name="phone">
                    </div>
                    <div class="mb-3">
                        <label for="edit_address" class="form-label">Address</label>
                        <textarea class="form-control" id="edit_address" name="address" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_member" class="btn btn-primary">Update Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
// JavaScript for handling modals and AJAX requests
document.addEventListener('DOMContentLoaded', function() {
    // View Member Modal
    const viewMemberModal = document.getElementById('viewMemberModal');
    viewMemberModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const memberId = button.getAttribute('data-member-id');
        
        // Fetch member details via AJAX
        fetch('get_member_details.php?id=' + memberId)
            .then(response => response.json())
            .then(data => {
                document.getElementById('memberDetails').innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Member ID:</strong> ${data.member_id}</p>
                            <p><strong>Name:</strong> ${data.first_name} ${data.last_name}</p>
                            <p><strong>Email:</strong> ${data.email}</p>
                            <p><strong>Phone:</strong> ${data.phone || 'N/A'}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Status:</strong> <span class="badge bg-${data.status === 'active' ? 'success' : 'danger'}">${data.status}</span></p>
                            <p><strong>Join Date:</strong> ${new Date(data.membership_date).toLocaleDateString()}</p>
                            <p><strong>Address:</strong> ${data.address || 'N/A'}</p>
                        </div>
                    </div>
                `;
            })
            .catch(error => {
                document.getElementById('memberDetails').innerHTML = '<div class="alert alert-danger">Error loading member details.</div>';
            });
    });
    
    // Edit Member Modal
    const editMemberModal = document.getElementById('editMemberModal');
    editMemberModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const memberId = button.getAttribute('data-member-id');
        
        // Fetch member details via AJAX
        fetch('get_member_details.php?id=' + memberId)
            .then(response => response.json())
            .then(data => {
                document.getElementById('edit_member_id').value = data.id;
                document.getElementById('edit_first_name').value = data.first_name;
                document.getElementById('edit_last_name').value = data.last_name;
                document.getElementById('edit_email').value = data.email;
                document.getElementById('edit_phone').value = data.phone || '';
                document.getElementById('edit_address').value = data.address || '';
            })
            .catch(error => {
                alert('Error loading member details for editing.');
            });
    });
    
    // Initialize DataTable for members table
    $('#membersTable').DataTable({
        "pageLength": 10,
        "order": [[1, 'asc']],
        "responsive": true
    });
});
</script>