/* ============================================== */
/* JavaScript - TEFA Pakan Ternak Website          */
/* WhatsApp: 085274715625                          */
/* ============================================== */

var WA_NUMBER = '6285274715625';

document.addEventListener('DOMContentLoaded', function () {

    // ========================================
    // Check Auth Status (AJAX) for HTML files
    // ========================================
    fetch('/upa/check_auth.php')
        .then(res => res.json())
        .then(data => {
            if (data.loggedIn) {
                var navBarWrap = document.querySelector('.user-nav-bar');
                if (navBarWrap) {
                    var icon = '';
                    var label = 'Dashboard';
                    var bgColor = '#0ea5e9';
                    if (data.role === 'admin') { icon = 'fa-tachometer-alt'; label = 'Admin Panel'; bgColor = '#0ea5e9'; }
                    else if (data.role === 'manager') { icon = 'fa-chart-pie'; label = 'Manager Panel'; bgColor = '#0ea5e9'; }
                    else { icon = 'fa-user'; label = 'Halo, ' + data.nama.split(' ')[0]; bgColor = 'linear-gradient(135deg,#0e9f8e,#2bb89e)'; }
                    
                    navBarWrap.innerHTML = `
                        <a href="${data.dashboardUrl}" class="user-nav-btn user-nav-login" style="padding: 6px 16px; border-radius: 9999px; background: ${bgColor}; color: white; display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size: 0.85rem; text-decoration:none;">
                            <i class="fas ${icon}"></i> ${label}
                        </a>
                        <a href="/upa/logout.php" class="user-nav-btn user-nav-login" style="padding: 6px 16px; border-radius: 9999px; background: #ef4444 !important; color: white; display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size: 0.85rem; text-decoration:none; margin-left: 6px;">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    `;
                }
            }
        })
        .catch(e => console.error("Auth check failed:", e));

    // ========================================
    // AOS (Animate On Scroll)
    // ========================================
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 750,
            easing: 'ease-out-cubic',
            once: true,
            offset: 70,
        });
    }

    // ========================================
    // Navbar Scroll Effect
    // ========================================
    var navbar = document.getElementById('navbar');
    var backToTop = document.getElementById('backToTop');

    function handleScroll() {
        var scrollY = window.scrollY;
        if (document.querySelector('.hero')) {
            if (scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        }
        if (backToTop) {
            if (scrollY > 400) {
                backToTop.classList.add('visible');
            } else {
                backToTop.classList.remove('visible');
            }
        }
    }

    if (document.querySelector('.hero')) {
        navbar.classList.remove('scrolled');
    }
    window.addEventListener('scroll', handleScroll);
    handleScroll();

    // ========================================
    // Back to Top
    // ========================================
    if (backToTop) {
        backToTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // ========================================
    // Mobile Navigation
    // ========================================
    var navToggle = document.getElementById('navToggle');
    var navMenu = document.getElementById('navMenu');

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function () {
            navToggle.classList.toggle('active');
            navMenu.classList.toggle('active');
            document.body.style.overflow = navMenu.classList.contains('active') ? 'hidden' : '';
        });

        document.querySelectorAll('.nav-link').forEach(function (link) {
            link.addEventListener('click', function () {
                navToggle.classList.remove('active');
                navMenu.classList.remove('active');
                document.body.style.overflow = '';
            });
        });

        document.addEventListener('click', function (e) {
            if (navMenu.classList.contains('active') && !navMenu.contains(e.target) && !navToggle.contains(e.target)) {
                navToggle.classList.remove('active');
                navMenu.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    }

    // ========================================
    // Smooth Scroll for Anchor Links
    // ========================================
    document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
        anchor.addEventListener('click', function (e) {
            var href = this.getAttribute('href');
            if (href === '#') return;
            var target = document.querySelector(href);
            if (target) {
                e.preventDefault();
                var offset = target.getBoundingClientRect().top + window.scrollY - 80;
                window.scrollTo({ top: offset, behavior: 'smooth' });
            }
        });
    });

    // ========================================
    // Animated Counters
    // ========================================
    function animateCounters() {
        document.querySelectorAll('.stat-number[data-count]').forEach(function (counter) {
            if (counter.dataset.animated) return;
            var target = parseInt(counter.dataset.count);
            var duration = 2000;
            var step = target / (duration / 16);
            var current = 0;

            function update() {
                current += step;
                if (current < target) {
                    counter.textContent = Math.floor(current);
                    requestAnimationFrame(update);
                } else {
                    counter.textContent = target;
                    counter.dataset.animated = 'true';
                }
            }
            update();
        });
    }

    var statsSection = document.querySelector('.about-stats');
    if (statsSection) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    animateCounters();
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        observer.observe(statsSection);
    }

    // ========================================
    // Hero Particles
    // ========================================
    var particlesContainer = document.getElementById('particles');
    if (particlesContainer) {
        for (var i = 0; i < 18; i++) {
            var p = document.createElement('div');
            var size = Math.random() * 5 + 2;
            p.style.cssText =
                'position:absolute;' +
                'width:' + size + 'px;' +
                'height:' + size + 'px;' +
                'background:rgba(255,255,255,' + (Math.random() * 0.12 + 0.04) + ');' +
                'border-radius:50%;' +
                'left:' + (Math.random() * 100) + '%;' +
                'bottom:-10px;' +
                'animation:particleFloat ' + (Math.random() * 10 + 14) + 's linear ' + (Math.random() * 14) + 's infinite;' +
                'pointer-events:none;';
            particlesContainer.appendChild(p);
        }
    }

    // ========================================
    // Hero Parallax
    // ========================================
    var hero = document.querySelector('.hero');
    if (hero) {
        window.addEventListener('scroll', function () {
            if (window.scrollY < window.innerHeight) {
                hero.style.backgroundPositionY = window.scrollY * 0.35 + 'px';
            }
        });
    }

    // ========================================
    // Filter Tabs (Products & Livestock)
    // ========================================
    var filterBtns = document.querySelectorAll('.filter-btn');
    if (filterBtns.length > 0) {
        filterBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                filterBtns.forEach(function (b) { b.classList.remove('active'); });
                this.classList.add('active');

                var filter = this.dataset.filter;
                var cards = document.querySelectorAll('.product-card, .livestock-card');

                cards.forEach(function (card) {
                    if (filter === 'all') {
                        card.classList.remove('hidden');
                        card.style.display = '';
                    } else {
                        var categories = card.dataset.category || '';
                        if (categories.indexOf(filter) !== -1) {
                            card.classList.remove('hidden');
                            card.style.display = '';
                        } else {
                            card.classList.add('hidden');
                            card.style.display = 'none';
                        }
                    }
                });

                if (typeof AOS !== 'undefined') {
                    setTimeout(function () { AOS.refresh(); }, 100);
                }
            });
        });
    }

    // ========================================
    // Auto-fill Product Name on pesan.html
    // ========================================
    var orderProdukInput = document.getElementById('order-produk');
    if (orderProdukInput) {
        var params = new URLSearchParams(window.location.search);
        var produkName = params.get('produk');
        if (produkName) {
            orderProdukInput.value = produkName;
        }
    }

    // ========================================
    // Order Form Submit → WhatsApp
    // ========================================
    var orderForm = document.getElementById('orderForm');
    if (orderForm) {
        orderForm.addEventListener('submit', function (e) {
            e.preventDefault();

            var produk = document.getElementById('order-produk').value;
            var nama = document.getElementById('order-nama').value;
            var telepon = document.getElementById('order-telepon').value;
            var jumlah = document.getElementById('order-jumlah').value;
            var grade = document.getElementById('order-grade').value;
            var alamat = document.getElementById('order-alamat').value;
            var deskripsi = document.getElementById('order-deskripsi').value;

            var message = '🛒 *PEMESANAN PRODUK/HEWAN TERNAK*\n';
            message += '━━━━━━━━━━━━━━━━━━━━━\n';
            message += '📦 Produk: ' + produk + '\n';
            message += '👤 Nama: ' + nama + '\n';
            message += '📱 Telepon: ' + telepon + '\n';
            message += '🔢 Jumlah: ' + jumlah + '\n';
            if (grade) {
                message += '⭐ Grade: ' + grade + '\n';
            }
            message += '📍 Alamat: ' + alamat + '\n';
            if (deskripsi) {
                message += '━━━━━━━━━━━━━━━━━━━━━\n';
                message += '📝 Deskripsi/Catatan:\n' + deskripsi + '\n';
            }
            message += '━━━━━━━━━━━━━━━━━━━━━\n';
            message += '_Dikirim dari website TEFA Pakan Ternak POLIJE_';

            var waUrl = 'https://wa.me/' + WA_NUMBER + '?text=' + encodeURIComponent(message);
            window.open(waUrl, '_blank');
        });
    }

    // ========================================
    // Set min date for all date inputs
    // ========================================
    document.querySelectorAll('input[type="date"]').forEach(function (dateInput) {
        var today = new Date();
        var tomorrow = new Date(today);
        tomorrow.setDate(tomorrow.getDate() + 1);
        var minDate = tomorrow.toISOString().split('T')[0];
        dateInput.setAttribute('min', minDate);
    });

    // ========================================
    // Custom Feed Form - Objective Info Toggle
    // ========================================
    var cfObjectiveGroup = document.getElementById('cfObjectiveGroup');
    if (cfObjectiveGroup) {
        var objectiveRadios = cfObjectiveGroup.querySelectorAll('input[name="cf_tujuan"]');
        var infoCards = document.querySelectorAll('.objective-info-card');

        objectiveRadios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                var objVal = this.value.toLowerCase();
                infoCards.forEach(function (card) {
                    card.classList.remove('active');
                    if (card.dataset.obj === objVal) {
                        card.classList.add('active');
                    }
                });
                updateCustomSummary();
            });
        });
    }

    // Listen to all custom form changes for live summary
    var customForm = document.getElementById('customFeedForm');
    if (customForm) {
        customForm.addEventListener('change', updateCustomSummary);
        customForm.addEventListener('input', updateCustomSummary);
    }

    function updateCustomSummary() {
        var summaryEl = document.getElementById('customSummary');
        var summaryContent = document.getElementById('summaryContent');
        if (!summaryEl || !summaryContent) return;

        var form = document.getElementById('customFeedForm');
        if (!form) return;

        var formData = new FormData(form);
        var ternak = formData.get('cf_ternak') || '';
        var tujuan = formData.get('cf_tujuan') || '';
        var bentuk = formData.get('cf_bentuk') || '';
        var nama = formData.get('cf_nama') || '';
        var jumlah = formData.get('cf_jumlah') || '';

        if (ternak || tujuan) {
            var html = '';
            if (ternak) html += '<div class="summary-item"><strong>Ternak:</strong> ' + ternak + '</div>';
            if (tujuan) html += '<div class="summary-item"><strong>Tujuan:</strong> ' + tujuan + '</div>';
            if (bentuk) html += '<div class="summary-item"><strong>Bentuk:</strong> ' + bentuk + '</div>';
            if (jumlah) html += '<div class="summary-item"><strong>Jumlah:</strong> ' + jumlah + ' kg</div>';
            if (nama) html += '<div class="summary-item"><strong>Nama:</strong> ' + nama + '</div>';
            summaryContent.innerHTML = html;
            summaryEl.style.display = 'block';
        } else {
            summaryEl.style.display = 'none';
        }
    }

    // ========================================
    // Custom Feed Form Submit → WhatsApp
    // ========================================
    if (customForm) {
        customForm.addEventListener('submit', function (e) {
            e.preventDefault();

            var formData = new FormData(this);
            var ternak = formData.get('cf_ternak') || '-';
            var tujuan = formData.get('cf_tujuan') || '-';
            var bentuk = formData.get('cf_bentuk') || '-';
            var nama = formData.get('cf_nama') || '-';
            var telepon = formData.get('cf_telepon') || '-';
            var jumlah = formData.get('cf_jumlah') || '-';
            var jumlahTernak = formData.get('cf_jumlah_ternak') || '';
            var alamat = formData.get('cf_alamat') || '-';
            var catatan = formData.get('cf_catatan') || '';

            var message = '🎯 *PESANAN PAKAN CUSTOM*\n';
            message += '━━━━━━━━━━━━━━━━━━━━━\n';
            message += '🐄 Jenis Ternak: ' + ternak + '\n';
            message += '🎯 Tujuan Pakan: ' + tujuan + '\n';
            message += '📦 Bentuk Fisik: ' + bentuk + '\n';
            message += '⚖️ Jumlah: ' + jumlah + ' kg\n';
            if (jumlahTernak) {
                message += '🔢 Jumlah Ternak: ' + jumlahTernak + ' ekor\n';
            }
            message += '━━━━━━━━━━━━━━━━━━━━━\n';
            message += '👤 Nama: ' + nama + '\n';
            message += '📱 Telepon: ' + telepon + '\n';
            message += '📍 Alamat: ' + alamat + '\n';
            if (catatan) {
                message += '━━━━━━━━━━━━━━━━━━━━━\n';
                message += '📝 Catatan Khusus:\n' + catatan + '\n';
            }
            message += '━━━━━━━━━━━━━━━━━━━━━\n';
            message += '_Pesanan pakan custom dari website TEFA Pakan Ternak POLIJE_';

            var waUrl = 'https://wa.me/' + WA_NUMBER + '?text=' + encodeURIComponent(message);
            window.open(waUrl, '_blank');
        });
    }

    // ========================================
    // Scroll to custom-feed section if hash
    // ========================================
    if (window.location.hash === '#custom-feed') {
        setTimeout(function () {
            var el = document.getElementById('custom-feed');
            if (el) {
                el.scrollIntoView({ behavior: 'smooth' });
            }
        }, 500);
    }

    console.log('🌿 TEFA Pakan Ternak website loaded!');
});

