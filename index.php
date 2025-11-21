<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/Session.php';
require_once __DIR__ . '/includes/Database.php';

Session::start();

if (Session::isLoggedIn()) {
    header('Location: ' . (Session::isAdmin() ? 'admin/dashboard.php' : 'customer/dashboard.php'));
    exit;
}

// Fetch all active laptops with search and filter
$db = Database::getInstance()->getConnection();

$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$brandFilter = isset($_GET['brand']) ? trim($_GET['brand']) : '';
$minPrice = isset($_GET['min_price']) ? (int)$_GET['min_price'] : 0;
$maxPrice = isset($_GET['max_price']) ? (int)$_GET['max_price'] : 1000000;
$sortBy = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

// Build query
$sql = "SELECT * FROM items WHERE status = 'active'";
$params = [];
$types = '';

if (!empty($searchQuery)) {
    $sql .= " AND (title LIKE ? OR brand LIKE ? OR model LIKE ? OR description LIKE ?)";
    $searchTerm = "%{$searchQuery}%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $types .= 'ssss';
}

if (!empty($brandFilter)) {
    $sql .= " AND brand = ?";
    $params[] = $brandFilter;
    $types .= 's';
}

$sql .= " AND price_lkr BETWEEN ? AND ?";
$params = array_merge($params, [$minPrice, $maxPrice]);
$types .= 'ii';

// Add sorting
switch ($sortBy) {
    case 'price_low':
        $sql .= " ORDER BY price_lkr ASC";
        break;
    case 'price_high':
        $sql .= " ORDER BY price_lkr DESC";
        break;
    case 'name':
        $sql .= " ORDER BY title ASC";
        break;
    default:
        $sql .= " ORDER BY created_at DESC";
}

