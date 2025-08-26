<?php

class WebMConverter
{
    /**
     * Supported video MIME types (non-exhaustive)
     *
     * @var array<string>
     */
    private static $supportedMimeTypes = [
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

    /**
     * Convert a local video file to WebM (VP9/Opus).
     * Returns the path to the converted file.
     *
     * @param string $filePath Absolute or relative path to input video file
     * @param int $quality Quality percentage (1-100). Higher is better.
     * @param string $preset FFmpeg/libvpx-vp9 preset (e.g., 'good', 'best', 'realtime' or common 'ultrafast'..'veryslow')
     * @param string|null $outputPath Optional explicit output path (must end with .webm). If null, a temp file is used.
     * @return string Path to converted WebM file
     */
    public static function convertFile(string $filePath, int $quality = 50, string $preset = 'medium', ?string $outputPath = null): string
    {
        self::validateFile($filePath);

        if (!self::isFFmpegAvailable()) {
            throw new Exception('FFmpeg is not available on this system');
        }

        // Determine output path
        $destinationPath = $outputPath ?: self::generateTempOutputPath();
        self::ensureDirectory(dirname($destinationPath));

        // Optional validation of MIME type (best effort)
        $mimeType = self::getMimeType($filePath);
        if (!self::isSupportedMimeType($mimeType)) {
            // Allow conversion to proceed but provide a helpful error if FFmpeg fails
        }

        // Build and execute FFmpeg command
        $crf = self::qualityToCRF($quality);
        $command = self::buildFFmpegCommand($filePath, $destinationPath, $crf, $preset);

        $output = [];
        $returnVar = 0;
        exec($command, $output, $returnVar);

        if ($returnVar !== 0 || !file_exists($destinationPath)) {
            throw new Exception('Conversion failed: ' . implode("\n", $output));
        }

        return $destinationPath;
    }

    /**
     * Convert a video from URL to WebM.
     * Returns the path to the converted file.
     */
    public static function convertFromUrl(string $url, int $quality = 80, string $preset = 'medium', ?string $outputPath = null): string
    {
        $tempFile = self::downloadToTemp($url);

        try {
            return self::convertFile($tempFile, $quality, $preset, $outputPath);
        } finally {
            self::cleanupTempFile($tempFile);
        }
    }

    /**
     * Convert raw video data to WebM.
     * Returns the path to the converted file.
     */
    public static function convertFromData(string $videoData, int $quality = 80, string $preset = 'medium', ?string $outputPath = null): string
    {
        $tempFile = self::saveDataToTemp($videoData);

        try {
            return self::convertFile($tempFile, $quality, $preset, $outputPath);
        } finally {
            self::cleanupTempFile($tempFile);
        }
    }

    /**
     * Convert a video file to a specific destination path.
     * Returns the destination path.
     */
    public static function convertToPath(string $filePath, string $destinationPath, int $quality = 80, string $preset = 'medium'): string
    {
        return self::convertFile($filePath, $quality, $preset, $destinationPath);
    }

    /**
     * Batch convert a video into multiple qualities.
     * Returns an array of result arrays with keys: success, quality, path|error
     */
    public static function batchConvertFile(string $filePath, int $minQuality = 60, int $maxQuality = 90, int $step = 10, string $preset = 'medium', ?string $outputDir = null): array
    {
        self::validateFile($filePath);

        $results = [];
        for ($q = $minQuality; $q <= $maxQuality; $q += $step) {
            try {
                $dest = $outputDir
                    ? self::buildOutputPathInDirectory($filePath, $outputDir, $q)
                    : self::generateTempOutputPath();

                $convertedPath = self::convertFile($filePath, $q, $preset, $dest);
                $results[] = [
                    'success' => true,
                    'quality' => $q,
                    'path' => $convertedPath
                ];
            } catch (Exception $e) {
                $results[] = [
                    'success' => false,
                    'quality' => $q,
                    'error' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Get video info using ffprobe.
     * Returns associative array or empty array if probing fails.
     */
    public static function getVideoInfo(string $filePath): array
    {
        self::validateFile($filePath);

        $command = 'ffprobe -v quiet -print_format json -show_format -show_streams ' . escapeshellarg($filePath);
        $output = [];
        $returnVar = 0;
        exec($command, $output, $returnVar);
        if ($returnVar !== 0) {
            return [];
        }
        $json = implode('', $output);
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Check if FFmpeg is available.
     */
    public static function isFFmpegAvailable(): bool
    {
        $output = [];
        $returnVar = 0;
        exec('ffmpeg -version 2>&1', $output, $returnVar);
        return $returnVar === 0;
    }

    /**
     * Best-effort MIME type detection.
     */
    private static function getMimeType(string $filePath): string
    {
        if (function_exists('finfo_open')) {
            $f = finfo_open(FILEINFO_MIME_TYPE);
            if ($f) {
                $mime = finfo_file($f, $filePath);
                finfo_close($f);
                if (is_string($mime) && $mime !== '') {
                    return $mime;
                }
            }
        }
        return 'application/octet-stream';
    }

    private static function isSupportedMimeType(string $mimeType): bool
    {
        return in_array($mimeType, self::$supportedMimeTypes, true);
    }

    /**
     * Map quality (1-100) to CRF (63-0). Lower CRF = higher quality.
     */
    private static function qualityToCRF(int $quality): int
    {
        $q = max(1, min(100, $quality));
        $crf = 63 - (int) round(($q / 100) * 63);
        return max(0, min(63, $crf));
    }

    /**
     * Build FFmpeg command string for VP9/Opus in WebM container.
     */
    private static function buildFFmpegCommand(string $input, string $output, int $crf, string $preset): string
    {
        $inputArg = escapeshellarg($input);
        $outputArg = escapeshellarg($output);
        $presetArg = escapeshellarg($preset);

        // -b:v 0 lets CRF control bitrate; -row-mt 1 enables row-based multi-threading for VP9
        $cmd = sprintf(
            'ffmpeg -hide_banner -loglevel error -i %s -c:v libvpx-vp9 -b:v 0 -crf %d -preset %s -row-mt 1 -c:a libopus -b:a 128k -y %s 2>&1',
            $inputArg,
            $crf,
            $presetArg,
            $outputArg
        );

        return $cmd;
    }

    /**
     * Generate a temporary output path with .webm extension.
     */
    private static function generateTempOutputPath(): string
    {
        return tempnam(sys_get_temp_dir(), 'webm_') . '.webm';
    }

    /**
     * Build an output path inside a given directory, based on source filename and quality.
     */
    private static function buildOutputPathInDirectory(string $sourcePath, string $outputDir, int $quality): string
    {
        self::ensureDirectory($outputDir);
        $name = pathinfo($sourcePath, PATHINFO_FILENAME);
        return rtrim($outputDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name . '_q' . $quality . '.webm';
    }

    /**
     * Ensure a directory exists.
     */
    private static function ensureDirectory(string $dirPath): void
    {
        if (!is_dir($dirPath)) {
            mkdir($dirPath, 0755, true);
        }
    }

    /**
     * Download a URL to a temporary file.
     */
    private static function downloadToTemp(string $url): string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'video_download_');

        $context = stream_context_create([
            'http' => [
                'timeout' => 60,
                'user_agent' => 'WebMConverter/1.0'
            ]
        ]);

        $data = @file_get_contents($url, false, $context);
        if ($data === false) {
            self::cleanupTempFile($tempFile);
            throw new Exception('Failed to download video from URL: ' . $url);
        }

        if (@file_put_contents($tempFile, $data) === false) {
            self::cleanupTempFile($tempFile);
            throw new Exception('Failed to save downloaded video data');
        }

        return $tempFile;
    }

    /**
     * Save raw data to a temporary file.
     */
    private static function saveDataToTemp(string $data): string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'video_data_');
        if (@file_put_contents($tempFile, $data) === false) {
            self::cleanupTempFile($tempFile);
            throw new Exception('Failed to save video data to temporary file');
        }
        return $tempFile;
    }

    /**
     * Cleanup a temporary file.
     */
    private static function cleanupTempFile(string $filePath): void
    {
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }

    /**
     * Validate that a file exists and is readable.
     */
    private static function validateFile(string $filePath): void
    {
        if (!file_exists($filePath)) {
            throw new InvalidArgumentException('File does not exist: ' . $filePath);
        }
        if (!is_readable($filePath)) {
            throw new InvalidArgumentException('File is not readable: ' . $filePath);
        }
        if (!is_file($filePath)) {
            throw new InvalidArgumentException('Path is not a regular file: ' . $filePath);
        }
    }
}


