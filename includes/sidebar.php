<div id="sidebarOverlay" class="fixed inset-0 bg-black bg-opacity-40 z-40 hidden transition-opacity duration-300"></div>

<div id="sidebar" class="bg-gradient-to-b from-teal-700 to-teal-800 text-white w-full sm:w-72 flex flex-col relative shadow-2xl">
    
    <div class="absolute inset-0 opacity-10">
        <div class="absolute top-0 left-0 w-full h-full bg-gradient-to-r from-teal-600 to-cyan-600"></div>
        <div class="absolute top-1/4 right-0 w-32 h-32 bg-teal-500 rounded-full blur-3xl"></div>
        <div class="absolute bottom-1/4 left-0 w-24 h-24 bg-cyan-500 rounded-full blur-2xl"></div>
    </div>

    <div class="relative z-10 px-6 py-6 border-b border-white/20 flex items-center justify-between">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 bg-gradient-to-r from-teal-600 to-cyan-600 rounded-xl flex items-center justify-center shadow-lg">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-white">Sarana Tech</h2>
                <p class="text-xs text-gray-200">Smart Money Management</p>
            </div>
        </div>
        
        <button id="sidebarClose" class="hidden sm:hidden absolute top-4 right-4 z-50 p-3 rounded-full bg-white/10 hover:bg-white/20 transition-all duration-300 text-white text-2xl font-bold">
            ✕
        </button>
    </div>

    <div id="userInfo" class="relative z-10 px-6 py-6 sm:py-6 border-b border-white/20">
        <?php if (isset($_SESSION['username']) && isset($_SESSION['user_id'])): ?>
            <div class="hidden sm:flex items-center space-x-4">
                <div class="w-12 h-12 bg-gradient-to-r from-teal-600 to-cyan-600 rounded-full flex items-center justify-center shadow-lg">
                    <span class="text-lg font-bold text-white"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></span>
                </div>
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-200">Selamat datang,</p>
                    <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../profile.php' : 'profile.php' ?>" class="text-lg font-bold text-white hover:text-cyan-300 transition-all duration-300">
                        <?= htmlspecialchars($_SESSION['username']); ?>
                    </a>
                </div>
                <div class="w-3 h-3 bg-cyan-400 rounded-full animate-pulse"></div>
            </div>
            <div class="flex sm:hidden flex-col items-center space-y-2 w-full">
                <div class="w-20 h-20 bg-gradient-to-r from-teal-600 to-cyan-600 rounded-full flex items-center justify-center shadow-xl animate-float-glow">
                    <span class="text-3xl font-bold text-white drop-shadow-lg"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></span>
                </div>
                <div class="flex flex-col items-center">
                    <p class="text-sm font-medium text-gray-200">Selamat datang,</p>
                    <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../profile.php' : 'profile.php' ?>" class="text-lg font-bold text-white hover:text-cyan-300 transition-all duration-300">
                        <?= htmlspecialchars($_SESSION['username']); ?>
                    </a>
                </div>
                <div class="w-3 h-3 bg-cyan-400 rounded-full animate-pulse"></div>
            </div>
        <?php else: ?>
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-gray-600 rounded-full flex items-center justify-center">
                    <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                </div>
                <div>
                    <p class="text-sm text-gray-400">Pengguna Tidak Terdaftar</p>
                </div>
            </div>
            <script>window.location.href = 'index.php';</script>
        <?php endif; ?>
    </div>

    <nav id="menuContent" class="relative z-10 flex-1 px-4 py-6 space-y-2 sm:space-y-2">
        <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../dashboard.php' : 'dashboard.php' ?>" class="group flex items-center px-6 py-4 sm:px-4 sm:py-3 rounded-2xl sm:rounded-xl hover:bg-white/10 transition-all duration-300 hover:shadow-lg menu-link text-lg sm:text-base">
            <div class="w-16 h-16 sm:w-10 sm:h-10 bg-gray-700 rounded-xl sm:rounded-lg flex items-center justify-center mr-4 sm:mr-3 group-hover:bg-teal-600 transition-all duration-300" style="min-width: 4rem;">
                <span class="text-white text-2xl sm:text-lg">📊</span>
            </div>
            <div class="flex-1">
                <p class="font-medium sm:text-sm text-white group-hover:text-cyan-300 transition-colors duration-300">Dashboard</p>
                <p class="text-xs text-gray-200">Overview & Analytics</p>
            </div>
            <div class="w-2 h-2 bg-cyan-400 rounded-full opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
        </a>

        <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../add_transaction.php' : 'add_transaction.php' ?>" class="group flex items-center px-6 py-4 sm:px-4 sm:py-3 rounded-2xl sm:rounded-xl hover:bg-white/10 transition-all duration-300 hover:shadow-lg menu-link text-lg sm:text-base">
            <div class="w-16 h-16 sm:w-10 sm:h-10 bg-gray-700 rounded-xl sm:rounded-lg flex items-center justify-center mr-4 sm:mr-3 group-hover:bg-teal-600 transition-all duration-300" style="min-width: 4rem;">
                <span class="text-white text-2xl sm:text-lg">➕</span>
            </div>
            <div class="flex-1">
                <p class="font-medium sm:text-sm text-white group-hover:text-cyan-300 transition-colors duration-300">Tambah Data</p>
                <p class="text-xs text-gray-200">Input Transaksi Baru</p>
            </div>
            <div class="w-2 h-2 bg-cyan-400 rounded-full opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
        </a>

        <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../transactions.php' : 'transactions.php' ?>" class="group flex items-center px-6 py-4 sm:px-4 sm:py-3 rounded-2xl sm:rounded-xl hover:bg-white/10 transition-all duration-300 hover:shadow-lg menu-link text-lg sm:text-base">
            <div class="w-16 h-16 sm:w-10 sm:h-10 bg-gray-700 rounded-xl sm:rounded-lg flex items-center justify-center mr-4 sm:mr-3 group-hover:bg-teal-600 transition-all duration-300" style="min-width: 4rem;">
                <span class="text-white text-2xl sm:text-lg">📋</span>
            </div>
            <div class="flex-1">
                <p class="font-medium sm:text-sm text-white group-hover:text-cyan-300 transition-colors duration-300">Daftar Data</p>
                <p class="text-xs text-gray-200">Lihat Semua Transaksi</p>
            </div>
            <div class="w-2 h-2 bg-cyan-400 rounded-full opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
        </a>

        <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../reports.php' : 'reports.php' ?>" class="group flex items-center px-6 py-4 sm:px-4 sm:py-3 rounded-2xl sm:rounded-xl hover:bg-white/10 transition-all duration-300 hover:shadow-lg menu-link text-lg sm:text-base">
            <div class="w-16 h-16 sm:w-10 sm:h-10 bg-gray-700 rounded-xl sm:rounded-lg flex items-center justify-center mr-4 sm:mr-3 group-hover:bg-teal-600 transition-all duration-300" style="min-width: 4rem;">
                <span class="text-white text-2xl sm:text-lg">📈</span>
            </div>
            <div class="flex-1">
                <p class="font-medium sm:text-sm text-white group-hover:text-cyan-300 transition-colors duration-300">Laporan</p>
                <p class="text-xs text-gray-200">Analisis & Grafik</p>
            </div>
            <div class="w-2 h-2 bg-cyan-400 rounded-full opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
        </a>

        <?php if (isset($_SESSION['username']) && $_SESSION['username'] === 'codetech.id'): ?>
        <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? 'index.php' : 'admin/' ?>" class="group flex items-center px-6 py-4 sm:px-4 sm:py-3 rounded-2xl sm:rounded-xl hover:bg-white/10 transition-all duration-300 hover:shadow-lg menu-link text-lg sm:text-base">
            <div class="w-16 h-16 sm:w-10 sm:h-10 bg-gray-700 rounded-xl sm:rounded-lg flex items-center justify-center mr-4 sm:mr-3 group-hover:bg-red-600 transition-all duration-300" style="min-width: 4rem;">
                <span class="text-white text-2xl sm:text-lg">🛡️</span>
            </div>
            <div class="flex-1">
                <p class="font-medium sm:text-sm text-white group-hover:text-red-300 transition-colors duration-300">Admin Panel</p>
                <p class="text-xs text-gray-200">Kelola Sistem</p>
            </div>
            <div class="w-2 h-2 bg-red-400 rounded-full opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
        </a>
        <?php endif; ?>

    </nav>

    <div class="relative z-10 px-6 py-4 sm:py-4 py-6 border-t border-white/20">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <div class="w-2 h-2 bg-cyan-400 rounded-full animate-pulse"></div>
                <span class="text-xs text-gray-200">System Online</span>
            </div>
            <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../logout.php' : 'logout.php' ?>" class="hidden sm:flex group items-center px-3 py-2 rounded-lg hover:bg-teal-700 transition-all duration-300">
                <svg class="w-4 h-4 text-gray-200 group-hover:text-white mr-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                </svg>
                <span class="text-xs text-gray-200 group-hover:text-white font-medium">Logout</span>
            </a>
            <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../logout.php' : 'logout.php' ?>" class="flex sm:hidden group items-center px-4 py-3 rounded-xl bg-gradient-to-r from-red-600 to-red-800 hover:from-red-700 hover:to-red-900 transition-all duration-300 shadow-lg">
                <svg class="w-5 h-5 text-white group-hover:text-white mr-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                </svg>
                <span class="text-xs text-white font-bold">Logout</span>
            </a>
        </div>
    </div>
