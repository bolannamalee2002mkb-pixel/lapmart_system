<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Database.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function register($name, $email, $telephone, $address, $password) {
        $errors = [];
        
        if (empty($name) || strlen($name) < 3) {
            $errors[] = 'Name must be at least 3 characters';
        }
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }
        
        if (empty($telephone) || strlen($telephone) < 10) {
            $errors[] = 'Valid telephone is required';
        }
        
        if (empty($address)) {
            $errors[] = 'Address is required';
        }
        
        if (strlen($password) < PASSWORD_MIN_LENGTH) {
            $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters';
        }
        
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows > 0) {
            $stmt->close();
            return ['success' => false, 'errors' => ['Email already registered']];
        }
        $stmt->close();
        
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $this->db->prepare(
            "INSERT INTO users (name, email, telephone, address, password, role, status) 
             VALUES (?, ?, ?, ?, ?, 'customer', 'active')"
        );
        
        $stmt->bind_param("sssss", $name, $email, $telephone, $address, $hashedPassword);
        $success = $stmt->execute();
        $stmt->close();
        
        if ($success) {
            return ['success' => true];
        } else {
            return ['success' => false, 'errors' => ['Registration failed']];
        }
    }
    
    public function login($email, $password) {
        if (empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Email and password required'];
        }
        
        $stmt = $this->db->prepare(
            "SELECT id, name, email, password, role, status FROM users WHERE email = ? LIMIT 1"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows !== 1) {
            $stmt->close();
            return ['success' => false, 'message' => 'User not found'];
        }
        
        $user = $result->fetch_assoc();
        $stmt->close();
        
        if ($user['status'] !== 'active') {
            return ['success' => false, 'message' => 'Account is disabled'];
        }
        
        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }
        
        Session::set('user_id', $user['id']);
        Session::set('name', $user['name']);
        Session::set('email', $user['email']);
        Session::set('role', $user['role']);
        
        return ['success' => true, 'role' => $user['role']];
    }
    
    public function getUserById($id) {
        $stmt = $this->db->prepare(
            "SELECT id, name, email, telephone, address, role, status, profile_image, created_at 
             FROM users WHERE id = ? LIMIT 1"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        return $user;
    }
    
    public function updateProfile($userId, $name, $telephone, $address) {
        $stmt = $this->db->prepare(
            "UPDATE users SET name = ?, telephone = ?, address = ? WHERE id = ?"
        );
        $stmt->bind_param("sssi", $name, $telephone, $address, $userId);
        $success = $stmt->execute();
        $stmt->close();
        
        return $success;
    }
}
?>
