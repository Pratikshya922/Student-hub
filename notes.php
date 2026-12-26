
<?php
require_once 'config.php';

crud(
    'notes',
    ['subject_id', 'title', 'description', 'file_path'],
    [
        'optional' => ['description', 'file_path'],
        'filters' => ['subject_id']
    ]
);
