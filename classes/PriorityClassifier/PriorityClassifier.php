<?php
// classes/PriorityClassifier/PriorityClassifier.php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/FeatureScaler.php';

use Phpml\Classification\KNearestNeighbors;
use Phpml\Metric\Accuracy;

class PriorityClassifier {
    private $db;
    private $classifier;
    private $scaler;  // Our custom scaler
    private $vocabulary = [];
    private $trainingData = [];
    private $trainingLabels = [];
    
    // Urgency keywords remain the same
    private $urgencyKeywords = [
        'high' => [
            'urgent', 'emergency', 'critical', 'immediate', 'asap', 'crisis', 'severe', 
            'danger', 'failure', 'down', 'crashed', 'broken', 'stopped', 'leaked',
            'fire', 'injured', 'threat', 'security', 'breach', 'lost', 'dead',
            'cannot', 'inaccessible', 'blocked', 'fatal', 'risk', 'hazard', 'completely'
        ],
        'medium' => [
            'slow', 'issue', 'problem', 'error', 'delay', 'intermittent', 'sometimes',
            'occasional', 'degraded', 'warning', 'needs', 'required', 'should',
            'inconvenient', 'difficult', 'confusing', 'frustrating', 'properly'
        ],
        'low' => [
            'suggestion', 'improvement', 'enhance', 'consider', 'would', 'could',
            'nice', 'prefer', 'request', 'feedback', 'minor', 'cosmetic',
            'typo', 'outdated', 'update', 'clean', 'polish'
        ]
    ];
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        // Use k=3 for better local sensitivity
        $this->classifier = new KNearestNeighbors(3);
        $this->scaler = new FeatureScaler();
    }
    
    /**
     * Extract features from complaint text
     */
    public function extractFeatures($title, $description) {
        $text = strtolower($title . ' ' . $description);
        
        $features = [];
        
        // 1. Text length features (will be scaled)
        $features['title_length'] = strlen($title);
        $features['desc_length'] = strlen($description);
        $features['total_length'] = strlen($text);
        
        // 2. Word count features
        $titleWords = str_word_count($title);
        $descWords = str_word_count($description);
        $features['title_word_count'] = $titleWords;
        $features['desc_word_count'] = $descWords;
        $features['avg_word_length'] = $features['total_length'] / max(1, $titleWords + $descWords);
        
        // 3. Punctuation features
        $features['exclamation_count'] = substr_count($text, '!');
        $features['question_count'] = substr_count($text, '?');
        $features['caps_ratio'] = $this->getCapsRatio($title . ' ' . $description);
        
        // 4. Urgency keyword features
        foreach ($this->urgencyKeywords as $priority => $keywords) {
            $count = 0;
            foreach ($keywords as $keyword) {
                $count += substr_count($text, $keyword);
            }
            $features["urgency_{$priority}"] = $count;
        }
        
        // 5. Sentiment indicators
        $features['negative_words'] = $this->countNegativeWords($text);
        $features['positive_words'] = $this->countPositiveWords($text);
        
        // 6. Special patterns (binary features)
        $features['has_error_code'] = preg_match('/error\s*\d+|code\s*\d+/i', $text) ? 1 : 0;
        $features['has_deadline'] = preg_match('/today|tomorrow|urgent|asap|immediately/i', $text) ? 1 : 0;
        $features['has_impact'] = preg_match('/all|everyone|nobody|cannot|blocked/i', $text) ? 1 : 0;
        
        return $features;
    }
    
    /**
     * Calculate ratio of capital letters
     */
    private function getCapsRatio($text) {
        preg_match_all('/[a-zA-Z]/', $text, $allLetters);
        preg_match_all('/[A-Z]/', $text, $capsLetters);
        $totalLetters = count($allLetters[0]);
        $capsCount = count($capsLetters[0]);
        return $totalLetters > 0 ? $capsCount / $totalLetters : 0;
    }
    
    /**
     * Count negative sentiment words
     */
    private function countNegativeWords($text) {
        $negativeWords = ['not', 'no', 'never', 'cannot', 'cant', 'wont', 'failed', 
                         'broken', 'error', 'wrong', 'bad', 'terrible', 'horrible',
                         'disaster', 'crisis', 'emergency', 'urgent', 'critical',
                         'down', 'crashed', 'blocked', 'stuck', 'frozen'];
        $count = 0;
        foreach ($negativeWords as $word) {
            $count += substr_count($text, $word);
        }
        return $count;
    }
    
    /**
     * Count positive sentiment words
     */
    private function countPositiveWords($text) {
        $positiveWords = ['good', 'great', 'excellent', 'perfect', 'works', 'fixed',
                         'resolved', 'success', 'helpful', 'thanks', 'appreciate'];
        $count = 0;
        foreach ($positiveWords as $word) {
            $count += substr_count($text, $word);
        }
        return $count;
    }
    
    /**
     * Load training data from database
     */
    public function loadTrainingData() {
        $query = "SELECT title, description, expected_priority 
                  FROM complaint_training_data 
                  WHERE is_active = 1";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        $samples = [];
        $labels = [];
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $features = $this->extractFeatures($row['title'], $row['description']);
            $samples[] = array_values($features);
            $labels[] = $row['expected_priority'];
        }
        
        $this->trainingData = $samples;
        $this->trainingLabels = $labels;
        
        return [
            'samples_loaded' => count($samples),
            'distribution' => array_count_values($labels)
        ];
    }
    
    /**
     * Train the classifier with feature scaling
     */
    public function train() {
        if (empty($this->trainingData)) {
            $this->loadTrainingData();
        }
        
        // Fit the scaler on training data and transform
        $this->scaler->fit($this->trainingData);
        $scaledData = $this->scaler->transform($this->trainingData);
        
        // Train the KNN classifier with scaled data
        $this->classifier->train($scaledData, $this->trainingLabels);
        
        return [
            'status' => 'trained',
            'samples' => count($this->trainingData),
            'features' => count($this->trainingData[0])
        ];
    }
    
    /**
     * Predict priority for a new complaint with scaling
     */
    public function predict($title, $description) {
        $features = $this->extractFeatures($title, $description);
        $featureVector = array_values($features);
        
        // Scale the features using the fitted scaler
        $scaledVector = $this->scaler->transform([$featureVector]);
        
        // Get prediction
        $prediction = $this->classifier->predict($scaledVector)[0];
        
        // Calculate confidence
        $confidence = $this->calculateConfidence($features, $prediction);
        
        return [
            'priority' => $prediction,
            'confidence' => $confidence,
            'features' => $features
        ];
    }
    
    /**
     * Calculate confidence score based on feature strength
     */
    private function calculateConfidence($features, $prediction) {
        $confidence = 0.5; // Base confidence
        
        // Boost confidence based on matching urgency keywords
        if ($prediction == 'high' && $features['urgency_high'] > 3) {
            $confidence += 0.3;
        } elseif ($prediction == 'medium' && $features['urgency_medium'] > 2) {
            $confidence += 0.2;
        } elseif ($prediction == 'low' && $features['urgency_low'] > 2) {
            $confidence += 0.2;
        }
        
        // Boost for strong signals
        if ($features['exclamation_count'] > 3 && $prediction == 'high') {
            $confidence += 0.1;
        }
        if ($features['caps_ratio'] > 0.3 && $prediction == 'high') {
            $confidence += 0.1;
        }
        
        return min(round($confidence, 2), 0.95);
    }
    
    /**
     * Test the classifier accuracy
     */
    public function testAccuracy($testSplit = 0.2) {
        if (empty($this->trainingData)) {
            $this->loadTrainingData();
        }
        
        // Manually split the data
        $totalSamples = count($this->trainingData);
        $splitIndex = (int)($totalSamples * (1 - $testSplit));
        
        // Shuffle data first
        $indices = range(0, $totalSamples - 1);
        shuffle($indices);
        
        $trainSamples = [];
        $trainLabels = [];
        $testSamples = [];
        $testLabels = [];
        
        foreach ($indices as $i => $index) {
            if ($i < $splitIndex) {
                $trainSamples[] = $this->trainingData[$index];
                $trainLabels[] = $this->trainingLabels[$index];
            } else {
                $testSamples[] = $this->trainingData[$index];
                $testLabels[] = $this->trainingLabels[$index];
            }
        }
        
        // Fit scaler on training set only
        $this->scaler->fit($trainSamples);
        
        // Scale training and test data
        $scaledTrainSamples = $this->scaler->transform($trainSamples);
        $scaledTestSamples = $this->scaler->transform($testSamples);
        
        // Train on training set
        $this->classifier->train($scaledTrainSamples, $trainLabels);
        
        // Test on test set
        $predicted = $this->classifier->predict($scaledTestSamples);
        
        // Calculate accuracy
        $accuracy = Accuracy::score($testLabels, $predicted);
        
        // Calculate per-class metrics
        $confusionMatrix = $this->getConfusionMatrix($testLabels, $predicted);
        
        return [
            'overall_accuracy' => round($accuracy * 100, 2),
            'confusion_matrix' => $confusionMatrix,
            'test_samples' => count($testSamples),
            'train_samples' => count($trainSamples)
        ];
    }
    
    /**
     * Generate confusion matrix
     */
    private function getConfusionMatrix($actual, $predicted) {
        $matrix = [
            'high' => ['high' => 0, 'medium' => 0, 'low' => 0],
            'medium' => ['high' => 0, 'medium' => 0, 'low' => 0],
            'low' => ['high' => 0, 'medium' => 0, 'low' => 0]
        ];
        
        for ($i = 0; $i < count($actual); $i++) {
            if (isset($matrix[$actual[$i]][$predicted[$i]])) {
                $matrix[$actual[$i]][$predicted[$i]]++;
            }
        }
        
        return $matrix;
    }
    
    /**
     * Save the trained model with scaler
     */
    public function saveModel($filename = 'priority_classifier.model') {
        $modelPath = __DIR__ . '/../../data/models/' . $filename;
        
        // Create directory if it doesn't exist
        $dir = dirname($modelPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        
        $modelData = [
            'classifier' => serialize($this->classifier),
            'scaler_params' => $this->scaler->getParams(),  // Save scaler parameters
            'training_data' => $this->trainingData,
            'training_labels' => $this->trainingLabels,
            'vocabulary' => $this->vocabulary,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        file_put_contents($modelPath, serialize($modelData));
        return $modelPath;
    }
    
    /**
     * Load a saved model with scaler
     */
    public function loadModel($filename = 'priority_classifier.model') {
        $modelPath = __DIR__ . '/../../data/models/' . $filename;
        if (file_exists($modelPath)) {
            $modelData = unserialize(file_get_contents($modelPath));
            $this->classifier = unserialize($modelData['classifier']);
            
            // Load scaler parameters
            if (isset($modelData['scaler_params'])) {
                $this->scaler->setParams($modelData['scaler_params']);
            } else {
                // Old model without scaler, retrain
                $this->train();
                $this->saveModel($filename);
            }
            
            $this->trainingData = $modelData['training_data'];
            $this->trainingLabels = $modelData['training_labels'];
            $this->vocabulary = $modelData['vocabulary'];
            
            return true;
        }
        return false;
    }
}