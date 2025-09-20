<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

checkUserRole('admin','librarian');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isbn = $_POST['isbn'];
    $title = $_POST['title'];
    $author = $_POST['author'];
    $publisher = $_POST['publisher'];
    $publication_year = $_POST['publication_year'];
    $genre = $_POST['genre'];
    $total_copies = $_POST['total_copies'];
    $shelf_location = $_POST['shelf_location'];
    
    $stmt = $pdo->prepare("INSERT INTO books (isbn, title, author, publisher, publication_year, genre, total_copies, available_copies, shelf_location) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$isbn, $title, $author, $publisher, $publication_year, $genre, $total_copies, $total_copies, $shelf_location]);
    
    header('Location: manage_books.php?success=1');
    exit();
}
?>

<?php include 'includes/header.php'; ?>

<div class="row">
    <div class="col-md-3">
        <?php include 'includes/sidebar.php'; ?>
    </div>
    <div class="col-md-9">
        <h2>Add New Book</h2>
        
        <div class="card">
            <div class="card-body">
                <form method="POST" action="add_book.php">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">ISBN <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="isbn" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="title" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Author <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="author" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Publisher</label>
                                <input type="text" class="form-control" name="publisher">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Publication Year</label>
                                <input type="number" class="form-control" name="publication_year" min="1000" max="<?php echo date('Y'); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Genre</label>
                                <input type="text" class="form-control" name="genre">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Total Copies <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="total_copies" min="1" value="1" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Shelf Location</label>
                                <input type="text" class="form-control" name="shelf_location">
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Add Book</button>
                    <a href="manage_books.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>