<?php

// Partial override: Laravel merges this over its built-in validation messages,
// so only the strings that differ from the defaults are listed here.

return [

    'password' => [
        'letters' => 'Add at least 1 letter.',
        'mixed' => 'Add at least 1 uppercase and 1 lowercase letter.',
        'numbers' => 'Add at least 1 number.',
        'symbols' => 'Add at least 1 special character, like ! or #.',
        'uncompromised' => 'That password has appeared in a data leak. Choose a different one.',
    ],

    'custom' => [
        'password' => [
            'min' => 'Use at least :min characters.',
            'confirmed' => "Passwords don't match.",
        ],
    ],

];
