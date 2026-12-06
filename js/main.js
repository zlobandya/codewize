document.addEventListener('DOMContentLoaded', function() {
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');

    const navOverlay = document.createElement('div');
    navOverlay.className = 'nav-overlay';

    if (navToggle && navMenu) {
        function closeNav() {
            navToggle.setAttribute('aria-expanded', 'false');
            navMenu.classList.remove('active');
            navToggle.classList.remove('active');
            navOverlay.classList.remove('show');
        }

        const toggleWrap = navToggle.closest('.nav-toggle-wrap');
        function toggleNav(e) {
            if (e) e.stopPropagation();
            const isOpen = navMenu.classList.contains('active');
            if (!isOpen) {
                navToggle.setAttribute('aria-expanded', 'true');
                navMenu.classList.add('active');
                navToggle.classList.add('active');
                document.body.appendChild(navOverlay);
                setTimeout(function() { navOverlay.classList.add('show'); }, 10);
            } else {
                closeNav();
            }
        }

        navToggle.addEventListener('click', toggleNav);
        if (toggleWrap) {
            toggleWrap.addEventListener('click', function(e) {
                if (e.target === toggleWrap || e.target.classList.contains('nav-mobile-avatar')) {
                    toggleNav(e);
                }
            });
        }

        navOverlay.addEventListener('click', closeNav);

        document.addEventListener('click', function(e) {
            const toggleWrap = navToggle.closest('.nav-toggle-wrap');
            if (!toggleWrap.contains(e.target) && !navMenu.contains(e.target)) {
                closeNav();
            }
        });

        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                closeNav();
            }
        });
    }

    const dropdownBtn = document.getElementById('userDropdownBtn');
    const dropdownMenu = document.getElementById('dropdownMenu');

    if (dropdownBtn && dropdownMenu) {
        dropdownBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            dropdownMenu.classList.toggle('show');
        });

        document.addEventListener('click', function() {
            dropdownMenu.classList.remove('show');
        });

        dropdownMenu.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }

    document.querySelectorAll('[data-report]').forEach(report => {
        function update() {
            const cells = Number(report.querySelector('[data-cells]').value);
            const charge = Number(report.querySelector('[data-charge]').value);
            report.querySelector('[data-total]').textContent = cells * charge;
            report.querySelector('[data-report-code]').textContent = `batteries = ${cells}\ncharge = ${charge}\npower = batteries * charge\nprint("Общий заряд")\nprint(power)`;
        }
        report.addEventListener('change', update);
        update();
    });

    const examples = {
        radio: value => [`print("${value}")`, value],
        cargo: value => [`cargo = 7\nprint(${value})`, value === 'cargo' ? 7 : 'cargo'],
        power: value => [`power = 3 ${value} 4\nprint(power)`, value === '*' ? 12 : 7],
        airlock: value => [`gap = ${value}\nprint(gap <= 3)`, Number(value) <= 3 ? 'True' : 'False']
    };
    document.querySelectorAll('[data-experiment]').forEach(lab => {
        const select = lab.querySelector('select');
        function update() {
            const [source, result] = examples[lab.dataset.experiment](select.value);
            lab.querySelector('[data-source]').textContent = source;
            lab.querySelector('output').textContent = result;
        }
        select.addEventListener('change', update);
        update();
    });

    const currentPage = window.location.pathname.replace(/\/$/, '/index.php');
    document.querySelectorAll('.nav-menu .nav-link').forEach(function(link) {
        if (link.pathname === currentPage && !link.hash) link.setAttribute('aria-current', 'page');
    });

    const tableRows = document.querySelectorAll('.table tbody tr');
    tableRows.forEach(function(row) {
        row.addEventListener('click', function(e) {
            if (e.target.tagName === 'A' || e.target.tagName === 'BUTTON' || e.target.tagName === 'INPUT') return;
            const link = row.querySelector('.user-link');
            if (link) {
                window.location.href = link.href;
            }
        });
        row.style.cursor = row.querySelector('.user-link') ? 'pointer' : 'default';
    });

    document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
        anchor.addEventListener('click', function(e) {
            const href = anchor.getAttribute('href');
            if (href === '#') return;
            const target = document.querySelector(href);
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });
});
