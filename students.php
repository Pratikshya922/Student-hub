
<?php
require_once 'config.php';

// Admin can manage/view students. Registration is handled by auth.php.
crud('students', ['name', 'email', 'course_id', 'semester', 'phone'], [
    'select' => 'id,name,email,course_id,semester,phone,created_at',
    'read_admin' => 1,
    'no_create' => 1,
    'filters' => ['course_id', 'semester']
]);
