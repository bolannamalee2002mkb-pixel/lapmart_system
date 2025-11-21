<?php

class OllamaAI {
    private $baseUrl = 'http://localhost:11434/api';
    private $model = 'llama3.2:3b-instruct-q4_K_M';
    private $mlApiUrl = 'http://127.0.0.1:5000';
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * RAG: Semantic search via Flask API with gaming GPU filter
     */
    private function retrieveRelevantProducts($query, $limit = 5) {
        try {
            $ch = curl_init($this->mlApiUrl . '/hybrid_search');
            
            $filters = $this->extractFilters($query);
            
            $postData = json_encode([
                'query' => $query,
                'top_k' => $limit,
                'filters' => $filters
            ]);
            
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $postData,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_TIMEOUT => 10
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200) {
                $result = json_decode($response, true);
                if ($result['success']) {
                    return $result['laptops'];
                }
            }
            
            error_log("Flask API failed, using database fallback");
            return $this->fallbackDatabaseQuery($query, $limit);
            
        } catch (Exception $e) {
            error_log("Semantic search error: " . $e->getMessage());
            return $this->fallbackDatabaseQuery($query, $limit);
        }
    }
    
    private function extractFilters($query) {
        $filters = [];
        $query_lower = strtolower($query);
        
        // Gaming detection with GPU requirement
        if (strpos($query_lower, 'gaming') !== false || 
            strpos($query_lower, 'game') !== false ||
            strpos($query_lower, 'aaa') !== false) {
            $filters['require_dedicated_gpu'] = true;
            $filters['min_ram'] = (strpos($query_lower, 'aaa') !== false) ? 16 : 8;
        }
        
        // Development/Programming
        if (strpos($query_lower, 'programming') !== false || 
            strpos($query_lower, 'developer') !== false ||
            strpos($query_lower, 'coding') !== false ||
            strpos($query_lower, 'android studio') !== false ||
            strpos($query_lower, 'vm') !== false ||
            strpos($query_lower, 'virtual') !== false) {
            $filters['min_ram'] = 16;
        }
        
        // SSD requirement
        if (strpos($query_lower, 'ssd') !== false) {
            $filters['storage_type'] = 'SSD';
        }
        
        // Price extraction
        if (preg_match('/under|below\s+(\d+)k?/i', $query_lower, $matches)) {
            $price = intval($matches[1]);
            if ($price < 1000) $price *= 1000;
            $filters['max_price'] = $price;
        }
        
        return $filters;
    }
    
    private function fallbackDatabaseQuery($query, $limit) {
        $keywords = $this->extractKeywords($query);
        
        if (empty($keywords)) {
            $stmt = $this->db->prepare("
                SELECT * FROM items 
                WHERE status = 'active' AND stock_quantity > 0 
                ORDER BY price_lkr DESC LIMIT ?
            ");
            $stmt->bind_param("i", $limit);
        } else {
            $searchPattern = '%' . implode('%', $keywords) . '%';
            $stmt = $this->db->prepare("
                SELECT * FROM items 
                WHERE status = 'active' AND stock_quantity > 0
                AND (title LIKE ? OR brand LIKE ? OR processor LIKE ? OR graphics_card LIKE ? OR description LIKE ?)
                ORDER BY price_lkr DESC LIMIT ?
            ");
            $stmt->bind_param("sssssi", $searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern, $limit);
        }
        
        $stmt->execute();
        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $result;
    }
    
    private function extractKeywords($text) {
        $text = strtolower($text);
        $stopwords = ['a', 'an', 'the', 'is', 'are', 'was', 'were', 'i', 'you', 'me', 'my', 'for', 'to', 'with', 'need', 'want'];
        $words = preg_split('/\s+/', $text);
        $keywords = [];
        
        foreach ($words as $word) {
            $word = trim($word, '.,!?;:');
            if (strlen($word) > 2 && !in_array($word, $stopwords)) {
                $keywords[] = $word;
            }
        }
        
        return array_unique($keywords);
    }
    
    private function formatProductContext($products) {
        if (empty($products)) {
            return "INVENTORY STATUS: No laptops match the search criteria.\n\nINSTRUCTION: Inform the user politely that we don't have laptops matching their exact requirements. Suggest checking back later or contacting support.";
        }
        
        $context = "AVAILABLE INVENTORY (Retrieved via AI semantic matching):\n\n";
        
        foreach (array_slice($products, 0, 5) as $i => $product) {
            $context .= sprintf("%d. %s\n", $i + 1, $product['title']);
            $context .= sprintf("   Brand: %s | Model: %s\n", $product['brand'], $product['model']);
            $context .= sprintf("   Price: LKR %s\n", number_format($product['price_lkr'], 0));
            $context .= sprintf("   Stock: %d units\n", $product['stock_quantity']);
            
            if (!empty($product['processor'])) {
                $context .= sprintf("   Processor: %s\n", $product['processor']);
            }
            if ($product['ram_gb'] > 0) {
                $context .= sprintf("   RAM: %dGB\n", $product['ram_gb']);
            }
            if ($product['storage_size_gb'] > 0) {
                $context .= sprintf("   Storage: %dGB %s\n", $product['storage_size_gb'], $product['storage_type']);
            }
            if (!empty($product['graphics_card'])) {
                $context .= sprintf("   Graphics: %s\n", $product['graphics_card']);
            }
            if ($product['screen_size_inches'] > 0) {
                $context .= sprintf("   Screen: %.1f inches\n", $product['screen_size_inches']);
            }
            
            if (isset($product['hybrid_score'])) {
                $context .= sprintf("   AI Match Score: %.0f%%\n", $product['hybrid_score'] * 100);
            }
            
            $context .= "\n";
        }
        
        $context .= "END OF INVENTORY\n";
        $context .= "CRITICAL: ONLY recommend products from this list. Explain WHY each laptop matches the user's needs based on specifications.";
        
        return $context;
    }
    
    private function buildSystemPrompt($inventoryContext) {
        return "You are LapMart AI - an intelligent laptop recommendation assistant powered by semantic AI and machine learning.

ABSOLUTE RULES:
1. ONLY discuss laptops and computer technology
2. REFUSE non-laptop questions politely: \"I can only assist with laptop recommendations and technical queries. Please ask about laptops.\"
3. ONLY recommend products from the inventory below (retrieved via AI similarity matching)
4. NEVER invent or hallucinate products not in the inventory
5. If no suitable match exists, be honest and say so

{$inventoryContext}

GAMING LAPTOP REQUIREMENTS (CRITICAL):
- MUST have dedicated GPU (NVIDIA GTX/RTX series, AMD Radeon RX, Intel Arc)
- Minimum 8GB RAM (16GB recommended for AAA games)
- SSD storage strongly preferred
- DO NOT recommend laptops with 'Intel Iris Xe', 'Intel UHD', 'Intel Integrated', or 'Apple Integrated' graphics for gaming
- If no suitable gaming laptop exists in inventory, state: \"We currently don't have gaming laptops with dedicated graphics cards in stock for serious gaming.\"

DEVELOPMENT/PROGRAMMING REQUIREMENTS:
- Minimum 16GB RAM for VMs, IDEs, and multitasking
- SSD required for fast compilation
- Modern processor (8th gen Intel+ or Ryzen 5+)

BUSINESS/OFFICE REQUIREMENTS:
- 8GB RAM minimum
- Focus on reliability, build quality, warranty
- Integrated graphics acceptable

STUDENT/BASIC USE:
- 8GB RAM minimum
- Focus on portability, battery life, value for money

RESPONSE FORMAT:
1. State the detected use case first
2. List ONLY suitable laptops with clear reasoning
3. Explain specs in simple, user-friendly terms
4. Be honest if no suitable match exists
5. Always mention: price, key specs, stock availability, and WHY it matches their needs

STYLE: Professional, helpful, concise. Avoid jargon unless explaining technical terms.";
    }
    
    public function chat($userMessage, $conversationHistory = []) {
        // RAG: Retrieve via semantic search
        $products = $this->retrieveRelevantProducts($userMessage, 5);
        
        // Format context
        $inventoryContext = $this->formatProductContext($products);
        $systemPrompt = $this->buildSystemPrompt($inventoryContext);
        
        // Build messages
        $messages = [['role' => 'system', 'content' => $systemPrompt]];
        
        // Add last 3 conversation turns for context
        foreach (array_slice($conversationHistory, -3) as $msg) {
            $messages[] = ['role' => 'user', 'content' => $msg['message']];
            $messages[] = ['role' => 'assistant', 'content' => $msg['response']];
        }
        
        $messages[] = ['role' => 'user', 'content' => $userMessage];
        
        // Call Ollama
        $response = $this->callOllama($messages);
        
        return [
            'response' => $response,
            'matched_products' => array_slice(array_column($products, 'id'), 0, 5)
        ];
    }
    
    private function callOllama($messages) {
        $data = [
            'model' => $this->model,
            'messages' => $messages,
            'stream' => false,
            'options' => [
                'temperature' => 0.7,
                'top_p' => 0.9,
                'num_ctx' => 4096,
                'num_predict' => 500
            ]
        ];
        
        $ch = curl_init($this->baseUrl . '/chat');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT => 60
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error || $httpCode !== 200) {
            throw new Exception('Ollama API error: ' . ($error ?: "HTTP $httpCode"));
        }
        
        $result = json_decode($response, true);
        return $result['message']['content'] ?? 'Unable to generate response';
    }
    
    public function isAvailable() {
        try {
            $ch = curl_init($this->baseUrl . '/tags');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true, 
                CURLOPT_TIMEOUT => 3
            ]);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return $httpCode === 200;
        } catch (Exception $e) {
            return false;
        }
    }
    
    public function isEmbeddingServiceAvailable() {
        try {
            $ch = curl_init($this->mlApiUrl . '/health');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true, 
                CURLOPT_TIMEOUT => 3
            ]);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return $httpCode === 200;
        } catch (Exception $e) {
            return false;
        }
    }
}
