<?php
session_start();
require 'config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Require admin login
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: loginpage.php');
    exit;
}

$adminName  = $_SESSION['user_name']  ?? 'Guidance Counselor';
$adminEmail = $_SESSION['user_email'] ?? 'admin@sac.edu.ph';

// --- Read filters from query string ---
$searchTerm   = isset($_GET['search']) ? trim($_GET['search']) : '';
$strandFilter = isset($_GET['strand']) ? trim($_GET['strand']) : 'All';

// --- Build query with optional search + filter ---
$sql = "
    SELECT
        s.id          AS student_id,
        u.full_name   AS full_name,
        u.email       AS email,
        s.grade_level AS grade_level,
        st.code       AS strand_code,
        CASE
            WHEN SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) > 0 THEN 'Completed'
            WHEN SUM(CASE WHEN a.status IS NOT NULL   THEN 1 ELSE 0 END) > 0 THEN 'In Progress'
            ELSE 'Not Started'
        END AS assessment_status
    FROM students s
    JOIN users u        ON u.id = s.user_id
    LEFT JOIN strands st ON st.id = s.strand_id
    LEFT JOIN assessments a ON a.student_id = s.id
    WHERE 1 = 1
";

$params = [];
$types  = '';

if ($searchTerm !== '') {
    $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ?)";
    $like = '%' . $searchTerm . '%';
    $params[] = $like;
    $params[] = $like;
    $types   .= 'ss';
}

if ($strandFilter !== '' && $strandFilter !== 'All') {
    $sql .= " AND st.code = ?";
    $params[] = $strandFilter;
    $types   .= 's';
}

$sql .= "
    GROUP BY s.id, u.full_name, u.email, s.grade_level, st.code
    ORDER BY u.full_name ASC
";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$students = [];
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}
$stmt->close();

