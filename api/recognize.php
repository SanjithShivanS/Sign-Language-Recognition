<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Sign Language API Integration
class SignLanguageAPI {
    private $apiEndpoints = [
        'signlang' => 'https://api.signlang.com/v1/recognize',
        'asl' => 'https://asl-dictionary-api.herokuapp.com/recognize',
        'custom' => 'https://sign-language-api.com/v2/detect'
    ];
    private $datasetPath = 'data'; // Path to the dataset
    private $labels = []; // To store the labels

    public function __construct() {
        $this->loadLabels();
    }

    private function loadLabels() {
        $labelsPath = __DIR__ . '/' . $this->datasetPath . '/labels.json';
        if (file_exists($labelsPath)) {
            $json = file_get_contents($labelsPath);
            $this->labels = json_decode($json, true);
        }
    }
    
    public function recognizeSign($handPoseData, $apiType = 'signlang') {
        // The recognition logic now uses the local dataset
        return $this->recognizeFromDataset($handPoseData);
    }

    private function recognizeFromDataset($handPoseData) {
        $availableSigns = $this->getAvailableSigns();

        if (empty($availableSigns)) {
            return [
                'success' => false,
                'error' => 'No signs found in the dataset.',
                'api_used' => 'local_dataset'
            ];
        }

        // In a real application, you would use the $handPoseData to run a
        // machine learning model and find the best match from the dataset.
        // For this example, we'll simulate by picking a random sign
        // from the signs we found in the data directory.

        $randomSignLabel = $availableSigns[array_rand($availableSigns)];

        // Translate the numeric label to a human-readable word
        $recognizedText = isset($this->labels[$randomSignLabel]) ? $this->labels[$randomSignLabel] : 'Sign ' . $randomSignLabel;

        // We'll create a mock gesture object. The 'gesture' type can be generic for now.
        $recognizedGesture = [
            'text' => $recognizedText,
            'confidence' => mt_rand(80, 98) / 100, // Simulate confidence
            'gesture' => 'from_dataset'
        ];

        return [
            'success' => true,
            'data' => $recognizedGesture,
            'timestamp' => date('Y-m-d H:i:s'),
            'api_used' => 'local_dataset'
        ];
    }

    private function getAvailableSigns() {
        $signs = [];
        $path = __DIR__ . '/' . $this->datasetPath;

        if (!file_exists($path) || !is_dir($path)) {
            return $signs;
        }

        $items = scandir($path);
        foreach ($items as $item) {
            // We are looking for directories that are numeric, as per the dataset structure
            if (is_dir($path . '/' . $item) && is_numeric($item)) {
                $signs[] = $item;
            }
        }
        return $signs;
    }
    
    public function getSignDictionary($letter = null) {
        // ASL Alphabet dictionary
        $alphabet = [
            'A' => ['description' => 'Closed fist with thumb up', 'difficulty' => 'easy'],
            'B' => ['description' => 'Flat hand, fingers together, thumb across palm', 'difficulty' => 'easy'],
            'C' => ['description' => 'Curved hand forming C shape', 'difficulty' => 'easy'],
            'D' => ['description' => 'Index finger up, other fingers and thumb together', 'difficulty' => 'medium'],
            'E' => ['description' => 'Fingers curled, thumb across fingertips', 'difficulty' => 'medium'],
            'F' => ['description' => 'Index and thumb touching, other fingers up', 'difficulty' => 'medium'],
            'G' => ['description' => 'Index finger and thumb pointing sideways', 'difficulty' => 'medium'],
            'H' => ['description' => 'Index and middle finger extended sideways', 'difficulty' => 'easy'],
            'I' => ['description' => 'Pinky finger up, other fingers down', 'difficulty' => 'easy'],
            'J' => ['description' => 'Pinky finger tracing J shape', 'difficulty' => 'hard'],
            'K' => ['description' => 'Index and middle finger up, thumb between them', 'difficulty' => 'hard'],
            'L' => ['description' => 'Index finger and thumb forming L shape', 'difficulty' => 'easy'],
            'M' => ['description' => 'Three fingers over thumb', 'difficulty' => 'medium'],
            'N' => ['description' => 'Two fingers over thumb', 'difficulty' => 'medium'],
            'O' => ['description' => 'Fingers and thumb forming O shape', 'difficulty' => 'easy'],
            'P' => ['description' => 'Index and middle finger down, thumb between', 'difficulty' => 'hard'],
            'Q' => ['description' => 'Index finger and thumb pointing down', 'difficulty' => 'medium'],
            'R' => ['description' => 'Index and middle finger crossed', 'difficulty' => 'medium'],
            'S' => ['description' => 'Closed fist with thumb over fingers', 'difficulty' => 'easy'],
            'T' => ['description' => 'Thumb between index and middle finger', 'difficulty' => 'medium'],
            'U' => ['description' => 'Index and middle finger up together', 'difficulty' => 'easy'],
            'V' => ['description' => 'Index and middle finger up, separated', 'difficulty' => 'easy'],
            'W' => ['description' => 'Index, middle, and ring finger up', 'difficulty' => 'medium'],
            'X' => ['description' => 'Index finger crooked', 'difficulty' => 'medium'],
            'Y' => ['description' => 'Thumb and pinky extended', 'difficulty' => 'easy'],
            'Z' => ['description' => 'Index finger tracing Z shape', 'difficulty' => 'hard']
        ];
        
        if ($letter) {
            return $alphabet[strtoupper($letter)] ?? null;
        }
        
        return $alphabet;
    }
}

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON input']);
        exit;
    }
    
    $api = new SignLanguageAPI();
    
    if (isset($input['action'])) {
        switch ($input['action']) {
            case 'recognize':
                $handPoseData = $input['handPoseData'] ?? [];
                $apiType = $input['apiType'] ?? 'signlang';
                $result = $api->recognizeSign($handPoseData, $apiType);
                echo json_encode($result);
                break;
                
            case 'dictionary':
                $letter = $input['letter'] ?? null;
                $result = $api->getSignDictionary($letter);
                echo json_encode(['success' => true, 'data' => $result]);
                break;
                
            default:
                http_response_code(400);
                echo json_encode(['error' => 'Invalid action']);
        }
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Action parameter required']);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
?>