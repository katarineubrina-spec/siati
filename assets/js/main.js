(function () {
    "use strict";

    // Breakpoint mobile, disamakan dengan @media (max-width: 768px) di style.css
    var MOBILE_BREAKPOINT = 768;

    /* 1. Efek Scroll pada Navbar */
    // Di-throttle dengan requestAnimationFrame supaya tidak membebani device,
    // terutama HP dengan performa terbatas yang event scroll-nya sangat sering terpicu.
    var scrollTicking = false;

    function handleNavbarScroll() {
        const navbar = document.getElementById('main-navbar');
        if (!navbar) { scrollTicking = false; return; }

        // Saat scroll lebih dari 20px, sembunyikan bar atas agar tertutup bar bawah
        navbar.classList.toggle('hide-top-bar', window.scrollY > 20);

        // Ubah background navbar utama/bawah saat scroll cukup jauh
        navbar.classList.toggle('solid-nav', window.scrollY > 300);

        scrollTicking = false;
    }

    window.addEventListener('scroll', function () {
        if (!scrollTicking) {
            window.requestAnimationFrame(handleNavbarScroll);
            scrollTicking = true;
        }
    });

    /* 2. Animation Loader (Preloader) */
    window.addEventListener('load', function () {
        const preloader = document.getElementById('preloader');
        const mainContent = document.querySelector('main');

        if (preloader) {
            // Pakai class (bukan inline style) supaya transition di CSS
            // (#preloader.loaded) yang menangani - satu sumber kebenaran
            // untuk semua ukuran layar.
            preloader.classList.add('loaded');
            preloader.addEventListener('transitionend', function onPreloaderHidden() {
                preloader.style.display = 'none';
                preloader.removeEventListener('transitionend', onPreloaderHidden);
            });
        }

        if (mainContent) {
            setTimeout(() => {
                mainContent.classList.add('content-loaded');
            }, 300);
        }
    });

    /* 3. Inisialisasi Semua Komponen Setelah DOM Siap */
    document.addEventListener("DOMContentLoaded", function () {

        // Cukup SATU inisialisasi AOS secara global untuk seluruh halaman.
        // disable() dicek otomatis oleh AOS, dan animasi dimatikan untuk
        // pengguna yang mengaktifkan "reduce motion" di device-nya.
        if (typeof AOS !== 'undefined') {
            AOS.init({
                duration: 800,
                easing: 'ease-in-out',
                once: true,
                offset: 100,
                disable: function () {
                    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                }
            });
        }

        // Inisialisasi Swiper Slider Umum (.init-swiper) jika ada
        document.querySelectorAll(".init-swiper").forEach(function (swiperElement) {
            let config = JSON.parse(swiperElement.querySelector(".swiper-config").innerHTML.trim());
            if (swiperElement.classList.contains("swiper-tab")) {
                if (typeof initSwiperWithCustomPagination === 'function') {
                    initSwiperWithCustomPagination(swiperElement, config);
                }
            } else {
                new Swiper(swiperElement, config);
            }
        });

        // Inisialisasi Swiper khusus halaman Prestasi jika elemennya eksis
        if (document.querySelector('.prestasi-swiper')) {
            new Swiper('.prestasi-swiper', {
                slidesPerView: 1,
                spaceBetween: 30,
                loop: true,
                autoplay: {
                    delay: 3500,
                    disableOnInteraction: false,
                },
                pagination: {
                    el: '.swiper-pagination',
                    clickable: true,
                },
                navigation: {
                    nextEl: '.swiper-button-next',
                    prevEl: '.swiper-button-prev',
                },
                breakpoints: {
                    640: { slidesPerView: 1, spaceBetween: 20 },
                    768: { slidesPerView: 2, spaceBetween: 30 },
                    1024: { slidesPerView: 3, spaceBetween: 30 },
                }
            });
        }
        if (document.querySelector('.alumni-swiper')) {
            new Swiper('.alumni-swiper', {
                slidesPerView: 1,
                spaceBetween: 20,
                loop: true, // PERBAIKAN: Ubah menjadi true agar berputar terus (infinite loop)
                autoplay: {
                    delay: 3500,
                    disableOnInteraction: false,
                },
                pagination: {
                    el: ".swiper-pagination",
                    clickable: true,
                },
                navigation: {
                    nextEl: ".swiper-button-next",
                    prevEl: ".swiper-button-prev",
                },
                breakpoints: {
                    768: { slidesPerView: 2, spaceBetween: 30 },
                    1024: { slidesPerView: 3, spaceBetween: 30 },
                    1200: { slidesPerView: 4, spaceBetween: 30 }
                }
            });
        }

        /* 4. Dropdown navbar untuk perangkat sentuh (mobile/tablet) */
        // Di desktop, dropdown terbuka lewat :hover (CSS). Layar sentuh tidak
        // punya hover, jadi di mode mobile dropdown dibuka lewat tap/klik.
        document.querySelectorAll('.nav-links .dropdown').forEach(function (dropdown) {
            dropdown.addEventListener('click', function (e) {
                if (window.innerWidth > MOBILE_BREAKPOINT) return; // biarkan hover CSS bekerja di desktop

                const isOpen = dropdown.classList.contains('dropdown-open');

                // Tutup dropdown lain yang mungkin masih terbuka
                document.querySelectorAll('.nav-links .dropdown.dropdown-open').forEach(function (other) {
                    if (other !== dropdown) other.classList.remove('dropdown-open');
                });

                if (!isOpen) {
                    e.preventDefault(); // tap pertama: buka submenu dulu, jangan langsung pindah halaman
                    dropdown.classList.add('dropdown-open');
                } else {
                    dropdown.classList.remove('dropdown-open');
                }
            });
        });

        // Tutup menu mobile otomatis saat sebuah link (bukan trigger dropdown) dipilih
        document.querySelectorAll('.nav-links a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth > MOBILE_BREAKPOINT) return;
                const isDropdownTrigger = link.parentElement.classList.contains('dropdown') && !link.classList.contains('dropdown-link');
                if (isDropdownTrigger) return; // biar ditangani listener dropdown di atas
                closeMobileMenu();
            });
        });

        /* 5. Reset tampilan navbar mobile saat resize/putar layar melewati breakpoint */
        // Mencegah menu "nyangkut" dalam keadaan terbuka saat window di-resize
        // dari ukuran HP ke ukuran desktop (atau device diputar).
        let resizeTimeout;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(function () {
                if (window.innerWidth > MOBILE_BREAKPOINT) {
                    closeMobileMenu();
                    document.querySelectorAll('.nav-links .dropdown.dropdown-open').forEach(function (d) {
                        d.classList.remove('dropdown-open');
                    });
                }
            }, 150);
        });
    });

})();

