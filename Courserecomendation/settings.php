<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: loginpage.php');
    exit;
}

$userId   = (int)$_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'Student';

/* ----------------- Load current profile from DB ----------------- */
$studentId            = null;
$currentProfilePic    = null;
$profile = [
    'full_name'       => '',
    'email'           => '',
    'phone_number'    => '',
    'address'         => '',
    'gender'          => '',
    'birth_date'      => '',
    'grade_level'     => '',
    'strand_id'       => null,
    'strand_code'     => '',
    'profile_picture' => '',
];

$stmt = $conn->prepare("
    SELECT
        u.full_name,
        u.email,
        u.phone_number,
        u.address AS user_address,

        s.id AS student_id,
        s.gender,
        s.birth_date,
        s.grade_level,
        s.contact_number,
        s.address AS student_address,
        s.strand_id,
        s.profile_picture,

        st.code AS strand_code
    FROM users u
    LEFT JOIN students s ON s.user_id = u.id
    LEFT JOIN strands  st ON st.id = s.strand_id
    WHERE u.id = ?
    LIMIT 1
");
$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->bind_result(
    $dbFullName,
    $dbEmail,
    $dbPhone,
    $dbUserAddress,
    $dbStudentId,
    $dbGender,
    $dbBirthDate,
    $dbGradeLevel,
    $dbContactNumber,
    $dbStudentAddress,
    $dbStrandId,
    $dbProfilePic,
    $dbStrandCode
);
if ($stmt->fetch()) {
    $studentId         = $dbStudentId ?: null;
    $currentProfilePic = $dbProfilePic;

    $profile['full_name']       = $dbFullName ?? '';
    $profile['email']           = $dbEmail ?? '';
    $profile['phone_number']    = $dbPhone ?: $dbContactNumber ?: '';
    $profile['address']         = $dbStudentAddress ?: $dbUserAddress ?: '';
    $profile['gender']          = $dbGender ?? '';
    $profile['birth_date']      = $dbBirthDate ?? '';
    $profile['grade_level']     = $dbGradeLevel ?? '';
    $profile['strand_id']       = $dbStrandId ?: null;
    $profile['strand_code']     = $dbStrandCode ?? '';
    $profile['profile_picture'] = $dbProfilePic ?? '';
}
$stmt->close();

$successMessage = '';
$errorMessage   = '';

/* ----------------- Handle Profile Update (POST) ----------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName   = trim($_POST['full_name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $phone      = trim($_POST['phone_number'] ?? '');
    $address    = trim($_POST['address'] ?? '');
    $gender     = $_POST['gender'] ?? '';
    $birthDate  = $_POST['birth_date'] ?? null;
    $gradeLevel = $_POST['grade_level'] ?? '';
    $strandId   = isset($_POST['strand_id']) ? (int)$_POST['strand_id'] : null;

    // keep old pic by default
    $profilePicPath = $currentProfilePic;

    // ---------- handle file upload ----------
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['profile_picture']['tmp_name'];
        $orig    = $_FILES['profile_picture']['name'];
        $ext     = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($ext, $allowed, true)) {
            $uploadDir = __DIR__ . '/uploads/profile_pictures';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }

            $newName = 'user_' . $userId . '_' . time() . '.' . $ext;
            $target  = $uploadDir . '/' . $newName;

            if (move_uploaded_file($tmpName, $target)) {
                // Path to store in DB (relative from project root)
                $profilePicPath = 'uploads/profile_pictures/' . $newName;
            } else {
                $errorMessage = 'Could not upload profile picture. Please try again.';
            }
        } else {
            $errorMessage = 'Invalid image type. Please upload JPG, PNG, or GIF.';
        }
    }

    // Only continue if no file error
    if ($errorMessage === '') {
        // ---- Update users table ----
        $stmt = $conn->prepare("
            UPDATE users
            SET full_name = ?, email = ?, phone_number = ?, address = ?
            WHERE id = ?
        ");
        $stmt->bind_param('ssssi', $fullName, $email, $phone, $address, $userId);
        $stmt->execute();
        $stmt->close();

        // ---- Update / insert into students table ----
        $contactNumber = $phone;

        if ($studentId) {
            $stmt = $conn->prepare("
                UPDATE students
                SET strand_id = ?, grade_level = ?, gender = ?, birth_date = ?,
                    contact_number = ?, address = ?, profile_picture = ?
                WHERE id = ?
            ");
            $stmt->bind_param(
                'issssssi',
                $strandId,
                $gradeLevel,
                $gender,
                $birthDate,
                $contactNumber,
                $address,
                $profilePicPath,
                $studentId
            );
        } else {
            $stmt = $conn->prepare("
                INSERT INTO students
                    (user_id, strand_id, grade_level, gender, birth_date,
                     contact_number, address, profile_picture)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                'iissssss',
                $userId,
                $strandId,
                $gradeLevel,
                $gender,
                $birthDate,
                $contactNumber,
                $address,
                $profilePicPath
            );
        }
        $stmt->execute();
        $stmt->close();

        // update session name
        $_SESSION['user_name'] = $fullName;
        $userName = $fullName;

        $successMessage = 'Profile updated successfully.';

        // refresh profile data after update
        header('Location: settings.php?updated=1');
        exit;
    }
}

/* ----------------- Load strands for dropdown ----------------- */
$strands = [];
$res = $conn->query("SELECT id, code, name FROM strands ORDER BY id");
while ($row = $res->fetch_assoc()) {
    $strands[] = $row;
}

$avatarInitial = $profile['full_name'] !== '' ? strtoupper(mb_substr($profile['full_name'], 0, 1)) : 'S';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile Settings</title>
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
                        'maroon-dark': '#600000'
                    },
                    fontFamily: { sans: ['Poppins', 'sans-serif'] }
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

    <div class="max-w-6xl mx-auto px-4 py-10">
        <?php if (isset($_GET['updated'])): ?>
            <div class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-800 px-4 py-3 text-sm">
                Profile updated successfully.
            </div>
        <?php elseif ($errorMessage): ?>
            <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm">
                <?= htmlspecialchars($errorMessage) ?>
            </div>
        <?php endif; ?>

        <div class="flex flex-col md:flex-row gap-8">
            <!-- Sidebar Profile Card -->
            <div class="w-full md:w-1/3">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden text-center p-6">
                    <div class="w-24 h-24 rounded-full bg-maroon text-white flex items-center justify-center text-3xl font-bold mx-auto mb-4 border-4 border-white shadow-md overflow-hidden">
                        <?php if (!empty($profile['profile_picture'])): ?>
                            <img src="<?= htmlspecialchars($profile['profile_picture']) ?>"
                                 alt="Profile picture"
                                 class="w-full h-full object-cover rounded-full">
                        <?php else: ?>
                            <span><?= htmlspecialchars($avatarInitial) ?></span>
                        <?php endif; ?>
                    </div>
                    <h2 class="text-xl font-bold text-gray-900"><?= htmlspecialchars($profile['full_name'] ?: $userName) ?></h2>
                    <p class="text-gray-400 text-sm mb-4"><?= htmlspecialchars($profile['email']) ?></p>

                    <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-red-50 text-maroon text-xs font-bold mb-6 border border-red-100">
                        <span><?= htmlspecialchars($profile['strand_code'] ?: 'SHS') ?></span> Student
                    </div>

                    <div class="border-t border-gray-100 pt-6 text-left space-y-4">
                        <div class="flex justify-between text-sm items-center">
                            <span class="text-gray-500">Status</span>
                            <span class="text-green-600 font-semibold flex items-center bg-green-50 px-2 py-1 rounded-full text-xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-green-500 mr-1.5"></span>Active
                            </span>
                        </div>
                        <div class="flex justify-between text-sm items-center">
                            <span class="text-gray-500">Grade Level</span>
                            <span class="font-bold text-gray-800"><?= htmlspecialchars($profile['grade_level'] ?: 'N/A') ?></span>
                        </div>
                        <div class="flex justify-between text-sm items-center">
                            <span class="text-gray-500">Joined</span>
                            <span class="font-bold text-gray-800">Student</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Edit Form -->
            <div class="w-full md:w-2/3">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8">
                    <div class="mb-8">
                        <h2 class="text-2xl font-bold text-gray-900">Profile Settings</h2>
                    </div>

                    <form id="profile-form" class="space-y-6" method="POST" enctype="multipart/form-data">
                        <!-- Personal Info -->
                        <div class="space-y-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i data-lucide="user" class="h-5 w-5 text-gray-400"></i>
                                    </div>
                                    <input
                                        type="text"
                                        name="full_name"
                                        id="input-name"
                                        class="block w-full pl-10 pr-3 py-2.5 border border-gray-300 rounded-lg focus:ring-maroon focus:border-maroon sm:text-sm bg-white text-gray-900 placeholder-gray-400"
                                        value="<?= htmlspecialchars($profile['full_name']) ?>"
                                        placeholder="Full name">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <i data-lucide="mail" class="h-5 w-5 text-gray-400"></i>
                                        </div>
                                        <input
                                            type="email"
                                            name="email"
                                            id="input-email"
                                            class="block w-full pl-10 pr-3 py-2.5 border border-gray-300 rounded-lg focus:ring-maroon focus:border-maroon sm:text-sm bg-white text-gray-900 placeholder-gray-400"
                                            value="<?= htmlspecialchars($profile['email']) ?>"
                                            placeholder="you@sac.edu.ph">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Contact Number</label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <i data-lucide="phone" class="h-5 w-5 text-gray-400"></i>
                                        </div>
                                        <input
                                            type="text"
                                            name="phone_number"
                                            id="input-phone"
                                            class="block w-full pl-10 pr-3 py-2.5 border border-gray-300 rounded-lg focus:ring-maroon focus:border-maroon sm:text-sm bg-white text-gray-900 placeholder-gray-400"
                                            value="<?= htmlspecialchars($profile['phone_number']) ?>"
                                            placeholder="+63 900 000 0000">
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Gender</label>
                                    <select
                                        name="gender"
                                        id="input-gender"
                                        class="block w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-maroon focus:border-maroon sm:text-sm bg-white text-gray-900">
                                        <option value="">Select gender</option>
                                        <option value="Male"   <?= $profile['gender'] === 'Male'   ? 'selected' : '' ?>>Male</option>
                                        <option value="Female" <?= $profile['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                                        <option value="Other"  <?= $profile['gender'] === 'Other'  ? 'selected' : '' ?>>Other</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Birth Date</label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <i data-lucide="calendar" class="h-5 w-5 text-gray-400"></i>
                                        </div>
                                        <input
                                            type="date"
                                            name="birth_date"
                                            id="input-dob"
                                            class="block w-full pl-10 pr-3 py-2.5 border border-gray-300 rounded-lg focus:ring-maroon focus:border-maroon sm:text-sm bg-white text-gray-900"
                                            value="<?= htmlspecialchars($profile['birth_date']) ?>">
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Complete Address</label>
                                <div class="relative">
                                    <div class="absolute top-3 left-3 flex items-start pointer-events-none">
                                        <i data-lucide="map-pin" class="h-5 w-5 text-gray-400"></i>
                                    </div>
                                    <textarea
                                        name="address"
                                        id="input-address"
                                        rows="3"
                                        class="block w-full pl-10 pr-3 py-2.5 border border-gray-300 rounded-lg focus:ring-maroon focus:border-maroon sm:text-sm bg-white text-gray-900 placeholder-gray-400"
                                        placeholder="Street, Barangay, City, Province"><?= htmlspecialchars($profile['address']) ?></textarea>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Profile Picture</label>
                                <input
                                    type="file"
                                    name="profile_picture"
                                    accept="image/*"
                                    class="block w-full text-sm text-gray-700 border border-gray-300 rounded-lg cursor-pointer file:mr-4 file:py-2 file:px-4 file:rounded-l-lg file:border-0 file:text-sm file:font-semibold file:bg-maroon file:text-white hover:file:bg-maroon-dark">
                                <p class="text-xs text-gray-400 mt-1">JPG, PNG, or GIF. Max a few MB.</p>
                            </div>
                        </div>

                        <!-- Academic Info -->
                        <div class="pt-6">
                            <h3 class="font-bold text-gray-900 mb-4 border-b border-gray-100 pb-2">Academic Information</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Senior High Strand</label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <i data-lucide="graduation-cap" class="h-5 w-5 text-gray-400"></i>
                                        </div>
                                        <select
                                            name="strand_id"
                                            id="input-strand"
                                            class="block w-full pl-10 pr-3 py-2.5 border border-gray-300 rounded-lg focus:ring-maroon focus:border-maroon sm:text-sm bg-white text-gray-900">
                                            <option value="">Select strand</option>
                                            <?php foreach ($strands as $st): ?>
                                                <option
                                                    value="<?= (int)$st['id'] ?>"
                                                    <?= (int)$profile['strand_id'] === (int)$st['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($st['code'] . ' - ' . $st['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Grade Level</label>
                                    <select
                                        name="grade_level"
                                        id="input-grade"
                                        class="block w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-maroon focus:border-maroon sm:text-sm bg-white text-gray-900">
                                        <option value="">Select grade</option>
                                        <option value="11" <?= $profile['grade_level'] == '11' ? 'selected' : '' ?>>Grade 11</option>
                                        <option value="12" <?= $profile['grade_level'] == '12' ? 'selected' : '' ?>>Grade 12</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 flex justify-end">
                            <button
                                type="submit"
                                class="px-8 py-3 bg-maroon text-white rounded-full font-bold shadow-lg hover:bg-maroon-dark transition-all transform hover:-translate-y-0.5 flex items-center">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        const CURRENT_USER_NAME = "<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>";

        function renderNavbar() {
            const nav = document.getElementById('navbar-container');
            if (!nav) return;

            nav.innerHTML = `
                <nav class="bg-maroon text-white sticky top-0 z-50 shadow-md">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div class="flex justify-between h-16 items-center">
                            <div class="flex items-center cursor-pointer" onclick="window.location.href='home.php'">
                                <div class="bg-white p-1 rounded-full mr-2">
                                    <i data-lucide="graduation-cap" class="h-6 w-6 text-maroon"></i>
                                </div>
                                <div>
                                    <h1 class="font-bold text-lg leading-tight">SmartChoice</h1>
                                    <p class="text-xs font-light tracking-wider opacity-90">St. Anthony’s College</p>
                                </div>
                            </div>
                            <div class="hidden md:flex space-x-8 items-center">
                                <a href="home.php" class="text-sm font-medium hover:text-white/80">Home</a>
                                <a href="assessment.php" class="text-sm font-medium hover:text-white/80">Assessment</a>
                                <a href="recomendation.php" class="text-sm font-medium hover:text-white/80">Recommendations</a>
                                <a href="saved.php" class="text-sm font-medium hover:text-white/80">Saved</a>
                                <div class="relative ml-4">
                                    <button onclick="toggleDropdown(event)" class="profile-btn flex items-center space-x-2 focus:outline-none text-white">
                                        <i data-lucide="user" class="h-5 h-5"></i>
                                        <span class="text-sm font-medium">${CURRENT_USER_NAME}</span>
                                    </button>
                                    <div id="profile-dropdown" class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 text-gray-800 hidden border z-50">
                                        <a href="settings.php" class="block px-4 py-2 text-sm hover:bg-gray-100 flex items-center">
                                            <i data-lucide="settings" class="w-4 h-4 mr-2"></i> Settings
                                        </a>
                                        <a href="logout.php" class="block px-4 py-2 text-sm hover:bg-gray-100 text-red-600 flex items-center">
                                            <i data-lucide="log-out" class="w-4 h-4 mr-2"></i> Logout
                                        </a>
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

        document.addEventListener('click', function (event) {
            const dropdown = document.getElementById('profile-dropdown');
            if (dropdown && !dropdown.classList.contains('hidden')) {
                if (!event.target.closest('#profile-dropdown')) {
                    dropdown.classList.add('hidden');
                }
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            renderNavbar();
            lucide.createIcons();
        });
    </script>
</body>
</html>