// ========================================
// GLOBAL FUNCTIONS
// ========================================

// Nutrition Table Toggle (Products page)
function toggleNutrition(el) {
    var wrap = el.nextElementSibling;
    var isOpen = wrap.classList.contains('open');

    document.querySelectorAll('.nutrition-table-wrap.open').forEach(function (w) {
        w.classList.remove('open');
        w.previousElementSibling.classList.remove('active');
    });

    if (!isOpen) {
        wrap.classList.add('open');
        el.classList.add('active');
    }
}

// Eduwisata Form Submit → WhatsApp
function handleEduwisataSubmit(event, paketName) {
    event.preventDefault();
    var form = event.target;
    var formData = new FormData(form);

    var message = '📋 *PENDAFTARAN EDUWISATA - ' + paketName.toUpperCase() + '*\n';
    message += '━━━━━━━━━━━━━━━━━━━━━\n';
    message += '👤 Penanggung Jawab: ' + (formData.get('nama') || '-') + '\n';
    message += '📱 No. WhatsApp: ' + (formData.get('telepon') || '-') + '\n';

    // Pelajar specific
    if (formData.get('sekolah')) {
        message += '🏫 Asal Sekolah: ' + formData.get('sekolah') + '\n';
        message += '📚 Jenjang: ' + (formData.get('jenjang') || '-') + '\n';
    }

    // Mahasiswa specific
    if (formData.get('universitas')) {
        message += '🎓 Universitas: ' + formData.get('universitas') + '\n';
        message += '📖 Prodi/Fakultas: ' + (formData.get('prodi') || '-') + '\n';
    }

    message += '👥 Jumlah Peserta: ' + (formData.get('jumlah') || '-') + ' orang\n';
    message += '📅 Tanggal: ' + (formData.get('tanggal') || '-') + '\n';
    message += '⏰ Waktu: ' + (formData.get('waktu') || '-') + '\n';

    // Tujuan (mahasiswa)
    if (formData.get('tujuan')) {
        message += '🎯 Tujuan: ' + formData.get('tujuan') + '\n';
    }

    // Pesan tambahan
    var pesan = formData.get('pesan');
    if (pesan) {
        message += '━━━━━━━━━━━━━━━━━━━━━\n';
        message += '💬 Catatan Tambahan:\n' + pesan + '\n';
    }

    message += '━━━━━━━━━━━━━━━━━━━━━\n';
    message += '_Dikirim dari website TEFA Pakan Ternak POLIJE_';

    var waUrl = 'https://wa.me/' + WA_NUMBER + '?text=' + encodeURIComponent(message);
    window.open(waUrl, '_blank');
}

