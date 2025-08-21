# Video to WebM Converter

A powerful web-based tool to convert various video formats to WebM using FFmpeg. Supports batch conversion with customizable quality settings and encoding presets.

---

## 🎥 Features

* **Multiple Input Formats**: Supports MP4, AVI, MOV, WMV, FLV, WebM, MKV, M4V, MPG, MPEG
* **Batch Quality Conversion**: Generate multiple WebM files with different quality settings in one go
* **Customizable Encoding**: Choose from 9 different encoding presets (ultrafast to veryslow)
* **Modern Codecs**: Uses VP9 video codec and Opus audio codec for optimal compression
* **Real-time Preview**: View converted videos directly in the browser
* **Responsive Design**: Works seamlessly on desktop, tablet, and mobile devices
* **File Size Analytics**: See original vs converted file sizes and compression ratios
* **Progress Feedback**: Real-time conversion status and estimated completion time

---

## 📋 Requirements

### System Requirements
* **PHP**: 7.4 or higher (recommended: PHP 8.0+)
* **Web Server**: Apache, Nginx, or PHP built-in server
* **FFmpeg**: Latest version with VP9 and Opus codec support

### PHP Extensions
* **Core Extensions**: fileinfo, json (usually enabled by default)
* **Optional**: For better error handling and logging

### FFmpeg Requirements
FFmpeg must be installed with the following codec support:
- **libvpx-vp9**: VP9 video encoding
- **libopus**: Opus audio encoding

---

## 🚀 Installation

### 1. Download and Setup
```bash
# Clone the repository
git clone https://github.com/your-username/video-convertor.git
cd video-convertor

# Set proper permissions
chmod 755 uploads converted assets
```

### 2. Install FFmpeg

#### Ubuntu/Debian:
```bash
sudo apt update
sudo apt install ffmpeg
```

#### CentOS/RHEL/Fedora:
```bash
# CentOS/RHEL 7/8
sudo yum install epel-release
sudo yum install ffmpeg

# Fedora
sudo dnf install ffmpeg

# Or install from RPM Fusion
sudo dnf install https://mirrors.rpmfusion.org/free/fedora/rpmfusion-free-release-$(rpm -E %fedora).noarch.rpm
sudo dnf install ffmpeg
```

#### macOS:
```bash
# Using Homebrew
brew install ffmpeg

# Using MacPorts
sudo port install ffmpeg
```

