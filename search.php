<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db.php';

// Initialize variables
$search_query = '';
$search_type = 'title';
$books = [];
$results_count = 0;

// Process search if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['query'])) {
    $search_query = trim($_GET['query']);
    $search_type = isset($_GET['type']) ? $_GET['type'] : 'title';
    
    if (!empty($search_query)) {
        // Build SQL query based on search type
        switch ($search_type) {
            case 'title':
                $sql = "SELECT * FROM books WHERE title LIKE :query ORDER BY title";
                break;
            case 'author':
                $sql = "SELECT * FROM books WHERE author LIKE :query ORDER BY author, title";
                break;
            case 'isbn':
                $sql = "SELECT * FROM books WHERE isbn LIKE :query ORDER BY title";
                break;
            case 'genre':
                $sql = "SELECT * FROM books WHERE genre LIKE :query ORDER BY genre, title";
                break;
            default:
                $sql = "SELECT * FROM books WHERE title LIKE :query OR author LIKE :query OR isbn LIKE :query ORDER BY title";
                break;
        }
        
        // Prepare and execute the query
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':query' => '%' . $search_query . '%']);
        $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $results_count = count($books);
    }
}

// Get popular search suggestions
$popular_searches = $pdo->query("
    SELECT genre, COUNT(*) as count 
    FROM books 
    WHERE genre IS NOT NULL 
    GROUP BY genre 
    ORDER BY count DESC 
    LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'includes/header.php'; ?>

<div class="row">
    <div class="col-md-3">
        <!-- Search Filters -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Search Filters</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="search.php">
                    <div class="mb-3">
                        <label for="search_type" class="form-label">Search By</label>
                        <select class="form-select" id="search_type" name="type">
                            <option value="title" <?php echo $search_type === 'title' ? 'selected' : ''; ?>>Title</option>
                            <option value="author" <?php echo $search_type === 'author' ? 'selected' : ''; ?>>Author</option>
                            <option value="isbn" <?php echo $search_type === 'isbn' ? 'selected' : ''; ?>>ISBN</option>
                            <option value="genre" <?php echo $search_type === 'genre' ? 'selected' : ''; ?>>Genre</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="search_query" class="form-label">Search Term</label>
                        <input type="text" class="form-control" id="search_query" name="query" 
                               value="<?php echo htmlspecialchars($search_query); ?>" 
                               placeholder="Enter search term..." required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-2"></i> Search
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Popular Genres -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">Popular Genres</h5>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($popular_searches as $genre): ?>
                        <a href="search.php?type=genre&query=<?php echo urlencode($genre['genre']); ?>" 
                           class="badge bg-secondary text-decoration-none">
                            <?php echo htmlspecialchars($genre['genre']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-9">
        <h2>Search Library Catalog</h2>
        
        <!-- Search Results Header -->
        <?php if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['query'])): ?>
            <div class="alert alert-info d-flex justify-content-between align-items-center">
                <div>
                    <?php if (!empty($search_query)): ?>
                        <strong><?php echo $results_count; ?></strong> result(s) found for 
                        "<strong><?php echo htmlspecialchars($search_query); ?></strong>" 
                        in <strong><?php echo ucfirst($search_type); ?></strong>
                    <?php else: ?>
                        Please enter a search term.
                    <?php endif; ?>
                </div>
                <a href="search.php" class="btn btn-sm btn-outline-secondary">Clear Search</a>
            </div>
        <?php else: ?>
            <div class="alert alert-secondary">
                Use the search filters to find books in our library collection.
            </div>
        <?php endif; ?>
        
        <!-- Search Results -->
        <?php if (!empty($search_query) && $results_count > 0): ?>
            <div class="row row-cols-1 row-cols-md-2 g-4">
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
                                    <?php else: ?>
                                        <a href="login.php" class="btn btn-sm btn-outline-secondary">
                                            Login to Borrow
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif (!empty($search_query)): ?>
            <div class="alert alert-warning text-center py-5">
                <div class="py-3">
                    <i class="fas fa-search fa-3x mb-3 text-muted"></i>
                    <h4>No books found</h4>
                    <p>We couldn't find any books matching your search criteria.</p>
                    <p>Try adjusting your search terms or <a href="catalog.php">browse all books</a>.</p>
                </div>
            </div>
        <?php else: ?>
            <!-- Search Tips -->
            <div class="card">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Search Tips</h5>
                </div>
                <div class="card-body">
                    <ul class="mb-0">
                        <li>Search by <strong>title</strong> to find books by their name</li>
                        <li>Search by <strong>author</strong> to find books by a specific writer</li>
                        <li>Search by <strong>ISBN</strong> for a precise book identifier</li>
                        <li>Search by <strong>genre</strong> to explore categories like Fiction, Science, History, etc.</li>
                        <li>Try using partial terms for broader results (e.g., "Harry" instead of "Harry Potter")</li>
                    </ul>
                </div>
            </div>
            
            <!-- Featured Books -->
            <div class="mt-4">
                <h4>Featured Books</h4>
                <div class="row row-cols-1 row-cols-md-3 g-4">
                    <?php
                    $featured_books = $pdo->query("SELECT * FROM books ORDER BY RAND() LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($featured_books as $book):
                    ?>
                    <div class="col">
                        <div class="card h-100">
                            <div class="card-body">
                                <h6 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h6>
                                <p class="card-text text-muted small">by <?php echo htmlspecialchars($book['author']); ?></p>
                                <span class="badge bg-info"><?php echo htmlspecialchars($book['genre']); ?></span>
                            </div>
                            <div class="card-footer bg-white">
                                <a href="search.php?type=title&query=<?php echo urlencode($book['title']); ?>" 
                                   class="btn btn-sm btn-outline-primary w-100">Find Similar</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>