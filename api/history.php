<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Simple file-based storage for history
class HistoryManager {
    private $historyFile = 'data/history.json';
    
    public function __construct() {
        // Create data directory if it doesn't exist
        if (!file_exists('data')) {
            mkdir('data', 0777, true);
        }
        
        // Create history file if it doesn't exist
        if (!file_exists($this->historyFile)) {
            file_put_contents($this->historyFile, json_encode([]));
        }
    }
    
    public function addRecord($text, $confidence, $gesture = null) {
        $history = $this->getHistory();
        
        $record = [
            'id' => uniqid(),
            'text' => $text,
            'confidence' => $confidence,
            'gesture' => $gesture,
            'timestamp' => date('Y-m-d H:i:s'),
            'date' => date('Y-m-d')
        ];
        
        array_unshift($history, $record);
        
        // Keep only last 1000 records
        if (count($history) > 1000) {
            $history = array_slice($history, 0, 1000);
        }
        
        file_put_contents($this->historyFile, json_encode($history, JSON_PRETTY_PRINT));
        
        return $record;
    }
    
    public function getHistory($filter = 'all', $limit = 100) {
        $history = json_decode(file_get_contents($this->historyFile), true) ?: [];
        
        // Apply filters
        switch ($filter) {
            case 'today':
                $today = date('Y-m-d');
                $history = array_filter($history, function($record) use ($today) {
                    return $record['date'] === $today;
                });
                break;
                
            case 'week':
                $weekAgo = date('Y-m-d', strtotime('-7 days'));
                $history = array_filter($history, function($record) use ($weekAgo) {
                    return $record['date'] >= $weekAgo;
                });
                break;
                
            case 'month':
                $monthAgo = date('Y-m-d', strtotime('-30 days'));
                $history = array_filter($history, function($record) use ($monthAgo) {
                    return $record['date'] >= $monthAgo;
                });
                break;
        }
        
        return array_slice(array_values($history), 0, $limit);
    }
    
    public function deleteRecord($id) {
        $history = json_decode(file_get_contents($this->historyFile), true) ?: [];
        
        $history = array_filter($history, function($record) use ($id) {
            return $record['id'] !== $id;
        });
        
        file_put_contents($this->historyFile, json_encode(array_values($history), JSON_PRETTY_PRINT));
        
        return true;
    }
    
    public function clearHistory() {
        file_put_contents($this->historyFile, json_encode([]));
        return true;
    }
    
    public function getStats() {
        $history = json_decode(file_get_contents($this->historyFile), true) ?: [];
        
        $stats = [
            'total_recognitions' => count($history),
            'today_count' => 0,
            'week_count' => 0,
            'average_confidence' => 0,
            'most_common_signs' => []
        ];
        
        if (empty($history)) {
            return $stats;
        }
        
        $today = date('Y-m-d');
        $weekAgo = date('Y-m-d', strtotime('-7 days'));
        $confidenceSum = 0;
        $signCounts = [];
        
        foreach ($history as $record) {
            // Count today's recognitions
            if ($record['date'] === $today) {
                $stats['today_count']++;
            }
            
            // Count this week's recognitions
            if ($record['date'] >= $weekAgo) {
                $stats['week_count']++;
            }
            
            // Sum confidence for average
            $confidenceSum += $record['confidence'];
            
            // Count sign frequency
            $text = $record['text'];
            $signCounts[$text] = ($signCounts[$text] ?? 0) + 1;
        }
        
        $stats['average_confidence'] = round($confidenceSum / count($history), 2);
        
        // Get most common signs
        arsort($signCounts);
        $stats['most_common_signs'] = array_slice($signCounts, 0, 5, true);
        
        return $stats;
    }
}

// Handle requests
$historyManager = new HistoryManager();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['action'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid request']);
            exit;
        }
        
        switch ($input['action']) {
            case 'add':
                $text = $input['text'] ?? '';
                $confidence = $input['confidence'] ?? 0;
                $gesture = $input['gesture'] ?? null;
                
                if (empty($text)) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Text is required']);
                    exit;
                }
                
                $record = $historyManager->addRecord($text, $confidence, $gesture);
                echo json_encode(['success' => true, 'data' => $record]);
                break;
                
            case 'clear':
                $historyManager->clearHistory();
                echo json_encode(['success' => true, 'message' => 'History cleared']);
                break;
                
            default:
                http_response_code(400);
                echo json_encode(['error' => 'Invalid action']);
        }
        break;
        
    case 'GET':
        $filter = $_GET['filter'] ?? 'all';
        $limit = intval($_GET['limit'] ?? 100);
        $stats = isset($_GET['stats']);
        
        if ($stats) {
            $result = $historyManager->getStats();
        } else {
            $result = $historyManager->getHistory($filter, $limit);
        }
        
        echo json_encode(['success' => true, 'data' => $result]);
        break;
        
    case 'DELETE':
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? '';
        
        if (empty($id)) {
            http_response_code(400);
            echo json_encode(['error' => 'ID is required']);
            exit;
        }
        
        $historyManager->deleteRecord($id);
        echo json_encode(['success' => true, 'message' => 'Record deleted']);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}
?>