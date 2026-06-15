<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SignSpeak - Sign Language to Text Converter</title>
    <link rel="stylesheet" href="dist/assets/index-DN3q_Q8O.css">
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs@latest/dist/tf.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow-models/handpose@0.0.6/dist/handpose.min.js"></script>
    <script>
        // Ensure TensorFlow.js is ready before loading the app
        window.addEventListener('load', function() {
            console.log('TensorFlow.js version:', tf.version.tfjs);
            console.log('Handpose available:', typeof handpose !== 'undefined');
        });
    </script>
</head>
<body>
    <div class="app-container">
        <!-- Header -->
        <header class="header">
            <div class="header-content">
                <div class="logo">
                    <div class="logo-icon">🤟</div>
                    <h1>SignSpeak</h1>
                </div>
                <nav class="nav">
                    <button class="nav-btn active" data-tab="converter">Converter</button>
                    <button class="nav-btn" data-tab="history">History</button>
                    <button class="nav-btn" data-tab="settings">Settings</button>
                </nav>
            </div>
        </header>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Converter Tab -->
            <div class="tab-content active" id="converter">
                <div class="converter-layout">
                    <!-- Camera Section -->
                    <div class="camera-section">
                        <div class="camera-container">
                            <video id="videoElement" autoplay muted playsinline></video>
                            <canvas id="canvasElement"></canvas>
                            <div class="camera-overlay">
                                <div class="hand-guide">
                                    <div class="guide-box"></div>
                                    <p class="guide-text">Position your hand within the guide</p>
                                </div>
                            </div>
                            <div class="camera-status" id="cameraStatus">
                                <div class="status-dot"></div>
                                <span>Camera Ready</span>
                            </div>
                        </div>
                        
                        <div class="camera-controls">
                            <button id="startCamera" class="control-btn primary">
                                <span class="btn-icon">📹</span>
                                Start Camera
                            </button>
                            <button id="stopCamera" class="control-btn secondary" disabled>
                                <span class="btn-icon">⏹️</span>
                                Stop Camera
                            </button>
                            <button id="captureSign" class="control-btn accent" disabled>
                                <span class="btn-icon">✋</span>
                                Capture Sign
                            </button>
                        </div>
                    </div>

                    <!-- Results Section -->
                    <div class="results-section">
                        <div class="live-output">
                            <h3>Live Recognition</h3>
                            <div class="output-display" id="liveOutput">
                                <p class="placeholder">Start the camera to begin recognition...</p>
                            </div>
                            <div class="confidence-bar">
                                <label>Confidence:</label>
                                <div class="progress-bar">
                                    <div class="progress-fill" id="confidenceBar"></div>
                                </div>
                                <span id="confidenceText">0%</span>
                            </div>
                        </div>

                        <div class="text-output">
                            <h3>Recognized Text</h3>
                            <div class="text-area-container">
                                <textarea id="recognizedText" placeholder="Recognized signs will appear here..." readonly></textarea>
                                <div class="text-controls">
                                    <button id="translateText" class="control-btn accent">
                                        <span class="btn-icon">🌐</span>
                                        Translate
                                    </button>
                                    <button id="clearText" class="control-btn secondary">Clear</button>
                                    <button id="copyText" class="control-btn primary">Copy</button>
                                    <button id="exportText" class="control-btn accent">Export</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- History Tab -->
            <div class="tab-content" id="history">
                <div class="history-container">
                    <h2>Recognition History</h2>
                    <div class="history-filters">
                        <button class="filter-btn active" data-filter="all">All</button>
                        <button class="filter-btn" data-filter="today">Today</button>
                        <button class="filter-btn" data-filter="week">This Week</button>
                    </div>
                    <div class="history-list" id="historyList">
                        <p class="empty-state">No recognition history yet. Start using the converter to see your history here.</p>
                    </div>
                </div>
            </div>

            <!-- Settings Tab -->
            <div class="tab-content" id="settings">
                <div class="settings-container">
                    <h2>Settings</h2>
                    <div class="settings-grid">
                        <div class="setting-group">
                            <h3>Camera Settings</h3>
                            <div class="setting-item">
                                <label for="cameraSelect">Camera Device:</label>
                                <select id="cameraSelect">
                                    <option value="">Select Camera</option>
                                </select>
                            </div>
                            <div class="setting-item">
                                <label for="resolutionSelect">Resolution:</label>
                                <select id="resolutionSelect">
                                    <option value="640x480">640x480</option>
                                    <option value="1280x720" selected>1280x720</option>
                                    <option value="1920x1080">1920x1080</option>
                                </select>
                            </div>
                        </div>

                        <div class="setting-group">
                            <h3>Recognition Settings</h3>
                            <div class="setting-item">
                                <label for="confidenceThreshold">Confidence Threshold:</label>
                                <input type="range" id="confidenceThreshold" min="0.1" max="1" step="0.1" value="0.5">
                                <span id="thresholdValue">50%</span>
                            </div>
                            <div class="setting-item">
                                <label>
                                    <input type="checkbox" id="autoCapture" checked>
                                    Auto-capture signs
                                </label>
                            </div>
                            <div class="setting-item">
                                <label>
                                    <input type="checkbox" id="soundFeedback">
                                    Sound feedback
                                </label>
                            </div>
                        </div>

                        <div class="setting-group">
                            <h3>API Settings</h3>
                            <div class="setting-item">
                                <label for="apiEndpoint">Sign Language API:</label>
                                <select id="apiEndpoint">
                                    <option value="signlang">SignLang API</option>
                                    <option value="asl">ASL Dictionary API</option>
                                    <option value="custom">Custom API</option>
                                </select>
                            </div>
                            <div class="setting-item">
                                <label for="targetLanguage">Translation Language:</label>
                                <select id="targetLanguage">
                                    <option value="ta">Tamil</option>
                                    <option value="fr">French</option>
                                    <option value="hi">Hindi</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Loading Overlay -->
        <div class="loading-overlay" id="loadingOverlay">
            <div class="loading-content">
                <div class="loading-spinner"></div>
                <p>Loading AI model...</p>
            </div>
        </div>

        <!-- Toast Notifications -->
        <div class="toast-container" id="toastContainer"></div>
    </div>

    <script src="local_translate.min.js"></script>
    <script src="translate.js"></script>
    <script src="script.js"></script>
</body>
</html>