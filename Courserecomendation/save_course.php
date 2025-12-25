<?php
// save_course.php
session_start();
require 'config.php';

header('Content-Type: application/json');

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$studentId = (int)$_SESSION['user_id'];

$courseId = isset($_POST['course_id']) ? trim($_POST['course_id']) : '';
$mode     = isset($_POST['mode']) ? $_POST['mode'] : 'toggle';

if ($courseId === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing course_id']);
    exit;
}

// TOGGLE logic: if exists => delete, else => insert.
if ($mode === 'remove') {
    $stmt = $conn->prepare("DELETE FROM saved_courses WHERE student_id = ? AND course_id = ?");
    $stmt->bind_param('is', $studentId, $courseId);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => true, 'saved' => false]);
    exit;
}

// default: toggle
$stmt = $conn->prepare("SELECT id FROM saved_courses WHERE student_id = ? AND course_id = ? LIMIT 1");
$stmt->bind_param('is', $studentId, $courseId);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();
    $stmt = $conn->prepare("DELETE FROM saved_courses WHERE student_id = ? AND course_id = ?");
    $stmt->bind_param('is', $studentId, $courseId);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => true, 'saved' => false]);
} else {
    $stmt->close();
    $stmt = $conn->prepare("INSERT INTO saved_courses (student_id, course_id) VALUES (?, ?)");
    $stmt->bind_param('is', $studentId, $courseId);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => true, 'saved' => true]);
}
