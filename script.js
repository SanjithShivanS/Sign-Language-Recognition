// Sign Language Recognition Application with PHP Backend
class SignLanguageConverter {
    constructor() {
        this.videoElement = document.getElementById('videoElement');
        this.canvasElement = document.getElementById('canvasElement');
        this.ctx = this.canvasElement.getContext('2d');
        this.handposeModel = null;
        this.isModelLoading = false;
        this.isRecognizing = false;
        this.stream = null;
        this.recognitionHistory = [];
        this.settings = {
            confidenceThreshold: 0.5,
            autoCapture: true,
            soundFeedback: false,
            showConfidence: true,
            darkMode: false,
            apiEndpoint: 'signlang',
            targetLanguage: 'es'
        };

        this.translator = new Translator({
            apiEndpoint: 'http://localhost:5000/translate',
            getLanguageName: this.getLanguageName.bind(this)
        });

        this.init();
    }

    async init() {
        this.setupEventListeners();
        this.loadSettings();
        await this.loadModel();
        this.setupCamera();
        await this.loadHistoryFromServer();
    }

    setupEventListeners() {
        // Tab navigation
        document.querySelectorAll('.nav-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.switchTab(e.target.dataset.tab));
        });

        // Camera controls
        document.getElementById('startCamera').addEventListener('click', () => this.startCamera());
        document.getElementById('stopCamera').addEventListener('click', () => this.stopCamera());
        document.getElementById('captureSign').addEventListener('click', () => this.captureSign());

        // Text controls
        document.getElementById('clearText').addEventListener('click', () => this.clearText());
        document.getElementById('translateText').addEventListener('click', () => this.promptForTranslationLanguage());
        document.getElementById('copyText').addEventListener('click', () => this.copyText());
        document.getElementById('exportText').addEventListener('click', () => this.exportText());

