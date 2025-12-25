<?php
session_start();
require 'config.php';

// Require login
if (!isset($_SESSION['user_id'])) {
    header('Location: loginpage.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

// Load current user (admin)
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
$admin  = $result->fetch_assoc();
$stmt->close();

if (!$admin || $admin['role'] !== 'admin') {
    header('Location: home.php');
    exit;
}

$errors  = [];
$success = [];

/* ------------ Handle POST actions ------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* Update profile info */
    if ($action === 'update_profile') {
        $full_name   = trim($_POST['full_name'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $phone       = trim($_POST['phone_number'] ?? '');
        $address     = trim($_POST['address'] ?? '');

        if ($full_name === '') $errors[] = 'Full Name is required.';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid Email Address is required.';

        if (empty($errors)) {
            $stmt = $conn->prepare("
                UPDATE users 
                SET full_name = ?, email = ?, phone_number = ?, address = ?
                WHERE id = ?
            ");
            $stmt->bind_param('ssssi', $full_name, $email, $phone, $address, $userId);

            if ($stmt->execute()) {
                $success[] = 'Profile updated successfully.';

                $admin['full_name']    = $full_name;
                $admin['email']        = $email;
                $admin['phone_number'] = $phone;
                $admin['address']      = $address;

                $_SESSION['user_name']  = $full_name;
                $_SESSION['user_email'] = $email;
            } else {
                $errors[] = 'Failed to update profile. Please try again.';
            }
            $stmt->close();
        }

    /* Change password */
    } elseif ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($current === '' || $new === '' || $confirm === '') {
            $errors[] = 'All password fields are required.';
        } elseif ($new !== $confirm) {
            $errors[] = 'New password and confirmation do not match.';
        } elseif (strlen($new) < 8) {
            $errors[] = 'New password must be at least 8 characters long.';
        } else {
            $dbHash = $admin['password'];

            $validCurrent = false;
            if (!empty($dbHash)) {
                if (password_verify($current, $dbHash)) $validCurrent = true;
                elseif ($current === $dbHash) $validCurrent = true; // legacy plaintext
            }

            if (!$validCurrent) {
                $errors[] = 'Current password is incorrect.';
            } else {
                $newHash = password_hash($new, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param('si', $newHash, $userId);

                if ($stmt->execute()) {
                    $success[]         = 'Password updated successfully.';
                    $admin['password'] = $newHash;
                } else {
                    $errors[] = 'Failed to update password. Please try again.';
                }
                $stmt->close();
            }
        }

    /* Delete account */
    } elseif ($action === 'delete_account') {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $userId);

        if ($stmt->execute()) {
            $stmt->close();
            session_destroy();
            header('Location: landingpage.html?account_deleted=1');
            exit;
        } else {
            $errors[] = 'Failed to delete account. Please try again.';
            $stmt->close();
        }
    }
}

// Helper values for template
$fullName   = htmlspecialchars($admin['full_name'], ENT_QUOTES, 'UTF-8');
$email      = htmlspecialchars($admin['email'], ENT_QUOTES, 'UTF-8');
$phone      = htmlspecialchars($admin['phone_number'] ?? '', ENT_QUOTES, 'UTF-8');
$employeeId = htmlspecialchars($admin['employee_id'] ?? '', ENT_QUOTES, 'UTF-8');
$address    = htmlspecialchars($admin['address'] ?? '', ENT_QUOTES, 'UTF-8');
$avatarInit = strtoupper(substr($admin['full_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Profile</title>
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
            <a href="reportsanalytics.php" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium text-gray-500 hover:bg-gray-50 hover:text-maroon transition-all">
                <i data-lucide="bar-chart-2" class="h-5 w-5 group-hover:text-maroon transition-colors"></i><span>Reports & Analytics</span>
            </a>

            <div class="text-xs font-bold text-gray-400 uppercase tracking-widest mt-8 mb-4 px-2">Settings</div>

            <a href="adminprofile.php" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium transition-all bg-maroon-bg text-maroon border-l-4 border-maroon">
                <i data-lucide="shield" class="h-5 w-5"></i><span>Admin Profile</span>
            </a>
        </nav>

        <div class="p-6 border-t border-gray-100 bg-gray-50/50">
            <div class="flex items-center mb-4">
                <div class="w-10 h-10 rounded-full bg-maroon text-white flex items-center justify-center font-bold text-sm shadow-md mr-3">
                    <?= $avatarInit ?>
                </div>
                <div>
                    <p class="text-sm font-bold text-gray-900 leading-tight"><?= $fullName ?></p>
                    <p class="text-xs text-gray-500">Administrator</p>
                </div>
            </div>

            <!-- ✅ Logout now opens confirm modal -->
            <button type="button" onclick="openLogoutModal()" class="flex items-center space-x-2 text-sm font-medium text-gray-500 hover:text-red-600 transition-colors pl-1">
                <i data-lucide="log-out" class="h-4 w-4"></i><span>Logout</span>
            </button>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto p-8 md:p-10">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Account Settings</h1>
            <p class="text-gray-500 mt-1">Manage your profile information, password, and preferences.</p>
        </div>

        <!-- Alerts -->
        <?php if (!empty($errors)): ?>
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 text-sm rounded-2xl px-4 py-3">
                <ul class="list-disc ml-5 space-y-1">
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="mb-6 bg-green-50 border border-green-200 text-green-700 text-sm rounded-2xl px-4 py-3">
                <?php foreach ($success as $s): ?>
                    <p><?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">

            <!-- Left Column -->
            <div class="xl:col-span-2 space-y-8">

                <!-- Personal Information -->
                <form method="post" class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
                    <input type="hidden" name="action" value="update_profile">

                    <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                        <i data-lucide="user" class="w-5 h-5 mr-3 text-maroon"></i> Profile Information
                    </h2>

                    <div class="flex items-start mb-8">
                        <div class="relative">
                            <div class="w-24 h-24 rounded-full bg-maroon text-white flex items-center justify-center text-3xl font-bold shadow-md">
                                <?= $avatarInit ?>
                            </div>
                            <button type="button" class="absolute bottom-0 right-0 w-8 h-8 bg-white border border-gray-200 rounded-full flex items-center justify-center text-gray-500 hover:text-maroon shadow-sm transition-colors">
                                <i data-lucide="camera" class="w-4 h-4"></i>
                            </button>
                        </div>
                        <div class="ml-6 pt-2">
                            <h3 class="font-bold text-lg text-gray-900"><?= $fullName ?></h3>
                            <p class="text-gray-500 text-sm">Administrator Role</p>
                            <p class="text-xs text-gray-400 mt-1">
                                <?= $address !== '' ? $address : 'No address set yet' ?>
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                            <input type="text" name="full_name" value="<?= $fullName ?>"
                                   class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-maroon/20 focus:border-maroon transition-all text-sm text-gray-900"
                                   required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                            <input type="email" name="email" value="<?= $email ?>"
                                   class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-maroon/20 focus:border-maroon transition-all text-sm text-gray-900"
                                   required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                            <input type="text" name="phone_number" value="<?= $phone ?>"
                                   class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-maroon/20 focus:border-maroon transition-all text-sm text-gray-900">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Employee ID</label>
                            <input type="text" value="<?= $employeeId ?>" disabled
                                   class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-sm text-gray-500 cursor-not-allowed">
                        </div>
                    </div>

                    <div class="mt-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                        <textarea name="address" rows="3"
                                  class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-maroon/20 focus:border-maroon transition-all text-sm text-gray-900"><?= $address ?></textarea>
                    </div>

                    <div class="mt-8 flex justify-end">
                        <button type="submit" class="px-6 py-3 bg-maroon text-white rounded-xl font-medium shadow-md hover:bg-maroon-light transition-colors flex items-center">
                            <i data-lucide="save" class="w-4 h-4 mr-2"></i> Save Changes
                        </button>
                    </div>
                </form>

                <!-- Notifications (visual only) -->
                <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
                    <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                        <i data-lucide="bell" class="w-5 h-5 mr-3 text-maroon"></i> Notification Preferences
                    </h2>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between py-3 border-b border-gray-50">
                            <div>
                                <p class="font-medium text-gray-900">New Student Registrations</p>
                                <p class="text-sm text-gray-500">Receive an email when a new student signs up.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" class="sr-only peer" checked>
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-maroon/20 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-maroon"></div>
                            </label>
                        </div>

                        <div class="flex items-center justify-between py-3 border-b border-gray-50">
                            <div>
                                <p class="font-medium text-gray-900">Assessment Completions</p>
                                <p class="text-sm text-gray-500">Notify when a student completes an assessment.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" class="sr-only peer" checked>
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-maroon/20 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-maroon"></div>
                            </label>
                        </div>

                        <div class="flex items-center justify-between py-3">
                            <div>
                                <p class="font-medium text-gray-900">System Updates</p>
                                <p class="text-sm text-gray-500">Receive notifications about system maintenance.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" class="sr-only peer">
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-maroon/20 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-maroon"></div>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="xl:col-span-1 space-y-8">

                <!-- Security -->
                <form method="post" class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
                    <input type="hidden" name="action" value="change_password">

                    <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                        <i data-lucide="lock" class="w-5 h-5 mr-3 text-maroon"></i> Security
                    </h2>

                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Current Password</label>
                            <input type="password" name="current_password" placeholder="••••••••"
                                   class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-maroon/20 focus:border-maroon transition-all text-sm"
                                   required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                            <input type="password" name="new_password" placeholder="••••••••"
                                   class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-maroon/20 focus:border-maroon transition-all text-sm"
                                   required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                            <input type="password" name="confirm_password" placeholder="••••••••"
                                   class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-maroon/20 focus:border-maroon transition-all text-sm"
                                   required>
                        </div>
                    </div>

                    <div class="mt-6 pt-6 border-top border-gray-100">
                        <button type="submit" class="w-full py-3 bg-white border border-gray-300 text-gray-700 rounded-xl font-medium hover:bg-gray-50 transition-colors shadow-sm">
                            Update Password
                        </button>
                    </div>
                </form>

                <!-- Danger Zone -->
                <div class="bg-red-50 p-8 rounded-2xl border border-red-100">
                    <h2 class="text-lg font-bold text-red-800 mb-2">Danger Zone</h2>
                    <p class="text-sm text-red-600 mb-4">Once you delete your account, there is no going back. Please be certain.</p>
                    <form method="post" onsubmit="return confirm('Are you sure you want to delete this admin account? This cannot be undone.');">
                        <input type="hidden" name="action" value="delete_account">
                        <button type="submit" class="w-full py-3 bg-white border border-red-200 text-red-600 rounded-xl font-medium hover:bg-red-600 hover:text-white transition-colors shadow-sm">
                            Delete Account
                        </button>
                    </form>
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
            // ✅ use your real logout handler file
            window.location.href = 'logout.php';
        }

        // close if click outside
        document.addEventListener('click', (e) => {
            const modal = document.getElementById('logout-modal');
            if (!modal || modal.classList.contains('hidden')) return;
            if (e.target === modal) closeLogoutModal();
        });

        // close on ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeLogoutModal();
        });

        document.addEventListener('DOMContentLoaded', () => {
            lucide.createIcons();
        });
    </script>
</body>
</html>
