<?php
// Gunakan SCRIPT_NAME karena lebih akurat mendeteksi file riil yang sedang dieksekusi server
$current_page = basename($_SERVER['SCRIPT_NAME']);

// Ambil juga nama dari URI yang terketik di browser
$request_uri = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Jika halaman yang diakses kosong (root domain) atau sama dengan nama folder, kita paksa menjadi index.php
if ($request_uri == '' || $request_uri == '/' || empty($current_page)) {
    $current_page = 'index.php';
}
?>

<!-- NAVIGATION BAR START -->
<nav id="main-navbar">
    <div class="nav-header">
        <div class="nav-header-right">
            <a href="https://pmb.upnyk.ac.id/" target="_blank">PMB UPNYK</a>
            <a href="https://jurnal.upnyk.ac.id/index.php/opsi" target="_blank">JURNAL OPSI</a>
            <a href="https://www.facebook.com/profile.php?id=61562432935567" target="_blank"><img src="assets/img/logo-facebook-white.png" alt="FB" height="20"/></a>
            <a href="https://www.tiktok.com/@ftiupnyk" target="_blank"><img src="assets/img/logo-tiktok-white.png" alt="TikTok" height="20"/></a>
            <a href="https://www.instagram.com/ftiupnyk_/" target="_blank"><img src="assets/img/logo-instagram-white.png" alt="IG" height="20"/></a>
        </div>
    </div>
    <div class="nav-menu">
        <a href="index.php" class="nav-logo">
            <img src="assets/img/logo-1.png" alt="Website Logo"/>
        </a>
        <button class="menu-toggle animated-burger" onclick="toggleMenu(this)">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <ul class="nav-links" id="mobileMenu">
            <li><a href="index.php" class="<?php echo (trim($current_page) == 'index.php' || trim($current_page) == '') ? 'active' : ''; ?>">Beranda</a></li>

            <?php 
            $profil_pages = ['profil-sejarah.php', 'profil-visi.php', 'profil-struktur.php', 'profil-dosen.php', 'detail-dosen.php'];
            $is_profil_active = in_array($current_page, $profil_pages); 
            ?>
            <li class="dropdown <?php echo $is_profil_active ? 'active' : ''; ?>"><span class="dropdown-trigger <?php echo $is_profil_active ? 'active' : ''; ?>">Profil</span>
                <ul class="dropdown-menu">
                    <li><a href="profil-sejarah.php" class="dropdown-link <?php echo ($current_page == 'profil-sejarah.php') ? 'active' : ''; ?>">Sejarah</a></li>
                    <li><a href="profil-visi.php" class="dropdown-link <?php echo ($current_page == 'profil-visi.php') ? 'active' : ''; ?>">Visi, Misi, dan Tujuan</a></li>
                    <li><a href="profil-struktur.php" class="dropdown-link <?php echo ($current_page == 'profil-stuktur.php') ? 'active' : ''; ?>">Struktur Organisasi</a></li>
                    <li><a href="profil-dosen.php" class="dropdown-link <?php echo ($current_page == 'profil-dosen.php') ? 'active' : ''; ?>">Dosen</a></li>
                </ul>
            </li>

            <?php 
            $akademik_pages = ['struktur-kurikulum.php', 'panduan-akademik.php', 'capaian-pembelajaran.php'];
            $is_akademik_active = in_array($current_page, $akademik_pages); 
            ?>
            <li class="dropdown <?php echo $is_akademik_active ? 'active' : ''; ?>"><span class="dropdown-trigger <?php echo $is_akademik_active ? 'active' : ''; ?>">Akademik</span>
                <ul class="dropdown-menu">
                    <li><a href="struktur-kurikulum.php" class="dropdown-link <?php echo ($current_page == 'struktur-kurikulum.php') ? 'active' : ''; ?>">Struktur Kurikulum</a></li>
                    <li><a href="panduan-akademik.php" class="dropdown-link <?php echo ($current_page == 'panduan-akademik.php') ? 'active' : ''; ?>">Panduan Akademik</a></li>
                    <li><a href="capaian-pembelajaran.php" class="dropdown-link <?php echo ($current_page == 'capaian-pembelajaran.php') ? 'active' : ''; ?>">Capaian Pembelajaran</a></li>
                </ul>
            </li>

            <li class="dropdown"><span class="dropdown-trigger">E-Learning</span>
                <ul class="dropdown-menu">
                    <li><a href="https://bima.upnyk.ac.id/" class="dropdown-link" target="_blank">BIMA</a></li>
                    <li><a href="https://nakula.upnyk.ac.id/" class="dropdown-link" target="_blank">NAKULA</a></li>
                    <li><a href="https://sadewa.upnyk.ac.id/" class="dropdown-link" target="_blank">SADEWA</a></li>
                    <li><a href="https://spada.upnyk.ac.id/" class="dropdown-link" target="_blank">SPADA</a></li>
                </ul>
            </li>

            <?php 
            $fasilitas_pages = ['laboratorium.php', 'perpustakaan.php', 'ruang-kelas.php'];
            $is_fasilitas_active = in_array($current_page, $fasilitas_pages); 
            ?>
            <li class="dropdown <?php echo $is_fasilitas_active ? 'active' : ''; ?>"><span class="dropdown-trigger">Fasilitas</span>
                <ul class="dropdown-menu">
                    <li><a href="laboratorium.php" class="dropdown-link <?php echo ($current_page == 'laboratorium.php') ? 'active' : ''; ?>">Laboratorium</a></li>
                    <li><a href="perpustakaan.php" class="dropdown-link <?php echo ($current_page == 'perpustakaan.php') ? 'active' : ''; ?>">Perpustakaan</a></li>
                    <li><a href="ruang-kelas.php" class="dropdown-link <?php echo ($current_page == 'ruang-kelas.php') ? 'active' : ''; ?>">Ruang Kelas</a></li>
                </ul>
            </li>

            <?php 
            $mahasiswa_pages = ['beasiswa.php', 'tracer-study.php', 'alumni.php'];
            $is_mahasiswa_active = in_array($current_page, $mahasiswa_pages); 
            ?>
            <li class="dropdown <?php echo $is_mahasiswa_active ? 'active' : ''; ?>"><span class="dropdown-trigger">Beasiswa dan Alumni</span>
                <ul class="dropdown-menu">
                    <li><a href="beasiswa.php" class="dropdown-link <?php echo ($current_page == 'beasiswwa.php') ? 'active' : ''; ?>">Beasiswa</a></li>
                    <li><a href="tracer-study.php" class="dropdown-link <?php echo ($current_page == 'tracer-study.php') ? 'active' : ''; ?>">Tracer Study</a></li>
                    <li><a href="alumni.php" class="dropdown-link <?php echo ($current_page == 'alumni.php') ? 'active' : ''; ?>">Alumni</a></li>
                </ul>
            </li>

            <?php 
            $informasi_pages = ['prestasi.php', 'pengumuman.php', 'jadwal-seminar.php'];
            $is_informasi_active = in_array($current_page, $informasi_pages); 
            ?>
            <li class="dropdown <?php echo $is_informasi_active ? 'active' : ''; ?>"><span class="dropdown-trigger">Informasi</span>
                <ul class="dropdown-menu">
                    <li><a href="prestasi.php" class="dropdown-link <?php echo ($current_page == 'prestasi.php') ? 'active' : ''; ?>">Prestasi</a></li>
                    <li><a href="pengumuman.php" class="dropdown-link <?php echo ($current_page == 'pengumuman.php') ? 'active' : ''; ?>">Pengumuman</a></li>
                    <li><a href="jadwal-seminar.php" class="dropdown-link <?php echo ($current_page == 'jadwal-seminar.php') ? 'active' : ''; ?>">Jadwal Seminar</a></li>
                </ul>
            </li>
        </ul>
    </div>
</nav>
<script>
    function toggleMenu(btn) {
        // Memunculkan menu dropdown
        document.getElementById('mobileMenu').classList.toggle('active');
        
        // Memutar ikon menjadi tanda X (jika tombolnya ada)
        if(btn) {
            btn.classList.toggle('is-open');
        } else {
            // Fallback jika diklik menggunakan kode lama
            document.querySelector('.animated-burger').classList.toggle('is-open');
        }
    }
</script>
<!-- NAVIGATION BAR END -->