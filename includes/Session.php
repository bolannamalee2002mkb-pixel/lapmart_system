<?php
class Session {
    public static function start() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public static function set($key, $value) {
        $_SESSION[$key] = $value;
    }
    
    public static function get($key, $default = null) {
        return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
    }
    
    public static function has($key) {
        return isset($_SESSION[$key]);
    }
    
    public static function remove($key) {
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }
    
    public static function destroy() {
        session_destroy();
        $_SESSION = [];
    }
    
    public static function isLoggedIn() {
        return self::has('user_id') && self::has('role');
    }
    
    public static function isAdmin() {
        return self::isLoggedIn() && self::get('role') === 'admin';
    }
    
    public static function isCustomer() {
        return self::isLoggedIn() && self::get('role') === 'customer';
    }
    
    public static function getUserId() {
        return self::get('user_id');
    }
    
    public static function getRole() {
        return self::get('role');
    }
}
?>
