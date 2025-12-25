<?php
// logout_modal.php
?>
<!-- Logout Confirmation Modal -->
<div id="logout-modal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-6">
        <div class="flex items-start mb-4">
            <div class="p-2 rounded-full bg-red-50 text-red-600 mr-3">
                <i data-lucide="log-out" class="w-5 h-5"></i>
            </div>
            <div>
                <h3 class="text-lg font-semibold text-gray-900">Log out</h3>
                <p class="text-sm text-gray-500 mt-1">
                    Are you sure you want to log out of SmartChoice?
                </p>
            </div>
        </div>
        <div class="flex justify-end space-x-3 mt-6">
            <button type="button"
                    onclick="closeLogoutModal()"
                    class="px-4 py-2 rounded-lg border border-gray-200 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Cancel
            </button>
            <button type="button"
                    onclick="confirmLogout()"
                    class="px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-semibold hover:bg-red-700">
                Yes, log out
            </button>
        </div>
    </div>
</div>

<script>
    function openLogoutModal() {
        const modal = document.getElementById('logout-modal');
        if (modal) modal.classList.remove('hidden');
    }

    function closeLogoutModal() {
        const modal = document.getElementById('logout-modal');
        if (modal) modal.classList.add('hidden');
    }

    function confirmLogout() {
        // Go to your logout script
        window.location.href = 'logout.php';
    }
</script>