</div>

<div class="fixed top-0 left-0 right-0 bg-white border-b border-slate-200 z-30 lg:hidden">
    <div class="flex items-center justify-between px-4 py-3">
        <div class="flex items-center space-x-3">
            <div class="w-8 h-8 bg-gradient-to-r from-teal-600 to-cyan-600 rounded-lg flex items-center justify-center">
                <span class="text-white text-sm font-bold">💰</span>
            </div>
            <span class="text-lg font-bold text-slate-800">Finance</span>
        </div>
        
        <button id="hamburgerBtn" class="relative w-10 h-10 flex flex-col justify-center items-center space-y-1.5 focus:outline-none group">
            <span class="w-6 h-0.5 bg-slate-700 rounded-full transition-all duration-300 ease-in-out transform origin-center hamburger-line"></span>
            <span class="w-6 h-0.5 bg-slate-700 rounded-full transition-all duration-300 ease-in-out transform origin-center hamburger-line"></span>
            <span class="w-6 h-0.5 bg-slate-700 rounded-full transition-all duration-300 ease-in-out transform origin-center hamburger-line"></span>
        </button>
    </div>
</div>

<div id="mobileMenuOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden opacity-0 pointer-events-none transition-opacity duration-300"></div>

<div id="mobileMenuSidebar" class="fixed top-0 right-0 w-80 h-full bg-gradient-to-b from-teal-700 to-teal-800 text-white z-50 lg:hidden transform translate-x-full transition-transform duration-300 ease-in-out overflow-y-auto">
    <div class="flex items-center justify-between p-6 border-b border-white/20">
        <div class="flex items-center space-x-3">
            <div class="w-12 h-12 bg-gradient-to-r from-teal-600 to-cyan-600 rounded-xl flex items-center justify-center shadow-lg">
                <span class="text-white text-xl font-bold">💰</span>
            </div>
            <div>
                <h2 class="text-xl font-bold text-white">Finance Manager</h2>
                <p class="text-xs text-gray-200">Smart Money Management</p>
            </div>
        </div>
        <button id="closeMenuBtn" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 transition-all duration-300 flex items-center justify-center">
            <span class="text-white text-lg">✕</span>
        </button>
    </div>

    <div class="p-6 border-b border-white/20">
        <?php if (isset($_SESSION['username']) && isset($_SESSION['user_id'])): ?>
            <div class="flex flex-col items-center space-y-3">
                <div class="w-20 h-20 bg-gradient-to-r from-teal-600 to-cyan-600 rounded-full flex items-center justify-center shadow-xl animate-float-glow">
                    <span class="text-3xl font-bold text-white drop-shadow-lg"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></span>
                </div>
                <div class="flex flex-col items-center">
                    <p class="text-sm font-medium text-gray-200">Selamat datang,</p>
                    <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../profile.php' : 'profile.php' ?>" class="text-lg font-bold text-white hover:text-cyan-300 transition-all duration-300">
                        <?= htmlspecialchars($_SESSION['username']); ?>
                    </a>
                </div>
                <div class="w-3 h-3 bg-cyan-400 rounded-full animate-pulse"></div>
            </div>
        <?php endif; ?>
    </div>

    <nav class="flex-1 p-6 space-y-2">
        <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../dashboard.php' : 'dashboard.php' ?>" class="group flex items-center px-4 py-4 rounded-2xl hover:bg-white/10 transition-all duration-300 hover:shadow-lg menu-link text-lg">
            <div class="w-12 h-12 bg-gray-700 rounded-xl flex items-center justify-center mr-4 group-hover:bg-teal-600 transition-all duration-300">
                <span class="text-white text-xl">📊</span>
            </div>
            <div class="flex-1">
                <p class="font-medium text-white group-hover:text-cyan-300 transition-colors duration-300">Dashboard</p>
                <p class="text-xs text-gray-200">Overview & Analytics</p>
            </div>
            <div class="w-2 h-2 bg-cyan-400 rounded-full opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
        </a>

        <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../add_transaction.php' : 'add_transaction.php' ?>" class="group flex items-center px-4 py-4 rounded-2xl hover:bg-white/10 transition-all duration-300 hover:shadow-lg menu-link text-lg">
            <div class="w-12 h-12 bg-gray-700 rounded-xl flex items-center justify-center mr-4 group-hover:bg-teal-600 transition-all duration-300">
                <span class="text-white text-xl">➕</span>
            </div>
            <div class="flex-1">
                <p class="font-medium text-white group-hover:text-cyan-300 transition-colors duration-300">Tambah Data</p>
                <p class="text-xs text-gray-200">Input Transaksi Baru</p>
            </div>
            <div class="w-2 h-2 bg-cyan-400 rounded-full opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
        </a>

        <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../transactions.php' : 'transactions.php' ?>" class="group flex items-center px-4 py-4 rounded-2xl hover:bg-white/10 transition-all duration-300 hover:shadow-lg menu-link text-lg">
            <div class="w-12 h-12 bg-gray-700 rounded-xl flex items-center justify-center mr-4 group-hover:bg-teal-600 transition-all duration-300">
                <span class="text-white text-xl">📋</span>
            </div>
            <div class="flex-1">
                <p class="font-medium text-white group-hover:text-cyan-300 transition-colors duration-300">Daftar Data</p>
                <p class="text-xs text-gray-200">Lihat Semua Transaksi</p>
            </div>
            <div class="w-2 h-2 bg-cyan-400 rounded-full opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
        </a>

        <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../reports.php' : 'reports.php' ?>" class="group flex items-center px-4 py-4 rounded-2xl hover:bg-white/10 transition-all duration-300 hover:shadow-lg menu-link text-lg">
            <div class="w-12 h-12 bg-gray-700 rounded-xl flex items-center justify-center mr-4 group-hover:bg-teal-600 transition-all duration-300">
                <span class="text-white text-xl">📈</span>
            </div>
            <div class="flex-1">
                <p class="font-medium text-white group-hover:text-cyan-300 transition-colors duration-300">Laporan</p>
                <p class="text-xs text-gray-200">Analisis & Grafik</p>
            </div>
            <div class="w-2 h-2 bg-cyan-400 rounded-full opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
        </a>

        <?php if (isset($_SESSION['username']) && $_SESSION['username'] === 'codetech.id'): ?>
        <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? 'index.php' : 'admin/' ?>" class="group flex items-center px-4 py-4 rounded-2xl hover:bg-white/10 transition-all duration-300 hover:shadow-lg menu-link text-lg">
            <div class="w-12 h-12 bg-gray-700 rounded-xl flex items-center justify-center mr-4 group-hover:bg-red-600 transition-all duration-300">
                <span class="text-white text-xl">🛡️</span>
            </div>
            <div class="flex-1">
                <p class="font-medium text-white group-hover:text-red-300 transition-colors duration-300">Admin Panel</p>
                <p class="text-xs text-gray-200">Kelola Sistem</p>
            </div>
            <div class="w-2 h-2 bg-red-400 rounded-full opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
        </a>
        <?php endif; ?>
    </nav>

    <div class="p-6 border-t border-white/20">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <div class="w-2 h-2 bg-cyan-400 rounded-full animate-pulse"></div>
                <span class="text-xs text-gray-200">System Online</span>
            </div>
            <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../logout.php' : 'logout.php' ?>" class="group flex items-center px-4 py-3 rounded-xl bg-gradient-to-r from-red-600 to-red-800 hover:from-red-700 hover:to-red-900 transition-all duration-300 shadow-lg">
                <svg class="w-5 h-5 text-white group-hover:text-white mr-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                </svg>
                <span class="text-xs text-white font-bold">Logout</span>
            </a>
        </div>
    </div>
