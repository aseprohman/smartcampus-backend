<?php

return [
    'paths' => ['api/*', 'broadcasting/auth', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
		'https://academic.smartkampus.cloud',
    	'https://student.smartkampus.cloud',
    	'https://lecturer.smartkampus.cloud',
    	'https://pmb.smartkampus.cloud',
    	'https://lms.smartkampus.cloud',    
    ],

    // Allow local frontend dev servers on localhost:3000 through localhost:3010.
    'allowed_origins_patterns' => [
        '#^https?://localhost:30(?:0\d|10)$#',
    ],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
