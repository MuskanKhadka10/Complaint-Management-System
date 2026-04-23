<?php
// config/classifier_config.php

return [
    'training' => [
        'min_samples_per_class' => 30,
        'test_split_ratio' => 0.2,
        'k_neighbors' => 5
    ],
    'features' => [
        'use_tfidf' => true,
        'use_ngrams' => true,
        'max_features' => 500
    ],
    'paths' => [
        'models' => __DIR__ . '/../data/models/',
        'logs' => __DIR__ . '/../data/logs/'
    ],
    'confidence_thresholds' => [
        'high' => 0.7,
        'medium' => 0.5,
        'low' => 0.3
    ]
];