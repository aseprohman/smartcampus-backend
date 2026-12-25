<?php

return [
    'student_key_secret' => env(
        'URL_ENCRYPTOR_SECRET',
        'kampus-url-encryptor-default-secret',
    ),
];
