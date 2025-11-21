<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Session.php';
require_once __DIR__ . '/../includes/Database.php';

Session::start();
if (!Session::isLoggedIn() || !Session::isAdmin()) {
    header('Location: ../auth/login.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$message = '';
$stats = ['imported' => 0, 'skipped' => 0, 'errors' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    
    if (($handle = fopen($file, 'r')) !== FALSE) {
        $header = fgetcsv($handle);
        $db->query("TRUNCATE TABLE products");
        
        while (($data = fgetcsv($handle)) !== FALSE) {
            if (count($data) < 6) {
                $stats['skipped']++;
                continue;
            }
            
            $itemId = trim($data[0] ?? '');
            $barcode = trim($data[1] ?? '');
            $itemName = trim($data[2] ?? '');
            $category = trim($data[3] ?? '');
            $price = floatval($data[4] ?? 0);
            $stock = intval($data[5] ?? 0);
            $location = trim($data[6] ?? '');
            
            if (empty($itemName) || $price <= 0) {
                $stats['skipped']++;
                continue;
            }
            
            $brand = extractBrand($itemName);
            $processor = extractProcessor($itemName);
            $processorGen = extractProcessorGen($itemName);
            $ramGb = extractRam($itemName);
            $storage = extractStorage($itemName);
            $gpu = extractGpu($itemName);
            $screenSize = extractScreenSize($itemName);
            $searchVector = buildSearchVector($itemName, $category, $brand, $processor);
            
            $stmt = $db->prepare("INSERT INTO products 
                (item_id, barcode, item_name, category, brand, processor, processor_gen, 
                ram_gb, storage_size, storage_type, gpu_model, screen_size, 
                unit_price, stock_quantity, location_name, search_vector) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->bind_param("ssssssiisissdiis", 
                $itemId, $barcode, $itemName, $category, $brand, $processor, $processorGen,
                $ramGb, $storage['size'], $storage['type'], $gpu, $screenSize,
                $price, $stock, $location, $searchVector
            );
            
            if ($stmt->execute()) {
                $stats['imported']++;
            } else {
                $stats['errors']++;
            }
            $stmt->close();
        }
        fclose($handle);
        $message = "Import completed. Imported: {$stats['imported']}, Skipped: {$stats['skipped']}, Errors: {$stats['errors']}";
    }
}

function extractBrand($text) {
    $brands = ['DELL', 'HP', 'LENOVO', 'ASUS', 'ACER', 'APPLE', 'MSI', 'RAZER', 'GIGABYTE', 'SAMSUNG'];
    foreach ($brands as $brand) {
        if (stripos($text, $brand) !== false) {
            return $brand;
        }
    }
    return '';
}

function extractProcessor($text) {
    if (preg_match('/(CORE\s*I[3579]|RYZEN\s*[3579]|M[123])/i', $text, $matches)) {
        return strtoupper($matches[0]);
    }
    return '';
}

function extractProcessorGen($text) {
    if (preg_match('/(\d+)(?:TH|ST|ND|RD)\s*GEN/i', $text, $matches)) {
        return intval($matches[1]);
    }
    if (preg_match('/I[3579]\s+(\d{4,5})/i', $text, $matches)) {
        return intval(substr($matches[1], 0, 2));
    }
    return 0;
}

function extractRam($text) {
    if (preg_match('/(\d+)\s*GB\s*(?:DDR[345]?\s*)?RAM/i', $text, $matches)) {
        return intval($matches[1]);
    }
    return 0;
}

function extractStorage($text) {
    if (preg_match('/(\d+)\s*(GB|TB)\s*(SSD|NVME|HDD)/i', $text, $matches)) {
        $size = intval($matches[1]);
        if (strtoupper($matches[2]) === 'TB') {
            $size *= 1024;
        }
        return ['size' => $size, 'type' => strtoupper($matches[3])];
    }
    return ['size' => 0, 'type' => ''];
}

function extractGpu($text) {
    if (preg_match('/(RTX|GTX|MX|RADEON|IRIS|VEGA)\s*(\w+)?/i', $text, $matches)) {
        return trim($matches[0]);
    }
    return '';
}

function extractScreenSize($text) {
    if (preg_match('/(\d+\.?\d*)\s*(?:INCH|")/i', $text, $matches)) {
        return floatval($matches[1]);
    }
    return 0;
}

function buildSearchVector($name, $category, $brand, $processor) {
    return implode(' ', array_filter([$name, $category, $brand, $processor]));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="card shadow">
            <div class="card-header bg-dark text-white">
                <h4 class="mb-0">Import Inventory from CSV</h4>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Select CSV File</label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                        <div class="form-text">Upload full_stock-1.csv file</div>
                    </div>
                    <button type="submit" class="btn btn-primary">Import Products</button>
                    <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
