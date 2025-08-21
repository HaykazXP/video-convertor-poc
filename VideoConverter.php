<?php
/**
 * Video Converter Class
 * Converts various video formats to WebM using FFmpeg
 */
class VideoConverter
{
    private $uploadsDir;
    private $convertedDir;
    private $supportedFormats = [
        'video/x-msvideo',
        'video/x-m4v',
        'video/mp4',
        'video/mpeg',
        'video/quicktime',
        'video/x-ms-asf',
        'video/x-ms-asf-plugin',
        'video/avi',
        'video/msvideo',
        'video/x-mpeg',
        'video/webm',
        'video/x-matroska',
        'application/octet-stream'
    ];

    public function __construct($uploadsDir = 'uploads/', $convertedDir = 'converted/')
    {
        $this->uploadsDir = rtrim($uploadsDir, '/') . '/';
        $this->convertedDir = rtrim($convertedDir, '/') . '/';
        
        // Create directories if they don't exist
        if (!is_dir($this->uploadsDir)) {
            mkdir($this->uploadsDir, 0755, true);
        }
        if (!is_dir($this->convertedDir)) {
            mkdir($this->convertedDir, 0755, true);
        }
    }

    /**
     * Check if FFmpeg is available
     */
    public function isFFmpegAvailable()
    {
        $output = [];
        $returnVar = 0;
        exec('ffmpeg -version 2>&1', $output, $returnVar);
        return $returnVar === 0;
    }

    /**
     * Check if file format is supported
     */
    public function isSupportedFormat($mimeType)
    {
        return in_array($mimeType, $this->supportedFormats);
    }

    /**
     * Get video information using FFprobe
     */
    public function getVideoInfo($filePath)
    {
        $command = "ffprobe -v quiet -print_format json -show_format -show_streams " . escapeshellarg($filePath);
        $output = [];
        exec($command, $output);
        $json = implode('', $output);
        return json_decode($json, true);
    }

    /**
     * Convert video to WebM format
     */
    public function convertToWebM($inputFile, $quality = 80, $preset = 'medium')
    {
        if (!$this->isFFmpegAvailable()) {
            throw new Exception('FFmpeg is not available on this system');
        }

        $inputPath = $this->uploadsDir . $inputFile;
        if (!file_exists($inputPath)) {
            throw new Exception('Input file does not exist');
        }

        // Generate output filename
        $pathInfo = pathinfo($inputFile);
        $outputFileName = $pathInfo['filename'] . '_q' . $quality . '.webm';
        $outputPath = $this->convertedDir . $outputFileName;

        // Build FFmpeg command
        // Using VP9 codec for video and Opus for audio (WebM standards)
        $command = sprintf(
            'ffmpeg -i %s -c:v libvpx-vp9 -crf %d -preset %s -c:a libopus -b:a 128k -y %s 2>&1',
            escapeshellarg($inputPath),
            $this->qualityToCRF($quality),
            escapeshellarg($preset),
            escapeshellarg($outputPath)
        );

        $output = [];
        $returnVar = 0;
        exec($command, $output, $returnVar);

        if ($returnVar !== 0) {
            throw new Exception('Conversion failed: ' . implode("\n", $output));
        }

        if (!file_exists($outputPath)) {
            throw new Exception('Conversion completed but output file was not created');
        }

        return [
            'success' => true,
            'output_file' => $outputFileName,
            'output_path' => $outputPath,
            'original_size' => filesize($inputPath),
            'converted_size' => filesize($outputPath),
            'quality' => $quality,
            'command_output' => implode("\n", $output)
        ];
    }

    /**
     * Convert quality percentage to CRF value
     * Higher quality = lower CRF value
     */
    private function qualityToCRF($quality)
    {
        // Map quality (1-100) to CRF (63-0)
        // CRF 0 = lossless, CRF 63 = worst quality
        $crf = 63 - round(($quality / 100) * 63);
        return max(0, min(63, $crf));
    }

    /**
     * Batch convert with multiple quality settings
     */
    public function batchConvert($inputFile, $minQuality = 60, $maxQuality = 90, $step = 10, $preset = 'medium')
    {
        $results = [];
        
        for ($quality = $minQuality; $quality <= $maxQuality; $quality += $step) {
            try {
                $result = $this->convertToWebM($inputFile, $quality, $preset);
                $results[] = $result;
            } catch (Exception $e) {
                $results[] = [
                    'success' => false,
                    'quality' => $quality,
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }

    /**
     * Handle file upload
     */
    public function handleUpload($fileInput)
    {
        if (!isset($_FILES[$fileInput])) {
            throw new Exception('No file uploaded');
        }

        $file = $_FILES[$fileInput];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Upload error: ' . $this->getUploadErrorMessage($file['error']));
        }

        if (!$this->isSupportedFormat($file['type'])) {
            throw new Exception('Unsupported file format: ' . $file['type']);
        }

        // Additional validation: check file extension
        $allowedExtensions = ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv', 'm4v', 'mpg', 'mpeg'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($extension, $allowedExtensions)) {
            throw new Exception('Unsupported file extension: ' . $extension);
        }

        $uploadedFileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
        $uploadPath = $this->uploadsDir . $uploadedFileName;

        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            throw new Exception('Failed to save uploaded file');
        }

        return [
            'success' => true,
            'filename' => $uploadedFileName,
            'original_name' => $file['name'],
            'size' => $file['size'],
            'type' => $file['type']
        ];
    }

    /**
     * Get upload error message
     */
    private function getUploadErrorMessage($errorCode)
    {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
                return 'File exceeds upload_max_filesize';
            case UPLOAD_ERR_FORM_SIZE:
                return 'File exceeds MAX_FILE_SIZE';
            case UPLOAD_ERR_PARTIAL:
                return 'File was only partially uploaded';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Missing temporary folder';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file to disk';
            case UPLOAD_ERR_EXTENSION:
                return 'Upload stopped by extension';
            default:
                return 'Unknown upload error';
        }
    }

    /**
     * Clean up old files (optional utility method)
     */
    public function cleanupOldFiles($maxAge = 3600) // 1 hour default
    {
        $directories = [$this->uploadsDir, $this->convertedDir];
        $cleaned = [];

        foreach ($directories as $dir) {
            $files = glob($dir . '*');
            foreach ($files as $file) {
                if (is_file($file) && (time() - filemtime($file)) > $maxAge) {
                    if (unlink($file)) {
                        $cleaned[] = $file;
                    }
                }
            }
        }

        return $cleaned;
    }

    /**
     * Format file size for display
     */
    public static function formatFileSize($size)
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $unitIndex = 0;
        
        while ($size >= 1024 && $unitIndex < count($units) - 1) {
            $size /= 1024;
            $unitIndex++;
        }
        
        return round($size, 2) . ' ' . $units[$unitIndex];
    }

    /**
     * Calculate size reduction percentage
     */
    public static function calculateReduction($originalSize, $convertedSize)
    {
        if ($originalSize == 0) return 0;
        return round((($originalSize - $convertedSize) / $originalSize) * 100, 1);
    }
}
