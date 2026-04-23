<?php
// classes/PriorityClassifier/EnhancedPriorityClassifier.php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/TFIDFProcessor.php';
require_once __DIR__ . '/FeatureScaler.php';

use Phpml\Classification\RandomForest;
use Phpml\Classification\DecisionTree;
use Phpml\Classification\SVC;
use Phpml\Metric\Accuracy;

class EnhancedPriorityClassifier {
    private $db;
    private $classifier;
    private $scaler;
    private $tfidfProcessor;
    private $trainingData = [];
    private $trainingLabels = [];
    private $trainingTexts = [];
    
    // BALANCED urgency keywords with reduced weights
    private $urgencyKeywords = [
        'high' => [
            'urgent' => 1.5,      // Reduced from 3.0
            'emergency' => 1.5,    // Reduced from 3.0
            'critical' => 1.3,     // Reduced from 2.5
            'immediate' => 1.3,
            'asap' => 1.2,
            'crisis' => 1.3,
            'severe' => 1.2,
            'danger' => 1.2,
            'failure' => 1.1,
            'down' => 1.1,
            'crashed' => 1.1,
            'broken' => 1.0,
            'stopped' => 1.0,
            'security' => 1.2,
            'breach' => 1.2,
            'cannot' => 0.8,
            'blocked' => 0.9,
            'completely' => 0.8,
            'inaccessible' => 1.0,
            'fatal' => 1.3,
            'dead' => 1.1
        ],
        'medium' => [
            'slow' => 1.0,
            'issue' => 0.9,
            'problem' => 0.9,
            'error' => 0.9,
            'delay' => 0.8,
            'intermittent' => 0.8,
            'sometimes' => 0.7,
            'occasional' => 0.7,
            'degraded' => 0.8,
            'warning' => 0.7,
            'needs' => 0.6,
            'required' => 0.6,
            'difficult' => 0.6,
            'confusing' => 0.5,
            'properly' => 0.5,
            'frustrating' => 0.6,
            'inconvenient' => 0.6,
            'should' => 0.5
        ],
        'low' => [
            'suggestion' => 1.0,
            'improvement' => 1.0,
            'enhance' => 0.9,
            'consider' => 0.9,
            'would' => 0.8,
            'could' => 0.8,
            'nice' => 0.8,
            'prefer' => 0.7,
            'request' => 0.7,
            'feedback' => 0.7,
            'minor' => 0.9,
            'cosmetic' => 0.9,
            'typo' => 1.0,
            'outdated' => 0.6,
            'update' => 0.6,
            'polish' => 0.8,
            'clean' => 0.7
        ]
    ];
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        
        // Use DecisionTree for better interpretability and balance
        $this->classifier = new DecisionTree(5); // max depth of 5
        
