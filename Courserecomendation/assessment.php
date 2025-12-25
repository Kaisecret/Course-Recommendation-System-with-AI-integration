<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: loginpage.php');
    exit;
}

$userId   = (int)$_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'Student';

/* -------- Get student's strand (via strand_id -> strands table) -------- */
$strandId   = null;
$strandCode = null; // STEM / ABM / HUMSS / GAS / TVL
$strandName = null;

$stmt = $conn->prepare("
    SELECT st.strand_id, s.code, s.name
    FROM students st
    LEFT JOIN strands s ON st.strand_id = s.id
    WHERE st.user_id = ?
    LIMIT 1
");
$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->bind_result($strandId, $strandCode, $strandName);
$stmt->fetch();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assessment</title>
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
                    fontFamily: {
                        sans: ['Poppins', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f9fafb; }

        .confetti-piece {
            animation-name: confetti-fall;
            animation-timing-function: linear;
            animation-iteration-count: infinite;
        }
        @keyframes confetti-fall {
            0% { transform: translateY(-100vh) rotate(0deg); opacity: 1; }
            100% { transform: translateY(100vh) rotate(720deg); opacity: 0; }
        }

        .animate-fadeIn { animation: fadeIn 0.4s ease-out; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <!-- Logout confirmation modal -->
    <div id="logout-modal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-6">
            <div class="flex items-center mb-4">
                <div class="bg-red-50 text-red-600 rounded-full p-2 mr-3">
                    <i data-lucide="log-out" class="w-5 h-5"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900">Logout</h3>
            </div>
            <p class="text-sm text-gray-600 mb-6">
                Are you sure you want to log out of SmartChoice?
            </p>
            <div class="flex justify-end space-x-3">
                <button onclick="closeLogoutModal()" class="px-4 py-2 text-sm font-medium rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button onclick="confirmLogout()" class="px-4 py-2 text-sm font-semibold rounded-lg bg-maroon text-white hover:bg-maroon-light">
                    Yes, Logout
                </button>
            </div>
        </div>
    </div>

    <!-- Confetti / celebration overlay -->
    <div id="celebration-overlay" class="fixed inset-0 bg-black/50 flex items-center justify-center z-40 hidden">
        <div class="bg-white rounded-2xl shadow-2xl px-8 py-6 text-center max-w-md w-full">
            <h2 class="text-2xl font-extrabold text-maroon mb-2">Assessment Submitted!</h2>
            <p class="text-gray-600 mb-4">
                We’re analyzing your answers and preparing your personalized recommendations…
            </p>
            <p class="text-xs text-gray-400">You’ll be redirected in a moment.</p>
        </div>
    </div>

    <div id="navbar-container"></div>

    <div class="max-w-3xl mx-auto px-4 py-12">
        <!-- Progress Bar -->
        <div class="mb-8">
            <div class="flex justify-between text-sm font-medium text-gray-500 mb-2">
                <span id="step-indicator">Step 1 of 5</span>
                <span id="step-title">About You & Your Strand</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2.5">
                <div id="progress-bar" class="bg-maroon h-2.5 rounded-full transition-all duration-500 ease-out" style="width: 20%"></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-lg p-8">
            <h2 id="section-title" class="text-2xl font-bold text-gray-900 mb-6 border-b pb-4">About You & Your Strand</h2>
            
            <!-- Question Container -->
            <div id="questions-container" class="space-y-8">
                <!-- Content injected via JS -->
            </div>

            <!-- Navigation -->
            <div class="flex justify-between mt-10 pt-6 border-t border-gray-100">
                <button id="back-btn" class="flex items-center px-6 py-3 rounded-lg font-medium text-gray-300 cursor-not-allowed" disabled>
                    <i data-lucide="chevron-left" class="w-5 h-5 mr-1"></i> Back
                </button>
                <button id="next-btn" class="flex items-center px-8 py-3 bg-maroon text-white rounded-lg font-bold shadow-md hover:bg-maroon-dark transition-all">
                    Next <i data-lucide="chevron-right" class="w-5 h-5 ml-1"></i>
                </button>
            </div>
        </div>
    </div>

    <script>
        const CURRENT_USER_NAME   = "<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>";
        const USER_STRAND_CODE   = "<?= htmlspecialchars($strandCode ?? '', ENT_QUOTES, 'UTF-8') ?>"; // STEM/ABM/…
        const USER_STRAND_NAME   = "<?= htmlspecialchars($strandName ?? '', ENT_QUOTES, 'UTF-8') ?>";

        // ---------------- NAVBAR ----------------
        function renderNavbar() {
            const nav = document.getElementById('navbar-container');
            if (!nav) return;

            nav.innerHTML = `
                <nav class="bg-maroon text-white sticky top-0 z-30 shadow-md">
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
                                <a href="assessment.php" class="text-sm font-medium hover:text-white/80 border-b-2 border-white">Assessment</a>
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
                                        <button onclick="openLogoutModal(event)" class="w-full text-left block px-4 py-2 text-sm hover:bg-gray-100 text-red-600 flex items-center">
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

        document.addEventListener('click', function (event) {
            const dropdown = document.getElementById('profile-dropdown');
            if (dropdown && !dropdown.classList.contains('hidden')) {
                if (!event.target.closest('#profile-dropdown')) {
                    dropdown.classList.add('hidden');
                }
            }
        });

        function openLogoutModal(e) {
            if (e) e.preventDefault();
            document.getElementById('logout-modal').classList.remove('hidden');
        }
        function closeLogoutModal() {
            document.getElementById('logout-modal').classList.add('hidden');
        }
        function confirmLogout() {
            window.location.href = 'logout.php';
        }

        // -------------- STRAND DESCRIPTIONS -----------------
        const STRAND_PROFILES = {
            STEM: {
                label: 'STEM',
                longName: 'Science, Technology, Engineering and Mathematics',
                likes: [
                    'Science subjects like Biology, Chemistry, and Physics',
                    'Math, numbers, and solving equations',
                    'Experiments, investigations, and problem-solving activities'
                ],
                personality: [
                    'Curious about how things work',
                    'Enjoys numbers, logic, and puzzles',
                    'Patient with trial-and-error and testing ideas'
                ],
                dreamCareers: [
                    'Engineer (Civil, Mechanical, Electrical, etc.)',
                    'Doctor, nurse, or other health professional',
                    'Architect or data analyst',
                    'IT professional or scientist'
                ]
            },
            ABM: {
                label: 'ABM',
                longName: 'Accountancy, Business and Management',
                likes: [
                    'Business ideas, sales, and entrepreneurship',
                    'Handling money, budgeting, and simple accounting',
                    'Planning events or leading class projects'
                ],
                personality: [
                    'Goal-oriented and practical',
                    'Enjoys organizing people or resources',
                    'Comfortable talking to others and negotiating'
                ],
                dreamCareers: [
                    'Accountant or auditor',
                    'Business owner or manager',
                    'Marketing or finance professional'
                ]
            },
            HUMSS: {
                label: 'HUMSS',
                longName: 'Humanities and Social Sciences',
                likes: [
                    'Reading, writing, and storytelling',
                    'Understanding people, society, and current issues',
                    'Debates, public speaking, and creative work'
                ],
                personality: [
                    'Talkative or expressive',
                    'Empathetic and observant of others',
                    'Reflective and curious about people’s behavior'
                ],
                dreamCareers: [
                    'Psychologist, guidance counselor, or social worker',
                    'Teacher, lawyer, or public servant',
                    'Journalist, writer, or communicator'
                ]
            },
            GAS: {
                label: 'GAS',
                longName: 'General Academic Strand',
                likes: [
                    'A mix of different subjects',
                    'Exploring options and trying different paths',
                    'Flexibility instead of one super-focused track'
                ],
                personality: [
                    'Open-minded and adaptable',
                    'Curious about many things',
                    'Still exploring future plans'
                ],
                dreamCareers: [
                    'Education or social sciences',
                    'Criminology, business, or psychology',
                    'Any general college course that fits your strengths'
                ]
            },
            TVL: {
                label: 'TVL – ICT',
                longName: 'Technical-Vocational-Livelihood (ICT focus)',
                likes: [
                    'Computers, gadgets, and technology',
                    'Hands-on work like fixing or building things',
                    'Designing, editing, or creating digital content'
                ],
                personality: [
                    'Practical and hands-on',
                    'Enjoys learning by doing rather than just reading',
                    'Likes solving technical problems'
                ],
                dreamCareers: [
                    'IT support, web developer, or animator',
                    'Computer technician or network specialist',
                    'Freelance digital creator or multimedia artist'
                ]
            }
        };

        // -------------- ASSESSMENT STEPS -----------------
        function buildSteps(strandCode) {
            const profile = STRAND_PROFILES[strandCode] || null;
            const strandLabel = profile ? profile.label : 'your strand';

            return [
                {
                    title: 'About You & Your Strand',
                    introProfile: profile,
                    questions: [
                        {
                            id: 'strand_agree',
                            text: `How much do you agree with this description of a typical ${strandLabel} student?`,
                            type: 'rating'
                        },
                        {
                            id: 'hobbies',
                            text: 'Which of these hobbies do you enjoy the most?',
                            type: 'checkbox',
                            options: [
                                'Reading books or articles',
                                'Watching educational videos / documentaries',
                                'Playing online or video games',
                                'Sports or outdoor activities',
                                'Drawing, music, or other arts',
                                'Helping with family business or community work',
                                'Building / fixing things (PCs, gadgets, projects)'
                            ]
                        },
                        {
                            id: 'personality_words',
                            text: 'Which words best describe your personality?',
                            type: 'checkbox',
                            options: [
                                'Curious',
                                'Outgoing / Talkative',
                                'Quiet / Reflective',
                                'Leader',
                                'Problem-solver',
                                'Creative',
                                'Patient and caring',
                                'Organized'
                            ]
                        }
                    ]
                },
                {
                    title: 'Preferences',
                    questions: [
                        {
                            id: 'fav_subjects',
                            text: 'What are your favorite subjects?',
                            type: 'checkbox',
                            options: [
                                'Math',
                                'Science',
                                'English / Literature',
                                'History / Social Studies',
                                'Arts',
                                'Technology'
                            ]
                        },
                        {
                            id: 'learning_style',
                            text: 'How do you prefer to learn?',
                            type: 'radio',
                            options: [
                                'Practical (Hands-on)',
                                'Theoretical (Reading / Lectures)',
                                'Mixed (Hands-on + Theory)'
                            ]
                        }
                    ]
                },
                {
                    title: 'Interests',
                    questions: [
                        {
                            id: 'interest_areas',
                            text: 'Which areas interest you the most?',
                            type: 'checkbox',
                            options: [
                                'Engineering & Construction',
                                'Computer & Technology',
                                'Business & Management',
                                'Accounting & Finance',
                                'Health & Medicine',
                                'Nursing & Patient Care',
                                'Education & Teaching',
                                'Media & Communication',
                                'Arts & Design',
                                'Law & Criminology',
                                'Tourism & Hospitality',
                                'Psychology & Counseling',
                                'Agriculture & Environment',
                                'Maritime & Shipping',
                                'Architecture & Urban Planning',
                                'Social Work & Community',
                                'Math & Data',
                                'Science Research',
                                'Entrepreneurship & Startups',
                                'Sports & Physical Activities'
                            ]
                        }
                    ]
                },
                {
                    title: 'Skills',
                    questions: [
                        { id: 'skill_math',          text: 'Rate your Mathematical Skills (1–5)',        type: 'rating' },
                        { id: 'skill_science',       text: 'Rate your Science Skills (1–5)',             type: 'rating' },
                        { id: 'skill_communication', text: 'Rate your Communication Skills (1–5)',       type: 'rating' },
                        { id: 'skill_creativity',    text: 'Rate your Creativity (1–5)',                 type: 'rating' },
                        { id: 'skill_leadership',    text: 'Rate your Leadership & Teamwork (1–5)',      type: 'rating' },
                        { id: 'skill_empathy',       text: 'Rate your Empathy & Helping Others (1–5)',   type: 'rating' },
                        { id: 'skill_tech',          text: 'Rate your Technical / Computer Skills (1–5)',type: 'rating' },
                        { id: 'skill_business',      text: 'Rate your Business / Entrepreneurship (1–5)',type: 'rating' },
                        { id: 'skill_detail',        text: 'Rate your Organization & Detail (1–5)',      type: 'rating' },
                        { id: 'skill_outdoor',       text: 'Rate your Physical / Outdoor Work (1–5)',    type: 'rating' }
                    ]
                },
                {
                    title: 'Aspirations',
                    questions: [
                        {
                            id: 'dream_career',
                            text: 'What is your dream career field?',
                            type: 'text'
                        }
                    ]
                }
            ];
        }

        const STEPS = buildSteps(USER_STRAND_CODE);

        // Course templates (same data used in recomendation.php / saved.php)
        const COURSE_TEMPLATES = [
            {
                db_id: 1,
                slug: 'civil_eng',
                name: 'BS Civil Engineering',
                strandTag: 'STEM',
                shortDescription: 'Design, construction, and maintenance of physical and naturally built environment.',
                bestStrands: ['STEM'],
                requiredSkills: ['Math', 'Physics', 'Design'],
                careerPaths: ['Civil Engineer', 'Urban Planner', 'Project Manager']
            },
            {
                db_id: 2,
                slug: 'computer_science',
                name: 'BS Computer Science',
                strandTag: 'STEM',
                shortDescription: 'Study of computation, algorithms, and software development.',
                bestStrands: ['STEM'],
                requiredSkills: ['Logic', 'Problem-Solving', 'Programming'],
                careerPaths: ['Software Engineer', 'Game Developer', 'Data Scientist']
            },
            {
                db_id: 3,
                slug: 'accountancy',
                name: 'BS Accountancy',
                strandTag: 'ABM',
                shortDescription: 'Focus on financial reporting, auditing, and business finance.',
                bestStrands: ['ABM'],
                requiredSkills: ['Math', 'Attention to Detail', 'Analysis'],
                careerPaths: ['Certified Public Accountant', 'Auditor', 'Finance Analyst']
            },
            {
                db_id: 4,
                slug: 'nursing',
                name: 'BS Nursing',
                strandTag: 'STEM',
                shortDescription: 'Patient care, health promotion, and clinical practice.',
                bestStrands: ['STEM'],
                requiredSkills: ['Science', 'Empathy', 'Stress Management'],
                careerPaths: ['Registered Nurse', 'Clinical Instructor', 'Nurse Overseas']
            },
            {
                db_id: 5,
                slug: 'tourism',
                name: 'BS Tourism Management',
                strandTag: 'ABM / TVL',
                shortDescription: 'Managing travel, hospitality, and tourism experiences.',
                bestStrands: ['ABM', 'TVL'],
                requiredSkills: ['Communication', 'Customer Service', 'Adaptability'],
                careerPaths: ['Tourism Officer', 'Travel Consultant', 'Hotel Staff']
            },
            {
                db_id: 6,
                slug: 'communication',
                name: 'BA Communication',
                strandTag: 'HUMSS',
                shortDescription: 'Media, broadcasting, public relations, and storytelling.',
                bestStrands: ['HUMSS'],
                requiredSkills: ['Writing', 'Public Speaking', 'Creativity'],
                careerPaths: ['Broadcast Journalist', 'Content Creator', 'PR Specialist']
            },
            {
                db_id: 7,
                slug: 'psychology',
                name: 'BS Psychology',
                strandTag: 'HUMSS',
                shortDescription: 'Study of human behavior and mental processes.',
                bestStrands: ['HUMSS'],
                requiredSkills: ['Empathy', 'Observation', 'Research'],
                careerPaths: ['Guidance Counselor (further study)', 'HR Practitioner', 'Psychologist (grad school)']
            }
        ];

        // -------------- STATE / LOGIC -----------------
        let currentStep = 0;
        const ANSWERS_STATE = {}; // stores ALL answers across steps

        document.addEventListener('DOMContentLoaded', () => {
            renderNavbar();
            renderStep();

            document.getElementById('next-btn').addEventListener('click', onNext);
            document.getElementById('back-btn').addEventListener('click', onBack);
        });

        async function onNext() {
            saveCurrentStepToState();

            if (!validateCurrentStep()) {
                return;
            }

            if (currentStep < STEPS.length - 1) {
                currentStep++;
                renderStep();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } else {
                const answers = collectAnswers();
                const results = computeRecommendations(answers);

                try {
                    await saveAssessmentToServer(answers, results);
                } catch (e) {
                    console.error('Error saving assessment:', e);
                }

                localStorage.setItem('smartchoiceAnswers', JSON.stringify(answers));
                localStorage.setItem('smartchoiceResults', JSON.stringify(results));
                localStorage.setItem('hasCompletedAssessment', 'true');

                launchCelebration(() => {
                    window.location.href = 'recomendation.php';
                });
            }
        }

        function onBack() {
            saveCurrentStepToState();

            if (currentStep > 0) {
                currentStep--;
                renderStep();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }

        function createStrandIntroHTML(profile) {
            if (!profile) return '';
            const name = USER_STRAND_NAME || profile.longName || profile.label;

            return `
                <div class="mb-6 p-4 rounded-xl bg-yellow-50 border border-yellow-200 text-sm animate-fadeIn">
                    <p class="text-xs font-semibold text-yellow-700 uppercase mb-1">Based on your SHS strand</p>
                    <h3 class="font-bold text-gray-900 mb-2">${name} (${profile.label})</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                        <div>
                            <p class="font-semibold text-gray-700 mb-1">Likes (usually):</p>
                            <ul class="list-disc list-inside text-gray-700 space-y-1">
                                ${profile.likes.map(l => `<li>${l}</li>`).join('')}
                            </ul>
                        </div>
                        <div>
                            <p class="font-semibold text-gray-700 mb-1">Common personality traits:</p>
                            <ul class="list-disc list-inside text-gray-700 space-y-1">
                                ${profile.personality.map(l => `<li>${l}</li>`).join('')}
                            </ul>
                        </div>
                        <div>
                            <p class="font-semibold text-gray-700 mb-1">Possible dream careers:</p>
                            <ul class="list-disc list-inside text-gray-700 space-y-1">
                                ${profile.dreamCareers.map(l => `<li>${l}</li>`).join('')}
                            </ul>
                        </div>
                    </div>
                    <p class="mt-3 text-gray-600 text-xs">
                        This is just a common picture of ${profile.label} students. Your answers will help us see how
                        closely you match this and which courses fit you best.
                    </p>
                </div>
            `;
        }

        function renderStep() {
            const stepData = STEPS[currentStep];

            document.getElementById('step-indicator').innerText =
                `Step ${currentStep + 1} of ${STEPS.length}`;
            document.getElementById('step-title').innerText = stepData.title;
            document.getElementById('section-title').innerText = stepData.title;

            const progress = ((currentStep + 1) / STEPS.length) * 100;
            document.getElementById('progress-bar').style.width = `${progress}%`;

            const container = document.getElementById('questions-container');

            let html = '';
            if (stepData.introProfile) {
                html += createStrandIntroHTML(stepData.introProfile);
            }
            html += stepData.questions.map(q => createQuestionHTML(q)).join('');

            container.innerHTML = html;

            attachRatingHandlers();
            restoreCurrentStepFromState();

            const backBtn = document.getElementById('back-btn');
            const nextBtn = document.getElementById('next-btn');

            if (currentStep === 0) {
                backBtn.disabled = true;
                backBtn.className = "flex items-center px-6 py-3 rounded-lg font-medium text-gray-300 cursor-not-allowed";
            } else {
                backBtn.disabled = false;
                backBtn.className = "flex items-center px-6 py-3 rounded-lg font-medium text-gray-600 hover:bg-gray-100";
            }

            if (currentStep === STEPS.length - 1) {
                nextBtn.innerHTML = `Submit Assessment <i data-lucide="check-circle" class="w-5 h-5 ml-2"></i>`;
            } else {
                nextBtn.innerHTML = `Next <i data-lucide="chevron-right" class="w-5 h-5 ml-1"></i>`;
            }

            lucide.createIcons();
        }

        function createQuestionHTML(q) {
            let inputHtml = '';

            if (q.type === 'checkbox') {
                inputHtml = `
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" data-qid="${q.id}">
                        ${q.options.map(opt => `
                            <label class="flex items-center p-3 border rounded-lg hover:bg-gray-50 cursor-pointer">
                                <input type="checkbox" value="${opt}" class="mr-3 text-maroon h-4 w-4 focus:ring-maroon rounded">
                                <span class="text-gray-700 text-sm">${opt}</span>
                            </label>
                        `).join('')}
                    </div>
                `;
            } else if (q.type === 'radio') {
                inputHtml = `
                    <div class="space-y-2" data-qid="${q.id}">
                        ${q.options.map(opt => `
                            <label class="flex items-center p-3 border rounded-lg hover:bg-gray-50 cursor-pointer">
                                <input type="radio" name="q-${q.id}" value="${opt}" class="mr-3 text-maroon h-4 w-4 focus:ring-maroon">
                                <span class="text-gray-700 text-sm">${opt}</span>
                            </label>
                        `).join('')}
                    </div>
                `;
            } else if (q.type === 'rating') {
                inputHtml = `
                    <div class="flex items-center space-x-3" data-qid="${q.id}">
                        ${[1,2,3,4,5].map(n => `
                            <button type="button"
                                class="rating-btn w-10 h-10 rounded-full font-bold flex items-center justify-center bg-gray-100 text-gray-600 hover:bg-gray-200 focus:outline-none"
                                data-value="${n}">
                                ${n}
                            </button>
                        `).join('')}
                        <span class="text-xs text-gray-500 ml-1">1 = Low, 5 = Very Strong</span>
                    </div>
                `;
            } else if (q.type === 'text') {
                inputHtml = `
                    <div data-qid="${q.id}">
                        <input type="text" class="w-full border border-gray-300 rounded-lg p-3 focus:ring-maroon focus:border-maroon text-sm" placeholder="Your answer...">
                    </div>
                `;
            }

            return `
                <div class="animate-fadeIn">
                    <label class="block text-lg font-medium text-gray-800 mb-3">${q.text}</label>
                    ${inputHtml}
                </div>
            `;
        }

        function attachRatingHandlers() {
            document.querySelectorAll('.rating-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const group = btn.closest('[data-qid]');
                    if (!group) return;

                    group.querySelectorAll('.rating-btn').forEach(b => {
                        b.classList.remove('bg-maroon', 'text-white');
                        b.classList.add('bg-gray-100', 'text-gray-600');
                    });

                    btn.classList.add('bg-maroon', 'text-white');
                    btn.classList.remove('bg-gray-100', 'text-gray-600');

                    group.dataset.value = btn.dataset.value;
                });
            });
        }

        // ---------- SAVE / RESTORE ANSWERS FOR CURRENT STEP ----------
        function saveCurrentStepToState() {
            const step = STEPS[currentStep];

            step.questions.forEach(q => {
                if (q.type === 'checkbox') {
                    const group = document.querySelector(`[data-qid="${q.id}"]`);
                    if (!group) return;
                    const selected = Array.from(group.querySelectorAll('input[type="checkbox"]:checked'))
                        .map(inp => inp.value);
                    ANSWERS_STATE[q.id] = selected;
                } else if (q.type === 'radio') {
                    const checked = document.querySelector(`input[name="q-${q.id}"]:checked`);
                    ANSWERS_STATE[q.id] = checked ? checked.value : null;
                } else if (q.type === 'rating') {
                    const group = document.querySelector(`[data-qid="${q.id}"]`);
                    const val = group && group.dataset.value ? parseInt(group.dataset.value, 10) : null;
                    ANSWERS_STATE[q.id] = val;
                } else if (q.type === 'text') {
                    const group = document.querySelector(`[data-qid="${q.id}"]`);
                    const input = group ? group.querySelector('input') : null;
                    ANSWERS_STATE[q.id] = input ? input.value.trim() : '';
                }
            });
        }

        function restoreCurrentStepFromState() {
            const step = STEPS[currentStep];

            step.questions.forEach(q => {
                const saved = ANSWERS_STATE[q.id];
                if (saved == null) return;

                if (q.type === 'checkbox' && Array.isArray(saved)) {
                    const group = document.querySelector(`[data-qid="${q.id}"]`);
                    if (!group) return;
                    group.querySelectorAll('input[type="checkbox"]').forEach(inp => {
                        inp.checked = saved.includes(inp.value);
                    });
                } else if (q.type === 'radio') {
                    const radio = document.querySelector(`input[name="q-${q.id}"][value="${saved}"]`);
                    if (radio) radio.checked = true;
                } else if (q.type === 'rating') {
                    const group = document.querySelector(`[data-qid="${q.id}"]`);
                    if (!group) return;
                    const v = parseInt(saved, 10);
                    if (!v) return;
                    const btn = group.querySelector(`.rating-btn[data-value="${v}"]`);
                    if (!btn) return;

                    group.querySelectorAll('.rating-btn').forEach(b => {
                        b.classList.remove('bg-maroon', 'text-white');
                        b.classList.add('bg-gray-100', 'text-gray-600');
                    });
                    btn.classList.add('bg-maroon', 'text-white');
                    btn.classList.remove('bg-gray-100', 'text-gray-600');
                    group.dataset.value = String(v);
                } else if (q.type === 'text') {
                    const group = document.querySelector(`[data-qid="${q.id}"]`);
                    if (!group) return;
                    const input = group.querySelector('input');
                    if (input) input.value = saved;
                }
            });
        }

        // ---------- REQUIRE ALL QUESTIONS ON CURRENT STEP ----------
        function validateCurrentStep() {
            const step = STEPS[currentStep];
            let ok = true;
            let firstError = '';

            step.questions.forEach(q => {
                if (!ok) return;

                const v = ANSWERS_STATE[q.id];

                if (q.type === 'checkbox') {
                    if (!Array.isArray(v) || v.length === 0) {
                        ok = false;
                        firstError = `Please select at least one option for "${q.text}".`;
                    }
                } else if (q.type === 'radio' || q.type === 'rating') {
                    if (v == null) {
                        ok = false;
                        firstError = `Please answer "${q.text}".`;
                    }
                } else if (q.type === 'text') {
                    if (!v || !v.trim()) {
                        ok = false;
                        firstError = `Please answer "${q.text}".`;
                    }
                }
            });

            if (!ok && firstError) {
                alert(firstError);
            }
            return ok;
        }

        // ---------- COLLECT ANSWERS FOR SUBMIT ----------
        function collectAnswers() {
            return { ...ANSWERS_STATE };
        }

        function computeRecommendations(answers) {
            return COURSE_TEMPLATES.map(c => ({
                ...c,
                matchScore: computeScoreForCourse(c.slug, answers)
            })).sort((a, b) => b.matchScore - a.matchScore);
        }

        function computeScoreForCourse(slug, a) {
            const fav = a['fav_subjects'] || [];
            const ints = a['interest_areas'] || [];
            const learn = a['learning_style'] || '';

            const math       = a['skill_math']          || 0;
            const science    = a['skill_science']       || 0;
            const comm       = a['skill_communication'] || 0;
            const creativity = a['skill_creativity']    || 0;
            const leadership = a['skill_leadership']    || 0;
            const empathy    = a['skill_empathy']       || 0;
            const tech       = a['skill_tech']          || 0;
            const business   = a['skill_business']      || 0;
            const detail     = a['skill_detail']        || 0;
            const outdoor    = a['skill_outdoor']       || 0;

            const hasFav = subj => fav.includes(subj);
            const hasInt = label => ints.includes(label);

            let score = 0;

            switch (slug) {
                case 'civil_eng':
                    if (hasInt('Engineering & Construction')) score += 35;
                    if (hasInt('Architecture & Urban Planning')) score += 15;
                    if (hasInt('Science Research')) score += 5;
                    if (hasFav('Math')) score += 10;
                    if (hasFav('Science')) score += 10;
                    score += math * 5;
                    score += science * 3;
                    score += outdoor * 2;
                    break;

                case 'computer_science':
                    if (hasInt('Computer & Technology')) score += 40;
                    if (hasInt('Math & Data')) score += 10;
                    if (hasInt('Science Research')) score += 5;
                    if (hasFav('Math')) score += 10;
                    if (hasFav('Technology')) score += 10;
                    score += math * 4;
                    score += tech * 5;
                    break;

                case 'accountancy':
                    if (hasInt('Accounting & Finance')) score += 40;
                    if (hasInt('Business & Management')) score += 10;
                    if (hasInt('Math & Data')) score += 10;
                    if (hasFav('Math')) score += 10;
                    score += math * 5;
                    score += detail * 4;
                    break;

                case 'nursing':
                    if (hasInt('Nursing & Patient Care')) score += 40;
                    if (hasInt('Health & Medicine')) score += 15;
                    if (hasInt('Psychology & Counseling')) score += 5;
                    if (hasFav('Science')) score += 10;
                    score += empathy * 6;
                    score += science * 4;
                    break;

                case 'tourism':
                    if (hasInt('Tourism & Hospitality')) score += 40;
                    if (hasInt('Business & Management')) score += 10;
                    if (hasInt('Arts & Design')) score += 5;
                    score += comm * 5;
                    score += leadership * 4;
                    break;

                case 'communication':
                    if (hasInt('Media & Communication')) score += 40;
                    if (hasInt('Arts & Design')) score += 10;
                    if (hasInt('Psychology & Counseling')) score += 5;
                    if (hasFav('English / Literature')) score += 15;
                    score += comm * 5;
                    score += creativity * 4;
                    break;

                case 'psychology':
                    if (hasInt('Psychology & Counseling')) score += 40;
                    if (hasInt('Social Work & Community')) score += 10;
                    if (hasInt('Health & Medicine')) score += 5;
                    if (hasFav('Science')) score += 10;
                    if (hasFav('History / Social Studies')) score += 10;
                    score += empathy * 5;
                    score += comm * 3;
                    break;
            }

            if (learn === 'Mixed (Hands-on + Theory)') {
                score += 5;
            }

            if (score > 99) score = 99;
            if (score < 0)  score = 0;
            return Math.round(score);
        }

        async function saveAssessmentToServer(answers, results) {
            const res = await fetch('save_assessment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ answers, results })
            });

            if (!res.ok) {
                throw new Error('HTTP ' + res.status);
            }
            const data = await res.json();
            if (!data.success) {
                throw new Error(data.message || 'Server error');
            }
        }

        // ---------- CELEBRATION / CONFETTI ------------
        function launchCelebration(callback) {
            const overlay = document.getElementById('celebration-overlay');
            overlay.classList.remove('hidden');

            const confettiContainer = document.createElement('div');
            confettiContainer.className = 'fixed inset-0 pointer-events-none overflow-hidden z-50';
            for (let i = 0; i < 80; i++) {
                const piece = document.createElement('div');
                piece.className = 'confetti-piece';
                piece.style.position = 'absolute';
                piece.style.width = '6px';
                piece.style.height = '14px';
                piece.style.backgroundColor = randomConfettiColor();
                piece.style.left = Math.random() * 100 + '%';
                piece.style.top = (Math.random() * -20) + '%';
                piece.style.animationDuration = (3 + Math.random() * 2) + 's';
                piece.style.animationDelay = (Math.random() * 2) + 's';
                confettiContainer.appendChild(piece);
            }
            document.body.appendChild(confettiContainer);

            setTimeout(() => {
                overlay.classList.add('hidden');
                confettiContainer.remove();
                if (typeof callback === 'function') callback();
            }, 2600);
        }

        function randomConfettiColor() {
            const colors = ['#800000', '#facc15', '#22c55e', '#3b82f6', '#ec4899'];
            return colors[Math.floor(Math.random() * colors.length)];
        }
    </script>
</body>
</html>
