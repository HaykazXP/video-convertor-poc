<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'VideoConverter.php';

$converter = new VideoConverter();
$results = [];
$error = '';
$uploadResult = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Handle file upload
        $uploadResult = $converter->handleUpload('video_file');
        
        if ($uploadResult['success']) {
            $filename = $uploadResult['filename'];
            $minQuality = isset($_POST['min_quality']) ? (int)$_POST['min_quality'] : 60;
            $maxQuality = isset($_POST['max_quality']) ? (int)$_POST['max_quality'] : 90;
            $step = isset($_POST['quality_step']) ? (int)$_POST['quality_step'] : 10;
            $preset = isset($_POST['preset']) ? $_POST['preset'] : 'medium';
            
            // Validate quality values
            $minQuality = max(1, min(100, $minQuality));
            $maxQuality = max(1, min(100, $maxQuality));
            if ($minQuality > $maxQuality) {
                $temp = $minQuality;
                $minQuality = $maxQuality;
                $maxQuality = $temp;
            }
            $step = max(1, min(50, $step));
            
            // Convert video
            $results = $converter->batchConvert($filename, $minQuality, $maxQuality, $step, $preset);
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Check FFmpeg availability
$ffmpegAvailable = $converter->isFFmpegAvailable();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Video to WebM Converter</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>🎥 Video to WebM Converter</h1>
            <p>Convert your videos to WebM format with customizable quality settings</p>
        </header>

        <?php if (!$ffmpegAvailable): ?>
            <div class="alert alert-error">
                <strong>⚠️ FFmpeg Not Available</strong><br>
                FFmpeg is required for video conversion. Please install FFmpeg to use this tool.
                <br><br>
                <strong>Installation:</strong><br>
                Ubuntu/Debian: <code>sudo apt-get install ffmpeg</code><br>
                CentOS/RHEL: <code>sudo yum install ffmpeg</code><br>
                macOS: <code>brew install ffmpeg</code>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="upload-section">
            <form method="post" enctype="multipart/form-data" class="upload-form">
                <div class="form-group">
                    <label for="video_file">Select Video File:</label>
                    <input type="file" name="video_file" id="video_file" accept="video/*" required>
                    <small>Supported formats: MP4, AVI, MOV, WMV, FLV, WebM, MKV, M4V, MPG, MPEG (Max: <?php echo ini_get('upload_max_filesize'); ?>)</small>
                </div>

                <div class="settings-grid">
                    <div class="form-group">
                        <label for="min_quality">Min Quality (1-100):</label>
                        <input type="number" name="min_quality" id="min_quality" min="1" max="100" value="60">
                    </div>

                    <div class="form-group">
                        <label for="max_quality">Max Quality (1-100):</label>
                        <input type="number" name="max_quality" id="max_quality" min="1" max="100" value="90">
                    </div>

                    <div class="form-group">
                        <label for="quality_step">Quality Step:</label>
                        <input type="number" name="quality_step" id="quality_step" min="1" max="50" value="10">
                    </div>

                    <div class="form-group">
                        <label for="preset">Encoding Preset:</label>
                        <select name="preset" id="preset">
                            <option value="ultrafast">Ultra Fast (Larger file)</option>
                            <option value="superfast">Super Fast</option>
                            <option value="veryfast">Very Fast</option>
                            <option value="faster">Faster</option>
                            <option value="fast">Fast</option>
                            <option value="medium" selected>Medium (Balanced)</option>
                            <option value="slow">Slow (Better compression)</option>
                            <option value="slower">Slower</option>
                            <option value="veryslow">Very Slow (Best compression)</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" <?php echo !$ffmpegAvailable ? 'disabled' : ''; ?>>
                    🔄 Convert Video
                </button>
            </form>
        </div>

        <?php if ($uploadResult && $uploadResult['success']): ?>
            <div class="upload-info">
                <h3>📁 Uploaded File Information</h3>
                <div class="file-info">
                    <p><strong>Original Name:</strong> <?php echo htmlspecialchars($uploadResult['original_name']); ?></p>
                    <p><strong>File Size:</strong> <?php echo VideoConverter::formatFileSize($uploadResult['size']); ?></p>
                    <p><strong>MIME Type:</strong> <?php echo htmlspecialchars($uploadResult['type']); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($results)): ?>
            <div class="results-section">
                <h3>🎯 Conversion Results</h3>
                
                <?php
                $successCount = 0;
                $totalSize = 0;
                $totalOriginalSize = 0;
                
                foreach ($results as $result) {
                    if ($result['success']) {
                        $successCount++;
                        $totalSize += $result['converted_size'];
                        $totalOriginalSize = $result['original_size']; // Same for all
                    }
                }
                ?>
                
                <div class="summary">
                    <p><strong>✅ Successful conversions:</strong> <?php echo $successCount; ?> / <?php echo count($results); ?></p>
                    <?php if ($successCount > 0): ?>
                        <p><strong>📊 Average size reduction:</strong> 
                            <?php echo VideoConverter::calculateReduction($totalOriginalSize, $totalSize / $successCount); ?>%
                        </p>
                    <?php endif; ?>
                </div>

                <div class="results-grid">
                    <?php foreach ($results as $result): ?>
                        <div class="result-item <?php echo $result['success'] ? 'success' : 'error'; ?>">
                            <?php if ($result['success']): ?>
                                <div class="result-header">
                                    <h4>Quality: <?php echo $result['quality']; ?>%</h4>
                                    <span class="file-size">
                                        <?php echo VideoConverter::formatFileSize($result['converted_size']); ?>
                                    </span>
                                </div>
                                
                                <div class="result-stats">
                                    <p><strong>Size Reduction:</strong> 
                                        <?php echo VideoConverter::calculateReduction($result['original_size'], $result['converted_size']); ?>%
                                    </p>
                                    <p><strong>Original:</strong> <?php echo VideoConverter::formatFileSize($result['original_size']); ?></p>
                                    <p><strong>Converted:</strong> <?php echo VideoConverter::formatFileSize($result['converted_size']); ?></p>
                                </div>

                                <div class="video-preview">
                                    <video controls width="100%">
                                        <source src="converted/<?php echo htmlspecialchars($result['output_file']); ?>" type="video/webm">
                                        Your browser does not support the video tag.
                                    </video>
                                </div>

                                <div class="result-actions">
                                    <a href="converted/<?php echo htmlspecialchars($result['output_file']); ?>" 
                                       download class="btn btn-secondary">
                                        💾 Download WebM
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="result-header">
                                    <h4>Quality: <?php echo $result['quality']; ?>% - Failed</h4>
                                </div>
                                <div class="error-message">
                                    <?php echo htmlspecialchars($result['error']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="info-section">
            <h3>ℹ️ About WebM Format</h3>
            <div class="info-grid">
                <div class="info-item">
                    <h4>🎥 Video Codec</h4>
                    <p>VP9 - Modern, efficient compression</p>
                </div>
                <div class="info-item">
                    <h4>🔊 Audio Codec</h4>
                    <p>Opus - High-quality audio at 128kbps</p>
                </div>
                <div class="info-item">
                    <h4>🌐 Browser Support</h4>
                    <p>Chrome, Firefox, Edge, Opera</p>
                </div>
                <div class="info-item">
                    <h4>📱 Use Cases</h4>
                    <p>Web streaming, HTML5 video</p>
                </div>
            </div>
        </div>

        <footer>
            <p>Video to WebM Converter - Powered by FFmpeg</p>
            <p><small>Supported input formats: MP4, AVI, MOV, WMV, FLV, WebM, MKV, M4V, MPG, MPEG</small></p>
        </footer>
    </div>

    <script>
        // Simple form validation and UX improvements
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('.upload-form');
            const fileInput = document.getElementById('video_file');
            const minQuality = document.getElementById('min_quality');
            const maxQuality = document.getElementById('max_quality');

            // File size validation
            fileInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const maxSize = <?php echo (int)(ini_get('upload_max_filesize')) * 1024 * 1024; ?>; // Convert to bytes
                    if (file.size > maxSize) {
                        alert('File size exceeds the maximum allowed size of <?php echo ini_get('upload_max_filesize'); ?>');
                        this.value = '';
                        return;
                    }
                    
                    // Show file info
                    console.log('Selected file:', file.name, 'Size:', (file.size / (1024*1024)).toFixed(2) + ' MB');
                }
            });

            // Quality validation
            function validateQuality() {
                const min = parseInt(minQuality.value);
                const max = parseInt(maxQuality.value);
                
                if (min > max) {
                    maxQuality.value = min;
                }
            }

            minQuality.addEventListener('input', validateQuality);
            maxQuality.addEventListener('input', validateQuality);

            // Form submission loading state
            form.addEventListener('submit', function() {
                const submitBtn = form.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '⏳ Converting...';
                submitBtn.disabled = true;
                
                // Show estimated time message
                const estimateDiv = document.createElement('div');
                estimateDiv.className = 'alert alert-info';
                estimateDiv.innerHTML = '<strong>⏱️ Converting...</strong><br>This may take several minutes depending on video size and quality settings.';
                form.appendChild(estimateDiv);
            });
        });
    </script>
</body>
</html>