#### Windows:
1. Download FFmpeg from [https://ffmpeg.org/download.html](https://ffmpeg.org/download.html)
2. Extract to a folder (e.g., `C:\ffmpeg`)
3. Add `C:\ffmpeg\bin` to your system PATH

### 3. Verify FFmpeg Installation
```bash
ffmpeg -version
```
You should see output showing FFmpeg version and available codecs.

### 4. Configure Web Server

#### Apache (.htaccess)
Create a `.htaccess` file in the project root:
```apache
# Increase upload limits
php_value upload_max_filesize 100M
php_value post_max_size 100M
php_value max_execution_time 300
php_value max_input_time 300

# Security
<Files "*.php">
    Order allow,deny
    Allow from all
</Files>

<FilesMatch "\.(log|tmp)$">
    Order deny,allow
    Deny from all
</FilesMatch>
```

#### Nginx
Add to your server block:
```nginx
location ~ \.php$ {
    fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
    
    # Increase limits for video uploads
    client_max_body_size 100M;
    fastcgi_read_timeout 300;
}

location /uploads/ {
    internal;
}
```

#### PHP Configuration
Edit your `php.ini` file:
```ini
upload_max_filesize = 100M
post_max_size = 100M
max_execution_time = 300
max_input_time = 300
memory_limit = 256M
```

---

## 🎯 Usage

### 1. Access the Application
* **Local Development**: `http://localhost:8000` (using PHP built-in server)
* **Web Server**: Navigate to your domain/subdirectory

### 2. Convert Videos

1. **Select Video File**
   - Click "Select Video File" and choose your video
   - Supported formats: MP4, AVI, MOV, WMV, FLV, WebM, MKV, M4V, MPG, MPEG
   - Maximum file size depends on your PHP configuration

2. **Configure Settings**
   - **Min/Max Quality**: Set quality range (1-100)
   - **Quality Step**: Increment between quality levels
   - **Encoding Preset**: Choose speed vs compression balance

3. **Start Conversion**
   - Click "Convert Video"
   - Wait for processing (time depends on video size and settings)
   - Download converted WebM files

### 3. Quality Settings Guide

| Quality Range | Use Case | File Size | Processing Time |
|---------------|----------|-----------|-----------------|
| 80-95 | High quality, archival | Large | Slow |
| 60-80 | Web streaming, good quality | Medium | Medium |
| 40-60 | Mobile, lower bandwidth | Small | Fast |
| 20-40 | Very compressed, preview | Very Small | Very Fast |

### 4. Encoding Presets

| Preset | Speed | File Size | Quality | Best For |
|--------|-------|-----------|---------|----------|
| ultrafast | Fastest | Largest | Lower | Real-time streaming |
| fast | Fast | Large | Good | Quick conversion |
| medium | Balanced | Medium | Good | General use |
| slow | Slow | Small | Better | Web delivery |
| veryslow | Slowest | Smallest | Best | Archival, final delivery |

---

## 🛠️ Development

### Local Development Server
```bash
cd video-convertor
php -S localhost:8000
```

### File Structure
```
video-convertor/
├── assets/
│   └── style.css          # Responsive CSS styles
├── converted/             # Output directory for WebM files
├── uploads/               # Temporary storage for uploaded videos
├── VideoConverter.php     # Core conversion class
├── index.php             # Main application interface
├── README.md             # This documentation
└── .gitignore           # Git ignore rules
```

### Core Classes

#### VideoConverter Class
- **convertToWebM()**: Single quality conversion
- **batchConvert()**: Multiple quality conversion
- **handleUpload()**: File upload processing
- **getVideoInfo()**: Extract video metadata
- **isFFmpegAvailable()**: Check FFmpeg installation

---

## 🔧 Troubleshooting

### Common Issues

#### 1. FFmpeg Not Found
**Error**: "FFmpeg is not available on this system"
**Solution**: 
- Install FFmpeg using your system's package manager
- Ensure FFmpeg is in your system PATH
- Test with `ffmpeg -version` in terminal

#### 2. Conversion Fails
**Error**: "Conversion failed: ..."
**Solutions**:
- Check if input video file is corrupted
- Verify FFmpeg supports the input format
- Check available disk space
- Review PHP error logs

#### 3. Upload Errors
**Error**: "File exceeds upload_max_filesize"
**Solution**: Increase PHP limits in `php.ini`:
```ini
upload_max_filesize = 200M
post_max_size = 200M
max_execution_time = 600
```

#### 4. Permission Errors
**Error**: "Failed to save uploaded file"
**Solution**: Set proper directory permissions:
```bash
chmod 755 uploads converted
chown www-data:www-data uploads converted  # Linux/Apache
```

#### 5. Memory Issues
**Error**: "Fatal error: Allowed memory size exhausted"
**Solution**: Increase PHP memory limit:
```ini
memory_limit = 512M
```

### Performance Optimization

#### 1. Server-side Optimization
- Use SSD storage for temp directories
- Increase available RAM
- Use dedicated video processing server
- Enable PHP OPcache

#### 2. FFmpeg Optimization
- Use appropriate presets for your use case
- Consider hardware acceleration (if available):
```php
// Example: NVENC hardware acceleration (NVIDIA)
$command = 'ffmpeg -hwaccel nvenc -i input.mp4 -c:v h264_nvenc output.webm';
```

#### 3. Batch Processing
- Process multiple files in background
- Use queue systems for large-scale processing
- Implement progress tracking

---

## 🔒 Security Considerations

### File Upload Security
- Validate file types and extensions
- Limit upload file sizes
- Scan uploaded files for malware
- Use temporary upload directories
- Clean up old files regularly

### Web Security
- Keep PHP and FFmpeg updated
- Use HTTPS in production
- Implement rate limiting
- Validate all user inputs
- Use proper error handling

### Example Security Headers
```apache
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection "1; mode=block"
Header always set Strict-Transport-Security "max-age=63072000; includeSubDomains; preload"
```

---

## 📊 Monitoring and Logging

### Error Logging
Enable PHP error logging in production:
```php
// Add to VideoConverter.php for custom logging
error_log("Conversion started: " . $inputFile);
error_log("FFmpeg command: " . $command);
```

### Performance Monitoring
- Monitor conversion times
- Track file sizes and compression ratios
- Log failed conversions
- Monitor server resources during conversion

---

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests if applicable
5. Submit a pull request

### Development Guidelines
- Follow PSR-12 coding standards
- Add proper error handling
- Include documentation for new features
- Test with various video formats

---

## 📝 License

MIT License - see LICENSE file for details

---

## 🙏 Credits

* **FFmpeg**: The core video processing engine
* **VP9/Opus**: Google's efficient video/audio codecs
* **WebM**: Open web media format
* **PHP**: Server-side processing

---

## 📞 Support

For issues and questions:
1. Check the troubleshooting section
2. Review FFmpeg documentation
3. Create an issue on GitHub
4. Check server logs for detailed error messages

---

## 🔄 Version History

### v1.0.0 (Current)
- Initial release
- Support for major video formats
- Batch quality conversion
- Responsive web interface
- FFmpeg integration

### Planned Features
- [ ] Background processing with progress bars
- [ ] User accounts and conversion history
- [ ] API endpoints for programmatic access
- [ ] Docker containerization
- [ ] Hardware acceleration support
- [ ] Subtitle preservation
- [ ] Custom resolution settings
