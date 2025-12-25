<?php
session_start();
require 'config.php';

// Require login (student)
if (!isset($_SESSION['user_id'])) {
    header('Location: loginpage.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

/*
 * Get logged-in student's info:
 * - full name + email from users
 * - grade_level from students
 * - strand code/name from strands
 */
$stmt = $conn->prepare("
    SELECT 
        u.id,
        u.full_name,
        u.email,
        s.grade_level,
        st.code AS strand_code,
        st.name AS strand_name
    FROM users u
    LEFT JOIN students s ON s.user_id = u.id
    LEFT JOIN strands  st ON st.id = s.strand_id
    WHERE u.id = ?
    LIMIT 1
");
$stmt->bind_param('i', $userId);
$stmt->execute();
$result  = $stmt->get_result();
$userRow = $result->fetch_assoc();
$stmt->close();

if (!$userRow) {
    // Fallback if join fails for some reason
    $userRow = [
        'full_name'   => $_SESSION['user_name'] ?? 'Student',
        'email'       => $_SESSION['user_email'] ?? '',
        'grade_level' => null,
        'strand_code' => null,
        'strand_name' => null,
    ];
}

// Data we send to JS about the user
$frontendUser = [
    'name'       => $userRow['full_name'],
    'email'      => $userRow['email'],
    'gradeLevel' => $userRow['grade_level'],
    'strand'     => $userRow['strand_name'] ?: $userRow['strand_code'],
];

/* ---------- DASHBOARD STATS (REALTIME) ---------- */
/* Get student_id first */
$studentId = null;
$stmt = $conn->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->bind_result($studentId);
$stmt->fetch();
$stmt->close();

/* Count saved courses in saved_courses table */
$savedCount = 0;
$topCourseId = null;

if ($studentId) {
    // total saved
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM saved_courses WHERE student_id = ?");
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $savedCount = (int)$row['c'];
    }
    $stmt->close();

    // latest saved course = "top recommendation" for dashboard
    $stmt = $conn->prepare("
        SELECT course_id
        FROM saved_courses
        WHERE student_id = ?
        ORDER BY created_at DESC, id DESC
        LIMIT 1
    ");
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $topCourseId = (int)$row['course_id'];
    }
    $stmt->close();
}

/*
 * Course ID -> Name map
 * (must match the db_id values you use in recomendation.php / saved.php)
 */
$COURSE_NAMES = [
    1  => 'BS Civil Engineering',
    2  => 'BS Mechanical Engineering',
    3  => 'BS Electrical Engineering',
    4  => 'BS Architecture',
    5  => 'BS Biology',
    6  => 'BS Nursing',
    7  => 'BS Computer Science',
    8  => 'BS Accountancy',
    9  => 'BS Business Administration',
    10 => 'BS Management Accounting',
    11 => 'BS Entrepreneurship',
    12 => 'BSBA Major in Marketing Management',
    13 => 'BSBA Major in Financial Management',
    14 => 'BA Communication',
    15 => 'BA Political Science',
    16 => 'BA/BS Psychology',
    17 => 'BA English',
    18 => 'BA Philosophy',
    19 => 'BSEd Major in Social Studies',
    20 => 'BSEd Major in English',
    21 => 'BS Criminology',
    22 => 'BEEd (Elementary Education)',
    23 => 'BSEd (Secondary Education - General)',
    24 => 'BA Liberal Arts (Various Majors)',
    25 => 'BS Social Work',
    26 => 'BS Information Technology',
    27 => 'BS Information Systems',
    28 => 'BS Multimedia Arts',
    29 => 'BS Computer Engineering',
    30 => 'Diploma / Cert. in Web Dev or Animation',
];

$topCourseName = null;
if ($topCourseId && isset($COURSE_NAMES[$topCourseId])) {
    $topCourseName = $COURSE_NAMES[$topCourseId];
}

/*
 * Recommendation count: you said "6 Courses"
 */
$dashStats = [
    'recommendationCount' => 6,
    'savedCount'          => $savedCount,
    'topCourseName'       => $topCourseName,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartChoice | St. Anthony's College</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        maroon: '#800000',
                        'maroon-light': '#a00000'
                    },
                    fontFamily: {
                        sans: ['Poppins', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f9fafb; }
    </style>
</head>
<body>
    <div id="navbar-container"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        
        <!-- Welcome Section -->
        <div id="welcome-section" class="bg-white rounded-2xl shadow-sm p-8 mb-8 border-l-4 border-maroon flex justify-between items-center">
            <!-- Content injected by JS -->
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
            <div class="bg-white p-6 rounded-xl shadow-sm flex items-center space-x-4 border border-gray-100">
                <div class="p-3 bg-blue-50 text-blue-600 rounded-lg"><i data-lucide="award" class="h-8 w-8"></i></div>
                <div>
                    <p class="text-sm text-gray-500">Recommendations</p>
                    <p id="rec-count" class="text-2xl font-bold text-gray-800">--</p>
                    <p id="rec-top" class="text-xs text-gray-500 mt-1"></p>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm flex items-center space-x-4 border border-gray-100">
                <div class="p-3 bg-green-50 text-green-600 rounded-lg"><i data-lucide="file-text" class="h-8 w-8"></i></div>
                <div>
                    <p class="text-sm text-gray-500">Last Assessment</p>
                    <p id="last-date" class="text-2xl font-bold text-gray-800">--</p>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm flex items-center space-x-4 border border-gray-100">
                <div class="p-3 bg-yellow-50 text-yellow-600 rounded-lg"><i data-lucide="bookmark" class="h-8 w-8"></i></div>
                <div>
                    <p class="text-sm text-gray-500">Saved Courses</p>
                    <p id="saved-count" class="text-2xl font-bold text-gray-800">--</p>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <h2 class="text-xl font-bold text-gray-800 mb-6">Quick Actions</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <a href="assessment.php" class="group bg-gradient-to-br from-maroon to-maroon-light p-6 rounded-xl text-white shadow-lg hover:shadow-xl transition-all">
                <div class="flex justify-between items-start mb-4">
                    <div class="p-2 bg-white/20 rounded-lg"><i data-lucide="file-text" class="h-6 w-6"></i></div>
                    <i data-lucide="chevron-right" class="h-5 w-5 opacity-70 group-hover:translate-x-1 transition-transform"></i>
                </div>
                <h3 class="text-lg font-bold mb-1">Take Assessment</h3>
                <p class="text-sm text-white/80">Discover courses based on your skills.</p>
            </a>

            <a href="recomendation.php" class="group bg-white p-6 rounded-xl border border-gray-200 shadow-sm hover:shadow-md hover:border-maroon/30 transition-all">
                <div class="flex justify-between items-start mb-4">
                    <div class="p-2 bg-gray-100 rounded-lg text-maroon group-hover:bg-maroon group-hover:text-white transition-colors">
                        <i data-lucide="award" class="h-6 w-6"></i>
                    </div>
                    <i data-lucide="chevron-right" class="h-5 w-5 text-gray-400 group-hover:text-maroon transition-colors"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-800 mb-1">View Recommendations</h3>
                <p class="text-sm text-gray-500">See your matched courses.</p>
            </a>

            <a href="saved.php" class="group bg-white p-6 rounded-xl border border-gray-200 shadow-sm hover:shadow-md hover:border-maroon/30 transition-all">
                <div class="flex justify-between items-start mb-4">
                    <div class="p-2 bg-gray-100 rounded-lg text-maroon group-hover:bg-maroon group-hover:text-white transition-colors">
                        <i data-lucide="bookmark" class="h-6 w-6"></i>
                    </div>
                    <i data-lucide="chevron-right" class="h-5 w-5 text-gray-400 group-hover:text-maroon transition-colors"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-800 mb-1">Saved Courses</h3>
                <p class="text-sm text-gray-500">Compare your favorite options.</p>
            </a>
        </div>
    </div>
    
    <script>
        // User data coming from PHP (session + DB)
        const CURRENT_USER = <?php
            echo json_encode(
                $frontendUser,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            );
        ?>;

        // Dashboard stats (recommendations & saved count) from PHP
        const DASH_STATS = <?php
            echo json_encode(
                $dashStats,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            );
        ?>;

        document.addEventListener('DOMContentLoaded', () => {
            renderNavbar();
            
            const user  = CURRENT_USER;
            const stats = DASH_STATS;

            // We still use localStorage ONLY for "last assessment" info
            const hasAssessment     = localStorage.getItem('hasCompletedAssessment') === 'true';
            const lastAssessmentDate = localStorage.getItem('lastAssessmentDate');

            // Update Welcome Section
            const strandText = user.strand ? user.strand : 'SHS Student';
            const gradeText  = user.gradeLevel ? ` Strand | Grade ${user.gradeLevel}` : '';

            document.getElementById('welcome-section').innerHTML = `
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Welcome, ${user.name}!</h1>
                    <p class="text-gray-600 mt-1">
                        <span class="font-semibold text-maroon">${strandText}</span>${gradeText}
                    </p>
                </div>
                <div class="hidden sm:block">
                    <a href="assessment.php" class="bg-maroon text-white px-6 py-3 rounded-lg font-medium shadow hover:bg-maroon-light transition-colors inline-block">
                        ${hasAssessment ? 'Retake Assessment' : 'Start Assessment'}
                    </a>
                </div>
            `;

            // ===== Stats (now realtime for saved courses & top course) =====
            // Recommendations: fixed 6 Courses from PHP
            if (stats.recommendationCount && stats.recommendationCount > 0) {
                document.getElementById('rec-count').innerText =
                ' Courses';
            } else {
                document.getElementById('rec-count').innerText = 'Not yet generated';
            }

            // Top course name (based on latest saved course)
            if (stats.topCourseName) {
                document.getElementById('rec-top').innerText =
                    'Top course: ' + stats.topCourseName;
            } else {
                document.getElementById('rec-top').innerText =
                    'Top course not set yet';
            }

            // Last Assessment (still based on localStorage)
            if (hasAssessment) {
                document.getElementById('last-date').innerText =
                    lastAssessmentDate ? lastAssessmentDate : 'Today';
            } else {
                document.getElementById('last-date').innerText = 'Never';
            }

            // Saved Courses: realtime from DB
            document.getElementById('saved-count').innerText =
                stats.savedCount + ' Saved';

            lucide.createIcons();
        });

        function renderNavbar() {
            const navContainer = document.getElementById('navbar-container');
            if (!navContainer) return;

            navContainer.innerHTML = `
                <nav class="bg-maroon text-white sticky top-0 z-50 shadow-md">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div class="flex justify-between h-16 items-center">
                            <div class="flex items-center cursor-pointer" onclick="window.location.href='home.php'">
                                <div class="bg-white p-1 rounded-full mr-2">
                                    <i data-lucide="graduation-cap" class="h-6 w-6 text-maroon"></i>
                                </div>
                                <div>
                                    <h1 class="font-bold text-lg leading-tight">SmartChoice</h1>
                                    <p class="text-xs font-light tracking-wider opacity-90">St. Anthony's College</p>
                                </div>
                            </div>
                            <div class="hidden md:flex space-x-8 items-center">
                                <a href="home.php" class="text-sm font-medium hover:text-white/80 border-b-2 border-white">Home</a>
                                <a href="assessment.php" class="text-sm font-medium hover:text-white/80">Assessment</a>
                                <a href="recomendation.php" class="text-sm font-medium hover:text-white/80">Recommendations</a>
                                <a href="saved.php" class="text-sm font-medium hover:text-white/80">Saved</a>
                                <div class="relative ml-4">
                                    <button onclick="toggleDropdown(event)" class="profile-btn flex items-center space-x-2 focus:outline-none text-white">
                                        <i data-lucide="user" class="h-5 w-5"></i>
                                        <span class="text-sm font-medium"><?=
                                            htmlspecialchars($frontendUser['name'], ENT_QUOTES, 'UTF-8');
                                        ?></span>
                                    </button>
                                    <div id="profile-dropdown" class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 text-gray-800 hidden border z-50">
                                        <a href="settings.php" class="block px-4 py-2 text-sm hover:bg-gray-100 flex items-center">
                                            <i data-lucide="settings" class="w-4 h-4 mr-2"></i> Settings
                                        </a>
                                        <button type="button"
                                                onclick="openLogoutModal()"
                                                class="w-full text-left px-4 py-2 text-sm hover:bg-gray-100 text-red-600 flex items-center">
                                            <i data-lucide="log-out" class="w-4 h-4 mr-2"></i> Logout
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </nav>
            `;
            lucide.createIcons();
        }

        function toggleDropdown(event) {
            event.stopPropagation();
            const dropdown = document.getElementById('profile-dropdown');
            if (dropdown) dropdown.classList.toggle('hidden');
        }

        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('profile-dropdown');
            if (dropdown && !dropdown.classList.contains('hidden')) {
                if (!event.target.closest('#profile-dropdown')) {
                    dropdown.classList.add('hidden');
                }
            }
        });
    </script>

    <?php include 'logout_modal.php'; ?>
</body>
</html>