$stmt = $db->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$laptops = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get unique brands for filter
$brandStmt = $db->prepare("SELECT DISTINCT brand FROM items WHERE status = 'active' ORDER BY brand");
$brandStmt->execute();
$brands = $brandStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$brandStmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Find Your Perfect Laptop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #fafafa;
            color: #333;
        }
        
        /* Navigation */
        .navbar-custom {
            background: #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            padding: 1rem 0;
        }
        
        .navbar-brand-custom {
            font-size: 1.5rem;
            font-weight: 800;
            color: #333 !important;
            letter-spacing: -0.5px;
        }
        
        .nav-link-custom {
            color: #666 !important;
            font-weight: 500;
            margin: 0 1rem;
            transition: color 0.3s;
        }
        
        .nav-link-custom:hover {
            color: #333 !important;
        }
        
        .btn-nav {
            padding: 0.5rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-login {
            background: #f5f5f5;
            color: #333;
            border: none;
        }
        
        .btn-login:hover {
            background: #333;
            color: #fff;
        }
        
        .btn-register {
            background: #333;
            color: #fff;
            border: none;
        }
        
        .btn-register:hover {
            background: #000;
        }
        
        /* Hero Section */
        .hero-section {
            background: 
                linear-gradient(135deg, rgba(0, 0, 0, 0.6) 0%, rgba(0, 0, 0, 0.4) 100%),
                url('assets/images/hero-bg.jpg') center/cover no-repeat;
            padding: 8rem 0 4rem;
            position: relative;
        }

        .hero-title {
            font-size: 3.5rem;
            font-weight: 900;
            line-height: 1.1;
            color: #fff; /* Change to white for dark background */
            margin-bottom: 1rem;
            letter-spacing: -2px;
        }

        .hero-subtitle {
            font-size: 1.25rem;
            color: #f5f5f5; /* Change to light for dark background */
            line-height: 1.6;
            margin-bottom: 2rem;
        }

        
        .btn-hero {
            padding: 1rem 2.5rem;
            font-size: 1.1rem;
            font-weight: 700;
            border-radius: 12px;
            transition: all 0.3s;
            border: 2px solid #333;
        }
        
        .btn-primary-hero {
            background: #333;
            color: #fff;
        }
        
        .btn-primary-hero:hover {
            background: #000;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
        }
        
        /* Filter Section */
        .filter-section {
            background: #fff;
            padding: 2rem 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            margin-bottom: 3rem;
        }
        
        .filter-group {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .filter-input, .filter-select {
            padding: 0.75rem 1rem;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }
        
        .filter-input:focus, .filter-select:focus {
            border-color: #333;
            outline: none;
            box-shadow: 0 0 0 3px rgba(0,0,0,0.05);
        }
        
        .search-box {
            flex: 1;
            min-width: 300px;
            position: relative;
        }
        
        .search-input {
            width: 100%;
            padding-left: 3rem;
        }
        
        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
        }
        
        .btn-filter {
            padding: 0.75rem 2rem;
            background: #333;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-filter:hover {
            background: #000;
        }
        
        .btn-reset {
            padding: 0.75rem 1.5rem;
            background: #f5f5f5;
            color: #666;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-reset:hover {
            background: #e0e0e0;
            color: #666;
        }
        
        /* Product Grid */
        .product-section {
            padding: 3rem 0 6rem;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
        }
        
        .results-count {
            font-size: 1.1rem;
            color: #666;
        }
        
        .results-count strong {
            color: #333;
            font-weight: 700;
        }
        
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 2rem;
        }
        
        .product-card {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s;
            border: 1px solid #e0e0e0;
            cursor: pointer;
        }
        
        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 36px rgba(0,0,0,0.12);
        }
        
        .product-image-wrapper {
            height: 280px;
            background: #fafafa;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }
        
        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }
        
        .product-card:hover .product-image {
            transform: scale(1.05);
        }
        
        .product-placeholder {
            font-size: 5rem;
            color: #ddd;
        }
        
        .stock-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(0,0,0,0.8);
            color: #fff;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .product-body {
            padding: 1.5rem;
        }
        
        .product-brand {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #999;
            margin-bottom: 0.5rem;
        }
        
        .product-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 1rem;
            line-height: 1.3;
        }
        
        .product-description {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 1rem;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .product-specs {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: #fafafa;
            border-radius: 8px;
        }
        
        .spec-item {
            display: flex;
            align-items: center;
            font-size: 0.85rem;
            color: #666;
        }
        
        .spec-item i {
            margin-right: 0.5rem;
            color: #333;
        }
        
        .product-price {
            font-size: 1.75rem;
            font-weight: 900;
            color: #333;
            margin-bottom: 1rem;
        }
        
        .btn-details {
            width: 100%;
            padding: 0.75rem;
            background: #333;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: block;
            text-align: center;
        }
        
        .btn-details:hover {
            background: #000;
            color: #fff;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 5rem 0;
        }
        
        .empty-icon {
            font-size: 5rem;
            color: #ddd;
            margin-bottom: 1.5rem;
        }
        
        .empty-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .empty-subtitle {
            color: #666;
        }
        
        /* CTA Section */
        .cta-section {
            background: #333;
            color: #fff;
            padding: 5rem 0;
            text-align: center;
        }
        
        .cta-title {
            font-size: 2.5rem;
            font-weight: 900;
            margin-bottom: 1rem;
        }
        
        .cta-subtitle {
            font-size: 1.15rem;
            opacity: 0.9;
            margin-bottom: 2rem;
        }
        
        .btn-cta {
            background: #fff;
            color: #333;
            padding: 1.25rem 3rem;
            font-size: 1.1rem;
            font-weight: 700;
            border-radius: 12px;
            border: none;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-cta:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 24px rgba(255,255,255,0.3);
            color: #333;
        }
        
        /* Footer */
        footer {
            background: #000;
            color: #fff;
            padding: 3rem 0;
            text-align: center;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .filter-group {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-box {
                min-width: 100%;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .product-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-custom fixed-top">
        <div class="container">
            <a class="navbar-brand-custom" href="index.php">
                <i class="bi bi-laptop me-2"></i><?php echo APP_NAME; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item">
                        <a class="nav-link-custom" href="#products">Browse</a>
                    </li>
                    <li class="nav-item ms-3">
                        <a href="auth/login.php" class="btn btn-nav btn-login">Login</a>
                    </li>
                    <li class="nav-item ms-2">
                        <a href="auth/register.php" class="btn btn-nav btn-register">Get Started</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container text-center">
            <h1 class="hero-title">Discover Your Perfect Laptop</h1>
            <p class="hero-subtitle">
                Browse our curated collection or get personalized recommendations<br>
                tailored specifically to your needs and preferences
            </p>
            <a href="auth/register.php" class="btn btn-primary-hero btn-hero">
                Get Personalized Recommendations <i class="bi bi-arrow-right ms-2"></i>
            </a>
        </div>
    </section>

    <!-- Filter Section -->
    <section class="filter-section" id="products">
        <div class="container">
            <form method="GET" action="#products">
                <div class="filter-group">
                    <div class="search-box">
                        <i class="bi bi-search search-icon"></i>
                        <input type="text" name="search" class="filter-input search-input" 
                               placeholder="Search by brand, model, or keyword..." 
                               value="<?php echo htmlspecialchars($searchQuery); ?>">
                    </div>
                    
                    <select name="brand" class="filter-select">
                        <option value="">All Brands</option>
                        <?php foreach ($brands as $brand): ?>
                            <option value="<?php echo htmlspecialchars($brand['brand']); ?>" 
                                    <?php echo $brandFilter === $brand['brand'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($brand['brand']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="sort" class="filter-select">
                        <option value="newest" <?php echo $sortBy === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                        <option value="price_low" <?php echo $sortBy === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo $sortBy === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="name" <?php echo $sortBy === 'name' ? 'selected' : ''; ?>>Name A-Z</option>
                    </select>
                    
                    <button type="submit" class="btn-filter">
                        <i class="bi bi-funnel me-2"></i>Apply
                    </button>
                    
                    <a href="index.php#products" class="btn-reset">
                        <i class="bi bi-x-circle me-2"></i>Reset
                    </a>
                </div>
            </form>
        </div>
    </section>

    <!-- Products Section -->
    <section class="product-section">
        <div class="container">
            <div class="section-header">
                <div class="results-count">
                    Showing <strong><?php echo count($laptops); ?></strong> 
                    <?php echo count($laptops) === 1 ? 'laptop' : 'laptops'; ?>
                </div>
            </div>
            
            <?php if (count($laptops) > 0): ?>
                <div class="product-grid">
                    <?php foreach ($laptops as $laptop): ?>
                        <div class="product-card">
                            <div class="product-image-wrapper">
                                <?php 
                                // FIXED: Correct image path - try both locations
                                $imagePath = '';
                                if (!empty($laptop['thumbnail'])) {
                                    // Check multiple possible locations
                                    if (file_exists(__DIR__ . '/assets/uploads/' . $laptop['thumbnail'])) {
                                        $imagePath = 'assets/uploads/' . htmlspecialchars($laptop['thumbnail']);
                                    } elseif (file_exists(__DIR__ . '/uploads/items/' . $laptop['thumbnail'])) {
                                        $imagePath = 'uploads/items/' . htmlspecialchars($laptop['thumbnail']);
                                    }
                                }
                                
                                if ($imagePath): ?>
                                    <img src="<?php echo $imagePath; ?>" 
                                         alt="<?php echo htmlspecialchars($laptop['title']); ?>" 
                                         class="product-image"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <i class="bi bi-laptop product-placeholder" style="display:none;"></i>
                                <?php else: ?>
                                    <i class="bi bi-laptop product-placeholder"></i>
                                <?php endif; ?>
                                
                                <?php if ($laptop['stock_quantity'] > 0): ?>
                                    <div class="stock-badge">
                                        <i class="bi bi-check-circle me-1"></i>In Stock (<?php echo $laptop['stock_quantity']; ?>)
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="product-body">
                                <div class="product-brand"><?php echo htmlspecialchars($laptop['brand']); ?></div>
                                <h3 class="product-title"><?php echo htmlspecialchars($laptop['title']); ?></h3>
                                
                                <?php if (!empty($laptop['description'])): ?>
                                    <p class="product-description"><?php echo htmlspecialchars($laptop['description']); ?></p>
                                <?php endif; ?>
                                
                                <div class="product-specs">
                                    <?php if ($laptop['processor']): ?>
                                        <div class="spec-item">
                                            <i class="bi bi-cpu"></i>
                                            <?php echo htmlspecialchars(substr($laptop['processor'], 0, 15)); ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($laptop['ram_gb']): ?>
                                        <div class="spec-item">
                                            <i class="bi bi-memory"></i>
                                            <?php echo $laptop['ram_gb']; ?>GB RAM
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($laptop['storage_type'] && $laptop['storage_size_gb']): ?>
                                        <div class="spec-item">
                                            <i class="bi bi-device-hdd"></i>
                                            <?php echo $laptop['storage_size_gb']; ?>GB <?php echo $laptop['storage_type']; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($laptop['screen_size_inches']): ?>
                                        <div class="spec-item">
                                            <i class="bi bi-display"></i>
                                            <?php echo $laptop['screen_size_inches']; ?>" Display
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="product-price">LKR <?php echo number_format($laptop['price_lkr']); ?></div>
                                <a href="auth/register.php" class="btn-details">
                                    Get Personalized Match <i class="bi bi-arrow-right ms-2"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="bi bi-search"></i>
                    </div>
                    <h3 class="empty-title">No laptops found</h3>
                    <p class="empty-subtitle">Try adjusting your search or filters</p>
                    <a href="index.php#products" class="btn-reset mt-3">
                        <i class="bi bi-arrow-clockwise me-2"></i>Clear Filters
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <h2 class="cta-title">Not Sure Which Laptop to Choose?</h2>
            <p class="cta-subtitle">Take our smart assessment and get personalized recommendations<br>tailored to your exact needs</p>
            <a href="auth/register.php" class="btn-cta">
                Start Smart Assessment <i class="bi bi-arrow-right ms-2"></i>
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p class="mb-0">
                <i class="bi bi-laptop me-2"></i>&copy; 2025 <?php echo APP_NAME; ?>. 
                All rights reserved.
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