</div>

<script>
    // Set active navigation item based on current page
    document.addEventListener('DOMContentLoaded', function() {
        const currentPage = window.location.pathname.split('/').pop() || 'dashboard.php';
        const navItems = document.querySelectorAll('.menu-link');
        
        navItems.forEach(item => {
            const href = item.getAttribute('href').split('/').pop();
            if (href === currentPage) {
                item.classList.add('active');
            }
        });

        // Hamburger Menu Functionality
        const hamburgerBtn = document.getElementById('hamburgerBtn');
        const mobileMenuSidebar = document.getElementById('mobileMenuSidebar');
        const mobileMenuOverlay = document.getElementById('mobileMenuOverlay');
        const closeMenuBtn = document.getElementById('closeMenuBtn');
        const body = document.body;

        function openMenu() {
            hamburgerBtn.classList.add('hamburger-active');
            mobileMenuSidebar.classList.add('open');
            mobileMenuOverlay.classList.add('show');
            body.style.overflow = 'hidden';
        }

        function closeMenu() {
            hamburgerBtn.classList.remove('hamburger-active');
            mobileMenuSidebar.classList.remove('open');
            mobileMenuOverlay.classList.remove('show');
            body.style.overflow = '';
        }

        hamburgerBtn.addEventListener('click', openMenu);
        closeMenuBtn.addEventListener('click', closeMenu);
        mobileMenuOverlay.addEventListener('click', closeMenu);

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && mobileMenuSidebar.classList.contains('open')) {
                closeMenu();
            }
        });

        const mobileMenuLinks = mobileMenuSidebar.querySelectorAll('a');
        mobileMenuLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (!this.href.includes('logout.php')) {
                    setTimeout(closeMenu, 300);
                }
            });
        });
    });
