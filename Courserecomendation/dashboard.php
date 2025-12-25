<?php
session_start();
require 'config.php';

/* ===================== ✅ ADMIN AUTH GUARD (ADDED) ===================== */
/* Blocks: http://localhost/Courserecomendation/dashboard.php when not logged in */
$role = $_SESSION['user_role'] ?? ($_SESSION['role'] ?? '');
if (!isset($_SESSION['user_id']) || $role !== 'admin') {
    header('Location: loginpage.php');
    exit;
}
/* ====================================================================== */

/**
 * Small helper for "SELECT COUNT(*) FROM …"
 */
function get_single_count(mysqli $conn, string $sql): int {
    $res = $conn->query($sql);
    if ($res && $row = $res->fetch_row()) {
        return (int)$row[0];
    }
    return 0;
}

/* ========== TOP STAT CARDS ========== */

// Registered students (users.role = 'student')
$totalStudents = get_single_count($conn, "SELECT COUNT(*) FROM users WHERE role = 'student'");

// Completed assessments (all rows in assessments table)
$totalAssessments = get_single_count($conn, "SELECT COUNT(*) FROM assessments");

// Available courses – MOCK DATA (fixed 24, not from DB)
$totalCourses = 24;

// Active strands (all rows in strands table)
$totalStrands = get_single_count($conn, "SELECT COUNT(*) FROM strands");


/* ========== STUDENTS PER STRAND (for doughnut chart) ========== */

$strandLabels = [];
$strandCounts = [];

