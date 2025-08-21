<?php
/**
 * FFmpeg Installation Test Script
 * Run this script to verify FFmpeg is properly installed and configured
 */

echo "🎥 Video Converter - FFmpeg Test\n";
echo "================================\n\n";

// Test 1: Check if FFmpeg is available
echo "1. Testing FFmpeg availability...\n";
$output = [];
$returnVar = 0;
exec('ffmpeg -version 2>&1', $output, $returnVar);

if ($returnVar === 0) {
    echo "✅ FFmpeg is available!\n";
    
    // Extract version info
    $version = $output[0] ?? 'Unknown version';
    echo "   Version: " . $version . "\n\n";
    
    // Test 2: Check for VP9 codec
    echo "2. Testing VP9 codec support...\n";
    $codecOutput = [];
    exec('ffmpeg -codecs 2>&1 | grep vp9', $codecOutput);
    
    if (!empty($codecOutput)) {
        echo "✅ VP9 codec is supported!\n";
        echo "   " . implode("\n   ", $codecOutput) . "\n\n";
    } else {
        echo "❌ VP9 codec not found. WebM conversion may not work.\n\n";
    }
    
    // Test 3: Check for Opus codec
    echo "3. Testing Opus codec support...\n";
    $opusOutput = [];
    exec('ffmpeg -codecs 2>&1 | grep opus', $opusOutput);
    
    if (!empty($opusOutput)) {
        echo "✅ Opus codec is supported!\n";
        echo "   " . implode("\n   ", $opusOutput) . "\n\n";
    } else {
        echo "❌ Opus codec not found. Audio in WebM may not work optimally.\n\n";
    }
    
} else {
    echo "❌ FFmpeg is not available!\n";
    echo "   Error output: " . implode("\n   ", $output) . "\n\n";
    echo "Please install FFmpeg:\n";
    echo "   Ubuntu/Debian: sudo apt-get install ffmpeg\n";
    echo "   CentOS/RHEL: sudo yum install ffmpeg\n";
    echo "   macOS: brew install ffmpeg\n\n";
}

// Test 4: Check PHP requirements
echo "4. Testing PHP requirements...\n";

$phpVersion = PHP_VERSION;
echo "   PHP Version: " . $phpVersion . "\n";

if (version_compare($phpVersion, '7.4.0', '>=')) {
    echo "✅ PHP version is compatible!\n";
} else {
    echo "❌ PHP version is too old. Requires PHP 7.4+\n";
}

// Check required extensions
$requiredExtensions = ['fileinfo', 'json'];
$missingExtensions = [];

foreach ($requiredExtensions as $ext) {
    if (!extension_loaded($ext)) {
        $missingExtensions[] = $ext;
    }
}

if (empty($missingExtensions)) {
    echo "✅ All required PHP extensions are available!\n";
} else {
    echo "❌ Missing PHP extensions: " . implode(', ', $missingExtensions) . "\n";
}

echo "\n";

// Test 5: Check directory permissions
echo "5. Testing directory permissions...\n";

$directories = ['uploads', 'converted'];
$permissionIssues = [];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        $permissionIssues[] = "$dir directory does not exist";
    } elseif (!is_writable($dir)) {
        $permissionIssues[] = "$dir directory is not writable";
    }
}

if (empty($permissionIssues)) {
    echo "✅ All directories have proper permissions!\n";
} else {
    echo "❌ Permission issues found:\n";
    foreach ($permissionIssues as $issue) {
        echo "   - $issue\n";
    }
    echo "\n   Fix with: chmod 755 uploads converted\n";
}

echo "\n";

// Test 6: Check upload limits
echo "6. Testing PHP upload configuration...\n";

$uploadMaxFilesize = ini_get('upload_max_filesize');
$postMaxSize = ini_get('post_max_size');
$maxExecutionTime = ini_get('max_execution_time');
$memoryLimit = ini_get('memory_limit');

echo "   upload_max_filesize: $uploadMaxFilesize\n";
echo "   post_max_size: $postMaxSize\n";
echo "   max_execution_time: $maxExecutionTime seconds\n";
echo "   memory_limit: $memoryLimit\n";

// Convert to bytes for comparison
function parseSize($size) {
    $unit = preg_replace('/[^bkmgtpezy]/i', '', $size);
    $size = preg_replace('/[^0-9\.]/', '', $size);
    if ($unit) {
        return round($size * pow(1024, stripos('bkmgtpezy', $unit[0])));
    }
    return round($size);
}

$uploadBytes = parseSize($uploadMaxFilesize);
$postBytes = parseSize($postMaxSize);

if ($uploadBytes >= 10 * 1024 * 1024) { // 10MB
    echo "✅ Upload limits are reasonable for video files!\n";
} else {
    echo "⚠️  Upload limits may be too small for video files. Consider increasing.\n";
}

if ($maxExecutionTime >= 300 || $maxExecutionTime == 0) { // 5 minutes or unlimited
    echo "✅ Execution time limit is appropriate for video conversion!\n";
} else {
    echo "⚠️  Execution time limit may be too short for video conversion.\n";
}

echo "\n";

// Summary
echo "🏁 Test Summary\n";
echo "===============\n";

if ($returnVar === 0) {
    echo "✅ FFmpeg is ready for video conversion!\n";
    echo "✅ Your system appears to be properly configured.\n";
    echo "\n🚀 You can now use the video converter at: http://localhost:8000\n";
} else {
    echo "❌ Setup incomplete. Please install FFmpeg and resolve any issues above.\n";
}

echo "\n";
?>
