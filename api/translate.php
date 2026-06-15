<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Translation API Integration
class TranslationAPI {
    
    public function translateText($text, $targetLanguage) {
        error_log("translateText called with text: " . $text . " and targetLanguage: " . $targetLanguage);
        return $this->simulateTranslation($text, $targetLanguage);
    }
    
    private function simulateTranslation($text, $targetLanguage) {
        // In production, you would integrate with real translation APIs like:
        // - Google Translate API
        // - Microsoft Translator
        // - DeepL API
        // - LibreTranslate (free/open source)
        
        $translations = [
            'es' => [
                'Hello' => 'Hola',
                'Thank you' => 'Gracias',
                'Yes' => 'Sí',
                'No' => 'No',
                'Please' => 'Por favor',
                'Sorry' => 'Lo siento',
                'Good' => 'Bueno',
                'Bad' => 'Malo',
                'Help' => 'Ayuda',
                'Stop' => 'Parar'
            ],
            'fr' => [
                'Hello' => 'Bonjour',
                'Thank you' => 'Merci',
                'Yes' => 'Oui',
                'No' => 'Non',
                'Please' => 'S\'il vous plaît',
                'Sorry' => 'Désolé',
                'Good' => 'Bon',
                'Bad' => 'Mauvais',
                'Help' => 'Aide',
                'Stop' => 'Arrêter'
            ],
            'de' => [
                'Hello' => 'Hallo',
                'Thank you' => 'Danke',
                'Yes' => 'Ja',
                'No' => 'Nein',
                'Please' => 'Bitte',
                'Sorry' => 'Entschuldigung',
                'Good' => 'Gut',
                'Bad' => 'Schlecht',
                'Help' => 'Hilfe',
                'Stop' => 'Stoppen'
            ],
            'it' => [
                'Hello' => 'Ciao',
                'Thank you' => 'Grazie',
                'Yes' => 'Sì',
                'No' => 'No',
                'Please' => 'Per favore',
                'Sorry' => 'Scusa',
                'Good' => 'Buono',
                'Bad' => 'Cattivo',
                'Help' => 'Aiuto',
                'Stop' => 'Fermare'
            ],
            'pt' => [
                'Hello' => 'Olá',
                'Thank you' => 'Obrigado',
                'Yes' => 'Sim',
                'No' => 'Não',
                'Please' => 'Por favor',
                'Sorry' => 'Desculpa',
                'Good' => 'Bom',
                'Bad' => 'Mau',
                'Help' => 'Ajuda',
                'Stop' => 'Parar'
            ],
            'ta' => [
                'Hello' => 'வணக்கம்',
                'Thank you' => 'நன்றி',
                'Yes' => 'ஆம்',
                'No' => 'இல்லை',
                'Please' => 'தயவுசெய்து',
                'Sorry' => 'மன்னிக்கவும்',
                'Good' => 'நல்லது',
                'Bad' => 'மோசமானது',
                'Help' => 'உதவி',
                'Stop' => 'நிறுத்து'
            ],
            'hi' => [
                'Hello' => 'नमस्ते',
                'Thank you' => 'धन्यवाद',
                'Yes' => 'हाँ',
                'No' => 'नहीं',
                'Please' => 'कृपया',
                'Sorry' => 'माफ़ करना',
                'Good' => 'अच्छा',
                'Bad' => 'बुरा',
                'Help' => 'मदद',
                'Stop' => 'रुको'
            ]
        ];
        
        $words = explode(' ', $text);
        $translatedWords = [];
        
        foreach ($words as $word) {
            $cleanWord = trim($word, '.,!?');
            if (isset($translations[$targetLanguage][$cleanWord])) {
                $translatedWords[] = $translations[$targetLanguage][$cleanWord];
            } else {
                // For words not in our dictionary, return original
                $translatedWords[] = $word;
            }
        }
        
        return implode(' ', $translatedWords);
    }
    
    // Method to integrate with real Google Translate API
    private function googleTranslate($text, $targetLanguage) {
        $apiKey = 'AIzaSyD6dnEL3yLuJobMZfIJq3JPHeG_DK1fMhk';
        $url = 'https://translation.googleapis.com/language/translate/v2?key=' . $apiKey;
        
        $data = [
            'q' => $text,
            'target' => $targetLanguage,
            'source' => 'en'
        ];
        
        $options = [
            'http' => [
                'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                'method' => 'POST',
                'content' => http_build_query($data)
            ]
        ];
        
        $context = stream_context_create($options);
        $result = file_get_contents($url, false, $context);
        
        if ($result === FALSE) {
            return false;
        }
        
        $response = json_decode($result, true);
        return $response['data']['translations'][0]['translatedText'] ?? false;
    }
}

// Handle translation requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['text']) || !isset($input['targetLanguage'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Text and target language are required']);
        exit;
    }
    
    $translator = new TranslationAPI();
    $translatedText = $translator->translateText($input['text'], $input['targetLanguage']);
    
    if ($translatedText !== false) {
        echo json_encode([
            'success' => true,
            'translatedText' => $translatedText,
            'originalText' => $input['text'],
            'targetLanguage' => $input['targetLanguage']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Translation failed'
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
}
?>