</script>

<style>
    /* Custom scrollbar for sidebar */
    #sidebar::-webkit-scrollbar, #mobileMenuSidebar::-webkit-scrollbar {
        width: 6px;
    }
    #sidebar::-webkit-scrollbar-track, #mobileMenuSidebar::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.1);
    }
    #sidebar::-webkit-scrollbar-thumb, #mobileMenuSidebar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.3);
        border-radius: 3px;
    }
    #sidebar::-webkit-scrollbar-thumb:hover, #mobileMenuSidebar::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.5);
    }

    /* Animation for user avatar */
    @keyframes float-glow {
        0%, 100% {
            transform: translateY(0px);
            box-shadow: 0 0 20px rgba(34, 211, 238, 0.3);
        }
        50% {
            transform: translateY(-5px);
            box-shadow: 0 0 30px rgba(34, 211, 238, 0.5);
        }
    }
    
    .animate-float-glow {
        animation: float-glow 3s ease-in-out infinite;
    }

    /* Hamburger to X animation */
    .hamburger-line {
        transition: all 0.3s ease-in-out;
    }
    .hamburger-active .hamburger-line:nth-child(1) {
        transform: rotate(45deg) translate(5px, 5px);
    }
    .hamburger-active .hamburger-line:nth-child(2) {
        opacity: 0;
        transform: translateX(-20px);
    }
    .hamburger-active .hamburger-line:nth-child(3) {
        transform: rotate(-45deg) translate(7px, -6px);
    }
    
    /* Mobile Menu Sidebar Transitions */
    #mobileMenuSidebar.open {
        transform: translateX(0);
    }
    #mobileMenuOverlay.show {
        opacity: 1;
        pointer-events: auto;
    }
    
    /* Active menu item */
    .menu-link.active {
        background: rgba(255, 255, 255, 0.1);
    }
    .menu-link.active div:first-child{
        background-color: #0d9488; /* teal-600 */
    }
    .menu-link.active p:first-child{
        color: #67e8f9; /* cyan-300 */
    }

    /* Staggered animation for menu items */
    @keyframes slideInRight {
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    /* Hamburger hover/glow effects */
    #hamburgerBtn:hover .hamburger-line {
        background-color: #0d9488; /* teal-600 */
    }
</style>