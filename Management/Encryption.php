<?php
/**
 * Encryption/Decryption Functions for Craft Store
 * Using OpenSSL AES-256-CBC for secure cookie encryption
 */

if (!defined('ENCRYPTION_KEY')) {
    define('ENCRYPTION_KEY', 'craft_store_admin_secure_key_2026_1234567890_secret');
}

/**
 * Encrypt string using OpenSSL AES-256-CBC
 */
function encryptString($str) {
    if (empty($str)) return '';
    $method = 'aes-256-cbc';
    
    // Generate key from ENCRYPTION_KEY
    $key = hash('sha256', ENCRYPTION_KEY, true);
    
    // Generate random IV
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($method));
    
    // Encrypt string
    $encrypted = openssl_encrypt((string)$str, $method, $key, 0, $iv);
    
    // Return base64 encoded IV + encrypted data
    return base64_encode($iv . $encrypted);
}

/**
 * Decrypt string
 */
function decryptString($str) {
    if (empty($str)) {
        return '';
    }
    $method = 'aes-256-cbc';
    
    // Generate key from ENCRYPTION_KEY
    $key = hash('sha256', ENCRYPTION_KEY, true);
    
    // Decode base64
    $data = base64_decode($str, true);
    
    if ($data === false) {
        return $str; // fallback if plain text
    }
    
    // Extract IV length
    $iv_length = openssl_cipher_iv_length($method);
    if (strlen($data) <= $iv_length) {
        return $str; // fallback if plain text
    }
    $iv = substr($data, 0, $iv_length);
    
    // Extract encrypted data
    $encrypted = substr($data, $iv_length);
    
    // Decrypt
    $decrypted = openssl_decrypt($encrypted, $method, $key, 0, $iv);
    
    if ($decrypted === false) {
        return $str; // fallback if plain text
    }
    
    return $decrypted;
}

/**
 * Hash password for secure storage
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verify password against hash
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate random token
 */
function generateToken($length = 32) {
    return bin2hex(openssl_random_pseudo_bytes($length / 2));
}
?>
