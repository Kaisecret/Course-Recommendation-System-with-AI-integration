<?php
session_start();
require 'config.php';

/*
 * OPTIONAL: if you want to restrict this page to admins only,
 *   add a role check here using $_SESSION['role'].
 */

/* ---------------- MOCK DATA (FOR CSV EXPORTS) ---------------- */
/* Assessments + Course Statistics exports will use these (NOT DB). */

$MOCK_ASSESSMENTS = [
    [
        'full_name'   => 'khing Jay Regala',
        'email'       => 'regalakkhing@sac.edu.ph',
        'strand'      => 'STEM',
        'grade_level' => '11',
        'score'       => '92',
        'date_taken'  => '2025-12-10 14:32:00',
    ],
    [
        'full_name'   => 'Regala Khing',
        'email'       => 'sanom6268@gmail.com',
        'strand'      => 'HUMSS',
        'grade_level' => '12',
        'score'       => '',
        'date_taken'  => '',
    ],
];

$MOCK_COURSE_STATS = [
    ['course_name' => 'BS Civil Engineering', 'times_recommended' => 4],
    ['course_name' => 'BA/BS Psychology',     'times_recommended' => 3],
    ['course_name' => 'BS Computer Science',  'times_recommended' => 2],
    ['course_name' => 'BS Nursing',           'times_recommended' => 1],
    ['course_name' => 'BS Accountancy',       'times_recommended' => 1],
];

/* ---------------- EXPORT HANDLERS (CSV for Excel) ---------------- */

function export_students_csv(mysqli $conn): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=student_list.csv');

    $out = fopen('php://output', 'w');

    // Header row
    fputcsv($out, ['Full Name', 'Email', 'Strand', 'Grade Level']);

    $sql = "
        SELECT 
            u.full_name,
            u.email,
            COALESCE(st.code, 'N/A') AS strand,
            s.grade_level
        FROM students s
        INNER JOIN users u   ON u.id = s.user_id
        LEFT  JOIN strands st ON st.id = s.strand_id
        ORDER BY u.full_name ASC
    ";

    if ($res = $conn->query($sql)) {
        while ($row = $res->fetch_assoc()) {
            fputcsv($out, [
                $row['full_name'],
                $row['email'],
                $row['strand'],
                $row['grade_level']
            ]);
        }
        $res->free();
    }

    fclose($out);
}

function export_assessments_csv(array $mockAssessments): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=assessment_results.csv');

    $out = fopen('php://output', 'w');

    fputcsv($out, ['Student Name', 'Email', 'Strand', 'Grade Level', 'Score', 'Date Taken']);

    // ✅ MOCK ONLY (NOT FROM DB)
    foreach ($mockAssessments as $row) {
        fputcsv($out, [
            $row['full_name'],
            $row['email'],
            $row['strand'],
            $row['grade_level'],
            $row['score'],
            $row['date_taken'],
        ]);
    }

    fclose($out);
}

function export_course_stats_csv(array $mockCourseStats): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=course_statistics.csv');

    $out = fopen('php://output', 'w');

    fputcsv($out, ['Course Name', 'Times Recommended']);

    // ✅ MOCK ONLY (NOT FROM DB)
    foreach ($mockCourseStats as $row) {
        fputcsv($out, [
            $row['course_name'],
            $row['times_recommended'],
        ]);
    }

    fclose($out);
}

/* ------------ Route ?export=... before any HTML is sent ------------ */

if (isset($_GET['export'])) {
    $type = $_GET['export'];

    if ($type === 'students') {
        export_students_csv($conn);
    } elseif ($type === 'assessments') {
        export_assessments_csv($MOCK_ASSESSMENTS);
    } elseif ($type === 'courses') {
        export_course_stats_csv($MOCK_COURSE_STATS);
    }
    exit;
}

/* ------------- Mock data for the bar chart (static values) ------------- */
$chartData = [20, 45, 30, 60, 80]; // Jan..May
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reports & Analytics</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        maroon: '#800000',
                        'maroon-light': '#a00000',
                        'maroon-bg': '#FFF5F5'
                    },
                    fontFamily: { sans: ['Poppins', 'sans-serif'] }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f9fafb; }
        .chart-bar { transition: height 0.9s ease-out; }
        .chart-bar:hover { opacity: 0.9; }
    </style>
