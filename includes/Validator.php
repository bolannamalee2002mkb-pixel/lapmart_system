<?php
class Validator {
    public static function sanitize($data) {
        return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
    }
    
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    public static function validatePhone($phone) {
        return preg_match('/^[0-9\-\+\s\(\)]{10,}$/', $phone);
    }
    
    public static function validateAge($ageGroup) {
        $validAges = ['18-25', '26-35', '36-45', '46-55', '55+'];
        return in_array($ageGroup, $validAges);
    }
    
    public static function validateInteger($value, $min = null, $max = null) {
        if (!is_numeric($value)) return false;
        $value = intval($value);
        
        if ($min !== null && $value < $min) return false;
        if ($max !== null && $value > $max) return false;
        
        return true;
    }
}
?>
