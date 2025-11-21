<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Session.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Database.php';

Session::start();

if (!Session::isLoggedIn() || !Session::isCustomer()) {
    header('Location: ../auth/login.php');
    exit;
}

$auth = new Auth();
$user = $auth->getUserById(Session::getUserId());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assessment - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .assessment-wrapper {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 30px 0;
        }
        
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .step-item {
            text-align: center;
            flex: 1;
            min-width: 120px;
            margin: 10px 5px;
            cursor: pointer;
        }
        
        .step-number {
            width: 50px;
            height: 50px;
            line-height: 50px;
            background-color: #ddd;
            border-radius: 50%;
            display: inline-block;
            margin-bottom: 10px;
            font-weight: bold;
            color: #333;
            transition: all 0.3s ease;
        }
        
        .step-item.active .step-number {
            background-color: #0d6efd;
            color: white;
            box-shadow: 0 0 15px rgba(13, 110, 253, 0.5);
        }
        
        .step-item.completed .step-number {
            background-color: #198754;
            color: white;
        }
        
        .form-section {
            display: none;
        }
        
        .form-section.active {
            display: block;
            animation: fadeInSlide 0.3s ease;
        }
        
        @keyframes fadeInSlide {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .progress-bar-custom {
            height: 8px;
            border-radius: 10px;
            background-color: #e9ecef;
            margin-bottom: 30px;
        }
        
        .progress-bar-custom .progress-fill {
            height: 100%;
            background-color: #0d6efd;
            border-radius: 10px;
            transition: width 0.3s ease;
        }
        
        .assessment-card {
            border: none;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            border-radius: 15px;
        }
        
        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #0d6efd;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid #0d6efd;
        }
        
        .loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0,0,0,0.8);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            flex-direction: column;
        }
        
        .loading-overlay.active {
            display: flex;
        }
        
        .spinner-custom {
            width: 60px;
            height: 60px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #0d6efd;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .results-card {
            background: #00416A;  /* fallback for old browsers */
background: -webkit-linear-gradient(to right, #E4E5E6, #00416A);  /* Chrome 10-25, Safari 5.1-6 */
background: linear-gradient(to right, #E4E5E6, #00416A); /* W3C, IE 10+/ Edge, Firefox 16+, Chrome 26+, Opera 12+, Safari 7+ */

            color: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
        }
        
        .score-display {
            font-size: 4rem;
            font-weight: 700;
            text-align: center;
            margin: 30px 0;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="assessment-wrapper">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 mx-auto">
                    <div class="text-center mb-4">
                        <h1 class="fw-bold mb-2">Comprehensive Laptop Assessment</h1>
                        <p class="text-muted">Complete all sections for accurate ML-powered recommendations</p>
                    </div>

                    <div class="step-indicator assessment-card p-4 mb-4">
                        <div class="step-item active" data-step="1">
                            <div class="step-number">1</div>
                            <div class="step-title">Personal Profile</div>
                        </div>
                        <div class="step-item" data-step="2">
                            <div class="step-number">2</div>
                            <div class="step-title">Laptop Specs</div>
                        </div>
                        <div class="step-item" data-step="3">
                            <div class="step-number">3</div>
                            <div class="step-title">Usage Details</div>
                        </div>
                        <div class="step-item" data-step="4">
                            <div class="step-number">4</div>
                            <div class="step-title">Preferences</div>
                        </div>
                    </div>

                    <div class="progress-bar-custom mb-4">
                        <div id="progressFill" class="progress-fill" style="width: 25%;"></div>
                    </div>

                    <div class="assessment-card card">
                        <div class="card-body p-5">
                            <form id="assessmentForm">
                                <!-- STEP 1: Personal Profile -->
                                <div class="form-section active" data-step="1">
                                    <h3 class="section-title">Personal Profile Information</h3>

                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Age Group</label>
                                        <select name="customer_age_group" class="form-select form-select-lg" required>
                                            <option value="">Select your age group</option>
                                            <option value="18-25">18-25 Years</option>
                                            <option value="26-35">26-35 Years</option>
                                            <option value="36-45">36-45 Years</option>
                                            <option value="46-55">46-55 Years</option>
                                            <option value="55+">55+ Years</option>
                                        </select>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Occupation</label>
                                        <select name="occupation" class="form-select form-select-lg" required>
                                            <option value="">Select your occupation</option>
                                            <option value="Student">Student</option>
                                            <option value="Software Developer">Software Developer</option>
                                            <option value="Business Professional">Business Professional</option>
                                            <option value="Engineer">Engineer</option>
                                            <option value="Entrepreneur">Entrepreneur</option>
                                            <option value="Government Employee">Government Employee</option>
                                            <option value="Healthcare Worker">Healthcare Worker</option>
                                            <option value="Teacher">Teacher</option>
                                        </select>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Monthly Income (LKR)</label>
                                        <select name="monthly_income" class="form-select form-select-lg" required>
                                            <option value="">Select income range</option>
                                            <option value="Under 50k">Under 50,000</option>
                                            <option value="50k-100k">50,000 - 100,000</option>
                                            <option value="100k-200k">100,000 - 200,000</option>
                                            <option value="200k-400k">200,000 - 400,000</option>
                                            <option value="400k-600k">400,000 - 600,000</option>
                                            <option value="600k+">600,000+</option>
                                        </select>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Computer Experience Level</label>
                                        <select name="customer_experience" class="form-select form-select-lg" required>
                                            <option value="">Select experience level</option>
                                            <option value="Beginner">Beginner</option>
                                            <option value="Intermediate">Intermediate</option>
                                            <option value="Advanced">Advanced</option>
                                            <option value="Expert">Expert</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- STEP 2: Laptop Specifications -->
                                <div class="form-section" data-step="2">
                                    <h3 class="section-title">Laptop Specifications</h3>

                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Preferred Brand</label>
                                        <select name="brand" class="form-select form-select-lg" required>
                                            <option value="">Select brand</option>
                                            <option value="ASUS">ASUS</option>
                                            <option value="Acer">Acer</option>
                                            <option value="Apple">Apple</option>
                                            <option value="Dell">Dell</option>
                                            <option value="HP">HP</option>
                                            <option value="Lenovo">Lenovo</option>
                                            <option value="MSI">MSI</option>
                                            <option value="Toshiba">Toshiba</option>
                                        </select>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Processor Type</label>
                                        <select name="processor" class="form-select form-select-lg" required>
                                            <option value="">Select processor</option>
                                            <option value="AMD Ryzen 3">AMD Ryzen 3</option>
                                            <option value="AMD Ryzen 5">AMD Ryzen 5</option>
                                            <option value="AMD Ryzen 7">AMD Ryzen 7</option>
                                            <option value="AMD Ryzen 9">AMD Ryzen 9</option>
                                            <option value="Apple M1">Apple M1</option>
                                            <option value="Apple M2">Apple M2</option>
                                            <option value="Apple M3">Apple M3</option>
                                            <option value="Apple M4">Apple M4</option>
                                            <option value="Intel Celeron">Intel Celeron</option>
                                            <option value="Intel Core i3">Intel Core i3</option>
                                            <option value="Intel Core i5">Intel Core i5</option>
                                            <option value="Intel Core i7">Intel Core i7</option>
                                            <option value="Intel Core i9">Intel Core i9</option>
                                            <option value="Intel Pentium">Intel Pentium</option>
                                        </select>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-bold">RAM (GB)</label>
                                            <select name="ram_gb" class="form-select form-select-lg" required>
                                                <option value="">Select RAM</option>
                                                <option value="4">4 GB</option>
                                                <option value="8">8 GB</option>
                                                <option value="16">16 GB</option>
                                                <option value="32">32 GB</option>
                                                <option value="64">64 GB</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-bold">Storage Type</label>
                                            <select name="storage_type" class="form-select form-select-lg" required>
                                                <option value="">Select storage type</option>
                                                <option value="HDD">HDD</option>
                                                <option value="SSD">SSD</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Storage Size (GB)</label>
                                        <select name="storage_size_gb" class="form-select form-select-lg" required>
                                            <option value="">Select storage size</option>
                                            <option value="256">256 GB</option>
                                            <option value="500">500 GB</option>
                                            <option value="512">512 GB</option>
                                            <option value="1000">1 TB (1000 GB)</option>
                                            <option value="2000">2 TB (2000 GB)</option>
                                        </select>
                                    </div>

                                    <!-- Graphics Card with EXACT label encoder values -->
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Graphics Card</label>
                                        <select name="graphics_card" class="form-select form-select-lg" required>
                                            <option value="">Select graphics card</option>
                                            <option value="AMD Radeon">AMD Radeon</option>
                                            <option value="Apple Integrated">Apple Integrated</option>
                                            <option value="Intel Integrated">Intel Integrated</option>
                                            <option value="NVIDIA GTX 1650">NVIDIA GTX 1650</option>
                                            <option value="NVIDIA RTX 3050">NVIDIA RTX 3050</option>
                                            <option value="NVIDIA RTX 3060">NVIDIA RTX 3060</option>
                                            <option value="NVIDIA RTX 3070">NVIDIA RTX 3070</option>
                                            <option value="NVIDIA RTX 4060">NVIDIA RTX 4060</option>
                                            <option value="NVIDIA RTX 4070">NVIDIA RTX 4070</option>
                                            <option value="NVIDIA RTX 4080">NVIDIA RTX 4080</option>
                                        </select>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-bold">Screen Size (inches)</label>
                                            <select name="screen_size_inches" class="form-select form-select-lg" required>
                                                <option value="">Select screen size</option>
                                                <option value="13.3">13.3 inches</option>
                                                <option value="14.0">14.0 inches</option>
                                                <option value="15.6">15.6 inches</option>
                                                <option value="17.3">17.3 inches</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-bold">Operating System</label>
                                            <select name="operating_system" class="form-select form-select-lg" required>
                                                <option value="">Select OS</option>
                                                <option value="Windows 10">Windows 10</option>
                                                <option value="Windows 11">Windows 11</option>
                                                <option value="macOS">macOS</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-bold">Warranty (Years)</label>
                                            <select name="warranty_years" class="form-select form-select-lg" required>
                                                <option value="">Select warranty</option>
                                                <option value="1">1 Year</option>
                                                <option value="2">2 Years</option>
                                                <option value="3">3 Years</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-bold">Price (LKR)</label>
                                            <input type="number" name="price_lkr" class="form-control form-control-lg" 
                                                   placeholder="Enter price in LKR" required min="50000" max="1000000">
                                        </div>
                                    </div>
                                </div>

                                <!-- STEP 3: Usage Details -->
                                <div class="form-section" data-step="3">
                                    <h3 class="section-title">Usage Details</h3>

                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Intended Usage</label>
                                        <select name="intended_usage" class="form-select form-select-lg" required>
                                            <option value="">Select primary usage</option>
                                            <option value="Gaming">Gaming</option>
                                            <option value="General Use">General Use</option>
                                            <option value="Office Work">Office Work</option>
                                            <option value="Professional/Creative">Professional/Creative</option>
                                            <option value="Studying/Academic">Studying/Academic</option>
                                        </select>
                                    </div>

                                    <!-- Daily Hours with EXACT label encoder values -->
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Daily Usage Hours</label>
                                        <select name="daily_hours" class="form-select form-select-lg" required>
                                            <option value="">Select usage hours</option>
                                            <option value="1-3 hours">1-3 hours</option>
                                            <option value="3-5 hours">3-5 hours</option>
                                            <option value="5-8 hours">5-8 hours</option>
                                            <option value="8-12 hours">8-12 hours</option>
                                            <option value="More than 12 hours">More than 12 hours</option>
                                        </select>
                                    </div>

                                    <!-- Important Feature with EXACT label encoder values -->
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Most Important Feature</label>
                                        <select name="important_feature" class="form-select form-select-lg" required>
                                            <option value="">Select most important feature</option>
                                            <option value="Brand reliability">Brand reliability</option>
                                            <option value="Good display">Good display</option>
                                            <option value="Good graphics">Good graphics</option>
                                            <option value="High performance/Speed">High performance/Speed</option>
                                            <option value="Large storage">Large storage</option>
                                            <option value="Lightweight/Portable">Lightweight/Portable</option>
                                            <option value="Long battery life">Long battery life</option>
                                            <option value="Low price">Low price</option>
                                        </select>
                                    </div>

                                    <!--  Usage Location with EXACT label encoder values -->
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Usage Location</label>
                                        <select name="usage_location" class="form-select form-select-lg" required>
                                            <option value="">Select primary location</option>
                                            <option value="Home/Office (stationary)">Home/Office (stationary)</option>
                                            <option value="Multiple locations daily">Multiple locations daily</option>
                                            <option value="Outdoor/Field work">Outdoor/Field work</option>
                                            <option value="Travel frequently">Travel frequently</option>
                                            <option value="University/Workplace">University/Workplace</option>
                                        </select>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Software Applications (Select multiple)</label>
                                        <select name="software_applications[]" class="form-select form-select-lg" multiple required size="10">
                                            <option value="Web browsers">Web Browsers</option>
                                            <option value="Microsoft Office Suite">Microsoft Office Suite</option>
                                            <option value="Adobe Creative Suite">Adobe Creative Suite</option>
                                            <option value="Communication tools">Communication tools</option>
                                            <option value="Programming IDEs">Programming IDEs</option>
                                            <option value="Gaming software">Gaming software</option>
                                            <option value="Data analysis tools">Data analysis tools</option>
                                            <option value="Video editing software">Video editing software</option>
                                            <option value="Multimedia players">Multimedia players</option>
                                            <option value="Educational software">Educational software</option>
                                            <option value="Business applications">Business applications</option>
                                            <option value="CAD software">CAD software</option>
                                        </select>
                                        <small class="form-text text-muted">Hold Ctrl (Windows) or Cmd (Mac) to select multiple</small>
                                    </div>
                                </div>

                                <!-- STEP 4: Preferences -->
                                <div class="form-section" data-step="4">
                                    <h3 class="section-title">Budget & Preferences</h3>

                                    <!--  Budget Range with EXACT label encoder values -->
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Budget Range (LKR)</label>
                                        <select name="budget_range" class="form-select form-select-lg" required>
                                            <option value="">Select budget range</option>
                                            <option value="Budget (40k-70k)">Budget (40k - 70k)</option>
                                            <option value="Mid-range (70k-150k)">Mid-range (70k - 150k)</option>
                                            <option value="Premium (150k-300k)">Premium (150k - 300k)</option>
                                            <option value="High-end (300k+)">High-end (300k+)</option>
                                        </select>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Performance Needed</label>
                                        <select name="performance_needed" class="form-select form-select-lg" required>
                                            <option value="">Select performance level</option>
                                            <option value="Basic">Basic</option>
                                            <option value="Moderate">Moderate</option>
                                            <option value="High">High</option>
                                            <option value="Extreme">Extreme</option>
                                        </select>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Portability Preference</label>
                                        <select name="portability_preference" class="form-select form-select-lg" required>
                                            <option value="">Select portability importance</option>
                                            <option value="Not Important">Not Important</option>
                                            <option value="Neutral">Neutral</option>
                                            <option value="Important">Important</option>
                                            <option value="Very Important">Very Important</option>
                                        </select>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Battery Life Preference</label>
                                        <select name="battery_life_preference" class="form-select form-select-lg" required>
                                            <option value="">Select battery importance</option>
                                            <option value="Not Important">Not Important</option>
                                            <option value="Moderate">Moderate</option>
                                            <option value="Important">Important</option>
                                            <option value="Critical">Critical</option>
                                        </select>
                                    </div>

                                </div>

                                <div class="d-flex justify-content-between mt-4">
                                    <button type="button" id="prevBtn" class="btn btn-secondary btn-lg px-5" style="display: none;">
                                        Previous
                                    </button>
                                    <button type="button" id="nextBtn" class="btn btn-primary btn-lg px-5">
                                        Next
                                    </button>
                                    <button type="submit" id="submitBtn" class="btn btn-success btn-lg px-5" style="display: none;">
                                        Get ML Prediction
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div id="resultsSection" class="d-none mt-5">
                        <div class="results-card">
                            <h2 class="text-center mb-4">ML Prediction Results</h2>
                            <div id="predictionResult"></div>
                            <div class="text-center mt-4">
                                <a href="recommendations.php" class="btn btn-light btn-lg px-5">View All Recommendations</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner-custom"></div>
        <p class="text-white mt-3 fs-5">Processing your assessment with ML models...</p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../assets/js/assessment.js"></script>
</body>
</html>
