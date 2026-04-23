<?php
// whistleblowing/classes/Encryption.php
// Handles all encryption/decryption operations for whistleblowing

class Encryption {
    private $cipher = 'AES-256-CBC';
    private $key;
    
    public function __construct() {
        // Generate or load master key
        $this->key = $this->getMasterKey();
    }
    
    /**
     * Get or generate master encryption key
     */
    private function getMasterKey() {
        $keyFile = dirname(__DIR__) . '/config/master.key';
        
        if (!file_exists($keyFile)) {
            // Generate new key if doesn't exist
            $key = bin2hex(random_bytes(32));
            
            // Create directory if doesn't exist
            $dir = dirname($keyFile);
            if (!is_dir($dir)) {
                mkdir($dir, 0700, true);
            }
            
            // Save key with restricted permissions
            file_put_contents($keyFile, $key);
            chmod($keyFile, 0600);
            
            return $key;
        }
        
        return file_get_contents($keyFile);
    }
    
    /**
     * Generate a new encryption key
     */
    public function generateKey() {
        return bin2hex(random_bytes(32));
    }
    
    /**
     * Generate random access code for whistleblower
     */
    public function generateAccessCode() {
        // Generate human-readable code
        $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        
        for ($i = 0; $i < 3; $i++) {
            for ($j = 0; $j < 4; $j++) {
                $code .= $characters[random_int(0, strlen($characters) - 1)];
            }
            if ($i < 2) $code .= '-';
        }
        
        return $code; // Format: XXXX-XXXX-XXXX
    }
    
    /**
     * Generate unique report ID
     */
    public function generateReportId() {
        return 'WB-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }
    
    /**
     * Encrypt data
     */
    public function encrypt($data, $key = null) {
        if (empty($data)) {
            return null;
        }
        
        if ($key === null) {
            $key = $this->key;
        }
        
        $ivLength = openssl_cipher_iv_length($this->cipher);
        $iv = openssl_random_pseudo_bytes($ivLength);
        
        $encrypted = openssl_encrypt(
            $data,
            $this->cipher,
            $key,
            OPENSSL_RAW_DATA,
            $iv
        );
        
        // Combine IV and encrypted data
        return base64_encode($iv . $encrypted);
    }
    
    /**
     * Decrypt data
     */
    public function decrypt($encryptedData, $key = null) {
        if (empty($encryptedData)) {
            return null;
        }
        
        if ($key === null) {
            $key = $this->key;
        }
        
        $data = base64_decode($encryptedData);
        $ivLength = openssl_cipher_iv_length($this->cipher);
        $iv = substr($data, 0, $ivLength);
        $encrypted = substr($data, $ivLength);
        
        return openssl_decrypt(
            $encrypted,
            $this->cipher,
            $key,
            OPENSSL_RAW_DATA,
            $iv
        );
    }
    
    /**
     * Hash sensitive data (one-way)
     */
    public function hash($data) {
        return hash('sha256', $data . $this->key);
    }
    
    /**
     * Hash access code with salt
     */
    public function hashAccessCode($code) {
        return password_hash($code, PASSWORD_BCRYPT);
    }
    
    /**
     * Verify access code
     */
    public function verifyAccessCode($code, $hash) {
        return password_verify($code, $hash);
    }
    
    /**
     * Encrypt file
     */
    public function encryptFile($sourcePath, $destPath, $key = null) {
        if ($key === null) {
            $key = $this->key;
        }
        
        $ivLength = openssl_cipher_iv_length($this->cipher);
        $iv = openssl_random_pseudo_bytes($ivLength);
        
        // Read file
        $fileData = file_get_contents($sourcePath);
        
        // Encrypt
        $encrypted = openssl_encrypt(
            $fileData,
            $this->cipher,
            $key,
            OPENSSL_RAW_DATA,
            $iv
        );
        
        // Save encrypted file with IV
        file_put_contents($destPath, $iv . $encrypted);
        
        return true;
    }
    
    /**
     * Decrypt file
     */
    public function decryptFile($sourcePath, $key = null) {
        if ($key === null) {
            $key = $this->key;
        }
        
        $data = file_get_contents($sourcePath);
        $ivLength = openssl_cipher_iv_length($this->cipher);
        $iv = substr($data, 0, $ivLength);
        $encrypted = substr($data, $ivLength);
        
        return openssl_decrypt(
            $encrypted,
            $this->cipher,
            $key,
            OPENSSL_RAW_DATA,
            $iv
        );
    }
    
    /**
     * Generate file hash for integrity check
     */
    public function generateFileHash($filePath) {
        return hash_file('sha256', $filePath);
    }
    
    /**
     * Sanitize input
     */
    public function sanitize($input) {
        return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
    }
}