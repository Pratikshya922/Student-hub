
<?php
// Student Hub Dashboard API
// GET dashboard.php

require_once 'config.php';

// Check login
require_login();

$pdo = db();

try {

    // Count records from tables
    $counts = [
        'notes' => (int)$pdo->query(
            'SELECT COUNT(*) FROM notes'
        )->fetchColumn(),

        'assignments' => (int)$pdo->query(
            'SELECT COUNT(*) FROM assignments'
        )->fetchColumn(),

        'notices' => (int)$pdo->query(
            'SELECT COUNT(*) FROM notices'
        )->fetchColumn(),

        'events' => (int)$pdo->query(
            'SELECT COUNT(*) FROM events'
        )->fetchColumn()
    ];

    // Latest 5 notices
    $latestNotices = $pdo->query(
        'SELECT * FROM notices
         ORDER BY id DESC
         LIMIT 5'
    )->fetchAll();

    // Upcoming assignments
    $upcomingAssignments = $pdo->query(
        'SELECT * FROM assignments
         WHERE due_date >= CURDATE()
         ORDER BY due_date ASC
         LIMIT 5'
    )->fetchAll();

    // Upcoming events
    $upcomingEvents = $pdo->query(
        'SELECT * FROM events
         WHERE event_date >= CURDATE()
         ORDER BY event_date ASC
         LIMIT 5'
    )->fetchAll();

    // Send dashboard data
    respond([
        'counts' => $counts,
        'latest_notices' => $latestNotices,
        'upcoming_assignments' => $upcomingAssignments,
        'upcoming_events' => $upcomingEvents
    ]);

} catch (PDOException $e) {

    respond([
        'error' => 'Unable to load dashboard data.'
    ], 500);
}