        // History filters
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.filterHistory(e.target.dataset.filter));
        });

        // Settings
        document.getElementById('confidenceThreshold').addEventListener('input', (e) => {
            this.settings.confidenceThreshold = parseFloat(e.target.value);
            document.getElementById('thresholdValue').textContent = Math.round(e.target.value * 100) + '%';
            this.saveSettings();
        });

        document.getElementById('autoCapture').addEventListener('change', (e) => {
            this.settings.autoCapture = e.target.checked;
            this.saveSettings();
        });

        document.getElementById('soundFeedback').addEventListener('change', (e) => {
            this.settings.soundFeedback = e.target.checked;
            this.saveSettings();
        });

        document.getElementById('showConfidence').addEventListener('change', (e) => {
            this.settings.showConfidence = e.target.checked;
            this.saveSettings();
            this.updateConfidenceDisplay();
        });

        document.getElementById('darkMode').addEventListener('change', (e) => {
            this.settings.darkMode = e.target.checked;
            this.saveSettings();
            this.toggleDarkMode();
        });

        document.getElementById('apiEndpoint').addEventListener('change', (e) => {
            this.settings.apiEndpoint = e.target.value;
            this.saveSettings();
        });
    }

    switchTab(tabName) {
        // Update nav buttons
        document.querySelectorAll('.nav-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        document.querySelector(`.nav-btn[data-tab="${tabName}"]`).classList.add('active');

        // Update tab content
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.remove('active');
        });
        document.getElementById(tabName).classList.add('active');

        // Load tab-specific content
        if (tabName === 'history') {
            this.loadHistoryFromServer();
        } else if (tabName === 'settings') {
            this.loadCameraDevices();
        }
    }

    async loadModel() {
        if (this.isModelLoading) return; 
        
        this.isModelLoading = true;
        this.showLoading('Loading AI model...');

        try {
            // Check if handpose is available
            if (typeof handpose === 'undefined') {
                throw new Error('Handpose library not loaded');
            }
            
            // Load the model with explicit configuration
            console.log('Starting to load handpose model...');
            this.handposeModel = await handpose.load();
            console.log('Handpose model loaded successfully');
            this.showToast('AI model loaded successfully!', 'success');
        } catch (error) {
            console.error('Error loading model:', error);
            this.showToast('Error loading AI model: ' + error.message, 'error');
        } finally {
            this.isModelLoading = false;
            this.hideLoading();
        }
    }

    async setupCamera() {
        try {
            const devices = await navigator.mediaDevices.enumerateDevices();
            const videoDevices = devices.filter(device => device.kind === 'videoinput');
            
            const cameraSelect = document.getElementById('cameraSelect');
            cameraSelect.innerHTML = '<option value="">Select Camera</option>';
            
            videoDevices.forEach(device => {
                const option = document.createElement('option');
                option.value = device.deviceId;
                option.textContent = device.label || `Camera ${cameraSelect.children.length}`;
                cameraSelect.appendChild(option);
            });

            if (videoDevices.length > 0) {
                cameraSelect.value = videoDevices[0].deviceId;
            }
        } catch (error) {
            console.error('Error setting up camera:', error);
            this.showToast('Error accessing camera devices', 'error');
        }
    }

    async startCamera() {
        try {
            const cameraSelect = document.getElementById('cameraSelect');
            const resolutionSelect = document.getElementById('resolutionSelect');
            const [width, height] = resolutionSelect.value.split('x').map(Number);

            const constraints = {
                video: {
                    deviceId: cameraSelect.value ? { exact: cameraSelect.value } : undefined,
                    width: { ideal: width },
                    height: { ideal: height }
                }
            };

            this.stream = await navigator.mediaDevices.getUserMedia(constraints);
            this.videoElement.srcObject = this.stream;

            this.videoElement.addEventListener('loadedmetadata', () => {
                this.canvasElement.width = this.videoElement.videoWidth;
                this.canvasElement.height = this.videoElement.videoHeight;
            });

            document.getElementById('startCamera').disabled = true;
            document.getElementById('stopCamera').disabled = false;
            document.getElementById('captureSign').disabled = false;
            
            this.updateCameraStatus('Camera Active', 'active');
            this.showToast('Camera started successfully', 'success');

            if (this.settings.autoCapture) {
                this.startRecognition();
            }

        } catch (error) {
            console.error('Error starting camera:', error);
            this.showToast('Error starting camera', 'error');
            this.updateCameraStatus('Camera Error', 'error');
        }
    }

    stopCamera() {
        if (this.stream) {
            this.stream.getTracks().forEach(track => track.stop());
            this.stream = null;
        }

        this.videoElement.srcObject = null;
        this.stopRecognition();

        document.getElementById('startCamera').disabled = false;
        document.getElementById('stopCamera').disabled = true;
        document.getElementById('captureSign').disabled = true;
        
        this.updateCameraStatus('Camera Stopped', 'inactive');
        this.showToast('Camera stopped', 'success');
    }

    async startRecognition() {
        if (this.isRecognizing) return; 
        
        if (!this.handposeModel) {
            if (!this.isModelLoading) {
                this.showToast('Loading AI model...', 'info');
                await this.loadModel();
            }
            if (!this.handposeModel) {
                this.showToast('Failed to load AI model', 'error');
                return;
            }
        }

        this.isRecognizing = true;
        this.recognizeGestures();
    }

    stopRecognition() {
        this.isRecognizing = false;
    }

    async recognizeGestures() {
        if (!this.isRecognizing || !this.handposeModel) return; 

        // Check if video has valid dimensions before processing
        if (this.videoElement.videoWidth === 0 || this.videoElement.videoHeight === 0) {
            if (this.isRecognizing) {
                requestAnimationFrame(() => this.recognizeGestures());
            }
            return;
        }

        try {
            const predictions = await this.handposeModel.estimateHands(this.videoElement);
            
            if (predictions.length > 0) {
                const gesture = await this.classifyGestureWithAPI(predictions[0]);
                if (gesture && gesture.confidence >= this.settings.confidenceThreshold) {
                    this.displayRecognition(gesture);
                    
                    if (this.settings.soundFeedback) {
                        this.playFeedbackSound();
                    }
                }
                this.drawHandPose(predictions[0]);
            } else {
                this.clearLiveOutput();
            }

            this.updateConfidence(predictions.length > 0 ? 
                Math.random() * 0.4 + 0.6 : 0);

        } catch (error) {
            console.error('Recognition error:', error);
        }

        if (this.isRecognizing) {
            requestAnimationFrame(() => this.recognizeGestures());
        }
    }

    async classifyGestureWithAPI(handPose) {
        try {
            const response = await fetch('api/recognize.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'recognize',
                    handPoseData: {
                        landmarks: handPose.landmarks,
                        boundingBox: handPose.boundingBox
                    },
                    apiType: this.settings.apiEndpoint
                })
            });

            const result = await response.json();
            
            if (result.success) {
                return {
                    text: result.data.text,
                    confidence: result.data.confidence,
                    gesture: result.data.gesture
                };
            }
        } catch (error) {
            console.error('API classification error:', error);
        }

        return null;
    }

    drawHandPose(handPose) {
        const ctx = this.ctx;
        ctx.clearRect(0, 0, this.canvasElement.width, this.canvasElement.height);

        const landmarks = handPose.landmarks;
        
        const connections = [
            [0, 1], [1, 2], [2, 3], [3, 4],
            [0, 5], [5, 6], [6, 7], [7, 8],
            [0, 9], [9, 10], [10, 11], [11, 12],
            [0, 13], [13, 14], [14, 15], [15, 16],
            [0, 17], [17, 18], [18, 19], [19, 20]
        ];

        ctx.strokeStyle = '#2563eb';
        ctx.lineWidth = 2;
        
        connections.forEach(([start, end]) => {
            const startPoint = landmarks[start];
            const endPoint = landmarks[end];
            
            ctx.beginPath();
            ctx.moveTo(startPoint[0], startPoint[1]);
            ctx.lineTo(endPoint[0], endPoint[1]);
            ctx.stroke();
        });

        ctx.fillStyle = '#059669';
        landmarks.forEach(landmark => {
            ctx.beginPath();
            ctx.arc(landmark[0], landmark[1], 4, 0, 2 * Math.PI);
            ctx.fill();
        });
    }

    displayRecognition(gesture) {
        const liveOutput = document.getElementById('liveOutput');
        liveOutput.innerHTML = `<span class="recognized-sign">${gesture.text}</span>`;
        liveOutput.classList.add('active');

        this.updateConfidence(gesture.confidence);
        this.addToRecognizedText(gesture.text);
        this.addToHistoryServer(gesture.text, gesture.confidence, gesture.gesture);
    }

    clearLiveOutput() {
        const liveOutput = document.getElementById('liveOutput');
        liveOutput.innerHTML = '<p class="placeholder">Position your hand within the guide</p>';
        liveOutput.classList.remove('active');
        this.updateConfidence(0);
    }

    updateConfidence(confidence) {
        const confidenceBar = document.getElementById('confidenceBar');
        const confidenceText = document.getElementById('confidenceText');
        
        confidenceBar.style.width = `${confidence * 100}%`;
        confidenceText.textContent = `${Math.round(confidence * 100)}%`;
    }

    updateConfidenceDisplay() {
        const confidenceContainer = document.querySelector('.confidence-bar');
        confidenceContainer.style.display = this.settings.showConfidence ? 'flex' : 'none';
    }

    addToRecognizedText(text) {
        const textarea = document.getElementById('recognizedText');
        if (textarea.value) {
            textarea.value += ' ' + text;
        } else {
            textarea.value = text;
        }
        textarea.scrollTop = textarea.scrollHeight;
    }

    async captureSign() {
        if (!this.handposeModel || this.isModelLoading) {
            if (this.isModelLoading) {
                this.showToast('AI model is still loading, please wait...', 'warning');
            } else {
                this.showToast('AI model not loaded. Please refresh the page.', 'error');
                // Try to reload the model
                await this.loadModel();
            }
            return;
        }

        try {
            const predictions = await this.handposeModel.estimateHands(this.videoElement);
            
            if (predictions.length > 0) {
                const gesture = await this.classifyGestureWithAPI(predictions[0]);
                if (gesture) {
                    this.displayRecognition(gesture);
                    this.showToast(`Captured: ${gesture.text}`, 'success');
                }
            } else {
                this.showToast('No hand detected', 'warning');
            }
        } catch (error) {
            console.error('Capture error:', error);
            this.showToast('Error capturing sign', 'error');
        }
    }

    clearText() {
        document.getElementById('recognizedText').value = '';
        this.showToast('Text cleared', 'success');
    }

    

    async promptForTranslationLanguage() {
        console.log('promptForTranslationLanguage called');
        const text = document.getElementById('recognizedText').value;
        if (!text) {
            this.showToast('No text to translate', 'warning');
            return;
        }

        const languages = {
            'ta': 'Tamil',
            'fr': 'French',
            'hi': 'Hindi'
        };

        let languageOptions = 'Choose a language to translate to:\n';
        for (const code in languages) {
            languageOptions += `${code.toUpperCase()}: ${languages[code]}\n`;
        }
        languageOptions += 'Enter the language code (e.g., TA, FR, HI):';

        const chosenLangCode = prompt(languageOptions);

        if (chosenLangCode) {
            const targetLang = chosenLangCode.toLowerCase();
            if (languages[targetLang]) {
                this.translateText(text, targetLang);
            } else {
                this.showToast('Invalid language code. Please try again.', 'error');
            }
        } else {
            this.showToast('Translation cancelled.', 'info');
        }
    }

    async translateText(text, targetLang) {
        this.showToast(`Translating text to ${this.getLanguageName(targetLang)}...`, 'info');

        const result = await this.translator.translate(text, targetLang);
        const textarea = document.getElementById('recognizedText');

        if (result.success) {
            textarea.value = result.translatedText;
            this.showToast(`Text translated to ${this.getLanguageName(targetLang)}`, 'success');
        } else {
            this.showToast('Translation failed: ' + result.error, 'error');
        }
    }

    getLanguageName(code) {
        const languages = {
            'es': 'Spanish', 'fr': 'French', 'de': 'German', 'it': 'Italian',
            'pt': 'Portuguese', 'ru': 'Russian', 'ja': 'Japanese', 'ko': 'Korean',
            'zh': 'Chinese', 'ar': 'Arabic', 'hi': 'Hindi', 'ta': 'Tamil',
            'sq': 'Albanian', 'en': 'English'
        };
        return languages[code] || code;
    }

    async copyText() {
        const text = document.getElementById('recognizedText').value;
        if (!text) {
            this.showToast('No text to copy', 'warning');
            return;
        }

        try {
            await navigator.clipboard.writeText(text);
            this.showToast('Text copied to clipboard', 'success');
        } catch (error) {
            this.showToast('Error copying text', 'error');
        }
    }

    exportText() {
        const text = document.getElementById('recognizedText').value;
        if (!text) {
            this.showToast('No text to export', 'warning');
            return;
        }

        const blob = new Blob([text], { type: 'text/plain' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `sign-language-text-${new Date().toISOString().split('T')[0]}.txt`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);

        this.showToast('Text exported successfully', 'success');
    }

    async addToHistoryServer(text, confidence, gesture = null) {
        try {
            await fetch('api/history.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'add',
                    text: text,
                    confidence: confidence,
                    gesture: gesture
                })
            });
        } catch (error) {
            console.error('Error saving to history:', error);
        }
    }

    async loadHistoryFromServer() {
        try {
            const response = await fetch('api/history.php?filter=all&limit=50');
            const result = await response.json();
            
            if (result.success) {
                this.recognitionHistory = result.data;
                this.displayHistory();
            }
        } catch (error) {
            console.error('Error loading history:', error);
        }
    }

    displayHistory() {
        const historyList = document.getElementById('historyList');
        
        if (this.recognitionHistory.length === 0) {
            historyList.innerHTML = '<p class="empty-state">No recognition history yet. Start using the converter to see your history here.</p>';
            return;
        }

        historyList.innerHTML = '';
        
        this.recognitionHistory.forEach(item => {
            const historyElement = document.createElement('div');
            historyElement.className = 'history-item';
            historyElement.innerHTML = `
                <div class="history-item-header">
                    <span class="history-timestamp">${this.formatTimestamp(new Date(item.timestamp))}</span>
                    <span class="history-confidence">${Math.round(item.confidence * 100)}%</span>
                </div>
                <div class="history-text">${item.text}</div>
            `;
            historyList.appendChild(historyElement);
        });
    }

    async filterHistory(filter) {
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        document.querySelector(`.filter-btn[data-filter="${filter}"]`).classList.add('active');

        try {
            const response = await fetch(`api/history.php?filter=${filter}&limit=50`);
            const result = await response.json();
            
            if (result.success) {
                this.recognitionHistory = result.data;
                this.displayHistory();
            }
        } catch (error) {
            console.error('Error filtering history:', error);
        }
    }

    formatTimestamp(timestamp) {
        const now = new Date();
        const diff = now - timestamp;
        const minutes = Math.floor(diff / 60000);
        const hours = Math.floor(diff / 3600000);
        const days = Math.floor(diff / 86400000);

        if (minutes < 1) return 'Just now';
        if (minutes < 60) return `${minutes}m ago`;
        if (hours < 24) return `${hours}h ago`;
        return `${days}d ago`;
    }

    async loadCameraDevices() {
        try {
            const devices = await navigator.mediaDevices.enumerateDevices();
            const videoDevices = devices.filter(device => device.kind === 'videoinput');
            
            const cameraSelect = document.getElementById('cameraSelect');
            cameraSelect.innerHTML = '<option value="">Select Camera</option>';
            
            videoDevices.forEach(device => {
                const option = document.createElement('option');
                option.value = device.deviceId;
                option.textContent = device.label || `Camera ${cameraSelect.children.length}`;
                cameraSelect.appendChild(option);
            });
        } catch (error) {
            console.error('Error loading camera devices:', error);
        }
    }

    updateCameraStatus(message, status) {
        const statusElement = document.getElementById('cameraStatus');
        const statusDot = statusElement.querySelector('.status-dot');
        const statusText = statusElement.querySelector('span');

        statusText.textContent = message;
        
        statusDot.className = 'status-dot';
        
        switch (status) {
            case 'active':
                statusDot.classList.add('active');
                break;
            case 'error':
                statusDot.style.background = '#ef4444';
                break;
            case 'inactive':
                statusDot.style.background = '#64748b';
                break;
        }
    }

    playFeedbackSound() {
        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioContext.createOscillator();
        const gainNode = audioContext.createGain();

        oscillator.connect(gainNode);
        gainNode.connect(audioContext.destination);

        oscillator.frequency.value = 800;
        oscillator.type = 'sine';

        gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
        gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.1);

        oscillator.start(audioContext.currentTime);
        oscillator.stop(audioContext.currentTime + 0.1);
    }

    showLoading(message) {
        const overlay = document.getElementById('loadingOverlay');
        const content = overlay.querySelector('p');
        content.textContent = message;
        overlay.classList.add('show');
    }

    hideLoading() {
        const overlay = document.getElementById('loadingOverlay');
        overlay.classList.remove('show');
    }

    showToast(message, type = 'info') {
        const container = document.getElementById('toastContainer');
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.textContent = message;

        container.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'slideInRight 0.3s ease reverse';
            setTimeout(() => {
                if (container.contains(toast)) {
                    container.removeChild(toast);
                }
            }, 300);
        }, 3000);
    }

    loadSettings() {
        const saved = localStorage.getItem('signLanguageSettings');
        if (saved) {
            this.settings = { ...this.settings, ...JSON.parse(saved) };
        }

        document.getElementById('confidenceThreshold').value = this.settings.confidenceThreshold;
        document.getElementById('thresholdValue').textContent = Math.round(this.settings.confidenceThreshold * 100) + '%';
        document.getElementById('autoCapture').checked = this.settings.autoCapture;
        document.getElementById('soundFeedback').checked = this.settings.soundFeedback;
        document.getElementById('showConfidence').checked = this.settings.showConfidence;
        document.getElementById('darkMode').checked = this.settings.darkMode;
        document.getElementById('apiEndpoint').value = this.settings.apiEndpoint;
        document.getElementById('targetLanguage').value = this.settings.targetLanguage;

        this.updateConfidenceDisplay();
        if (this.settings.darkMode) {
            this.toggleDarkMode();
        }
    }

    saveSettings() {
        localStorage.setItem('signLanguageSettings', JSON.stringify(this.settings));
    }

    toggleDarkMode() {
        document.body.classList.toggle('dark-mode', this.settings.darkMode);
    }
}

// Initialize the application
document.addEventListener('DOMContentLoaded', () => {
    const app = new SignLanguageConverter();
    
    window.addEventListener('error', (event) => {
        console.error('Global error:', event.error);
        app.showToast('An unexpected error occurred', 'error');
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden && app.isRecognizing) {
            app.stopRecognition();
        }
    });
});
