document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.querySelector('.cw-mobile-menu-toggle');
    const navigation = document.querySelector('.cw-primary-navigation');

    if (!toggle || !navigation) return;

    const isMobile = () => window.matchMedia('(max-width: 768px)').matches;

    function setMenuOpen(open) {
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        navigation.classList.toggle('cw-mobile-menu-open', open && isMobile());
        toggle.setAttribute(
            'aria-label',
            open
                ? (document.documentElement.lang.startsWith('en') ? 'Close menu' : 'بستن فهرست')
                : (document.documentElement.lang.startsWith('en') ? 'Open menu' : 'باز کردن فهرست')
        );
    }

    toggle.addEventListener('click', function () {
        setMenuOpen(toggle.getAttribute('aria-expanded') !== 'true');
    });

    navigation.addEventListener('click', function (event) {
        if (event.target.closest('a') && isMobile()) setMenuOpen(false);
    });

    document.addEventListener('click', function (event) {
        if (isMobile() && !event.target.closest('.cw-header-container')) {
            setMenuOpen(false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && isMobile()) {
            setMenuOpen(false);
            toggle.focus();
        }
    });

    window.addEventListener('resize', function () {
        if (!isMobile()) setMenuOpen(false);
    });
});