$strandResult = $conn->query("
    SELECT st.code, COUNT(s.id) AS total
    FROM strands st
    LEFT JOIN students s ON s.strand_id = st.id
    GROUP BY st.id, st.code
    ORDER BY st.code
");

if ($strandResult) {
    while ($row = $strandResult->fetch_assoc()) {
        $strandLabels[] = $row['code'];
        $strandCounts[] = (int)$row['total'];
    }
}

/* Fallback if there is no data yet */
if (empty($strandLabels)) {
    $strandLabels = ['ABM', 'GAS', 'HUMSS', 'STEM', 'TVL'];
    $strandCounts = [0, 0, 0, 0, 0];
}


/* ========== TOP RECOMMENDED COURSES ========== */

$topCourses = [];
$topRes = $conn->query("
    SELECT c.name AS course_name, COUNT(*) AS total
    FROM recommendations r
    JOIN courses c ON c.id = r.course_id
    GROUP BY r.course_id
    ORDER BY total DESC
    LIMIT 5
");

if ($topRes) {
    while ($row = $topRes->fetch_assoc()) {
        $topCourses[] = [
            'name'  => $row['course_name'],
            'total' => (int)$row['total'],
        ];
    }
}

/* ✅ MOCK DATA FALLBACK (NO DB NEEDED) */
if (empty($topCourses)) {
    $topCourses = [
        ['name' => 'BS Civil Engineering', 'total' => 4],
        ['name' => 'BA/BS Psychology',     'total' => 3],
        ['name' => 'BS Computer Science',  'total' => 2],
        ['name' => 'BS Nursing',           'total' => 1],
        ['name' => 'BS Accountancy',       'total' => 1],
    ];
}

$maxTopCount = 0;
foreach ($topCourses as $tc) {
    if ($tc['total'] > $maxTopCount) {
        $maxTopCount = $tc['total'];
    }
}


/* ========== RECENT STUDENT ASSESSMENTS (DATE FROM DB) ========== */
/* We check if `completed_at` exists (your assessments use this in recomendation.php).
 * If not, we try `created_at`. If neither exists, we safely use NULL and order by id.
 */

$recentAssessments = [];

// Check if assessments.completed_at exists
$hasCompletedAt = false;
if ($colRes = $conn->query("SHOW COLUMNS FROM assessments LIKE 'completed_at'")) {
    $hasCompletedAt = $colRes->num_rows > 0;
    $colRes->free();
}

// Check if assessments.created_at exists
$hasCreatedAt = false;
if ($colRes = $conn->query("SHOW COLUMNS FROM assessments LIKE 'created_at'")) {
    $hasCreatedAt = $colRes->num_rows > 0;
    $colRes->free();
}

// Build SELECT part and ORDER BY depending on presence of columns
if ($hasCompletedAt && $hasCreatedAt) {
    $dateSelect = "COALESCE(a.completed_at, a.created_at)";
    $orderBy    = "COALESCE(a.completed_at, a.created_at) DESC";
} elseif ($hasCompletedAt) {
    $dateSelect = "a.completed_at";
    $orderBy    = "a.completed_at DESC";
} elseif ($hasCreatedAt) {
    $dateSelect = "a.created_at";
    $orderBy    = "a.created_at DESC";
} else {
    $dateSelect = "NULL";
    $orderBy    = "a.id DESC";
}

$recentSql = "
    SELECT 
        u.full_name,
        st.code AS strand_code,
        a.status,
        $dateSelect AS created_at
    FROM assessments a
    JOIN students s ON s.id = a.student_id
    JOIN users u    ON u.id = s.user_id
    LEFT JOIN strands st ON st.id = s.strand_id
    ORDER BY $orderBy
    LIMIT 5
";

if ($res = $conn->query($recentSql)) {
    while ($row = $res->fetch_assoc()) {
        $recentAssessments[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    fontFamily: {
                        sans: ['Poppins', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f9fafb; }
        .legend-dot { width: 12px; height: 12px; border-radius: 2px; display: inline-block; margin-right: 6px; }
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
                You will be redirected to the login page.
            </div>
            <div class="px-6 pb-6 flex gap-3">
                <button
                    type="button"
                    onclick="closeLogoutModal()"
                    class="flex-1 px-4 py-3 rounded-xl border border-gray-300 text-gray-700 font-semibold hover:bg-gray-50 transition-colors">
                    Cancel
                </button>
                <button
                    type="button"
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

            <a href="dashboard.php" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium transition-all bg-maroon-bg text-maroon border-l-4 border-maroon">
                <i data-lucide="layout-dashboard" class="h-5 w-5"></i><span>Dashboard</span>
            </a>
            <a href="students.php" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium text-gray-500 hover:bg-gray-50 hover:text-maroon transition-all">
                <i data-lucide="users" class="h-5 w-5 group-hover:text-maroon transition-colors"></i><span>Students</span>
            </a>
            <a href="reportsanalytics.php" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium text-gray-500 hover:bg-gray-50 hover:text-maroon transition-all">
                <i data-lucide="bar-chart-2" class="h-5 w-5 group-hover:text-maroon transition-colors"></i><span>Reports &amp; Analytics</span>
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

            <!-- ✅ Logout Button now opens modal -->
            <button onclick="openLogoutModal()" class="flex items-center space-x-2 text-sm font-medium text-gray-500 hover:text-red-600 transition-colors pl-1">
                <i data-lucide="log-out" class="h-4 w-4"></i><span>Logout</span>
            </button>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto p-8 md:p-10">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Admin Dashboard</h1>
            <p class="text-gray-500 mt-1">Welcome back, Guidance Counselor.</p>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Students -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center hover:shadow-md transition-shadow transform hover:-translate-y-0.5">
                <div class="p-4 bg-blue-50 text-blue-600 rounded-full mr-5">
                    <i data-lucide="users" class="h-7 w-7"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 mb-1">Registered Students</p>
                    <p class="text-3xl font-bold text-gray-900 count-up" data-count="<?= $totalStudents ?>">0</p>
                </div>
            </div>
            <!-- Assessments -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center hover:shadow-md transition-shadow transform hover:-translate-y-0.5">
                <div class="p-4 bg-green-50 text-green-600 rounded-full mr-5">
                    <i data-lucide="check-circle" class="h-7 w-7"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 mb-1">Completed Assessments</p>
                    <p class="text-3xl font-bold text-gray-900 count-up" data-count="<?= $totalAssessments ?>">0</p>
                </div>
            </div>
            <!-- Courses (mock 24) -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center hover:shadow-md transition-shadow transform hover:-translate-y-0.5">
                <div class="p-4 bg-red-50 text-maroon rounded-full mr-5">
                    <i data-lucide="book-open" class="h-7 w-7"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 mb-1">Available Courses</p>
                    <p class="text-3xl font-bold text-gray-900 count-up" data-count="<?= $totalCourses ?>">0</p>
                </div>
            </div>
            <!-- Strands -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center hover:shadow-md transition-shadow transform hover:-translate-y-0.5">
                <div class="p-4 bg-purple-50 text-purple-600 rounded-full mr-5">
                    <i data-lucide="layers" class="h-7 w-7"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 mb-1">Active Strands</p>
                    <p class="text-3xl font-bold text-gray-900 count-up" data-count="<?= $totalStrands ?>">0</p>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Doughnut Chart: Students per Strand -->
            <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100">
                <h2 class="text-lg font-bold text-gray-900 mb-8 flex items-center">
                    <i data-lucide="layers" class="w-5 h-5 mr-2 text-maroon"></i> Students per Strand
                </h2>

                <div class="flex flex-col items-center">
                    <div class="w-56 h-56">
                        <canvas id="strandChart"></canvas>
                    </div>

                    <!-- Legend -->
                    <div class="flex flex-wrap justify-center gap-4 mt-8">
                        <div class="flex items-center text-sm text-gray-600"><span class="legend-dot" style="background-color: #F59E0B;"></span> ABM</div>
                        <div class="flex items-center text-sm text-gray-600"><span class="legend-dot" style="background-color: #10B981;"></span> GAS</div>
                        <div class="flex items-center text-sm text-gray-600"><span class="legend-dot" style="background-color: #3B82F6;"></span> HUMSS</div>
                        <div class="flex items-center text-sm text-gray-600"><span class="legend-dot" style="background-color: #800000;"></span> STEM</div>
                        <div class="flex items-center text-sm text-gray-600"><span class="legend-dot" style="background-color: #6B7280;"></span> TVL</div>
                    </div>
                </div>
            </div>

            <!-- Bar Chart: Top Recommended Courses -->
            <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100">
                 <h2 class="text-lg font-bold text-gray-900 mb-8 flex items-center">
                    <i data-lucide="trending-up" class="w-5 h-5 mr-2 text-maroon"></i> Top Recommended Courses
                 </h2>

                 <?php if (!empty($topCourses)): ?>
                     <div class="space-y-6">
                         <?php foreach ($topCourses as $course):
                             $width = $maxTopCount > 0 ? round(($course['total'] / $maxTopCount) * 100) : 0;
                         ?>
                             <div>
                                 <div class="flex justify-between text-sm mb-1">
                                     <span class="font-medium text-gray-700"><?= htmlspecialchars($course['name']) ?></span>
                                     <span class="font-bold text-gray-900"><?= $course['total'] ?></span>
                                 </div>
                                 <div class="w-full bg-gray-100 rounded-full h-3 overflow-hidden">
                                     <div class="bg-maroon h-3 rounded-full bar-fill" data-width="<?= $width ?>" style="width:0%"></div>
                                 </div>
                             </div>
                         <?php endforeach; ?>

                         <div class="flex justify-between text-xs text-gray-400 mt-2 px-1 border-t border-gray-100 pt-2">
                            <span>0</span><span>25</span><span>50</span><span>75</span><span>100</span>
                         </div>
                     </div>
                 <?php else: ?>
                     <p class="text-sm text-gray-500">No recommendation data yet.</p>
                 <?php endif; ?>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                <h2 class="text-lg font-bold text-gray-900">Recent Student Assessments</h2>
                <button class="text-sm font-semibold text-maroon hover:text-maroon-dark transition-colors">View All Activity</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-gray-50/50">
                        <tr>
                            <th class="py-4 px-6 text-xs font-bold text-gray-500 uppercase tracking-wider">Student Name</th>
                            <th class="py-4 px-6 text-xs font-bold text-gray-500 uppercase tracking-wider">Strand</th>
                            <th class="py-4 px-6 text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="py-4 px-6 text-xs font-bold text-gray-500 uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <?php if (!empty($recentAssessments)): ?>
                            <?php foreach ($recentAssessments as $row):
                                $statusRaw = strtolower($row['status'] ?? '');
                                if (strpos($statusRaw, 'complete') !== false) {
                                    $statusLabel = 'Completed';
                                    $statusClass = 'text-green-600';
                                    $icon = 'check-circle';
                                } elseif (strpos($statusRaw, 'progress') !== false) {
                                    $statusLabel = 'In Progress';
                                    $statusClass = 'text-orange-500';
                                    $icon = 'loader';
                                } else {
                                    $statusLabel = 'Not Started';
                                    $statusClass = 'text-gray-400';
                                    $icon = 'minus-circle';
                                }

                                $date = !empty($row['created_at']) ? substr($row['created_at'], 0, 10) : '-';
                            ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="py-4 px-6 font-medium text-gray-900">
                                        <?= htmlspecialchars($row['full_name']) ?>
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="px-2.5 py-1 rounded-md text-xs font-bold
                                            <?php
                                                $code = strtoupper($row['strand_code'] ?? '');
                                                if ($code === 'STEM') echo ' bg-blue-50 text-blue-700';
                                                elseif ($code === 'ABM') echo ' bg-yellow-50 text-yellow-700';
                                                elseif ($code === 'GAS') echo ' bg-green-50 text-green-700';
                                                elseif ($code === 'HUMSS') echo ' bg-indigo-50 text-indigo-700';
                                                else echo ' bg-gray-100 text-gray-600';
                                            ?>">
                                            <?= htmlspecialchars($row['strand_code'] ?? 'N/A') ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="flex items-center font-medium <?= $statusClass ?>">
                                            <i data-lucide="<?= $icon ?>" class="w-3.5 h-3.5 mr-1.5"></i> <?= $statusLabel ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-6 text-gray-500"><?= htmlspecialchars($date) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="py-4 px-6 text-gray-500 text-sm">
                                    No assessment records yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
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
            localStorage.removeItem('user');

            // ✅ IMPORTANT FIX: destroy PHP session too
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

            // Animated counters for the stat cards
            document.querySelectorAll('.count-up').forEach(el => {
                const target = parseInt(el.dataset.count || '0', 10);
                if (isNaN(target) || target === 0) {
                    el.textContent = '0';
                    return;
                }
                let current = 0;
                const duration = 1200; // ms
                const step = Math.max(Math.floor(duration / target), 20);

                const timer = setInterval(() => {
                    current++;
                    el.textContent = current.toLocaleString();
                    if (current >= target) {
                        clearInterval(timer);
                    }
                }, step);
            });

            // Animate top-course bars
            document.querySelectorAll('.bar-fill').forEach(el => {
                const width = el.dataset.width || '0';
                setTimeout(() => {
                    el.style.transition = 'width 1s ease-out';
                    el.style.width = width + '%';
                }, 150);
            });

            // Doughnut chart for students per strand
            const strandLabels = <?= json_encode($strandLabels) ?>;
            const strandCounts = <?= json_encode($strandCounts) ?>;

            const ctx = document.getElementById('strandChart');
            if (ctx && strandLabels.length === strandCounts.length) {
                new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: strandLabels,
                        datasets: [{
                            data: strandCounts,
                            backgroundColor: ['#F59E0B', '#10B981', '#3B82F6', '#800000', '#6B7280'],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        cutout: '60%',
                        plugins: { legend: { display: false } },
                        animation: { duration: 1200 }
                    }
                });
            }
        });
    </script>
</body>
</html>
