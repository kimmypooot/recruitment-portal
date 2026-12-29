<?php

return [

    // Inertia looks in js/pages by default, which is not found on case-sensitive systems (Linux).
    'pages' => [
        'ensure_pages_exist' => false,
        'paths' => [resource_path('js/Pages')],
        'extensions' => ['js', 'jsx', 'svelte', 'ts', 'tsx', 'vue'],
    ],

];
