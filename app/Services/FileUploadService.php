<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class FileUploadService
{
    protected $allowedImageTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    protected $allowedFileTypes = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt']; // Whitelist only

    protected $maxFileSize = 5 * 1024 * 1024; // 5MB - security limit

    protected $maxImageSize = 5 * 1024 * 1024; // 5MB - security limit

    // MIME type whitelist for security
    protected $allowedMimeTypes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain',
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
    ];

    // Extension to MIME mapping for validation
    protected $extensionMimeMap = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xls' => ['application/vnd.ms-excel'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'txt' => ['text/plain'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
    ];

    /**
     * Validate uploaded file MIME type and content.
     * Security: Enhanced validation to prevent MIME spoofing.
     */
    private function validateUploadedMimeType($file, string $extension): void
    {
        $uploadedMime = $file->getMimeType();

        // Get allowed MIME types for this extension
        $allowedMimes = $this->extensionMimeMap[$extension] ?? [];

        if (empty($allowedMimes)) {
            throw new \Exception("Unknown or unsupported file extension: .$extension");
        }

        // Check MIME type matches extension
        if (! in_array($uploadedMime, $allowedMimes)) {
            throw new \Exception(
                "Invalid file type for extension .$extension. Expected: ".
                implode(', ', $allowedMimes).", got: $uploadedMime"
            );
        }

        // Additional validation for images
        if (str_starts_with($uploadedMime, 'image/')) {
            $this->validateImageContent($file);
        }
    }

    /**
     * Validate that uploaded image file is actually a valid image.
     * Prevents uploading executables disguised as images.
     */
    private function validateImageContent($file): void
    {
        try {
            $imageData = file_get_contents($file->getRealPath());

            if (! $imageData) {
                throw new \Exception('Unable to read file content');
            }

            // Try to create image from string - this validates actual image content
            $image = @imagecreatefromstring($imageData);

            if (! $image) {
                throw new \Exception('File is not a valid image');
            }

            imagedestroy($image);
        } catch (\Exception $e) {
            throw new \Exception('Image validation failed: '.$e->getMessage());
        }
    }

    /**
     * Handle file upload untuk dynamic table
     */
    public function handleFileUploads(Request $request, string $tableName, array $data): array
    {
        $uploadedFiles = [];

        foreach ($request->allFiles() as $fieldName => $file) {
            if ($file && $file->isValid()) {
                try {
                    $uploadResult = $this->uploadFile($file, $tableName, $fieldName);
                    $data[$fieldName] = $uploadResult['path'];
                    $uploadedFiles[] = $uploadResult;
                } catch (\Exception $e) {
                    // Cleanup already uploaded files on error
                    $this->cleanupUploadedFiles($uploadedFiles);
                    throw new \Exception("File upload error for {$fieldName}: ".$e->getMessage());
                }
            }
        }

        return $data;
    }

    /**
     * Upload single file
     */
    public function uploadFile($file, string $tableName, string $fieldName): array
    {
        $originalName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $file->getMimeType();
        $size = $file->getSize();

        // Validate file type and size
        $this->validateFile($file, $extension, $size);

        // Security: Enhanced MIME validation to prevent spoofing
        $this->validateUploadedMimeType($file, $extension);

        // Generate unique filename
        $fileName = $this->generateFileName($originalName, $extension);

        // Determine storage path based on file type from config
        $disk = config('dynamic_tables.storage.disk', 'public');
        if ($this->isImage($extension)) {
            $storagePath = config('dynamic_tables.storage.image_path', 'uploads/images');
        } else {
            $storagePath = config('dynamic_tables.storage.file_path', 'uploads/files');
        }

        // Handle image files - create thumbnails
        if ($this->isImage($extension)) {
            return $this->handleImageUpload($file, $storagePath, $fileName, $originalName, $size, $disk);
        } else {
            return $this->handleFileUpload($file, $storagePath, $fileName, $originalName, $size, $disk);
        }
    }

    /**
     * Handle image upload with thumbnail generation
     */
    protected function handleImageUpload($file, string $storagePath, string $fileName, string $originalName, int $size, string $disk = 'public'): array
    {
        // Store original image directly in the storage path
        $originalPath = $file->storeAs($storagePath, $fileName, $disk);

        // Create thumbnails
        $thumbnails = $this->createThumbnails($file, $storagePath, $fileName, $disk);

        return [
            'type' => 'image',
            'path' => $originalPath,
            'url' => Storage::disk($disk)->url($originalPath),
            'thumbnails' => $thumbnails,
            'original_name' => $originalName,
            'size' => $size,
            'metadata' => [
                'width' => null,
                'height' => null,
                'dimensions' => $this->getImageDimensions($file),
            ],
        ];
    }

    /**
     * Handle regular file upload
     */
    protected function handleFileUpload($file, string $storagePath, string $fileName, string $originalName, int $size, string $disk = 'public'): array
    {
        $filePath = $file->storeAs($storagePath, $fileName, $disk);

        return [
            'type' => 'file',
            'path' => $filePath,
            'url' => Storage::disk($disk)->url($filePath),
            'original_name' => $originalName,
            'size' => $size,
            'extension' => $file->getClientOriginalExtension(),
        ];
    }

    /**
     * Create image thumbnails
     */
    protected function createThumbnails($file, string $storagePath, string $fileName, string $disk = 'public'): array
    {
        $thumbnails = [];
        $sizes = [
            'small' => 150,
            'medium' => 300,
            'large' => 600,
        ];

        try {
            $manager = new ImageManager(new Driver);
            $image = $manager->read($file->getPathname());

            foreach ($sizes as $sizeName => $maxDimension) {
                // Proportional resize
                $resized = $image->scale(width: $maxDimension);

                // Store thumbnails in the same directory as the original with prefix
                $thumbnailFileName = $sizeName.'_'.$fileName;

                // Save thumbnail to storage
                $thumbnailsPath = $storagePath.'/thumbnails/'.$sizeName;
                $thumbnailFullPath = $thumbnailsPath.'/'.$thumbnailFileName;

                // Ensure directory exists
                Storage::disk($disk)->makeDirectory($thumbnailsPath);

                // Logic to save to correct disk
                $tempPath = tempnam(sys_get_temp_dir(), 'thumb');
                $resized->save($tempPath);

                Storage::disk($disk)->put($thumbnailFullPath, file_get_contents($tempPath));
                unlink($tempPath);

                $thumbnails[$sizeName] = [
                    'path' => $thumbnailFullPath,
                    'url' => Storage::disk($disk)->url($thumbnailFullPath),
                    'size' => $maxDimension,
                ];
            }
        } catch (\Exception $e) {
            \Log::warning('Thumbnail creation failed: '.$e->getMessage());
        }

        return $thumbnails;
    }

    /**
     * Validate uploaded file with comprehensive security checks
     */
    protected function validateFile($file, string $extension, int $size): void
    {
        // 1. Validate extension is in whitelist
        $allowedTypes = array_merge($this->allowedImageTypes, $this->allowedFileTypes);
        if (! in_array($extension, $allowedTypes)) {
            throw new \Exception("File type '{$extension}' not allowed. Allowed types: ".implode(', ', $allowedTypes));
        }

        // 2. Validate MIME type
        $mimeType = $file->getMimeType();
        if (! in_array($mimeType, $this->allowedMimeTypes)) {
            throw new \Exception("File MIME type '{$mimeType}' not allowed.");
        }

        // 3. Verify MIME type matches extension
        if (! $this->isValidMimeForExtension($mimeType, $extension)) {
            throw new \Exception('File extension does not match content type. Possible file spoofing attempt.');
        }

        // 4. Check file size
        $maxSize = $this->isImage($extension) ? $this->maxImageSize : $this->maxFileSize;
        if ($size > $maxSize) {
            $maxMB = round($maxSize / (1024 * 1024), 1);
            throw new \Exception("File size too large. Maximum allowed: {$maxMB}MB");
        }

        // 5. Check file validity
        if (! $file->isValid()) {
            throw new \Exception('Invalid file upload');
        }

        // 6. Scan for malicious content
        if ($this->containsMaliciousContent($file)) {
            throw new \Exception('File contains potentially malicious content.');
        }
    }

    /**
     * Verify MIME type matches extension
     */
    protected function isValidMimeForExtension(string $mimeType, string $extension): bool
    {
        if (! isset($this->extensionMimeMap[$extension])) {
            return false;
        }

        return in_array($mimeType, $this->extensionMimeMap[$extension]);
    }

    /**
     * Check if file contains malicious content
     */
    protected function containsMaliciousContent($file): bool
    {
        try {
            // Read first 8KB of file for analysis
            $handle = fopen($file->getRealPath(), 'rb');
            $content = fread($handle, 8192);
            fclose($handle);

            // 1. Check for PHP tags
            if (preg_match('/<\?php|<\?=|<script/i', $content)) {
                return true;
            }

            // 2. Check for executable signatures
            $signatures = [
                "\x4D\x5A", // EXE
                "\x7F\x45\x4C\x46", // ELF
                "\x23\x21", // Shebang (#!)
            ];

            foreach ($signatures as $signature) {
                if (strpos($content, $signature) === 0) {
                    return true;
                }
            }

            return false;
        } catch (\Exception $e) {
            \Log::warning('Malicious content check failed: '.$e->getMessage());

            // Fail secure - reject file if we can't scan it
            return true;
        }
    }

    /**
     * Check if file is an image
     */
    protected function isImage(string $extension): bool
    {
        return in_array($extension, $this->allowedImageTypes);
    }

    /**
     * Generate unique filename
     */
    protected function generateFileName(string $originalName, string $extension): string
    {
        $name = pathinfo($originalName, PATHINFO_FILENAME);
        $safeFileName = Str::slug($name);
        $timestamp = now()->format('YmdHis');
        $random = Str::random(6);

        return "{$safeFileName}_{$timestamp}_{$random}.{$extension}";
    }

    /**
     * Get image dimensions
     */
    protected function getImageDimensions($file): ?array
    {
        try {
            $imageInfo = getimagesize($file->getPathname());

            return [
                'width' => $imageInfo[0] ?? null,
                'height' => $imageInfo[1] ?? null,
            ];
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Delete uploaded file and its thumbnails
     */
    public function deleteFile(string $filePath): bool
    {
        try {
            $disk = config('dynamic_tables.storage.disk', 'public');

            // Delete original file
            if (Storage::disk($disk)->exists($filePath)) {
                Storage::disk($disk)->delete($filePath);
            }

            // Delete thumbnails if it's an image
            $pathInfo = pathinfo($filePath);
            $thumbnailsPath = $pathInfo['dirname'].'/thumbnails';

            if (Storage::disk($disk)->exists($thumbnailsPath)) {
                Storage::disk($disk)->deleteDirectory($thumbnailsPath);
            }

            return true;
        } catch (\Exception $e) {
            \Log::error('File deletion failed: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Cleanup uploaded files (for rollback)
     */
    protected function cleanupUploadedFiles(array $uploadedFiles): void
    {
        foreach ($uploadedFiles as $fileInfo) {
            $this->deleteFile($fileInfo['path']);
        }
    }

    /**
     * Get file info for API response
     */
    public function getFileInfo(string $filePath): ?array
    {
        if (! Storage::disk('public')->exists($filePath)) {
            return null;
        }

        $size = Storage::disk('public')->size($filePath);
        $pathInfo = pathinfo($filePath);

        $info = [
            'path' => $filePath,
            'url' => Storage::url($filePath),
            'size' => $size,
            'extension' => $pathInfo['extension'] ?? '',
            'name' => $pathInfo['basename'] ?? '',
        ];

        // Add thumbnail info if image
        if ($this->isImage($pathInfo['extension'] ?? '')) {
            $info['type'] = 'image';
            $info['thumbnails'] = $this->getThumbnailUrls($filePath);
        } else {
            $info['type'] = 'file';
        }

        return $info;
    }

    /**
     * Get thumbnail URLs for an image
     */
    protected function getThumbnailUrls(string $originalPath): array
    {
        $pathInfo = pathinfo($originalPath);
        $directory = $pathInfo['dirname'];
        $filename = $pathInfo['basename'];
        $disk = config('dynamic_tables.storage.disk', 'public');

        $thumbnails = [];
        $sizes = ['small', 'medium', 'large'];

        foreach ($sizes as $size) {
            $thumbnailPath = $directory."/thumbnails/{$size}/{$size}_{$filename}";
            if (Storage::disk($disk)->exists($thumbnailPath)) {
                $thumbnails[$size] = Storage::disk($disk)->url($thumbnailPath);
            }
        }

        return $thumbnails;
    }
}