$totalStudents = count($students);
$showFrom = $totalStudents ? 1 : 0;
$showTo   = $totalStudents;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Students</title>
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
                    fontFamily: {
                        sans: ['Poppins', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>body { font-family: 'Poppins', sans-serif; background-color: #f9fafb; }</style>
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

            <a href="dashboard.php" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium text-gray-500 hover:bg-gray-50 hover:text-maroon transition-all">
                <i data-lucide="layout-dashboard" class="h-5 w-5 group-hover:text-maroon transition-colors"></i><span>Dashboard</span>
            </a>

            <a href="students.php" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium transition-all bg-maroon-bg text-maroon border-l-4 border-maroon">
                <i data-lucide="users" class="h-5 w-5"></i><span>Students</span>
            </a>

            <a href="reportsanalytics.php" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium text-gray-500 hover:bg-gray-50 hover:text-maroon transition-all">
                <i data-lucide="bar-chart-2" class="h-5 w-5 group-hover:text-maroon transition-colors"></i><span>Reports & Analytics</span>
            </a>

            <div class="text-xs font-bold text-gray-400 uppercase tracking-widest mt-8 mb-4 px-2">Settings</div>

            <a href="adminprofile.php" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium text-gray-500 hover:bg-gray-50 hover:text-maroon transition-all">
                <i data-lucide="shield" class="h-5 w-5 group-hover:text-maroon transition-colors"></i><span>Admin Profile</span>
            </a>
        </nav>

        <div class="p-6 border-t border-gray-100 bg-gray-50/50">
            <div class="flex items-center mb-4">
                <div class="w-10 h-10 rounded-full bg-maroon text-white flex items-center justify-center font-bold text-sm shadow-md mr-3">
                    <?php echo htmlspecialchars(mb_substr($adminName, 0, 1), ENT_QUOTES, 'UTF-8'); ?>
                </div>
                <div>
                    <p class="text-sm font-bold text-gray-900 leading-tight">
                        <?php echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                    <p class="text-xs text-gray-500">Administrator</p>
                </div>
            </div>

            <!-- ✅ Logout button opens modal -->
            <button onclick="openLogoutModal()" class="flex items-center space-x-2 text-sm font-medium text-gray-500 hover:text-red-600 transition-colors pl-1">
                <i data-lucide="log-out" class="h-4 w-4"></i><span>Logout</span>
            </button>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto p-8 md:p-10">
        <!-- Header -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Student Management</h1>
                <p class="text-gray-500 mt-1">View and manage student records and assessment statuses.</p>
            </div>
            <button type="button"
                    onclick="window.location.href='export_students.php'"
                    class="flex items-center px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 shadow-sm transition-colors font-medium">
                <i data-lucide="download" class="w-4 h-4 mr-2"></i> Export List
            </button>
        </div>

        <!-- Search and Filter -->
        <form id="filter-form" method="get"
              class="bg-white p-2 rounded-xl shadow-sm border border-gray-200 mb-6 flex flex-col md:flex-row gap-4">
            <div class="relative flex-grow">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <i data-lucide="search" class="h-5 w-5 text-gray-400"></i>
                </div>
                <input type="text"
                       name="search"
                       value="<?php echo htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8'); ?>"
                       class="block w-full pl-11 pr-4 py-3 border-none rounded-lg focus:ring-0 text-gray-900 placeholder-gray-400 sm:text-sm"
                       placeholder="Search by name or email...">
            </div>
            <div class="h-auto border-l border-gray-200 hidden md:block"></div>
            <div class="relative min-w-[220px] flex items-center pr-2">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i data-lucide="filter" class="h-4 w-4 text-gray-400"></i>
                </div>
                <select
                    id="strand-filter"
                    name="strand"
                    class="block w-full pl-10 pr-8 py-2 text-base border-none focus:ring-0 text-gray-700 sm:text-sm font-medium bg-transparent cursor-pointer">
                    <option value="All"   <?php echo $strandFilter === 'All'   ? 'selected' : ''; ?>>All Strands</option>
                    <option value="STEM"  <?php echo $strandFilter === 'STEM'  ? 'selected' : ''; ?>>STEM</option>
                    <option value="ABM"   <?php echo $strandFilter === 'ABM'   ? 'selected' : ''; ?>>ABM</option>
                    <option value="HUMSS" <?php echo $strandFilter === 'HUMSS' ? 'selected' : ''; ?>>HUMSS</option>
                    <option value="TVL"   <?php echo $strandFilter === 'TVL'   ? 'selected' : ''; ?>>TVL</option>
                    <option value="GAS"   <?php echo $strandFilter === 'GAS'   ? 'selected' : ''; ?>>GAS</option>
                </select>
            </div>
            <!-- hidden submit to allow Enter key -->
            <button type="submit" class="hidden">Apply</button>
        </form>

        <!-- Data Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50/50 border-b border-gray-100">
                        <tr>
                            <th class="py-4 px-6 text-xs font-bold text-gray-500 uppercase tracking-wider">Student Name</th>
                            <th class="py-4 px-6 text-xs font-bold text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="py-4 px-6 text-xs font-bold text-gray-500 uppercase tracking-wider">Strand</th>
                            <th class="py-4 px-6 text-xs font-bold text-gray-500 uppercase tracking-wider">Grade</th>
                            <th class="py-4 px-6 text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="py-4 px-6 text-xs font-bold text-gray-500 uppercase tracking-wider text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                    <?php if (empty($students)): ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td colspan="6" class="py-6 px-6 text-center text-gray-500">
                                No student records found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $st): ?>
                            <?php
                                $name   = htmlspecialchars($st['full_name'], ENT_QUOTES, 'UTF-8');
                                $email  = htmlspecialchars($st['email'], ENT_QUOTES, 'UTF-8');
                                $strand = $st['strand_code'] ?? '';
                                $grade  = $st['grade_level'] ?? '';

                                // Strand badge styling
                                $strandClass = 'bg-gray-100 text-gray-700 border border-gray-200';
                                switch (strtoupper((string)$strand)) {
                                    case 'STEM':
                                        $strandClass = 'bg-blue-50 text-blue-700 border border-blue-100';
                                        break;
                                    case 'ABM':
                                        $strandClass = 'bg-yellow-50 text-yellow-700 border border-yellow-100';
                                        break;
                                    case 'HUMSS':
                                        $strandClass = 'bg-blue-50 text-blue-700 border border-blue-100';
                                        break;
                                    case 'TVL':
                                        $strandClass = 'bg-gray-100 text-gray-700 border border-gray-200';
                                        break;
                                    case 'GAS':
                                        $strandClass = 'bg-green-50 text-green-700 border border-green-100';
                                        break;
                                }

                                $status = $st['assessment_status'] ?? 'Not Started';
                                $statusClass = 'bg-gray-100 text-gray-600 border border-gray-200';
                                if ($status === 'Completed') {
                                    $statusClass = 'bg-green-50 text-green-700 border border-green-100';
                                } elseif ($status === 'In Progress') {
                                    $statusClass = 'bg-orange-50 text-orange-600 border border-orange-100';
                                }
                            ?>
                            <tr class="hover:bg-gray-50 transition-colors group">
                                <td class="py-4 px-6 font-semibold text-gray-900"><?= $name ?></td>
                                <td class="py-4 px-6 text-gray-500"><?= $email ?></td>
                                <td class="py-4 px-6">
                                    <span class="px-3 py-1 rounded-md text-xs font-bold <?= $strandClass ?>">
                                        <?= $strand ? htmlspecialchars($strand, ENT_QUOTES, 'UTF-8') : '—' ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-gray-600">
                                    <?= $grade ? htmlspecialchars($grade, ENT_QUOTES, 'UTF-8') : '—' ?>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="px-3 py-1 rounded-full text-xs font-bold <?= $statusClass ?>">
                                        <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="flex items-center justify-center space-x-3">
                                        <button class="text-maroon hover:text-maroon-light bg-red-50 p-2 rounded-lg transition-colors" title="View Details">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </button>
                                        <button class="text-gray-400 hover:text-red-600 hover:bg-gray-100 p-2 rounded-lg transition-colors" title="Remove User">
                                            <i data-lucide="user-x" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Simple Pagination text using filtered count -->
            <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between bg-white">
                <span class="text-sm text-gray-500">
                    Showing
                    <span class="font-bold text-gray-900"><?= $showFrom ?></span>
                    to
                    <span class="font-bold text-gray-900"><?= $showTo ?></span>
                    of
                    <span class="font-bold text-gray-900"><?= $totalStudents ?></span>
                    results
                </span>
                <div class="flex space-x-2">
                    <button class="px-3 py-1 border border-gray-200 rounded-md text-sm text-gray-600 hover:bg-gray-50 disabled:opacity-50" disabled>
                        Previous
                    </button>
                    <button class="px-3 py-1 border border-gray-200 rounded-md text-sm text-gray-600 hover:bg-gray-50" disabled>
                        Next
                    </button>
                </div>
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

            const strandSelect = document.getElementById('strand-filter');
            const filterForm   = document.getElementById('filter-form');

            if (strandSelect && filterForm) {
                strandSelect.addEventListener('change', () => {
                    filterForm.submit(); // auto-apply when strand changes
                });
            }
        });
    </script>
</body>
</html>
