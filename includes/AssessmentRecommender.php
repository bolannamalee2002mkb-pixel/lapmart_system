<?php

class AssessmentRecommender {
    private $db;
    private $baseUrl;
    private $model;
    private $logFile;
    
    private const MAX_RETRIES = 3;
    private const TIMEOUT_SECONDS = 60;
    private const MAX_LAPTOPS = 30;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->baseUrl = 'http://localhost:11434/api';
        $this->model = 'llama3.2:3b-instruct-q4_K_M';
        $this->logFile = __DIR__ . '/../logs/ollama_recommendations.log';
        
        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
    }
    
    public function generateRecommendations($assessmentData, $mlScores) {
        try {
            $this->log("Starting recommendation generation");
            
            $allLaptops = $this->getAllAvailableLaptops();
            
            if (empty($allLaptops)) {
                $this->log("No laptops available");
                return [
                    'success' => false,
                    'message' => 'No laptops available in inventory.'
                ];
            }
            
            $this->log("Found " . count($allLaptops) . " laptops");
            
            $aiResult = $this->analyzeWithOllama($assessmentData, $allLaptops, $mlScores);
            
            $this->log("Analysis completed");
            
            return [
                'success' => true,
                'ai_reasoning' => $aiResult['reasoning'],
                'recommendations' => $aiResult['laptops'],
                'total_analyzed' => count($allLaptops)
            ];
            
        } catch (Exception $e) {
            $this->log("ERROR: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }
    
    private function getAllAvailableLaptops() {
        $sql = "SELECT id, title, brand, model, processor, ram_gb, storage_type, storage_size_gb, 
                graphics_card, screen_size_inches, operating_system, price_lkr, stock_quantity, thumbnail
                FROM items
                WHERE stock_quantity > 0 AND status = 'active'
                ORDER BY price_lkr DESC LIMIT ?";
        
        $limit = self::MAX_LAPTOPS;
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        return $result;
    }

    
    private function analyzeWithOllama($assessment, $laptops, $mlScores) {
        $prompt = $this->buildPrompt($assessment, $laptops, $mlScores);
        
        $messages = [
            ['role' => 'system', 'content' => 'You are a laptop consultant. Recommend laptops with detailed reasoning.'],
            ['role' => 'user', 'content' => $prompt]
        ];
        
        $response = $this->callOllamaAPI($messages);
        return $this->parseAIResponse($response, $laptops);
    }
    
    private function buildPrompt($data, $laptops, $mlScores) {
        $prompt = "CUSTOMER PROFILE:\n\n";
        $prompt .= "Age: " . ($data['customer_age_group'] ?? 'Unknown') . "\n";
        $prompt .= "Occupation: " . ($data['occupation'] ?? 'Unknown') . "\n";
        $prompt .= "Income: " . ($data['monthly_income'] ?? 'Unknown') . " LKR\n";
        $prompt .= "Experience: " . ($data['customer_experience'] ?? 'Unknown') . "\n\n";
        
        $prompt .= "REQUIREMENTS:\n";
        $prompt .= "Usage: " . ($data['intended_usage'] ?? 'General') . "\n";
        $prompt .= "Daily Hours: " . ($data['daily_hours'] ?? 'Unknown') . "\n";
        $prompt .= "Location: " . ($data['usage_location'] ?? 'Unknown') . "\n";
        $prompt .= "Software: " . ($data['software_applications'] ?? 'General') . "\n";
        $prompt .= "Important: " . ($data['important_feature'] ?? 'Performance') . "\n";
        $prompt .= "Budget: " . ($data['budget_range'] ?? 'Mid-range') . "\n";
        $prompt .= "Performance: " . ($data['performance_needed'] ?? 'Moderate') . "\n";
        $prompt .= "Portability: " . ($data['portability_preference'] ?? 'Neutral') . "\n";
        $prompt .= "Battery: " . ($data['battery_life_preference'] ?? 'Moderate') . "\n\n";
        
        $prompt .= "ML SCORES:\n";
        $prompt .= "Satisfaction: " . ($mlScores['satisfaction'] ?? 'N/A') . "/5\n";
        $prompt .= "Recommendation: " . ($mlScores['recommendation'] ?? 'N/A') . "/5\n\n";
        
        $prompt .= "INVENTORY:\n\n";
        
        foreach ($laptops as $i => $laptop) {
            $prompt .= sprintf("%d. %s\n   %s | %s | LKR %s\n   RAM: %dGB | Storage: %dGB %s | GPU: %s\n\n",
                $i + 1, $laptop['title'], $laptop['brand'] ?? 'Unknown', $laptop['model'] ?? 'Unknown',
                number_format($laptop['price_lkr']), $laptop['ram_gb'] ?? 0,
                $laptop['storage_size_gb'] ?? 0, $laptop['storage_type'] ?? 'SSD',
                $laptop['graphics_card'] ?? 'Integrated');
        }
        
        $prompt .= "\nRecommend top 3 laptops with specific reasons based on customer needs. Only use laptops from the list.";
        return $prompt;
    }
    
    private function callOllamaAPI($messages, $retries = 0) {
        $data = [
            'model' => $this->model,
            'messages' => $messages,
            'stream' => false,
            'options' => ['temperature' => 0.4, 'num_ctx' => 4096, 'num_predict' => 800, 'top_p' => 0.9, 'repeat_penalty' => 1.15]
        ];
        
        $ch = curl_init($this->baseUrl . '/chat');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT => self::TIMEOUT_SECONDS
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200 && $retries < self::MAX_RETRIES) {
            $this->log("Retry " . ($retries + 1));
            sleep(2);
            return $this->callOllamaAPI($messages, $retries + 1);
        }
        
        if ($httpCode !== 200) {
            throw new Exception("Ollama unavailable");
        }
        
        $result = json_decode($response, true);
        if (!isset($result['message']['content'])) {
            throw new Exception("Invalid response");
        }
        
        return $result['message']['content'];
    }
    
    private function parseAIResponse($response, $laptops) {
    $recommended = [];
    
    foreach ($laptops as $laptop) {
        if (stripos($response, $laptop['title']) !== false || 
            stripos($response, substr($laptop['title'], 0, 40)) !== false) {
            
            $recommended[] = [
                'id' => $laptop['id'],
                'title' => $laptop['title'],
                'brand' => $laptop['brand'] ?? 'Unknown',
                'model' => $laptop['model'] ?? 'Unknown',
                'price' => $laptop['price_lkr'],
                'ram' => $laptop['ram_gb'] ?? 0,
                'storage' => $laptop['storage_size_gb'] ?? 0,
                'storage_type' => $laptop['storage_type'] ?? 'SSD',
                'gpu' => $laptop['graphics_card'] ?? 'Integrated',
                'processor' => $laptop['processor'] ?? 'Unknown',
                'screen_size' => $laptop['screen_size_inches'] ?? 0,
                'stock' => $laptop['stock_quantity'],
                'thumbnail' => $laptop['thumbnail'] ?? null
            ];
        }
        
        if (count($recommended) >= 3) break;
    }
    
    if (empty($recommended)) {
        foreach (array_slice($laptops, 0, 3) as $laptop) {
            $recommended[] = [
                'id' => $laptop['id'],
                'title' => $laptop['title'],
                'brand' => $laptop['brand'] ?? 'Unknown',
                'model' => $laptop['model'] ?? 'Unknown',
                'price' => $laptop['price_lkr'],
                'ram' => $laptop['ram_gb'] ?? 0,
                'storage' => $laptop['storage_size_gb'] ?? 0,
                'storage_type' => $laptop['storage_type'] ?? 'SSD',
                'gpu' => $laptop['graphics_card'] ?? 'Integrated',
                'processor' => $laptop['processor'] ?? 'Unknown',
                'screen_size' => $laptop['screen_size_inches'] ?? 0,
                'stock' => $laptop['stock_quantity'],
                'thumbnail' => $laptop['thumbnail'] ?? null
            ];
        }
    }
    
    return ['reasoning' => $response, 'laptops' => $recommended];
}

    
    private function log($message) {
        $timestamp = date('Y-m-d H:i:s');
        @file_put_contents($this->logFile, "[$timestamp] $message\n", FILE_APPEND);
    }
    
    public function isAvailable() {
        try {
            $ch = curl_init($this->baseUrl . '/tags');
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3]);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return $httpCode === 200;
        } catch (Exception $e) {
            return false;
        }
    }
}
