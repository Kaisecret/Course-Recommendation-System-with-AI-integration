<?php
// toggle_saved_course.php
session_start();

// while debugging, show PHP errors in the response body
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

require 'config.php';

// ---------- 1. Check login ----------
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Not logged in'
    ]);
    exit;
}

$userId = (int)$_SESSION['user_id'];

// ---------- 2. Get student_id for this user ----------
$studentId = null;
$stmt = $conn->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
if (!$stmt) {
    echo json_encode([
        'success' => false,
        'message' => 'DB error (students lookup): ' . $conn->error
    ]);
    exit;
}
$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->bind_result($studentId);
$stmt->fetch();
$stmt->close();

if (!$studentId) {
    echo json_encode([
        'success' => false,
        'message' => 'Student record not found for this user.'
    ]);
    exit;
}

// ---------- 3. Read JSON body ----------
$rawBody = file_get_contents('php://input');
$data = json_decode($rawBody, true);

if (!is_array($data) || !isset($data['course_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request payload.'
    ]);
    exit;
}

$courseId = (int)$data['course_id'];
if ($courseId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid course_id.'
    ]);
    exit;
}

// ---------- 4. Check if already saved ----------
$savedId = null;
$stmt = $conn->prepare("
    SELECT id 
    FROM saved_courses 
    WHERE student_id = ? AND course_id = ?
    LIMIT 1
");
if (!$stmt) {
    echo json_encode([
        'success' => false,
        'message' => 'DB error (saved lookup): ' . $conn->error
    ]);
    exit;
}
$stmt->bind_param('ii', $studentId, $courseId);
$stmt->execute();
$stmt->bind_result($savedId);
$stmt->fetch();
$stmt->close();

// ---------- 5. Toggle ----------
if ($savedId) {
    // remove
    $stmt = $conn->prepare("DELETE FROM saved_courses WHERE id = ?");
    if (!$stmt) {
        echo json_encode([
            'success' => false,
            'message' => 'DB error (delete): ' . $conn->error
        ]);
        exit;
    }
    $stmt->bind_param('i', $savedId);
    $stmt->execute();
    $stmt->close();

    echo json_encode([
        'success' => true,
        'saved'   => false
    ]);
    exit;
} else {
    // insert
    $stmt = $conn->prepare("INSERT INTO saved_courses (student_id, course_id) VALUES (?, ?)");
    if (!$stmt) {
        echo json_encode([
            'success' => false,
            'message' => 'DB error (insert prepare): ' . $conn->error
        ]);
        exit;
    }
    $stmt->bind_param('ii', $studentId, $courseId);
    $ok = $stmt->execute();
    $stmt->close();

    if (!$ok) {
        echo json_encode([
            'success' => false,
            'message' => 'DB error (insert execute): ' . $conn->error
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'saved'   => true
    ]);
    exit;
}