</head>
<body class="flex h-screen overflow-hidden">

    <!-- ✅ Logout Confirm Modal -->
    <div id="logout-modal" class="fixed inset-0 bg-black/40 z-50 hidden items-center justify-center">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 bg-maroon text-white">
                <h3 class="text-lg font-bold">Confirm Logout</h3>
                <p class="text-xs text-white/80 mt-1">Are you sure you want to logout?</p>
            </div>
            <div class="px-6 py-5 text-sm text-gray-700">
                You will be logged out of the admin panel.
            </div>
            <div class="px-6 pb-6 flex gap-3">
                <button type="button"
                        onclick="closeLogoutModal()"
                        class="flex-1 px-4 py-3 rounded-xl border border-gray-300 text-gray-700 font-semibold hover:bg-gray-50 transition-colors">
                    Cancel
                </button>
                <button type="button"
                        onclick="confirmLogout()"
                        class="flex-1 px-4 py-3 rounded-xl bg-maroon text-white font-semibold hover:bg-maroon-light transition-colors">
                    Yes, Logout
                </button>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <aside class="w-72 bg-white shadow-xl flex-col hidden md:flex z-20">
        <div class="h-20 flex items-center px-8 bg-maroon text-white shadow-md">
            <i data-lucide="graduation-cap" class="h-8 w-8 mr-3"></i>
            <span class="font-bold text-xl tracking-tight">SmartChoice</span>
        </div>

        <nav class="flex-1 px-6 py-8 space-y-1 overflow-y-auto">
            <div class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4 px-2">Main Menu</div>

            <a href="dashboard.php" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium text-gray-500 hover:bg-gray-50 hover:text-maroon transition-all">
                <i data-lucide="layout-dashboard" class="h-5 w-5 group-hover:text-maroon transition-colors"></i><span>Dashboard</span>
            </a>
            <a href="students.php" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium text-gray-500 hover:bg-gray-50 hover:text-maroon transition-all">
                <i data-lucide="users" class="h-5 w-5 group-hover:text-maroon transition-colors"></i><span>Students</span>
            </a>
            <a href="reportsanalytics.php" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium transition-all bg-maroon-bg text-maroon border-l-4 border-maroon">
                <i data-lucide="bar-chart-2" class="h-5 w-5"></i><span>Reports & Analytics</span>
            </a>

            <div class="text-xs font-bold text-gray-400 uppercase tracking-widest mt-8 mb-4 px-2">Settings</div>

            <a href="adminprofile.php" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium text-gray-500 hover:bg-gray-50 hover:text-maroon transition-all">
                <i data-lucide="shield" class="h-5 w-5 group-hover:text-maroon transition-colors"></i><span>Admin Profile</span>
            </a>
        </nav>

        <div class="p-6 border-t border-gray-100 bg-gray-50/50">
            <div class="flex items-center mb-4">
                <div class="w-10 h-10 rounded-full bg-maroon text-white flex items-center justify-center font-bold text-sm shadow-md mr-3">G</div>
                <div>
                    <p class="text-sm font-bold text-gray-900 leading-tight">Guidance Counselor</p>
                    <p class="text-xs text-gray-500">Administrator</p>
                </div>
            </div>

            <!-- ✅ Logout button opens modal (instead of immediate redirect) -->
            <button onclick="openLogoutModal()" class="flex items-center space-x-2 text-sm font-medium text-gray-500 hover:text-red-600 transition-colors pl-1">
                <i data-lucide="log-out" class="h-4 w-4"></i><span>Logout</span>
            </button>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto p-8 md:p-10">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Reports & Analytics</h1>
            <p class="text-gray-500 mt-1">System usage statistics and downloadable reports.</p>
        </div>

        <!-- Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <!-- Student List Card -->
            <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200 flex flex-col items-start h-full hover:shadow-md transition-shadow">
                <h3 class="text-lg font-bold text-gray-900 mb-2">Student List</h3>
                <p class="text-sm text-gray-500 mb-6 flex-grow leading-relaxed">Export full list of registered students.</p>
                <button type="button"
                        onclick="window.location.href='reportsanalytics.php?export=students'"
                        class="w-full flex items-center justify-center px-4 py-3 bg-white border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 font-medium transition-colors shadow-sm">
                    <i data-lucide="download" class="w-4 h-4 mr-2"></i> Download CSV
                </button>
            </div>

            <!-- Assessment Results Card -->
            <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200 flex flex-col items-start h-full hover:shadow-md transition-shadow">
                <h3 class="text-lg font-bold text-gray-900 mb-2">Assessment Results</h3>
                <p class="text-sm text-gray-500 mb-6 flex-grow leading-relaxed">Detailed results of all assessments.</p>
                <button type="button"
                        onclick="window.location.href='reportsanalytics.php?export=assessments'"
                        class="w-full flex items-center justify-center px-4 py-3 bg-white border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 font-medium transition-colors shadow-sm">
                    <i data-lucide="download" class="w-4 h-4 mr-2"></i> Download CSV
                </button>
            </div>

            <!-- Course Statistics Card -->
            <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200 flex flex-col items-start h-full hover:shadow-md transition-shadow">
                <h3 class="text-lg font-bold text-gray-900 mb-2">Course Statistics</h3>
                <p class="text-sm text-gray-500 mb-6 flex-grow leading-relaxed">Recommendation frequency data.</p>
                <button type="button"
                        onclick="window.location.href='reportsanalytics.php?export=courses'"
                        class="w-full flex items-center justify-center px-4 py-3 bg-white border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 font-medium transition-colors shadow-sm">
                    <i data-lucide="download" class="w-4 h-4 mr-2"></i> Download CSV
                </button>
            </div>
        </div>

        <!-- Chart Section (mock data) -->
        <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
            <h2 class="text-xl font-bold text-gray-900 mb-8">Assessment Growth (YTD)</h2>

            <div class="relative h-80 w-full">
                <!-- Grid Lines -->
                <div class="absolute inset-0 flex flex-col justify-between text-xs text-gray-400 z-0">
                    <div class="flex items-center w-full"><span class="w-6 text-right mr-3 font-medium">80</span><div class="flex-1 h-px bg-gray-100 border-t border-dashed border-gray-200"></div></div>
                    <div class="flex items-center w-full"><span class="w-6 text-right mr-3 font-medium">60</span><div class="flex-1 h-px bg-gray-100 border-t border-dashed border-gray-200"></div></div>
                    <div class="flex items-center w-full"><span class="w-6 text-right mr-3 font-medium">40</span><div class="flex-1 h-px bg-gray-100 border-t border-dashed border-gray-200"></div></div>
                    <div class="flex items-center w-full"><span class="w-6 text-right mr-3 font-medium">20</span><div class="flex-1 h-px bg-gray-100 border-t border-dashed border-gray-200"></div></div>
                    <div class="flex items-center w-full"><span class="w-6 text-right mr-3 font-medium">0</span><div class="flex-1 h-px bg-gray-200"></div></div>
                </div>

                <!-- Bars (animated) -->
                <div class="absolute inset-0 flex items-end justify-between pl-12 pr-4 pb-0 pt-4 z-10">
                    <?php
                    $months = ['Jan','Feb','Mar','Apr','May'];
                    foreach ($chartData as $index => $value):
                        $height = $value / 80 * 100;
                    ?>
                        <div class="w-full flex flex-col items-center justify-end h-full group px-2 md:px-6">
                            <div
                                class="w-full bg-maroon rounded-t chart-bar relative group-hover:bg-maroon-light shadow-sm"
                                data-target-height="<?= $height ?>"
                                style="height: 0%;">
                                <div class="absolute -top-8 left-1/2 transform -translate-x-1/2 bg-gray-800 text-white text-xs px-2 py-1 rounded opacity-0 group-hover:opacity-100 transition-opacity font-bold">
                                    <?= $value ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- X Axis Labels -->
            <div class="pl-12 pr-4 mt-4 flex justify-between text-sm text-gray-500 font-medium">
                <?php foreach ($months as $m): ?>
                    <div class="w-full text-center"><?= $m ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <script>
        function openLogoutModal() {
            const modal = document.getElementById('logout-modal');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeLogoutModal() {
            const modal = document.getElementById('logout-modal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function confirmLogout() {
            // ✅ change this to your real logout file
            window.location.href = 'logout.php';
        }

        // Close modal if click outside the card
        document.addEventListener('click', (e) => {
            const modal = document.getElementById('logout-modal');
            if (!modal || modal.classList.contains('hidden')) return;
            if (e.target === modal) closeLogoutModal();
        });

        // Close modal on ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeLogoutModal();
        });

        document.addEventListener('DOMContentLoaded', () => {
            lucide.createIcons();

            // ✅ Animate chart bars on load
            const bars = document.querySelectorAll('.chart-bar[data-target-height]');
            setTimeout(() => {
                bars.forEach((bar) => {
                    const target = parseFloat(bar.getAttribute('data-target-height') || '0');
                    bar.style.height = target + '%';
                });
            }, 200);
        });
    </script>
</body>
</html>
