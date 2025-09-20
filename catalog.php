<?php
require_once 'includes/db.php';

// Set default values for pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 12;
$start = ($page > 1) ? ($page * $perPage) - $perPage : 0;

// Get total number of books for pagination
$total = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$totalPages = ceil($total / $perPage);

// Get filter parameters
$genre = isset($_GET['genre']) ? $_GET['genre'] : '';
$author = isset($_GET['author']) ? $_GET['author'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build SQL query with filters
$sql = "SELECT * FROM books WHERE 1=1";
$params = [];

if (!empty($genre)) {
    $sql .= " AND genre = ?";
    $params[] = $genre;
}

if (!empty($author)) {
    $sql .= " AND author LIKE ?";
    $params[] = "%$author%";
}

if (!empty($search)) {
    $sql .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY title LIMIT $start, $perPage";

// Prepare and execute the query
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all genres for filter dropdown
$genres = $pdo->query("SELECT DISTINCT genre FROM books WHERE genre IS NOT NULL ORDER BY genre")->fetchAll(PDO::FETCH_COLUMN);
?>

<?php include 'includes/header.php'; ?>

<div class="row">
    <div class="col-md-3">
        <!-- Filters Sidebar -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Filters</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="catalog.php">
                    <div class="mb-3">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" class="form-control" id="search" name="search" 
                               value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Title, author, or ISBN">
                    </div>
                    
                    <div class="mb-3">
                        <label for="genre" class="form-label">Genre</label>
                        <select class="form-select" id="genre" name="genre">
                            <option value="">All Genres</option>
                            <?php foreach ($genres as $g): ?>
                                <option value="<?php echo $g; ?>" 
                                    <?php if ($genre === $g) echo 'selected'; ?>>
                                    <?php echo $g; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="author" class="form-label">Author</label>
                        <input type="text" class="form-control" id="author" name="author" 
                               value="<?php echo htmlspecialchars($author); ?>" 
                               placeholder="Filter by author">
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                    <a href="catalog.php" class="btn btn-outline-secondary w-100 mt-2">Clear Filters</a>
                </form>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">Library Stats</h5>
            </div>
            <div class="card-body">
                <p class="mb-1">Total Books: <strong><?php echo $total; ?></strong></p>
                <p class="mb-1">Genres: <strong><?php echo count($genres); ?></strong></p>
            </div>
        </div>
    </div>
    
    <div class="col-md-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Book Catalog</h2>
            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'admin'): ?>
                <a href="manage_books.php" class="btn btn-success">
                    <i class="fas fa-plus"></i> Add New Book
                </a>
            <?php endif; ?>
        </div>
        
        <!-- Results Info -->
        <div class="alert alert-info">
            Showing <?php echo count($books); ?> of <?php echo $total; ?> books
            <?php if (!empty($search) || !empty($genre) || !empty($author)): ?>
                (filtered results)
            <?php endif; ?>
        </div>
        
        <!-- Books Grid -->
        <?php if (count($books) > 0): ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                <?php foreach ($books as $book): ?>
                    <div class="col">
                        <div class="card h-100 book-card">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h5>
                                <h6 class="card-subtitle mb-2 text-muted">by <?php echo htmlspecialchars($book['author']); ?></h6>
                                
                                <div class="book-details mt-3">
                                    <p class="card-text mb-1">
                                        <strong>ISBN:</strong> <?php echo htmlspecialchars($book['isbn']); ?>
                                    </p>
                                    <p class="card-text mb-1">
                                        <strong>Genre:</strong> <?php echo htmlspecialchars($book['genre']); ?>
                                    </p>
                                    <p class="card-text mb-1">
                                        <strong>Publisher:</strong> <?php echo htmlspecialchars($book['publisher']); ?>
                                    </p>
                                    <p class="card-text mb-1">
                                        <strong>Year:</strong> <?php echo htmlspecialchars($book['publication_year']); ?>
                                    </p>
                                    <p class="card-text mb-1">
                                        <strong>Shelf:</strong> <?php echo htmlspecialchars($book['shelf_location']); ?>
                                    </p>
                                    <p class="card-text">
                                        <strong>Availability:</strong> 
                                        <span class="badge bg-<?php echo ($book['available_copies'] > 0) ? 'success' : 'danger'; ?>">
                                            <?php echo $book['available_copies']; ?> of <?php echo $book['total_copies']; ?> available
                                        </span>
                                    </p>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="d-flex justify-content-between">
                                    <a href="book_details.php?id=<?php echo $book['id']; ?>" class="btn btn-sm btn-outline-primary">
                                        View Details
                                    </a>
                                    <?php if (isset($_SESSION['user_id'])): ?>
                                        <?php if ($book['available_copies'] > 0): ?>
                                            <a href="borrow.php?book_id=<?php echo $book['id']; ?>" class="btn btn-sm btn-success">
                                                Borrow
                                            </a>
                                        <?php else: ?>
                                            <a href="reserve.php?book_id=<?php echo $book['id']; ?>" class="btn btn-sm btn-warning">
                                                Reserve
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo ($i === $page) ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="alert alert-warning text-center">
                <h4>No books found</h4>
                <p>Try adjusting your search filters or <a href="catalog.php">browse all books</a>.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>