<?php
class Auth {
    public static function validateToken($token) {
        return isset(ALLOWED_TOKENS[$token]);
    }
    
    public static function getTokenFromHeader() {
        $headers = getallheaders();
        
        if (isset($headers['Authorization'])) {
            return str_replace('Bearer ', '', $headers['Authorization']);
        }
        
        return $_GET['token'] ?? null;
    }
}
?>