// Layanan Form Submit → WhatsApp (generic for all service pages)
function handleLayananSubmit(event, layananName) {
    event.preventDefault();
    var form = event.target;
    var formData = new FormData(form);

    var message = '📋 *PENDAFTARAN ' + layananName.toUpperCase() + '*\n';
    message += '━━━━━━━━━━━━━━━━━━━━━\n';

    // Iterate all form fields
    var entries = formData.entries();
    var entry = entries.next();
    while (!entry.done) {
        var key = entry.value[0];
        var val = entry.value[1];
        if (val && val.trim() !== '') {
            var label = key.charAt(0).toUpperCase() + key.slice(1).replace(/_/g, ' ');
            message += '• ' + label + ': ' + val + '\n';
        }
        entry = entries.next();
    }

    message += '━━━━━━━━━━━━━━━━━━━━━\n';
    message += '_Dikirim dari website TEFA Pakan Ternak POLIJE_';

    var waUrl = 'https://wa.me/' + WA_NUMBER + '?text=' + encodeURIComponent(message);
    window.open(waUrl, '_blank');
}

// Mitra Form - Auto select from URL param
(function () {
    var mitraSelect = document.getElementById('mitra-jenis');
    if (mitraSelect) {
        var urlParams = new URLSearchParams(window.location.search);
        var jenis = urlParams.get('jenis');
        if (jenis === 'produksi') {
            mitraSelect.value = 'Mitra Produksi';
        } else if (jenis === 'budidaya') {
            mitraSelect.value = 'Mitra Budidaya';
        }
    }

    var mitraForm = document.getElementById('mitraForm');
    if (mitraForm) {
        mitraForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var fd = new FormData(this);
            var msg = '🤝 *PENDAFTARAN MITRA TEFA*\n';
            msg += '━━━━━━━━━━━━━━━━━━━━━\n';
            msg += '📋 Jenis Kemitraan: ' + (fd.get('jenis') || '-') + '\n';
            msg += '━━━━━━━━━━━━━━━━━━━━━\n';
            msg += '👤 Nama: ' + (fd.get('nama') || '-') + '\n';
            msg += '📱 WhatsApp: ' + (fd.get('telepon') || '-') + '\n';
            if (fd.get('email')) msg += '📧 Email: ' + fd.get('email') + '\n';
            msg += '🪪 NIK: ' + (fd.get('nik') || '-') + '\n';
            msg += '📍 Alamat: ' + (fd.get('alamat') || '-') + '\n';
            msg += '━━━━━━━━━━━━━━━━━━━━━\n';
            msg += '🏢 Nama Usaha: ' + (fd.get('usaha') || '-') + '\n';
            msg += '🌍 Asal: ' + (fd.get('asal') || '-') + '\n';
            msg += '🐄 Jenis Ternak: ' + (fd.get('ternak') || '-') + '\n';
            msg += '🔢 Jumlah Ternak: ' + (fd.get('jumlah_ternak') || '-') + ' ekor\n';
            msg += '⏳ Pengalaman: ' + (fd.get('pengalaman') || '-') + '\n';
            if (fd.get('motivasi')) {
                msg += '━━━━━━━━━━━━━━━━━━━━━\n';
                msg += '💬 Motivasi:\n' + fd.get('motivasi') + '\n';
            }
            msg += '━━━━━━━━━━━━━━━━━━━━━\n';
            msg += '_Pendaftaran mitra dari website TEFA Pakan Ternak POLIJE_';

            var waUrl = 'https://wa.me/' + WA_NUMBER + '?text=' + encodeURIComponent(msg);
            window.open(waUrl, '_blank');
        });
    }
})();
