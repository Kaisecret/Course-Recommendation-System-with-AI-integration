<?php
session_start();
require 'config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Only admin should export
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: loginpage.php');
    exit;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=students_export_' . date('Ymd_His') . '.csv');

$output = fopen('php://output', 'w');

// CSV header
fputcsv($output, ['Student Name', 'Email', 'Strand', 'Grade', 'Status']);

// Same query logic as in students.php
$sql = "
    SELECT
        s.id            AS student_id,
        u.full_name     AS full_name,
        u.email         AS email,
        s.grade_level   AS grade_level,
        st.code         AS strand_code,
        CASE
            WHEN SUM(CASE WHEN a.status = 'completed'   THEN 1 ELSE 0 END) > 0 THEN 'Completed'
            WHEN SUM(CASE WHEN a.status IS NOT NULL     THEN 1 ELSE 0 END) > 0 THEN 'In Progress'
            ELSE 'Not Started'
        END AS assessment_status
    FROM students s
    JOIN users u       ON u.id = s.user_id
    LEFT JOIN strands st ON st.id = s.strand_id
    LEFT JOIN assessments a ON a.student_id = s.id
    GROUP BY s.id, u.full_name, u.email, s.grade_level, st.code
    ORDER BY u.full_name ASC
";

$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $row['full_name'],
        $row['email'],
        $row['strand_code'],
        $row['grade_level'],
        $row['assessment_status'],
    ]);
}

fclose($output);
exit;