        $this->scaler = new FeatureScaler();
        $this->tfidfProcessor = new TFIDFProcessor();
    }
    
    /**
     * Enhanced feature extraction with balanced weights
     */
    public function extractFeatures($title, $description, $useTFIDF = true) {
        $text = strtolower($title . ' ' . $description);
        
        $features = [];
        
        // 1. Basic text features (normalized to 0-1)
        $features['title_length'] = min(strlen($title) / 100, 1.0);
        $features['desc_length'] = min(strlen($description) / 500, 1.0);
        $features['total_length'] = min(strlen($text) / 600, 1.0);
        
        $titleWords = str_word_count($title);
        $descWords = str_word_count($description);
        $features['title_word_count'] = min($titleWords / 20, 1.0);
        $features['desc_word_count'] = min($descWords / 100, 1.0);
        $features['avg_word_length'] = $titleWords + $descWords > 0 ? 
            min(strlen($text) / (($titleWords + $descWords) * 10), 1.0) : 0;
        
        // 2. Punctuation features (normalized)
        $features['exclamation_count'] = min(substr_count($text, '!') / 5, 1.0);
        $features['question_count'] = min(substr_count($text, '?') / 3, 1.0);
        $features['caps_ratio'] = $this->getCapsRatio($title . ' ' . $description);
        
        // 3. BALANCED urgency keyword features
        $urgencyScores = $this->getBalancedUrgencyScores($text, $title);
        $features['urgency_high_score'] = $urgencyScores['high'];
        $features['urgency_medium_score'] = $urgencyScores['medium'];
        $features['urgency_low_score'] = $urgencyScores['low'];
        
        // Normalized counts
        $features['urgency_high_count'] = min($urgencyScores['high_count'] / 5, 1.0);
        $features['urgency_medium_count'] = min($urgencyScores['medium_count'] / 5, 1.0);
        $features['urgency_low_count'] = min($urgencyScores['low_count'] / 5, 1.0);
        
        // 4. Sentiment features (normalized)
        $negCount = $this->countNegativeWords($text);
        $posCount = $this->countPositiveWords($text);
        $features['negative_words'] = min($negCount / 10, 1.0);
        $features['positive_words'] = min($posCount / 10, 1.0);
        $features['sentiment_score'] = ($posCount + $negCount) > 0 ? 
            ($posCount - $negCount) / ($posCount + $negCount) : 0;
        
        // 5. Special patterns (weighted binary features)
        $features['has_error_code'] = preg_match('/error\s*\d+|code\s*\d+/i', $text) ? 0.7 : 0;
        $features['has_deadline'] = preg_match('/today|tomorrow|urgent|asap|immediately|now/i', $text) ? 0.6 : 0;
        $features['has_impact'] = preg_match('/all|everyone|nobody|cannot|blocked|completely|entire/i', $text) ? 0.5 : 0;
        $features['has_numbers'] = preg_match('/\d+/', $text) ? 0.3 : 0;
        
        // 6. TF-IDF features with REDUCED weight
        if ($useTFIDF && !empty($this->trainingTexts)) {
            $tfidfVector = $this->tfidfProcessor->getTFIDFVector($text);
            
            // Add top TF-IDF scores with reduced impact
            $topTerms = $this->tfidfProcessor->getTopTerms($text, 3);
            $i = 0;
            foreach ($topTerms as $term => $score) {
                $features["tfidf_top_{$i}"] = min($score * 0.3, 1.0); // Scale down by 70%
                $i++;
            }
            
            // Pad missing TF-IDF features
            for (; $i < 3; $i++) {
                $features["tfidf_top_{$i}"] = 0;
            }
            
            // Add similarity scores with reduced weight
            $features['similarity_to_high'] = $this->getSimilarityToPriority($text, 'high') * 0.4;
            $features['similarity_to_medium'] = $this->getSimilarityToPriority($text, 'medium') * 0.4;
            $features['similarity_to_low'] = $this->getSimilarityToPriority($text, 'low') * 0.4;
        } else {
            // Add zero values if TF-IDF not available
            for ($i = 0; $i < 3; $i++) {
                $features["tfidf_top_{$i}"] = 0;
            }
            $features['similarity_to_high'] = 0;
            $features['similarity_to_medium'] = 0;
            $features['similarity_to_low'] = 0;
        }
        
        // 7. Priority discriminator feature
        $features['priority_score'] = $this->calculatePriorityScore($features);
        
        // 8. Dominant priority feature
        $features['dominant_priority'] = $this->getDominantPriority($urgencyScores);
        
        return $features;
    }
    
    /**
     * Calculate balanced urgency scores
     */
    private function getBalancedUrgencyScores($text, $title) {
        $scores = [
            'high' => 0,
            'medium' => 0,
            'low' => 0,
            'high_count' => 0,
            'medium_count' => 0,
            'low_count' => 0
        ];
        
        foreach ($this->urgencyKeywords as $priority => $keywords) {
            $totalScore = 0;
            $count = 0;
            
            foreach ($keywords as $keyword => $weight) {
                $textOccurrences = substr_count($text, $keyword);
                $titleOccurrences = substr_count(strtolower($title), $keyword);
                
                if ($textOccurrences > 0) {
                    $count += $textOccurrences;
                    // Title gets 1.5x weight (reduced from 2x)
                    $totalScore += ($textOccurrences * $weight) + ($titleOccurrences * $weight * 0.5);
                }
            }
            
            // Apply logarithmic scaling to prevent overwhelming scores
            $scores[$priority] = $totalScore > 0 ? min(log(1 + $totalScore) / 3, 1.0) : 0;
            $scores[$priority . '_count'] = $count;
        }
        
        // Normalize scores to ensure balance
        $total = $scores['high'] + $scores['medium'] + $scores['low'];
        if ($total > 0) {
            // Apply softmax-like normalization
            $scores['high'] = $scores['high'] / ($total + 1);
            $scores['medium'] = $scores['medium'] / ($total + 1);
            $scores['low'] = $scores['low'] / ($total + 1);
        }
        
        return $scores;
    }
    
    /**
     * Calculate priority score for discrimination
     */
    private function calculatePriorityScore($features) {
        // Calculate weighted scores for each priority level
        $highScore = (
            $features['urgency_high_score'] * 2 + 
            $features['has_deadline'] * 0.5 + 
            $features['has_impact'] * 0.5 +
            $features['exclamation_count'] * 0.3 +
            $features['negative_words'] * 0.4
        ) / 4.2;
        
        $mediumScore = (
            $features['urgency_medium_score'] * 2 +
            $features['negative_words'] * 0.3 +
            (1 - abs($features['sentiment_score'])) * 0.5
        ) / 2.8;
        
        $lowScore = (
            $features['urgency_low_score'] * 2 +
            $features['positive_words'] * 0.5 +
            (1 - $features['has_deadline']) * 0.3 +
            (1 - $features['exclamation_count']) * 0.2
        ) / 3.0;
        
        // Return normalized score (-1 to 1, where -1 is low, 0 is medium, 1 is high)
        if ($highScore > $mediumScore && $highScore > $lowScore) {
            return min($highScore * 2 - 1, 1.0);
        } elseif ($lowScore > $mediumScore && $lowScore > $highScore) {
            return max(-$lowScore * 2 + 1, -1.0);
        } else {
            return 0;
        }
    }
    
    /**
     * Get dominant priority based on scores
     */
    private function getDominantPriority($scores) {
        if ($scores['high'] > $scores['medium'] && $scores['high'] > $scores['low']) {
            return 1.0;
        } elseif ($scores['low'] > $scores['medium'] && $scores['low'] > $scores['high']) {
            return -1.0;
        } else {
            return 0.0;
        }
    }
    
    /**
     * Calculate ratio of capital letters
     */
    private function getCapsRatio($text) {
        preg_match_all('/[a-zA-Z]/', $text, $allLetters);
        preg_match_all('/[A-Z]/', $text, $capsLetters);
        $totalLetters = count($allLetters[0]);
        $capsCount = count($capsLetters[0]);
        return $totalLetters > 0 ? min($capsCount / $totalLetters, 1.0) : 0;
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
                         'resolved', 'success', 'helpful', 'thanks', 'appreciate',
                         'improvement', 'enhance', 'better', 'nice', 'love'];
        $count = 0;
        foreach ($positiveWords as $word) {
            $count += substr_count($text, $word);
        }
        return $count;
    }
    
    /**
     * Get similarity to priority exemplars
     */
    private function getSimilarityToPriority($text, $priority) {
        $exemplars = [];
        
        // Get exemplars of each priority
        foreach ($this->trainingLabels as $index => $label) {
            if ($label == $priority && count($exemplars) < 5) {
                $exemplars[] = $this->trainingTexts[$index];
            }
        }
        
        if (empty($exemplars)) {
            return 0;
        }
        
        // Calculate average similarity
        $totalSimilarity = 0;
        $textVector = $this->tfidfProcessor->getTFIDFVector($text);
        
        foreach ($exemplars as $exemplar) {
            $exemplarVector = $this->tfidfProcessor->getTFIDFVector($exemplar);
            $similarity = $this->tfidfProcessor->cosineSimilarity($textVector, $exemplarVector);
            $totalSimilarity += $similarity;
        }
        
        return $totalSimilarity / count($exemplars);
    }
    
    /**
     * Load and prepare training data
     */
    public function loadTrainingData() {
        $query = "SELECT title, description, expected_priority 
                  FROM complaint_training_data 
                  WHERE is_active = 1";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        $samples = [];
        $labels = [];
        $texts = [];
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $text = strtolower($row['title'] . ' ' . $row['description']);
            $texts[] = $text;
            
            // Extract features without TF-IDF first
            $features = $this->extractFeatures($row['title'], $row['description'], false);
            $samples[] = array_values($features);
            $labels[] = $row['expected_priority'];
        }
        
        $this->trainingTexts = $texts;
        $this->trainingLabels = $labels;
        
        // Train TF-IDF model if we have enough samples
        if (count($texts) > 10) {
            $this->tfidfProcessor->train($texts);
        }
        
        // Now extract features with TF-IDF
        $enhancedSamples = [];
        foreach ($texts as $i => $text) {
            // Reconstruct approximate title and description
            $words = explode(' ', $text);
            $titleLength = min(10, count($words));
            $title = implode(' ', array_slice($words, 0, $titleLength));
            $description = implode(' ', array_slice($words, $titleLength));
            
            $features = $this->extractFeatures($title, $description, true);
            $enhancedSamples[] = array_values($features);
        }
        
        $this->trainingData = $enhancedSamples;
        
        return [
            'samples_loaded' => count($samples),
            'distribution' => array_count_values($labels),
            'vocabulary_size' => count($this->tfidfProcessor->vocabulary),
            'features_count' => count($enhancedSamples[0] ?? [])
        ];
    }
    
    /**
     * Train the enhanced classifier with scaling
     */
    public function train() {
        if (empty($this->trainingData)) {
            $this->loadTrainingData();
        }
        
        if (empty($this->trainingData)) {
            throw new Exception("No training data available");
        }
        
        // Fit the scaler on training data
        $this->scaler->fit($this->trainingData);
        
        // Transform training data
        $scaledData = $this->scaler->transform($this->trainingData);
        
        // Train classifier with scaled data
        $this->classifier->train($scaledData, $this->trainingLabels);
        
        return [
            'status' => 'trained',
            'samples' => count($this->trainingData),
            'features' => count($this->trainingData[0])
        ];
    }
    
    /**
     * Enhanced prediction with confidence calculation and scaling
     */
    public function predict($title, $description) {
        $features = $this->extractFeatures($title, $description, true);
        $featureVector = array_values($features);
        
        // Scale the feature vector
        $scaledVector = $this->scaler->transform([$featureVector]);
        
        // Get prediction
        $prediction = $this->classifier->predict($scaledVector)[0];
        
        // Enhanced confidence calculation
        $confidence = $this->calculateEnhancedConfidence($features, $prediction);
        
        // Find similar complaints
        $text = strtolower($title . ' ' . $description);
        $similarComplaints = [];
        
        if (!empty($this->trainingTexts)) {
            $similar = $this->tfidfProcessor->findSimilarDocuments($text, $this->trainingTexts, 3);
            foreach ($similar as $index => $similarity) {
                if ($similarity > 0.1) {
                    $similarComplaints[] = [
                        'text' => substr($this->trainingTexts[$index], 0, 100) . '...',
                        'priority' => $this->trainingLabels[$index],
                        'similarity' => round($similarity * 100, 2)
                    ];
                }
            }
        }
        
        return [
            'priority' => $prediction,
            'confidence' => $confidence,
            'similar_complaints' => $similarComplaints,
            'feature_analysis' => $this->analyzeFeatures($features),
            'debug_features' => $features // For debugging
        ];
    }
    
    /**
     * Enhanced confidence calculation
     */
    private function calculateEnhancedConfidence($features, $prediction) {
        $confidence = 0.4; // Base confidence
        
        // Calculate confidence based on feature agreement
        if ($prediction == 'high') {
            if ($features['urgency_high_score'] > 0.5) $confidence += 0.25;
            if ($features['has_deadline'] > 0.3) $confidence += 0.1;
            if ($features['has_impact'] > 0.3) $confidence += 0.1;
            if ($features['negative_words'] > 0.3) $confidence += 0.1;
            if ($features['priority_score'] > 0.5) $confidence += 0.05;
        } elseif ($prediction == 'medium') {
            if ($features['urgency_medium_score'] > 0.3) $confidence += 0.25;
            if (abs($features['priority_score']) < 0.3) $confidence += 0.2;
            if ($features['urgency_high_score'] < 0.3 && $features['urgency_low_score'] < 0.3) {
                $confidence += 0.15;
            }
        } elseif ($prediction == 'low') {
            if ($features['urgency_low_score'] > 0.3) $confidence += 0.25;
            if ($features['positive_words'] > 0.2) $confidence += 0.1;
            if ($features['has_deadline'] == 0) $confidence += 0.1;
            if ($features['urgency_high_score'] < 0.2) $confidence += 0.1;
            if ($features['priority_score'] < -0.3) $confidence += 0.05;
        }
        
        // Adjust based on similarity scores
        if (isset($features['similarity_to_' . $prediction])) {
            $similarity = $features['similarity_to_' . $prediction];
            if ($similarity > 0.5) $confidence += 0.1;
        }
        
        return min(round($confidence, 2), 0.90);
    }
    
    /**
     * Analyze which features contributed most to the prediction
     */
    private function analyzeFeatures($features) {
        $analysis = [];
        
        if ($features['urgency_high_score'] > 0.5) {
            $analysis[] = "High urgency keywords detected (score: " . round($features['urgency_high_score'], 2) . ")";
        }
        if ($features['urgency_medium_score'] > 0.3) {
            $analysis[] = "Medium urgency indicators present (score: " . round($features['urgency_medium_score'], 2) . ")";
        }
        if ($features['urgency_low_score'] > 0.3) {
            $analysis[] = "Low priority keywords found (score: " . round($features['urgency_low_score'], 2) . ")";
        }
        if ($features['exclamation_count'] > 0.4) {
            $analysis[] = "Multiple exclamation marks indicate urgency";
        }
        if ($features['caps_ratio'] > 0.3) {
            $analysis[] = "High use of capital letters suggests importance";
        }
        if ($features['has_deadline'] > 0) {
            $analysis[] = "Contains deadline-related keywords";
        }
        if ($features['negative_words'] > 0.5) {
            $analysis[] = "High negative sentiment detected";
        }
        if ($features['positive_words'] > 0.3) {
            $analysis[] = "Positive tone suggests lower priority";
        }
        if ($features['has_impact'] > 0) {
            $analysis[] = "Indicates wide impact or blocking issue";
        }
        
        if (empty($analysis)) {
            $analysis[] = "No strong priority indicators detected";
        }
        
        return $analysis;
    }
    
    /**
     * Test accuracy with enhanced metrics and scaling
     */
    public function testAccuracy($testSplit = 0.2) {
        if (empty($this->trainingData)) {
            $this->loadTrainingData();
        }
        
        if (empty($this->trainingData)) {
            return ['error' => 'No training data available'];
        }
        
        // Manual split
        $totalSamples = count($this->trainingData);
        $splitIndex = (int)($totalSamples * (1 - $testSplit));
        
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
        
        if (empty($testSamples)) {
            return ['error' => 'Insufficient data for testing'];
        }
        
        // Fit scaler on training set only
        $this->scaler->fit($trainSamples);
        
        // Scale training and test data
        $scaledTrainSamples = $this->scaler->transform($trainSamples);
        $scaledTestSamples = $this->scaler->transform($testSamples);
        
        // Train and test
        $this->classifier->train($scaledTrainSamples, $trainLabels);
        $predicted = $this->classifier->predict($scaledTestSamples);
        
        // Calculate metrics
        $accuracy = Accuracy::score($testLabels, $predicted);
        $confusionMatrix = $this->getConfusionMatrix($testLabels, $predicted);
        $classMetrics = $this->calculateClassMetrics($testLabels, $predicted);
        
        return [
            'overall_accuracy' => round($accuracy * 100, 2),
            'confusion_matrix' => $confusionMatrix,
            'class_metrics' => $classMetrics,
            'test_samples' => count($testSamples),
            'train_samples' => count($trainSamples)
        ];
    }
    
    /**
     * Calculate per-class precision, recall, F1
     */
    private function calculateClassMetrics($actual, $predicted) {
        $metrics = [];
        $classes = ['high', 'medium', 'low'];
        
        foreach ($classes as $class) {
            $tp = 0; // True positives
            $fp = 0; // False positives
            $fn = 0; // False negatives
            
            for ($i = 0; $i < count($actual); $i++) {
                if ($predicted[$i] == $class && $actual[$i] == $class) {
                    $tp++;
                } elseif ($predicted[$i] == $class && $actual[$i] != $class) {
                    $fp++;
                } elseif ($predicted[$i] != $class && $actual[$i] == $class) {
                    $fn++;
                }
            }
            
            $precision = $tp + $fp > 0 ? $tp / ($tp + $fp) : 0;
            $recall = $tp + $fn > 0 ? $tp / ($tp + $fn) : 0;
            $f1 = $precision + $recall > 0 ? 2 * ($precision * $recall) / ($precision + $recall) : 0;
            
            $metrics[$class] = [
                'precision' => round($precision * 100, 2),
                'recall' => round($recall * 100, 2),
                'f1_score' => round($f1 * 100, 2),
                'true_positives' => $tp,
                'false_positives' => $fp,
                'false_negatives' => $fn
            ];
        }
        
        return $metrics;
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
            if (isset($matrix[$actual[$i]]) && isset($matrix[$actual[$i]][$predicted[$i]])) {
                $matrix[$actual[$i]][$predicted[$i]]++;
            }
        }
        
        return $matrix;
    }
    
    /**
     * Save the enhanced model with scaler
     */
    public function saveModel($filename = 'enhanced_priority_classifier.model') {
        $modelPath = __DIR__ . '/../../data/models/' . $filename;
        
        // Create directory if needed
        $dir = dirname($modelPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        
        // Save TF-IDF model
        if (!empty($this->trainingTexts)) {
            $this->tfidfProcessor->saveModel('tfidf_' . $filename);
        }
        
        // Save classifier model
        $modelData = [
            'classifier' => serialize($this->classifier),
            'scaler_params' => $this->scaler->getParams(),
            'training_data' => $this->trainingData,
            'training_labels' => $this->trainingLabels,
            'training_texts' => $this->trainingTexts,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        file_put_contents($modelPath, serialize($modelData));
        return $modelPath;
    }
    
    /**
     * Load the enhanced model with scaler
     */
    public function loadModel($filename = 'enhanced_priority_classifier.model') {
        $modelPath = __DIR__ . '/../../data/models/' . $filename;
        
        // Load TF-IDF model
        $this->tfidfProcessor->loadModel('tfidf_' . $filename);
        
        // Load classifier model
        if (file_exists($modelPath)) {
            $modelData = unserialize(file_get_contents($modelPath));
            $this->classifier = unserialize($modelData['classifier']);
            
            // Load scaler parameters
            if (isset($modelData['scaler_params'])) {
                $this->scaler->setParams($modelData['scaler_params']);
            } else {
                // Old model without scaler, retrain
                $this->loadTrainingData();
                $this->train();
                $this->saveModel($filename);
            }
            
            $this->trainingData = isset($modelData['training_data']) ? $modelData['training_data'] : [];
            $this->trainingLabels = isset($modelData['training_labels']) ? $modelData['training_labels'] : [];
            $this->trainingTexts = isset($modelData['training_texts']) ? $modelData['training_texts'] : [];
            
            return true;
        }
        
        return false;
    }
}