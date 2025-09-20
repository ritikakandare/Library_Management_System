<?php
session_start();
require_once 'includes/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-book"></i> Library Management System
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="catalog.php">Catalog</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="search.php">Search</a>
                    </li>
                    <?php if(isset($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link">Welcome, <?php echo $_SESSION['username']; ?></span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>
                    <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section bg-primary text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="display-4 fw-bold">Welcome to Our Library</h1>
                    <p class="lead">Discover thousands of books, manage your account, and explore our vast collection.</p>
                    <div class="mt-4">
                        <a href="catalog.php" class="btn btn-light btn-lg me-3">Browse Catalog</a>
                        <?php if(!isset($_SESSION['user_id'])): ?>
                        <a href="login.php" class="btn btn-outline-light btn-lg">Member Login</a>
                        <?php else: ?>
                        <a href="dashboard.php" class="btn btn-outline-light btn-lg">Go to Dashboard</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-6 text-center">
                    <img src="https://images.unsplash.com/photo-1507842217343-583bb7270b66?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" 
                         alt="Library" class="img-fluid rounded shadow">
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Why Choose Our Library</h2>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="feature-icon mb-3">
                                <i class="fas fa-book-open fa-3x text-primary"></i>
                            </div>
                            <h4 class="card-title">Extensive Collection</h4>
                            <p class="card-text">Access thousands of books across various genres and subjects.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="feature-icon mb-3">
                                <i class="fas fa-search fa-3x text-primary"></i>
                            </div>
                            <h4 class="card-title">Easy Search</h4>
                            <p class="card-text">Find exactly what you need with our powerful search tools.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="feature-icon mb-3">
                                <i class="fas fa-user-clock fa-3x text-primary"></i>
                            </div>
                            <h4 class="card-title">24/7 Access</h4>
                            <p class="card-text">Manage your account and access resources anytime, anywhere.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="bg-light py-5">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-3 mb-4">
                    <?php
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM books");
                    $totalBooks = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                    ?>
                    <h2 class="display-4 fw-bold text-primary"><?php echo $totalBooks; ?></h2>
                    <p class="lead">Books Available</p>
                </div>
                <div class="col-md-3 mb-4">
                    <?php
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM members WHERE status = 'active'");
                    $totalMembers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                    ?>
                    <h2 class="display-4 fw-bold text-primary"><?php echo $totalMembers; ?></h2>
                    <p class="lead">Active Members</p>
                </div>
                <div class="col-md-3 mb-4">
                    <?php
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM loans WHERE status = 'borrowed'");
                    $borrowedBooks = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                    ?>
                    <h2 class="display-4 fw-bold text-primary"><?php echo $borrowedBooks; ?></h2>
                    <p class="lead">Books Borrowed</p>
                </div>
                <div class="col-md-3 mb-4">
                    <?php
                    $stmt = $pdo->query("SELECT COUNT(DISTINCT genre) as total FROM books WHERE genre IS NOT NULL");
                    $totalGenres = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                    ?>
                    <h2 class="display-4 fw-bold text-primary"><?php echo $totalGenres; ?></h2>
                    <p class="lead">Book Genres</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Recent Additions -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Recently Added Books</h2>
            <div class="row">
                <?php
                $stmt = $pdo->query("SELECT * FROM books ORDER BY created_at DESC LIMIT 6");
                $recentBooks = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (count($recentBooks) > 0):
                    foreach ($recentBooks as $book):
                ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h5>
                            <h6 class="card-subtitle mb-2 text-muted">by <?php echo htmlspecialchars($book['author']); ?></h6>
                            <p class="card-text">
                                <strong>Genre:</strong> <?php echo htmlspecialchars($book['genre']); ?><br>
                                <strong>Published:</strong> <?php echo htmlspecialchars($book['publication_year']); ?>
                            </p>
                        </div>
                        <div class="card-footer bg-white">
                            <a href="catalog.php" class="btn btn-outline-primary btn-sm">View Details</a>
                        </div>
                    </div>
                </div>
                <?php
                    endforeach;
                else:
                ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <h4>No books available yet</h4>
                        <p>Check back later for new additions to our collection.</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="text-center mt-4">
                <a href="catalog.php" class="btn btn-primary">View All Books</a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Library Management System</h5>
                    <p>Efficiently manage your library resources with our system.</p>
                </div>
                <div class="col-md-3">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-white">Home</a></li>
                        <li><a href="catalog.php" class="text-white">Book Catalog</a></li>
                        <li><a href="search.php" class="text-white">Search</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5>Contact</h5>
                    <address>
                        <i class="fas fa-map-marker-alt"></i> 123 Library Lane<br>
                        <i class="fas fa-phone"></i> (123) 456-7890<br>
                        <i class="fas fa-envelope"></i> info@library.com
                    </address>
                </div>
            </div>
            <hr>
            <p class="text-center mb-0">&copy; <?php echo date('Y'); ?> Library Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>