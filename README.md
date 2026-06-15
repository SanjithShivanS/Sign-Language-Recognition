# Sign Language to Text Converter

A web-based application that converts sign language gestures to text using computer vision and machine learning.

## Features

- **Real-time Recognition**: Live camera feed with instant sign language recognition
- **Multiple APIs**: Support for various sign language recognition APIs
- **History Tracking**: Complete history of recognized signs with timestamps
- **Export Functionality**: Export recognized text to files
- **Responsive Design**: Works on desktop and mobile devices
- **Dark Mode**: Toggle between light and dark themes
- **Camera Controls**: Multiple camera support with resolution settings

## Requirements

- **XAMPP** (Apache + PHP + MySQL)
- **Modern Web Browser** with camera access
- **HTTPS** (required for camera access)

## Installation

1. **Download and Install XAMPP**
   - Download from [https://www.apachefriends.org/](https://www.apachefriends.org/)
   - Install and start Apache service

2. **Setup the Application**
   ```bash
   # Copy all files to your XAMPP htdocs directory
   # Example: C:\xampp\htdocs\sign-language-converter\
   ```

3. **Configure HTTPS (Required for Camera Access)**
   - Enable SSL in XAMPP
   - Or use ngrok for local HTTPS tunnel:
   ```bash
   ngrok http 80
   ```

4. **Access the Application**
   - Open browser and navigate to:
   - `https://localhost/sign-language-converter/`
   - Or your ngrok URL

## File Structure

```
sign-language-converter/
├── index.php              # Main application page
├── script.js              # Frontend JavaScript
├── styles.css             # CSS styles
├── config.php             # Configuration file
├── api/
│   ├── recognize.php      # Sign recognition API
│   └── history.php        # History management API
├── data/                  # Data storage directory
│   └── history.json       # Recognition history
└── README.md              # This file
```

## API Endpoints

### Recognition API (`/api/recognize.php`)
- **POST** - Recognize sign language gestures
- **Body**: `{"action": "recognize", "handPoseData": {...}, "apiType": "signlang"}`

### History API (`/api/history.php`)
- **GET** - Retrieve recognition history
- **POST** - Add new recognition record
- **DELETE** - Delete specific record

## Configuration

Edit `config.php` to customize:

- API keys for external sign language services
- Database settings (if using MySQL)
- File storage paths
- Application limits

## External APIs

The application supports integration with:

1. **SignLang API** - General sign language recognition
2. **ASL Dictionary API** - American Sign Language specific
3. **Custom API** - Your own recognition service

To use real APIs, update the API endpoints in `api/recognize.php` and add your API keys to `config.php`.

## Browser Compatibility

- **Chrome/Edge**: Full support
- **Firefox**: Full support
- **Safari**: Full support (iOS 11+)
- **Mobile**: Responsive design works on all devices

## Security Notes

- Camera access requires HTTPS
- API keys should be kept secure
- File permissions should be properly set
- Consider rate limiting for production use

## Troubleshooting

### Camera Not Working
- Ensure HTTPS is enabled
- Check browser permissions
- Verify camera is not in use by other applications

### API Errors
- Check PHP error logs
- Verify file permissions on `/data` directory
- Ensure all required PHP extensions are enabled

### Performance Issues
- Reduce camera resolution in settings
- Lower confidence threshold
- Clear history regularly

## Development

To extend the application:

1. **Add New Gestures**: Update the gesture database in `api/recognize.php`
2. **New APIs**: Add endpoints to the `$apiEndpoints` array
3. **Database**: Switch from file storage to MySQL using the config
4. **UI**: Modify `styles.css` and `script.js` for interface changes

## License

This project is open source and available under the MIT License.

## Support

For issues and questions:
1. Check the browser console for errors
2. Review PHP error logs
3. Ensure all requirements are met
4. Test with different browsers/devices