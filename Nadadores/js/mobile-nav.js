(function () {
    const mobileViewport = window.matchMedia('(max-width: 768px)');
    const logoutUrl = new URL('../app/include/logout.php', document.currentScript.src).href;

    function initializeMobileNavigation() {
        document.querySelectorAll('aside.sidebar-gestores, aside.admin-sidebar, aside.sidebar-utilizadores').forEach(function (sidebar) {
            let dropdown = sidebar.querySelector(':scope > details.mobile-nav-dropdown');

            if (!dropdown) {
                const links = Array.from(sidebar.children).filter(function (child) {
                    return child.matches('a.sidebar-link, a.admin-sidebar-link') && !child.classList.contains('sidebar-logout');
                });

                if (!links.length) {
                    return;
                }

                dropdown = document.createElement('details');
                dropdown.className = 'mobile-nav-dropdown';

                const summary = document.createElement('summary');
                summary.className = 'mobile-nav-summary';
                summary.innerHTML = '<i class="fa-solid fa-bars" aria-hidden="true"></i><span>Menu</span><i class="fa-solid fa-chevron-down mobile-nav-chevron" aria-hidden="true"></i>';

                const linkList = document.createElement('div');
                linkList.className = 'mobile-nav-links';

                links.forEach(function (link) {
                    linkList.appendChild(link);
                });

                dropdown.append(summary, linkList);
                sidebar.appendChild(dropdown);
            }

            let logoutLink = sidebar.querySelector(':scope > a.sidebar-logout');
            if (!logoutLink) {
                logoutLink = document.createElement('a');
                logoutLink.className = sidebar.matches('aside.admin-sidebar')
                    ? 'admin-sidebar-link sidebar-logout'
                    : 'sidebar-link sidebar-logout';
                sidebar.appendChild(logoutLink);
            }
            logoutLink.href = logoutUrl;
            logoutLink.innerHTML = '<i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Terminar sessão</span>';
            const updateDropdown = function () {
                dropdown.open = !mobileViewport.matches;
            };

            updateDropdown();
            mobileViewport.addEventListener('change', updateDropdown);
            window.addEventListener('resize', updateDropdown);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeMobileNavigation, { once: true });
    } else {
        initializeMobileNavigation();
    }
})();
