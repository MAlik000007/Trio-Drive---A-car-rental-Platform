/* assets/js/main.js */
/* Smart Vehicle Rental System Client-Side Controllers */

document.addEventListener('DOMContentLoaded', function() {
    
    // 1. Dark Mode / Light Mode Theme Controller
    const htmlElement = document.documentElement;
    const themeToggleBtn = document.getElementById('theme-toggle-btn');
    
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function() {
            const currentTheme = htmlElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            // Set data attribute
            htmlElement.setAttribute('data-theme', newTheme);
            
            // Toggle icon
            const icon = themeToggleBtn.querySelector('i');
            if (newTheme === 'dark') {
                icon.className = 'fa-solid fa-sun';
            } else {
                icon.className = 'fa-solid fa-moon';
            }
            
            // Write cookie for server-side persistence (30 days)
            document.cookie = `theme=${newTheme};path=/;max-age=${30 * 24 * 60 * 60}`;
        });
    }

    // 2. Sidebar Mobile Toggler
    const sidebarToggleBtn = document.getElementById('sidebar-toggle-btn');
    if (sidebarToggleBtn) {
        sidebarToggleBtn.addEventListener('click', function() {
            document.body.classList.toggle('sidebar-open');
            const isOpen = document.body.classList.contains('sidebar-open') ? '1' : '0';
            document.cookie = `sidebar_open=${isOpen};path=/;max-age=${30 * 24 * 60 * 60}`;
        });
    }

    // 3. Initialize DataTables for standard tables
    if ($.fn.dataTable) {
        $('.datatable').DataTable({
            responsive: true,
            dom: 'Bfrtip',
            buttons: [
                'copy', 'csv', 'excel', 'pdf', 'print'
            ],
            pageLength: 10,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search records..."
            }
        });
    }
});

// 4. Modal Open/Close Controls
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('open');
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('open');
    }
}

// Close modals when clicking outside contents
window.addEventListener('click', function(e) {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        if (e.target === modal) {
            modal.classList.remove('open');
        }
    });
});

// 5. Deletion Alert Confirmation
function confirmDeletion(url, itemName = "this item") {
    Swal.fire({
        title: 'Are you sure?',
        text: `You are about to delete ${itemName}. This action cannot be undone!`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#64748B',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = url;
        }
    });
}
