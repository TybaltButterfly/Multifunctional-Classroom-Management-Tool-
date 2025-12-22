// Mobile Responsive All-in-One JavaScript File
// Injects CSS and handles all mobile responsive functionality

// Inject CSS styles
const css = `
/* Mobile Responsive Styles for Student Dashboard */

.mobile-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background-color: rgba(0, 0, 0, 0.5);
    z-index: 40;
}

.mobile-overlay.show {
    display: block;
}

/* Smaller sidebar */
.sidebar {
    width: 240px !important;
}

.main-content {
    margin-left: 240px !important;
}

@media (max-width: 768px) {
    .sidebar {
        width: 280px !important;
        position: fixed !important;
        transform: translateX(-100%) !important;
        transition: transform 0.3s ease !important;
        z-index: 50 !important;
    }

    .sidebar.open {
        transform: translateX(0) !important;
    }

    .main-content {
        margin-left: 0 !important;
        width: 100% !important;
    }

    .main-content header {
        padding-left: 4rem !important;
    }

    .grid {
        grid-template-columns: 1fr !important;
    }

    .overflow-x-auto {
        -webkit-overflow-scrolling: touch;
    }

    table {
        min-width: 600px;
    }

    .px-6 {
        padding-left: 1rem !important;
        padding-right: 1rem !important;
    }

    .py-6 {
        padding-top: 1rem !important;
        padding-bottom: 1rem !important;
    }
}

@media (max-width: 480px) {
    .main-content header h1 {
        font-size: 1rem !important;
    }

    .main-content header .flex {
        flex-direction: column !important;
        justify-content: flex-start !important;
        gap: 0.5rem;
    }

    .hidden.sm\\:inline {
        display: none !important;
    }
}

/* Additional styles for home.php mobile menu */
#mobileMenu {
    display: none;
}

@media (max-width: 768px) {
    #mobileMenu {
        display: block;
    }
}
`;

const style = document.createElement('style');
style.textContent = css;
document.head.appendChild(style);

// Mobile Responsive JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Create mobile overlay if it doesn't exist
    if (!document.querySelector('.mobile-overlay')) {
        const overlay = document.createElement('div');
        overlay.className = 'mobile-overlay';
        document.body.insertBefore(overlay, document.body.firstChild);
    }

    const mobileBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.mobile-overlay');

    function toggleSidebar() {
        if (sidebar && overlay) {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('show');
        }
    }

    // Mobile menu button click for dashboards (with sidebar)
    if (mobileBtn && sidebar) {
        mobileBtn.addEventListener('click', toggleSidebar);
    }

    // Mobile menu button click for home.php (without sidebar)
    if (mobileBtn && !sidebar) {
        mobileBtn.addEventListener('click', function() {
            const menu = document.getElementById('mobileMenu');
            if (menu) {
                menu.classList.toggle('hidden');
            }
        });
    }

    // Overlay click to close
    if (overlay) {
        overlay.addEventListener('click', toggleSidebar);
    }

    // Close sidebar when clicking nav links on mobile
    if (sidebar) {
        const navLinks = sidebar.querySelectorAll('a');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    sidebar.classList.remove('open');
                    if (overlay) overlay.classList.remove('show');
                }
            });
        });
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(event) {
        const dropdown = document.getElementById('userDropdown');
        const button = event.target.closest('button[onclick="toggleDropdown()"]');

        if (dropdown && !button && !dropdown.contains(event.target)) {
            dropdown.classList.add('hidden');
        }
    });

    // Auto-hide toasts
    setTimeout(function() {
        const toast = document.getElementById('toast');
        if (toast) toast.remove();
    }, 3000);
});
