<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<style>
    .navbar-custom {
        background: #212529;
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        padding: 0.75rem 0;
    }
    
    .navbar-brand-custom {
        font-size: 1.25rem;
        font-weight: 700;
        letter-spacing: 0.5px;
        color: white !important;
        transition: opacity 0.3s ease;
    }
    
    .navbar-brand-custom:hover {
        opacity: 0.85;
    }
    
    .nav-link-custom {
        color: rgba(255, 255, 255, 0.75) !important;
        font-weight: 500;
        padding: 0.5rem 1rem !important;
        margin: 0 0.25rem;
        border-radius: 6px;
        transition: all 0.3s ease;
        font-size: 0.95rem;
    }
    
    .nav-link-custom:hover {
        color: white !important;
        background: rgba(255, 255, 255, 0.1);
    }
    
    .nav-link-custom.active {
        color: white !important;
        background: rgba(255, 255, 255, 0.15);
        font-weight: 600;
    }
    
    .nav-link-logout {
        color: #dc3545 !important;
        font-weight: 600;
    }
    
    .nav-link-logout:hover {
        background: rgba(220, 53, 69, 0.1) !important;
        color: #ff4757 !important;
    }
    
    .navbar-toggler-custom {
        border: 1px solid rgba(255, 255, 255, 0.1);
        padding: 0.5rem 0.75rem;
    }
    
    .navbar-toggler-custom:focus {
        box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.1);
    }
    
    @media (max-width: 991px) {
        .nav-link-custom {
            margin: 0.25rem 0;
        }
    }
</style>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand navbar-brand-custom" href="dashboard.php">
            <i class="bi bi-laptop me-2"></i><?php echo APP_NAME; ?>
        </a>
        
        <button class="navbar-toggler navbar-toggler-custom" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link nav-link-custom <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                        <i class="bi bi-speedometer2 me-1"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-custom <?php echo $currentPage === 'assessment.php' ? 'active' : ''; ?>" href="assessment.php">
                        <i class="bi bi-clipboard-check me-1"></i> Assessment
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-custom <?php echo $currentPage === 'recommendations.php' ? 'active' : ''; ?>" href="recommendations.php">
                        <i class="bi bi-star me-1"></i> Recommendations
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-custom <?php echo $currentPage === 'support.php' ? 'active' : ''; ?>" href="support.php">
                        <i class="bi bi-headset me-1"></i> Support
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-custom <?php echo $currentPage === 'profile.php' ? 'active' : ''; ?>" href="profile.php">
                        <i class="bi bi-person-circle me-1"></i> Profile
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-custom nav-link-logout" href="../auth/logout.php">
                        <i class="bi bi-box-arrow-right me-1"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
