<?php
// classes/PriorityClassifier/FeatureScaler.php

class FeatureScaler {
    private $mean = [];
    private $std = [];
    private $fitted = false;
    
    /**
     * Fit the scaler to training data
     */
    public function fit($data) {
        if (empty($data)) {
            return;
        }
        
        $numFeatures = count($data[0]);
        $numSamples = count($data);
        
        // Initialize arrays
        $this->mean = array_fill(0, $numFeatures, 0);
        $this->std = array_fill(0, $numFeatures, 0);
        
        // Calculate mean for each feature
        for ($j = 0; $j < $numFeatures; $j++) {
            $sum = 0;
            for ($i = 0; $i < $numSamples; $i++) {
                $sum += $data[$i][$j];
            }
            $this->mean[$j] = $sum / $numSamples;
        }
        
        // Calculate standard deviation for each feature
        for ($j = 0; $j < $numFeatures; $j++) {
            $sumSquaredDiff = 0;
            for ($i = 0; $i < $numSamples; $i++) {
                $diff = $data[$i][$j] - $this->mean[$j];
                $sumSquaredDiff += $diff * $diff;
            }
            $this->std[$j] = sqrt($sumSquaredDiff / $numSamples);
            
            // Prevent division by zero
            if ($this->std[$j] == 0) {
                $this->std[$j] = 1;
            }
        }
        
        $this->fitted = true;
    }
    
    /**
     * Transform data using fitted parameters
     */
    public function transform($data) {
        if (!$this->fitted) {
            throw new Exception("Scaler must be fitted before transform");
        }
        
        // Handle single sample (1D array)
        if (!isset($data[0]) || !is_array($data[0])) {
            $data = [$data];
            $singleSample = true;
        } else {
            $singleSample = false;
        }
        
        $transformed = [];
        
        foreach ($data as $sample) {
            $scaledSample = [];
            for ($j = 0; $j < count($sample); $j++) {
                // Standardize: (x - mean) / std
                $scaledSample[$j] = ($sample[$j] - $this->mean[$j]) / $this->std[$j];
            }
            $transformed[] = $scaledSample;
        }
        
        return $singleSample ? $transformed : $transformed;
    }
    
    /**
     * Fit and transform in one step
     */
    public function fitTransform($data) {
        $this->fit($data);
        return $this->transform($data);
    }
    
    /**
     * Get parameters for saving
     */
    public function getParams() {
        return [
            'mean' => $this->mean,
            'std' => $this->std,
            'fitted' => $this->fitted
        ];
    }
    
    /**
     * Set parameters for loading
     */
    public function setParams($params) {
        $this->mean = $params['mean'];
        $this->std = $params['std'];
        $this->fitted = $params['fitted'];
    }
}