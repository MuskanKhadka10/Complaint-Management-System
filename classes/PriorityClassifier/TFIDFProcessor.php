<?php
// classes/PriorityClassifier/TFIDFProcessor.php

class TFIDFProcessor {
    public $vocabulary = [];  // Changed from private to public
    private $documentFrequency = [];
    private $totalDocuments = 0;
    private $idfValues = [];
    private $stopWords = [
        'the', 'is', 'at', 'which', 'on', 'a', 'an', 'as', 'are', 'was', 'were',
        'been', 'be', 'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would',
        'could', 'should', 'may', 'might', 'must', 'can', 'this', 'that', 'these',
        'those', 'i', 'you', 'he', 'she', 'it', 'we', 'they', 'what', 'which',
        'who', 'when', 'where', 'why', 'how', 'all', 'each', 'every', 'both',
        'few', 'more', 'most', 'other', 'some', 'such', 'only', 'own', 'same',
        'so', 'than', 'too', 'very', 'just', 'in', 'of', 'to', 'for', 'with',
        'from', 'up', 'out', 'if', 'about', 'into', 'through', 'during', 'before',
        'after', 'above', 'below', 'between', 'under', 'again', 'further', 'then', 'once'
    ];
    
    /**
     * Train the TF-IDF model with documents
     */
    public function train($documents) {
        $this->totalDocuments = count($documents);
        $this->documentFrequency = [];
        $this->vocabulary = [];
        
        // Build vocabulary and document frequency
        foreach ($documents as $doc) {
            $tokens = $this->tokenize($doc);
            $uniqueTokens = array_unique($tokens);
            
            foreach ($uniqueTokens as $token) {
                if (!isset($this->documentFrequency[$token])) {
                    $this->documentFrequency[$token] = 0;
                }
                $this->documentFrequency[$token]++;
                
                if (!in_array($token, $this->vocabulary)) {
                    $this->vocabulary[] = $token;
                }
            }
        }
        
        // Calculate IDF values
        $this->calculateIDF();
        
        return [
            'vocabulary_size' => count($this->vocabulary),
            'total_documents' => $this->totalDocuments
        ];
    }
    
    /**
     * Calculate IDF values for all terms in vocabulary
     */
    private function calculateIDF() {
        $this->idfValues = [];
        
        foreach ($this->vocabulary as $term) {
            $df = isset($this->documentFrequency[$term]) ? $this->documentFrequency[$term] : 0;
            // IDF = log(N / df) where N is total documents
            $this->idfValues[$term] = log(($this->totalDocuments + 1) / ($df + 1));
        }
    }
    
    /**
     * Tokenize and clean text
     */
    private function tokenize($text) {
        // Convert to lowercase
        $text = strtolower($text);
        
        // Remove special characters and numbers
        $text = preg_replace('/[^a-z\s]/', '', $text);
        
        // Split into words
        $tokens = preg_split('/\s+/', $text);
        
        // Remove stop words and short words
        $filtered = [];
        foreach ($tokens as $token) {
            if (strlen($token) > 2 && !in_array($token, $this->stopWords)) {
                $filtered[] = $token;
            }
        }
        
        return $filtered;
    }
    
    /**
     * Calculate TF for a document
     */
    private function calculateTF($document) {
        $tokens = $this->tokenize($document);
        $tokenCount = count($tokens);
        $tf = [];
        
        if ($tokenCount == 0) {
            return $tf;
        }
        
        // Count frequency of each token
        $frequency = array_count_values($tokens);
        
        // Calculate TF for each unique token
        foreach ($frequency as $token => $count) {
            $tf[$token] = $count / $tokenCount;
        }
        
        return $tf;
    }
    
    /**
     * Get TF-IDF vector for a document
     */
    public function getTFIDFVector($document) {
        $tf = $this->calculateTF($document);
        $vector = [];
        
        // Initialize vector with zeros for all vocabulary terms
        foreach ($this->vocabulary as $term) {
            $vector[$term] = 0;
        }
        
        // Calculate TF-IDF for terms in document
        foreach ($tf as $term => $tfValue) {
            if (isset($this->idfValues[$term])) {
                $vector[$term] = $tfValue * $this->idfValues[$term];
            }
        }
        
        return $vector;
    }
    
    /**
     * Calculate cosine similarity between two vectors
     */
    public function cosineSimilarity($vector1, $vector2) {
        $dotProduct = 0;
        $magnitude1 = 0;
        $magnitude2 = 0;
        
        // Ensure both vectors have same keys
        $allKeys = array_unique(array_merge(array_keys($vector1), array_keys($vector2)));
        
        foreach ($allKeys as $key) {
            $val1 = isset($vector1[$key]) ? $vector1[$key] : 0;
            $val2 = isset($vector2[$key]) ? $vector2[$key] : 0;
            
            $dotProduct += $val1 * $val2;
            $magnitude1 += $val1 * $val1;
            $magnitude2 += $val2 * $val2;
        }
        
        $magnitude1 = sqrt($magnitude1);
        $magnitude2 = sqrt($magnitude2);
        
        if ($magnitude1 == 0 || $magnitude2 == 0) {
            return 0;
        }
        
        return $dotProduct / ($magnitude1 * $magnitude2);
    }
    
    /**
     * Find most similar documents
     */
    public function findSimilarDocuments($queryDocument, $documents, $topK = 5) {
        $queryVector = $this->getTFIDFVector($queryDocument);
        $similarities = [];
        
        foreach ($documents as $index => $doc) {
            $docVector = $this->getTFIDFVector($doc);
            $similarity = $this->cosineSimilarity($queryVector, $docVector);
            $similarities[$index] = $similarity;
        }
        
        // Sort by similarity (descending)
        arsort($similarities);
        
        // Return top K
        return array_slice($similarities, 0, $topK, true);
    }
    
    /**
     * Get top terms for a document
     */
    public function getTopTerms($document, $topN = 10) {
        $vector = $this->getTFIDFVector($document);
        arsort($vector);
        return array_slice($vector, 0, $topN, true);
    }
    
    /**
     * Save the model
     */
    public function saveModel($filename = 'tfidf_model.dat') {
        $modelPath = __DIR__ . '/../../data/models/' . $filename;
        
        $modelData = [
            'vocabulary' => $this->vocabulary,
            'document_frequency' => $this->documentFrequency,
            'total_documents' => $this->totalDocuments,
            'idf_values' => $this->idfValues,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        file_put_contents($modelPath, serialize($modelData));
        return $modelPath;
    }
    
    /**
     * Load a saved model
     */
    public function loadModel($filename = 'tfidf_model.dat') {
        $modelPath = __DIR__ . '/../../data/models/' . $filename;
        
        if (file_exists($modelPath)) {
            $modelData = unserialize(file_get_contents($modelPath));
            $this->vocabulary = $modelData['vocabulary'];
            $this->documentFrequency = $modelData['document_frequency'];
            $this->totalDocuments = $modelData['total_documents'];
            $this->idfValues = $modelData['idf_values'];
            return true;
        }
        
        return false;
    }
}