/* 6. Fungsi Global (Bisa dipanggil langsung via atribut 'onclick' di HTML) */

function closeMobileMenu() {
    const mobileMenu = document.getElementById('mobileMenu');
    const burgerIcon = document.querySelector('.animated-burger');
    const menuToggleBtn = document.querySelector('.menu-toggle');

    if (mobileMenu) mobileMenu.classList.remove('active');
    if (burgerIcon) burgerIcon.classList.remove('is-open');
    if (menuToggleBtn) menuToggleBtn.setAttribute('aria-expanded', 'false');
}

function toggleMenu() {
    const mobileMenu = document.getElementById('mobileMenu');
    const burgerIcon = document.querySelector('.animated-burger');
    const menuToggleBtn = document.querySelector('.menu-toggle');

    if (mobileMenu) mobileMenu.classList.toggle('active');
    if (burgerIcon) burgerIcon.classList.toggle('is-open');

    if (menuToggleBtn) {
        const expanded = mobileMenu ? mobileMenu.classList.contains('active') : false;
        menuToggleBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    }
}

function toggleContent(id) {
    var allContents = document.querySelectorAll('.toggle-content');
    var target = document.getElementById(id);
    if (!target) return;

    var isAlreadyOpen = (target.style.display === "block");

    allContents.forEach(function (content) {
        content.style.display = "none";
        var item = content.closest('.toggle-item');
        if (item) item.classList.remove('active');
    });

    if (!isAlreadyOpen) {
        target.style.display = "block";
        var targetItem = target.closest('.toggle-item');
        if (targetItem) targetItem.classList.add('active');
    }
}