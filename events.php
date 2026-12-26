
<?php
require_once 'config.php';

crud(
    'events',
    ['title', 'description', 'event_date', 'location'],
    [
        'optional' => ['description', 'location']
    ]
);
