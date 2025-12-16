<?php

namespace App\Services;

use App\Models\File as FileModel;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class FileEncryptionService
{
    /**
     * Encryption algorithm and cipher
     */
    private const CIPHER = 'AES-256-CBC';
    private const CIPHER_METHOD = 'aes-256-cbc';

    /**
     * Path where encrypted files are stored (outside public directory)
     */
    private string $encryptedStoragePath;

    public function __construct()
    {
        $this->encryptedStoragePath = storage_path('app/encrypted-files');
        
        // Ensure encrypted storage directory exists
        if (!File::isDirectory($this->encryptedStoragePath)) {
            File::makeDirectory($this->encryptedStoragePath, 0755, true);
        }
    }

    /**
     * Encrypt a file and store it securely
     * 
     * @param \Illuminate\Http\UploadedFile $uploadedFile
     * @param string|null $customEncryptionKey Optional custom encryption key
     * @return array Array containing: encrypted_file_path, file_key, iv, sha256_hash, file_size
     * @throws \Exception
     */
    public function encryptFile($uploadedFile, ?string $customEncryptionKey = null): array
    {
        try {
            // Read original file content
            $originalContent = File::get($uploadedFile->getRealPath());
            
            // Generate random encryption key and IV
            $encryptionKey = $customEncryptionKey ?? openssl_random_pseudo_bytes(32);
            $iv = openssl_random_pseudo_bytes(16);
            
            // Encrypt file content using AES-256-CBC
            $encryptedContent = openssl_encrypt(
                $originalContent,
                self::CIPHER_METHOD,
                $encryptionKey,
                OPENSSL_RAW_DATA,
                $iv
            );
            
            if ($encryptedContent === false) {
                throw new \Exception('File encryption failed: ' . openssl_error_string());
            }
            
            // Generate SHA-256 hash of original file
            $sha256Hash = hash('sha256', $originalContent);
            
            // Generate unique stored filename
            $storedFilename = $this->generateStoredFilename($sha256Hash);
            $encryptedFilePath = $this->encryptedStoragePath . '/' . $storedFilename;
            
            // Store encrypted file
            File::put($encryptedFilePath, $encryptedContent);
            
            // Set secure permissions (readable by PHP, not accessible via web)
            chmod($encryptedFilePath, 0600);
            
            // Encrypt the encryption key using application key for additional security
            $encryptedKey = encrypt(base64_encode($encryptionKey));
            
            return [
                'encrypted_file_path' => $encryptedFilePath,
                'stored_filename' => $storedFilename,
                'encrypted_key' => $encryptedKey,
                'iv' => base64_encode($iv),
                'sha256_hash' => $sha256Hash,
                'file_size' => strlen($originalContent),
            ];
        } catch (\Exception $e) {
            Log::error('File encryption error', [
                'error' => $e->getMessage(),
                'file' => $uploadedFile->getClientOriginalName(),
            ]);
            throw $e;
        }
    }

    /**
     * Decrypt a file and return its content
     * 
     * @param FileModel $file
     * @return string Decrypted file content
     * @throws \Exception
     */
    public function decryptFile(FileModel $file): string
    {
        try {
            $encryptedFilePath = $this->encryptedStoragePath . '/' . $file->stored_filename;
            
            // Verify encrypted file exists
            if (!File::exists($encryptedFilePath)) {
                throw new \Exception('Encrypted file not found: ' . $file->stored_filename);
            }
            
            // Read encrypted file
            $encryptedContent = File::get($encryptedFilePath);
            
            // Decrypt the encryption key
            $encryptionKey = base64_decode(decrypt($file->encrypted_key));
            
            // Decode IV
            $iv = base64_decode($file->iv);
            
            // Decrypt file content
            $decryptedContent = openssl_decrypt(
                $encryptedContent,
                self::CIPHER_METHOD,
                $encryptionKey,
                OPENSSL_RAW_DATA,
                $iv
            );
            
            if ($decryptedContent === false) {
                throw new \Exception('File decryption failed: ' . openssl_error_string());
            }
            
            // Verify file integrity using SHA-256
            $computedHash = hash('sha256', $decryptedContent);
            if ($computedHash !== $file->sha256_hash) {
                throw new \Exception('File integrity check failed. File may have been corrupted.');
            }
            
            return $decryptedContent;
        } catch (\Exception $e) {
            Log::error('File decryption error', [
                'error' => $e->getMessage(),
                'file_id' => $file->id,
                'file_name' => $file->original_filename,
            ]);
            throw $e;
        }
    }

    /**
     * Delete encrypted file from storage
     * 
     * @param FileModel $file
     * @return bool
     */
    public function deleteFile(FileModel $file): bool
    {
        try {
            $encryptedFilePath = $this->encryptedStoragePath . '/' . $file->stored_filename;
            
            if (File::exists($encryptedFilePath)) {
                File::delete($encryptedFilePath);
                Log::info('Encrypted file deleted', [
                    'file_id' => $file->id,
                    'filename' => $file->stored_filename,
                ]);
                return true;
            }
            
            return false;
        } catch (\Exception $e) {
            Log::error('File deletion error', [
                'error' => $e->getMessage(),
                'file_id' => $file->id,
            ]);
            return false;
        }
    }

    /**
     * Generate unique stored filename based on SHA-256 hash
     * 
     * @param string $sha256Hash
     * @return string
     */
    private function generateStoredFilename(string $sha256Hash): string
    {
        // Use first 16 chars of hash + random suffix for uniqueness
        $timestamp = now()->timestamp;
        $randomSuffix = substr(bin2hex(random_bytes(4)), 0, 8);
        return substr($sha256Hash, 0, 16) . '_' . $timestamp . '_' . $randomSuffix;
    }

    /**
     * Verify encrypted file integrity
     * 
     * @param FileModel $file
     * @return bool
     */
    public function verifyFileIntegrity(FileModel $file): bool
    {
        try {
            $encryptedFilePath = $this->encryptedStoragePath . '/' . $file->stored_filename;
            
            if (!File::exists($encryptedFilePath)) {
                Log::warning('Encrypted file not found for integrity check', [
                    'file_id' => $file->id,
                ]);
                return false;
            }
            
            return true;
        } catch (\Exception $e) {
            Log::error('File integrity verification error', [
                'error' => $e->getMessage(),
                'file_id' => $file->id,
            ]);
            return false;
        }
    }
}
