<?php
require_once 'config.php';

try {
    db();
    echo "Student Hub Database Connected Successfully!";
} catch (Throwable $e) {
    echo "Connection failed!";
}
?>