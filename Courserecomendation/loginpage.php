<?php
session_start();
require 'config.php';

// PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/phpmailer/src/Exception.php';
require __DIR__ . '/phpmailer/src/PHPMailer.php';
require __DIR__ . '/phpmailer/src/SMTP.php';

$loginError   = '';
$signupError  = '';
$signupInfo   = '';
$verifyError  = '';
$verifyInfo   = '';
$activeView   = 'login-view'; // default view

// If there is a pending verification in session, prefer verify view
if (isset($_SESSION['pending_user_id'], $_SESSION['pending_email'])) {
    $activeView = 'verify-view';
}

function sendVerificationEmail($email, $fullName, $code, &$errorOut, &$infoOut) {
    $subject = "SmartChoice - Email Verification Code";
    $message = "Hi {$fullName},\n\n" .
               "Your SmartChoice email verification code is: {$code}\n" .
               "This code will expire in 10 minutes.\n\n" .
               "– SmartChoice, St. Anthony's College";

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;

        // ⚠️ CHANGE THESE TO YOUR GMAIL + APP PASSWORD
        $mail->Username   = 'sanom6268@gmail.com';     // your Gmail address
        $mail->Password   = 'ptfbjqlspupjrswp';        // your 16-char app password

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        $mail->SMTPDebug   = 0;
        $mail->Debugoutput = 'error_log';

        $mail->setFrom('yourgmail@gmail.com', 'SmartChoice');
        $mail->addAddress($email, $fullName);

        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body    = $message;

        $mail->send();

        $infoOut = 'A verification code has been sent to your email.';
        return true;

    } catch (Exception $e) {
        $errorOut = 'Could not send verification email. Mailer Error: ' . $mail->ErrorInfo;
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* ===========================
       LOGIN (ADMIN / STUDENT)
       =========================== */
    if (isset($_POST['login_submit'])) {
        $activeView = 'login-view';

        $loginEmail    = trim($_POST['login_email'] ?? '');
        $loginPassword = $_POST['login_password'] ?? '';
        $loginRoleRaw  = $_POST['login_role'] ?? 'STUDENT';
        $loginRole     = ($loginRoleRaw === 'ADMIN') ? 'admin' : 'student';

        if ($loginEmail === '' || $loginPassword === '') {
            $loginError = 'Please enter your email and password.';
        } else {
            $stmt = $conn->prepare("
                SELECT id, role, full_name, email, password, is_verified
                FROM users
                WHERE email = ? AND role = ? AND is_active = 1
                LIMIT 1
            ");
            $stmt->bind_param('ss', $loginEmail, $loginRole);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows === 1) {
                $stmt->bind_result($userId, $dbRole, $fullName, $email, $hash, $isVerified);
                $stmt->fetch();
                $stmt->close();

                $hash = $hash ?? '';
                if ($hash !== '' && password_verify($loginPassword, $hash)) {
                    $passwordOk = true;
                } else {
                    // fallback: plain-text compare (only for first setup / dev)
                    $passwordOk = ($loginPassword === $hash);
                }

                if ($passwordOk) {
                    if ($dbRole === 'student' && (int)$isVerified !== 1) {
                        // Not verified yet -> push to verify view
                        $_SESSION['pending_user_id'] = $userId;
                        $_SESSION['pending_email']   = $email;
                        $_SESSION['pending_name']    = $fullName;

                        $activeView = 'verify-view';
                        $loginError = 'Please verify your email to continue. Enter the code we sent to your email.';

                    } else {
                        // Login success
                        $_SESSION['user_id']    = $userId;
                        $_SESSION['user_role']  = $dbRole;
                        $_SESSION['user_name']  = $fullName;
                        $_SESSION['user_email'] = $email;

                        if ($dbRole === 'admin') {
                            header('Location: dashboard.php'); // admin dashboard
                        } else {
                            header('Location: home.php');       // student home (changed from home.html)
                        }
                        exit;
                    }
                } else {
                    $loginError = 'Invalid email or password.';
                }
            } else {
                $loginError = 'Invalid email or password.';
            }
        }
    }

    /* ===========================
       SIGN UP (STUDENT)
       =========================== */
    elseif (isset($_POST['signup_submit'])) {
        $activeView = 'signup-view';

        $name       = trim($_POST['signup_name'] ?? '');
        $email      = trim($_POST['signup_email'] ?? '');
        $strandCode = $_POST['signup_strand'] ?? '';
        $gradeLevel = $_POST['signup_grade'] ?? '';
        $password   = $_POST['signup_password'] ?? '';
        $password2  = $_POST['signup_password_confirm'] ?? '';
        $terms      = isset($_POST['signup_terms']);

        if ($name === '' || $email === '' || $password === '' || $password2 === '') {
            $signupError = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $signupError = 'Please enter a valid email address.';
        } elseif ($password !== $password2) {
            $signupError = 'Passwords do not match.';
        } elseif (!$terms) {
            $signupError = 'You must agree to the Terms and Privacy Policy.';
        } else {
            // check if email already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $signupError = 'This email is already registered.';
                $stmt->close();
            } else {
                $stmt->close();

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $now          = date('Y-m-d H:i:s');

                // create user (student)
                $stmt = $conn->prepare("
                    INSERT INTO users (role, full_name, email, password, is_active, agreed_terms_at, is_verified)
                    VALUES ('student', ?, ?, ?, 1, ?, 0)
                ");
                $stmt->bind_param('ssss', $name, $email, $passwordHash, $now);
                if ($stmt->execute()) {
                    $userId = $stmt->insert_id;
                    $stmt->close();

                    // find strand id by code
                    $strandId = null;
                    if ($strandCode !== '') {
                        $stmt = $conn->prepare("SELECT id FROM strands WHERE code = ? LIMIT 1");
                        $stmt->bind_param('s', $strandCode);
                        $stmt->execute();
                        $stmt->bind_result($strandIdFetch);
                        if ($stmt->fetch()) {
                            $strandId = $strandIdFetch;
                        }
                        $stmt->close();
                    }

                    // create student profile
                    $stmt = $conn->prepare("
                        INSERT INTO students (user_id, strand_id, grade_level)
                        VALUES (?, ?, ?)
                    ");
                    $stmt->bind_param('iis', $userId, $strandId, $gradeLevel);
                    $stmt->execute();
                    $stmt->close();

                    // generate verification code
                    $code      = random_int(100000, 999999);
                    $expiresAt = date('Y-m-d H:i:s', time() + 10 * 60); // 10 minutes

                    $stmt = $conn->prepare("
                        UPDATE users
                        SET verification_code = ?, verification_expires = ?
                        WHERE id = ?
                    ");
                    $stmt->bind_param('ssi', $code, $expiresAt, $userId);
                    $stmt->execute();
                    $stmt->close();

                    // save pending to session
                    $_SESSION['pending_user_id'] = $userId;
                    $_SESSION['pending_email']   = $email;
                    $_SESSION['pending_name']    = $name;

                    $activeView = 'verify-view';

                    // send email
                    sendVerificationEmail($email, $name, $code, $signupError, $signupInfo);

                } else {
                    $signupError = 'Error creating account. Please try again.';
                    $stmt->close();
                }
            }
        }
    }

    /* ===========================
       VERIFY CODE / RESEND CODE
       =========================== */
    elseif (isset($_POST['verify_submit']) || isset($_POST['resend_code'])) {

        $activeView = 'verify-view';

        if (!isset($_SESSION['pending_user_id'], $_SESSION['pending_email'])) {
            $verifyError = 'No pending verification. Please sign up first.';
            $activeView  = 'signup-view';
        } else {
            $userId   = (int)$_SESSION['pending_user_id'];
            $email    = $_SESSION['pending_email'];
            $fullName = $_SESSION['pending_name'] ?? 'Student';

            // RESEND CODE
            if (isset($_POST['resend_code'])) {
                $newCode   = random_int(100000, 999999);
                $expiresAt = date('Y-m-d H:i:s', time() + 10 * 60);

                $stmt = $conn->prepare("
                    UPDATE users
                    SET verification_code = ?, verification_expires = ?
                    WHERE id = ? AND email = ?
                ");
                $stmt->bind_param('ssis', $newCode, $expiresAt, $userId, $email);
                $stmt->execute();
                $stmt->close();

                sendVerificationEmail($email, $fullName, $newCode, $verifyError, $verifyInfo);

            // VERIFY CODE
            } else {
                $codeInput = trim($_POST['verify_code'] ?? '');

                if (strlen($codeInput) !== 6) {
                    $verifyError = 'Please enter the 6-digit code.';
                } else {
                    $stmt = $conn->prepare("
                        SELECT verification_code, verification_expires, full_name
                        FROM users
                        WHERE id = ? AND email = ?
                        LIMIT 1
                    ");
                    $stmt->bind_param('is', $userId, $email);
                    $stmt->execute();
                    $stmt->bind_result($dbCode, $dbExpires, $dbName);
                    $stmt->fetch();
                    $stmt->close();

                    if (empty($dbCode)) {
                        $verifyError = 'Verification not found. Please sign up again.';
                    } elseif (empty($dbExpires) || $dbExpires === '0000-00-00 00:00:00') {
                        $verifyError = 'Code expiry is invalid. Please sign up again.';
                    } else {
                        $expiresAtObj = DateTime::createFromFormat('Y-m-d H:i:s', $dbExpires);
                        if (!$expiresAtObj) {
                            $verifyError = 'Code expiry is invalid. Please sign up again.';
                        } elseif (new DateTime() > $expiresAtObj) {
                            $verifyError = 'Code expired. Please sign up again.';
                        } elseif ($codeInput !== $dbCode) {
                            $verifyError = 'Wrong code. Please try again.';
                        } else {
                            // mark verified
                            $stmt = $conn->prepare("
                                UPDATE users
                                SET is_verified = 1, verification_code = NULL, verification_expires = NULL
                                WHERE id = ?
                            ");
                            $stmt->bind_param('i', $userId);
                            $stmt->execute();
                            $stmt->close();

                            // log in student
                            $_SESSION['user_id']    = $userId;
                            $_SESSION['user_role']  = 'student';
                            $_SESSION['user_name']  = $dbName ?: $fullName;
                            $_SESSION['user_email'] = $email;

                            unset($_SESSION['pending_user_id'], $_SESSION['pending_email'], $_SESSION['pending_name']);

                            header('Location: home.php'); // redirect to PHP dashboard (changed from home.html)
                            exit;
                        }
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartChoice - Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = { 
            theme: { 
                extend: { 
                    colors: { 
                        maroon: '#800000', 
                        'maroon-dark': '#600000', 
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
        body { font-family: 'Poppins', sans-serif; background-color: #ffffff; }
        .view-section { display: none; animation: fadeIn 0.4s ease-out; }
        .view-section.active { display: block; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #f1f1f1; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 3px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #9ca3af; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="flex flex-col h-screen">
    
    <!-- Navbar Container -->
    <div id="navbar-container"></div>

    <!-- Main Content -->
    <div class="flex-grow flex bg-white overflow-hidden relative">
        
        <!-- Left Side: Forms -->
        <div class="w-full md:w-1/2 flex items-center justify-center px-8 md:px-12 lg:px-24 py-12 bg-white overflow-y-auto custom-scrollbar">
            <div class="w-full max-w-md">
                
                <!-- LOGIN VIEW -->
                <div id="login-view" class="view-section <?php echo ($activeView === 'login-view') ? 'active' : ''; ?>">
                    <div class="text-center mb-6">
                        <h2 class="text-sm font-semibold tracking-widest text-gray-500 uppercase mb-2">Welcome to</h2>
                        <h1 class="text-4xl font-extrabold text-maroon mb-2">SMARTCHOICE</h1>
                        <p id="role-description" class="text-gray-500 text-sm">
                            Log in to get in the moment updates on the things that interest you.
                        </p>
                    </div>

                    <!-- Login error -->
                    <?php if ($loginError): ?>
                        <div class="mb-4 text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-4 py-2">
                            <?= htmlspecialchars($loginError) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Role Toggle -->
                    <div class="flex bg-gray-100 p-1 rounded-full mt-6 mb-6">
                        <button onclick="setRole('STUDENT')" id="btn-student" class="flex-1 py-2.5 rounded-full text-sm font-bold transition-all duration-200 flex items-center justify-center bg-white text-maroon shadow-md cursor-pointer">
                            <i data-lucide="graduation-cap" class="w-4 h-4 mr-2"></i> Student
                        </button>
                        <button onclick="setRole('ADMIN')" id="btn-admin" class="flex-1 py-2.5 rounded-full text-sm font-bold transition-all duration-200 flex items-center justify-center text-gray-500 hover:text-gray-700 cursor-pointer">
                            <i data-lucide="shield-check" class="w-4 h-4 mr-2"></i> Counselor / Admin
                        </button>
                    </div>

                    <form method="post" class="space-y-4">
                        <input type="hidden" name="login_role" id="login-role" value="STUDENT">
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i data-lucide="mail" class="h-5 w-5 text-gray-400"></i>
                            </div>
                            <input type="email" name="login_email" id="login-email" class="block w-full pl-12 pr-4 py-3.5 border border-gray-200 rounded-full text-black bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-maroon focus:border-transparent transition-shadow sm:text-sm shadow-sm" placeholder="Email Address" required>
                        </div>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i data-lucide="lock" class="h-5 w-5 text-gray-400"></i>
                            </div>
                            <input type="password" name="login_password" id="login-password" class="block w-full pl-12 pr-4 py-3.5 border border-gray-200 rounded-full text-black bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-maroon focus:border-transparent transition-shadow sm:text-sm shadow-sm" placeholder="Password" required>
                        </div>

                        <button type="submit" name="login_submit" id="login-submit-btn" class="w-full flex justify-center py-3.5 px-4 border border-transparent text-sm font-bold rounded-full text-white bg-maroon hover:bg-maroon-dark focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-maroon shadow-lg transform transition hover:-translate-y-0.5 mt-6">
                            SIGN IN
                        </button>
                    </form>

                    <!-- Student Only Footer -->
                    <div id="student-footer">
                        <div class="flex items-center justify-center text-sm mt-6">
                            <span class="text-gray-500">Don't have an account?</span>
                            <button onclick="switchView('signup-view')" class="ml-1 font-bold text-maroon hover:text-maroon-dark hover:underline focus:outline-none">
                                Sign Up Now
                            </button>
                        </div>

                        <div class="relative py-6">
                            <div class="absolute inset-0 flex items-center">
                                <div class="w-full border-t border-gray-200"></div>
                            </div>
                            <div class="relative flex justify-center text-sm">
                                <span class="px-2 bg-white text-gray-400">Or</span>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <p class="text-xs text-gray-400 text-center">Continue with social media</p>
                            <div class="flex justify-center space-x-4">
                                <button type="button" class="p-3 bg-white border border-gray-200 rounded-full shadow-sm hover:bg-gray-50 transition-colors text-blue-600"><i data-lucide="facebook" class="h-5 w-5"></i></button>
                                <button type="button" class="p-3 bg-white border border-gray-200 rounded-full shadow-sm hover:bg-gray-50 transition-colors text-blue-400"><i data-lucide="twitter" class="h-5 w-5"></i></button>
                                <button type="button" class="p-3 bg-white border border-gray-200 rounded-full shadow-sm hover:bg-gray-50 transition-colors text-red-500"><i data-lucide="chrome" class="h-5 w-5"></i></button>
                                <button type="button" class="p-3 bg-white border border-gray-200 rounded-full shadow-sm hover:bg-gray-50 transition-colors text-blue-700"><i data-lucide="linkedin" class="h-5 w-5"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SIGNUP VIEW -->
                <div id="signup-view" class="view-section <?php echo ($activeView === 'signup-view') ? 'active' : ''; ?>">
                    <div class="text-center mb-6">
                        <h2 class="text-sm font-semibold tracking-widest text-gray-500 uppercase mb-2">Join Us</h2>
                        <h1 class="text-4xl font-extrabold text-maroon mb-2">CREATE ACCOUNT</h1>
                        <p class="text-gray-500 text-sm">
                            Start your personalized journey with SmartChoice today.
                        </p>
                    </div>

                    <!-- Signup messages -->
                    <?php if ($signupInfo): ?>
                        <div class="mb-4 text-sm text-green-700 bg-green-50 border border-green-200 rounded-lg px-4 py-2">
                            <?= htmlspecialchars($signupInfo) ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($signupError): ?>
                        <div class="mb-4 text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-4 py-2">
                            <?= htmlspecialchars($signupError) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" class="space-y-4 text-left mt-8">
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i data-lucide="user" class="h-5 w-5 text-gray-400"></i>
                            </div>
                            <input type="text" id="signup-name" name="signup_name" placeholder="Full Name" required class="block w-full pl-12 pr-4 py-3.5 border border-gray-200 rounded-full text-black bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-maroon focus:border-transparent transition-shadow sm:text-sm shadow-sm">
                        </div>

                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i data-lucide="mail" class="h-5 w-5 text-gray-400"></i>
                            </div>
                            <input type="email" id="signup-email" name="signup_email" placeholder="Email Address" required class="block w-full pl-12 pr-4 py-3.5 border border-gray-200 rounded-full text-black bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-maroon focus:border-transparent transition-shadow sm:text-sm shadow-sm">
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                    <i data-lucide="book-open" class="h-5 w-5 text-gray-400"></i>
                                </div>
                                <select name="signup_strand" class="block w-full pl-12 pr-8 py-3.5 border border-gray-200 rounded-full text-black bg-white focus:outline-none focus:ring-2 focus:ring-maroon focus:border-transparent transition-shadow sm:text-sm shadow-sm appearance-none cursor-pointer">
                                    <option value="STEM">STEM</option>
                                    <option value="ABM">ABM</option>
                                    <option value="HUMSS">HUMSS</option>
                                    <option value="TVL">TVL</option>
                                    <option value="GAS">GAS</option>
                                </select>
                            </div>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                    <i data-lucide="graduation-cap" class="h-5 w-5 text-gray-400"></i>
                                </div>
                                <select name="signup_grade" class="block w-full pl-12 pr-8 py-3.5 border border-gray-200 rounded-full text-black bg-white focus:outline-none focus:ring-2 focus:ring-maroon focus:border-transparent transition-shadow sm:text-sm shadow-sm appearance-none cursor-pointer">
                                    <option value="11">Grade 11</option>
                                    <option value="12">Grade 12</option>
                                </select>
                            </div>
                        </div>

                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i data-lucide="lock" class="h-5 w-5 text-gray-400"></i>
                            </div>
                            <input type="password" name="signup_password" placeholder="Password" required class="block w-full pl-12 pr-4 py-3.5 border border-gray-200 rounded-full text-black bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-maroon focus:border-transparent transition-shadow sm:text-sm shadow-sm">
                        </div>

                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i data-lucide="lock" class="h-5 w-5 text-gray-400"></i>
                            </div>
                            <input type="password" name="signup_password_confirm" placeholder="Confirm Password" required class="block w-full pl-12 pr-4 py-3.5 border border-gray-200 rounded-full text-black bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-maroon focus:border-transparent transition-shadow sm:text-sm shadow-sm">
                        </div>

                        <div class="flex items-center pl-2">
                            <input id="terms" name="signup_terms" type="checkbox" required class="h-4 w-4 text-maroon focus:ring-maroon border-gray-300 rounded cursor-pointer">
                            <label for="terms" class="ml-2 block text-xs text-gray-600">
                                I agree to the <a href="#" class="text-maroon font-bold hover:underline">Terms and Privacy Policy</a>
                            </label>
                        </div>

                        <button type="submit" name="signup_submit" class="w-full flex justify-center py-3.5 px-4 border border-transparent text-sm font-bold rounded-full text-white bg-maroon hover:bg-maroon-dark focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-maroon shadow-lg transform transition hover:-translate-y-0.5 mt-4">
                            SIGN UP
                        </button>
                    </form>

                    <div class="text-center mt-6">
                        <p class="text-sm text-gray-500">
                            Already have an account? 
                            <button onclick="switchView('login-view')" class="font-bold text-maroon hover:text-maroon-dark hover:underline focus:outline-none">
                                Login here
                            </button>
                        </p>
                    </div>
                </div>

                <!-- VERIFY VIEW -->
                <div id="verify-view" class="view-section <?php echo ($activeView === 'verify-view') ? 'active' : ''; ?>">
                    <div class="text-center mb-10">
                        <h2 class="text-2xl font-bold text-gray-900 mb-4">Verify Your Account</h2>
                        <p class="text-gray-500 text-sm">
                            We emailed you the six digit code to <br> 
                            <span id="verify-email-display" class="font-bold text-maroon">
                                <?= isset($_SESSION['pending_email']) ? htmlspecialchars($_SESSION['pending_email']) : 'user@email.com'; ?>
                            </span>
                            <br><span class="text-xs mt-2 block opacity-80">Enter the code below to confirm your email address</span>
                        </p>
                    </div>

                    <!-- Verify messages -->
                    <?php if ($verifyInfo): ?>
                        <div class="mb-4 text-sm text-green-700 bg-green-50 border border-green-200 rounded-lg px-4 py-2 text-center">
                            <?= htmlspecialchars($verifyInfo) ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($verifyError): ?>
                        <div class="mb-4 text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-4 py-2 text-center">
                            <?= htmlspecialchars($verifyError) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" onsubmit="handleVerify(event)" class="text-center">
                        <input type="hidden" name="verify_code" id="verify_code">
                        <div class="flex justify-center gap-2 mb-10">
                            <input type="text" maxlength="1" class="code-input w-12 h-14 border border-gray-200 rounded-lg text-center text-xl font-bold text-gray-800 focus:outline-none focus:ring-2 focus:ring-maroon focus:border-transparent transition-all bg-gray-50 shadow-sm" required>
                            <input type="text" maxlength="1" class="code-input w-12 h-14 border border-gray-200 rounded-lg text-center text-xl font-bold text-gray-800 focus:outline-none focus:ring-2 focus:ring-maroon focus:border-transparent transition-all bg-gray-50 shadow-sm" required>
                            <input type="text" maxlength="1" class="code-input w-12 h-14 border border-gray-200 rounded-lg text-center text-xl font-bold text-gray-800 focus:outline-none focus:ring-2 focus:ring-maroon focus:border-transparent transition-all bg-gray-50 shadow-sm" required>
                            <input type="text" maxlength="1" class="code-input w-12 h-14 border border-gray-200 rounded-lg text-center text-xl font-bold text-gray-800 focus:outline-none focus:ring-2 focus:ring-maroon focus:border-transparent transition-all bg-gray-50 shadow-sm" required>
                            <input type="text" maxlength="1" class="code-input w-12 h-14 border border-gray-200 rounded-lg text-center text-xl font-bold text-gray-800 focus:outline-none focus:ring-2 focus:ring-maroon focus:border-transparent transition-all bg-gray-50 shadow-sm" required>
                            <input type="text" maxlength="1" class="code-input w-12 h-14 border border-gray-200 rounded-lg text-center text-xl font-bold text-gray-800 focus:outline-none focus:ring-2 focus:ring-maroon focus:border-transparent transition-all bg-gray-50 shadow-sm" required>
                        </div>

                        <button type="submit" name="verify_submit" class="w-full flex justify-center py-3.5 px-4 border border-transparent text-sm font-bold rounded-xl text-white bg-maroon hover:bg-maroon-dark focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-maroon shadow-lg transform transition hover:-translate-y-0.5">
                            VERIFY
                        </button>
                    </form>

                    <div class="text-center mt-8">
                        <p class="text-sm text-gray-500">
                            If you didn't receive a code !! 
                            <button type="submit" form="resend-form" class="font-bold text-gray-800 hover:text-maroon focus:outline-none ml-1 transition-colors">
                                RESEND
                            </button>
                        </p>
                        <form id="resend-form" method="post">
                            <input type="hidden" name="resend_code" value="1">
                        </form>
                    </div>
                </div>

            </div>
        </div>

        <!-- Right Side: Branding -->
        <div class="hidden md:flex md:w-1/2 relative bg-maroon overflow-hidden items-center justify-center">
            <!-- Background Gradient -->
            <div class="absolute inset-0 bg-gradient-to-br from-maroon-light via-maroon to-maroon-dark opacity-100"></div>
            
            <!-- Content -->
            <div class="relative z-10 text-center px-12">
                <div class="mb-8 flex justify-center">
                    <div class="p-5 bg-white/10 rounded-full backdrop-blur-md border border-white/20 shadow-2xl">
                        <i data-lucide="graduation-cap" class="h-20 w-20 text-white drop-shadow-md"></i>
                    </div>
                </div>
                <h2 class="text-5xl font-extrabold text-white tracking-widest mb-4 uppercase drop-shadow-lg">SMARTCHOICE</h2>
                <div class="space-y-2">
                    <p class="text-white/95 text-2xl font-normal tracking-wide drop-shadow-md">
                        St. Anthony's College
                    </p>
                    <p id="branding-subtitle" class="text-white/80 max-w-lg mx-auto leading-relaxed text-lg font-light tracking-wide drop-shadow-md">
                        Guiding you towards a future aligned with your passion and skills.
                    </p>
                </div>
            </div>
            
            <!-- Decorative Circles -->
            <div class="absolute -bottom-24 -right-24 w-64 h-64 bg-white opacity-5 rounded-full blur-3xl"></div>
            <div class="absolute -top-24 -left-24 w-64 h-64 bg-yellow-500 opacity-10 rounded-full blur-3xl"></div>
        </div>
    </div>

    <script>
        let currentRole = 'STUDENT';

        document.addEventListener('DOMContentLoaded', () => {
            renderNavbar();
            lucide.createIcons();
            
            // Verification Inputs Logic
            const inputs = document.querySelectorAll('.code-input');
            inputs.forEach((input, index) => {
                input.addEventListener('input', (e) => {
                    if (e.target.value.length === 1) {
                        if (index < inputs.length - 1) inputs[index + 1].focus();
                    }
                });
                input.addEventListener('keydown', (e) => {
                    if (e.key === 'Backspace' && e.target.value === '') {
                        if (index > 0) inputs[index - 1].focus();
                    }
                });
                // Allow only numbers
                input.addEventListener('keypress', (e) => {
                    if (!/[0-9]/.test(e.key)) {
                        e.preventDefault();
                    }
                });
            });

            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('mode') === 'signup') {
                switchView('signup-view');
            }
        });

        function renderNavbar() {
            const navContainer = document.getElementById('navbar-container');
            if (!navContainer) return;

            let linksHtml = `
                <a href="landingpage.html" class="hover:text-gray-200 transition-colors">Home</a>
                <a href="#" class="hover:text-gray-200 transition-colors">About</a>
                <a href="#" class="hover:text-gray-200 transition-colors">Contact</a>
                <div class="flex space-x-3 ml-4">
                    <a href="loginpage.php" class="px-4 py-1.5 border border-white rounded-full hover:bg-white hover:text-maroon transition-all text-sm font-medium">Login</a>
                    <a href="loginpage.php?mode=signup" class="px-4 py-1.5 bg-white text-maroon rounded-full hover:bg-gray-100 transition-all text-sm font-bold shadow-sm">Sign Up</a>
                </div>
            `;

            navContainer.innerHTML = `
                <nav class="bg-maroon text-white sticky top-0 z-50 shadow-md">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div class="flex justify-between h-16 items-center">
                            <div class="flex items-center cursor-pointer" onclick="window.location.href='landingpage.html'">
                                <div class="bg-white p-1 rounded-full mr-2">
                                    <i data-lucide="graduation-cap" class="h-6 w-6 text-maroon"></i>
                                </div>
                                <div>
                                    <h1 class="font-bold text-lg leading-tight">SmartChoice</h1>
                                    <p class="text-xs font-light tracking-wider opacity-90">St. Anthony’s College</p>
                                </div>
                            </div>
                            <div class="hidden md:flex space-x-8 items-center">
                                ${linksHtml}
                            </div>
                            <div class="md:hidden flex items-center">
                                <button class="text-white"><i data-lucide="menu" class="h-6 w-6"></i></button>
                            </div>
                        </div>
                    </div>
                </nav>
            `;
        }

        function switchView(viewId) {
            document.querySelectorAll('.view-section').forEach(el => el.classList.remove('active'));
            document.getElementById(viewId).classList.add('active');
            const brandingSubtitle = document.getElementById('branding-subtitle');
            if (viewId === 'signup-view' || viewId === 'verify-view') {
                brandingSubtitle.innerText = "Start your personalized journey with SmartChoice today.";
            } else {
                updateBrandingByRole();
            }
        }

        function setRole(role) {
            currentRole = role;
            
            const btnStudent   = document.getElementById('btn-student');
            const btnAdmin     = document.getElementById('btn-admin');
            const roleDesc     = document.getElementById('role-description');
            const submitBtn    = document.getElementById('login-submit-btn');
            const studentFooter= document.getElementById('student-footer');
            const emailInput   = document.getElementById('login-email');
            const hiddenRole   = document.getElementById('login-role');

            if (role === 'ADMIN') {
                btnStudent.className = "flex-1 py-2.5 rounded-full text-sm font-bold transition-all duration-200 flex items-center justify-center text-gray-500 hover:text-gray-700 cursor-pointer";
                btnAdmin.className   = "flex-1 py-2.5 rounded-full text-sm font-bold transition-all duration-200 flex items-center justify-center bg-white text-maroon shadow-md cursor-pointer";
                
                roleDesc.innerText   = "Log in to the Admin Dashboard to manage students and courses.";
                submitBtn.innerText  = "LOGIN AS ADMIN";
                emailInput.placeholder = "Admin Email";
                studentFooter.style.display = 'none';
                hiddenRole.value = 'ADMIN';
            } else {
                btnStudent.className = "flex-1 py-2.5 rounded-full text-sm font-bold transition-all duration-200 flex items-center justify-center bg-white text-maroon shadow-md cursor-pointer";
                btnAdmin.className   = "flex-1 py-2.5 rounded-full text-sm font-bold transition-all duration-200 flex items-center justify-center text-gray-500 hover:text-gray-700 cursor-pointer";
                
                roleDesc.innerText   = "Log in to get in the moment updates on the things that interest you.";
                submitBtn.innerText  = "SIGN IN";
                emailInput.placeholder = "Email Address";
                studentFooter.style.display = 'block';
                hiddenRole.value = 'STUDENT';
            }
            updateBrandingByRole();
        }

        function updateBrandingByRole() {
            const subtitle = document.getElementById('branding-subtitle');
            if (currentRole === 'ADMIN') {
                subtitle.innerText = "Admin Portal: Manage student pathways and analytics.";
            } else {
                subtitle.innerText = "Guiding you towards a future aligned with your passion and skills.";
            }
        }

        function handleVerify(e) {
            // Build 6-digit code into hidden input before submit
            let code = '';
            const inputs = document.querySelectorAll('.code-input');
            inputs.forEach(input => {
                code += (input.value || '').trim();
            });
            if (code.length !== 6) {
                e.preventDefault();
                alert('Please enter the 6-digit code sent to your email.');
                return;
            }
            document.getElementById('verify_code').value = code;
        }
    </script>
</body>
</html>
