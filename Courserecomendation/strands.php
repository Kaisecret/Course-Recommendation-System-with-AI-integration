
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Strands</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>tailwind.config = { theme: { extend: { colors: { maroon: '#800000', 'maroon-light': '#a00000', 'maroon-bg': '#FFF5F5' }, fontFamily: { sans: ['Poppins', 'sans-serif'] } } } }</script>
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f9fafb; }
        .modal { display: none; position: fixed; z-index: 50; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); backdrop-filter: blur(2px); }
        .modal.active { display: flex; align-items: center; justify-content: center; }
        .animate-fadeIn { animation: fadeIn 0.3s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
    </style>
</head>
<body class="flex h-screen overflow-hidden">
    
    <!-- Sidebar -->
    <aside class="w-72 bg-white shadow-xl flex-col hidden md:flex z-20">
        <div class="h-20 flex items-center px-8 bg-maroon text-white shadow-md">
            <i data-lucide="graduation-cap" class="h-8 w-8 mr-3"></i>
            <span class="font-bold text-xl tracking-tight">SmartChoice</span>
        </div>
        
        <nav class="flex-1 px-6 py-8 space-y-1 overflow-y-auto">
            <div class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4 px-2">Main Menu</div>
            
            <a href="dashboard.html" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium text-gray-500 hover:bg-gray-50 hover:text-maroon transition-all">
                <i data-lucide="layout-dashboard" class="h-5 w-5 group-hover:text-maroon transition-colors"></i><span>Dashboard</span>
            </a>
            <a href="students.html" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium text-gray-500 hover:bg-gray-50 hover:text-maroon transition-all">
                <i data-lucide="users" class="h-5 w-5 group-hover:text-maroon transition-colors"></i><span>Students</span>
            </a>
            <a href="courses.html" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium text-gray-500 hover:bg-gray-50 hover:text-maroon transition-all">
                <i data-lucide="book-open" class="h-5 w-5 group-hover:text-maroon transition-colors"></i><span>Courses</span>
            </a>
            <a href="strands.html" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium transition-all bg-maroon-bg text-maroon border-l-4 border-maroon">
                <i data-lucide="layers" class="h-5 w-5"></i><span>Strands</span>
            </a>
            <a href="Assessmentquestion.html" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium text-gray-500 hover:bg-gray-50 hover:text-maroon transition-all">
                <i data-lucide="help-circle" class="h-5 w-5 group-hover:text-maroon transition-colors"></i><span>Assessment Questions</span>
            </a>
            <a href="reportsanalytics.html" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium text-gray-500 hover:bg-gray-50 hover:text-maroon transition-all">
                <i data-lucide="bar-chart-2" class="h-5 w-5 group-hover:text-maroon transition-colors"></i><span>Reports & Analytics</span>
            </a>

            <div class="text-xs font-bold text-gray-400 uppercase tracking-widest mt-8 mb-4 px-2">Settings</div>
            
            <a href="adminprofile.html" class="group flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium text-gray-500 hover:bg-gray-50 hover:text-maroon transition-all">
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
            <button onclick="localStorage.removeItem('user'); window.location.href='landingpage.html'" class="flex items-center space-x-2 text-sm font-medium text-gray-500 hover:text-red-600 transition-colors pl-1">
                <i data-lucide="log-out" class="h-4 w-4"></i><span>Logout</span>
            </button>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto p-8 md:p-10">
        <!-- Header -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Strand Management</h1>
                <p class="text-gray-500 mt-1">Manage Senior High School strands available in the system.</p>
            </div>
            <button onclick="openModal()" class="flex items-center px-5 py-2.5 bg-maroon text-white rounded-xl hover:bg-maroon-dark shadow-md transition-colors font-medium">
                <i data-lucide="plus" class="w-5 h-5 mr-2"></i> Add New Strand
            </button>
        </div>

        <!-- Strand Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-2 xl:grid-cols-3 gap-6">
            
            <!-- STEM Card -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 hover:shadow-md transition-shadow relative">
                <div class="absolute top-6 right-6 flex space-x-2">
                    <button class="text-gray-400 hover:text-maroon transition-colors"><i data-lucide="pencil" class="w-4 h-4"></i></button>
                    <button class="text-gray-400 hover:text-red-600 transition-colors"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                </div>
                <div class="w-12 h-12 bg-red-50 rounded-xl flex items-center justify-center text-maroon mb-4">
                    <i data-lucide="layers" class="w-6 h-6"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900">STEM</h3>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-2">STEM</p>
                <p class="text-gray-600 text-sm mb-6 h-10">Science, Technology, Engineering, and Mathematics</p>
                <div class="flex justify-between items-center pt-4 border-t border-gray-100">
                    <span class="text-sm text-gray-500">Associated Courses</span>
                    <span class="bg-gray-100 text-gray-900 text-xs font-bold px-2 py-1 rounded-md">15</span>
                </div>
            </div>

            <!-- ABM Card -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 hover:shadow-md transition-shadow relative">
                <div class="absolute top-6 right-6 flex space-x-2">
                    <button class="text-gray-400 hover:text-maroon transition-colors"><i data-lucide="pencil" class="w-4 h-4"></i></button>
                    <button class="text-gray-400 hover:text-red-600 transition-colors"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                </div>
                <div class="w-12 h-12 bg-red-50 rounded-xl flex items-center justify-center text-maroon mb-4">
                    <i data-lucide="layers" class="w-6 h-6"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900">ABM</h3>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-2">ABM</p>
                <p class="text-gray-600 text-sm mb-6 h-10">Accountancy, Business, and Management</p>
                <div class="flex justify-between items-center pt-4 border-t border-gray-100">
                    <span class="text-sm text-gray-500">Associated Courses</span>
                    <span class="bg-gray-100 text-gray-900 text-xs font-bold px-2 py-1 rounded-md">10</span>
                </div>
            </div>

            <!-- HUMSS Card -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 hover:shadow-md transition-shadow relative">
                <div class="absolute top-6 right-6 flex space-x-2">
                    <button class="text-gray-400 hover:text-maroon transition-colors"><i data-lucide="pencil" class="w-4 h-4"></i></button>
                    <button class="text-gray-400 hover:text-red-600 transition-colors"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                </div>
                <div class="w-12 h-12 bg-red-50 rounded-xl flex items-center justify-center text-maroon mb-4">
                    <i data-lucide="layers" class="w-6 h-6"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900">HUMSS</h3>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-2">HUMSS</p>
                <p class="text-gray-600 text-sm mb-6 h-10">Humanities and Social Sciences</p>
                <div class="flex justify-between items-center pt-4 border-t border-gray-100">
                    <span class="text-sm text-gray-500">Associated Courses</span>
                    <span class="bg-gray-100 text-gray-900 text-xs font-bold px-2 py-1 rounded-md">8</span>
                </div>
            </div>

            <!-- GAS Card -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 hover:shadow-md transition-shadow relative">
                <div class="absolute top-6 right-6 flex space-x-2">
                    <button class="text-gray-400 hover:text-maroon transition-colors"><i data-lucide="pencil" class="w-4 h-4"></i></button>
                    <button class="text-gray-400 hover:text-red-600 transition-colors"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                </div>
                <div class="w-12 h-12 bg-red-50 rounded-xl flex items-center justify-center text-maroon mb-4">
                    <i data-lucide="layers" class="w-6 h-6"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900">GAS</h3>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-2">GAS</p>
                <p class="text-gray-600 text-sm mb-6 h-10">General Academic Strand</p>
                <div class="flex justify-between items-center pt-4 border-t border-gray-100">
                    <span class="text-sm text-gray-500">Associated Courses</span>
                    <span class="bg-gray-100 text-gray-900 text-xs font-bold px-2 py-1 rounded-md">5</span>
                </div>
            </div>

            <!-- TVL Card -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 hover:shadow-md transition-shadow relative">
                <div class="absolute top-6 right-6 flex space-x-2">
                    <button class="text-gray-400 hover:text-maroon transition-colors"><i data-lucide="pencil" class="w-4 h-4"></i></button>
                    <button class="text-gray-400 hover:text-red-600 transition-colors"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                </div>
                <div class="w-12 h-12 bg-red-50 rounded-xl flex items-center justify-center text-maroon mb-4">
                    <i data-lucide="layers" class="w-6 h-6"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900">TVL</h3>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-2">TVL</p>
                <p class="text-gray-600 text-sm mb-6 h-10">Technical-Vocational-Livelihood</p>
                <div class="flex justify-between items-center pt-4 border-t border-gray-100">
                    <span class="text-sm text-gray-500">Associated Courses</span>
                    <span class="bg-gray-100 text-gray-900 text-xs font-bold px-2 py-1 rounded-md">12</span>
                </div>
            </div>

        </div>
    </main>

    <!-- Add Strand Modal -->
    <div id="add-modal" class="modal">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg mx-4 animate-fadeIn">
            <div class="flex justify-between items-center p-6 border-b border-gray-100">
                <h3 class="text-xl font-bold text-gray-900">Add New Strand</h3>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                    <i data-lucide="x" class="w-6 h-6"></i>
                </button>
            </div>
            <form id="add-form" onsubmit="handleFormSubmit(event)">
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Strand Name</label>
                        <input type="text" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-maroon focus:border-maroon outline-none transition-shadow" placeholder="e.g. Science, Technology, Engineering, and Mathematics" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Strand Code</label>
                        <input type="text" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-maroon focus:border-maroon outline-none transition-shadow" placeholder="e.g. STEM" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea rows="3" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-maroon focus:border-maroon outline-none transition-shadow" placeholder="Strand description..."></textarea>
                    </div>
                </div>
                <div class="p-6 border-t border-gray-100 flex justify-end space-x-3 bg-gray-50 rounded-b-xl">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 text-gray-600 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 font-medium text-sm">Cancel</button>
                    <button type="submit" class="px-4 py-2 text-white bg-maroon rounded-lg hover:bg-maroon-dark font-medium text-sm shadow-md">Save Strand</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            lucide.createIcons();
        });

        function openModal() {
            document.getElementById('add-modal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('add-modal').classList.remove('active');
        }

        function handleFormSubmit(e) {
            e.preventDefault();
            alert('Strand added successfully!');
            closeModal();
            // In a real app, logic to add strand to list/backend would go here
        }

        // Close modal on click outside
        window.onclick = function(event) {
            const modal = document.getElementById('add-modal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
