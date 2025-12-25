<?php
// save_assessment.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

require 'config.php';

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data)) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON body']);
    exit;
}

$answers = $data['answers'] ?? null;
$results = $data['results'] ?? null;

if (!is_array($answers)) {
    echo json_encode(['success' => false, 'message' => 'Missing answers']);
    exit;
}

$userId = (int)$_SESSION['user_id'];

// find student_id from students table
$studentId = null;
$stmt = $conn->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->bind_result($studentId);
$stmt->fetch();
$stmt->close();

if (!$studentId) {
    echo json_encode(['success' => false, 'message' => 'Student record not found']);
    exit;
}

// optional: mark in_progress assessments as cancelled
$stmt = $conn->prepare("UPDATE assessments SET status = 'cancelled' WHERE student_id = ? AND status = 'in_progress'");
$stmt->bind_param('i', $studentId);
$stmt->execute();
$stmt->close();

$now         = date('Y-m-d H:i:s');
$answersJson = json_encode($answers);
$resultsJson = is_array($results) ? json_encode($results) : null;

$stmt = $conn->prepare("
    INSERT INTO assessments (student_id, started_at, completed_at, status, answers_json, results_json)
    VALUES (?, ?, ?, 'completed', ?, ?)
");
$stmt->bind_param('issss', $studentId, $now, $now, $answersJson, $resultsJson);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'assessment_id' => $stmt->insert_id]);
} else {
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $stmt->error]);
}

$stmt->close();
