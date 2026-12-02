<?php
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /login');
    exit;
}

$adminName = 'Super Admin IndoFX';
$adminInitials = 'AP';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Biaya Layanan &amp; Komisi Penjualan - Admin IndoFX</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Stylesheet Admin Terpisah -->
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/admin.css">

    <style>
        /* Styling khusus halaman Pengaturan Biaya Layanan & Komisi Penjualan */
        .sf-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 14px;
            padding: 1.5rem 1.75rem;
        }

        .sf-label {
            font-size: 0.85rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 0.45rem;
        }

        .sf-input-group .input-group-text {
            background-color: #E5E7EB;
            border: 1px solid #D1D5DB;
            color: #374151;
            font-weight: 700;
            font-size: 0.82rem;
            padding: 0.62rem 0.9rem;
        }

        .sf-input-group.is-suffix .form-control {
            border-radius: 10px 0 0 10px;
            text-align: right;
            padding-right: 0.85rem;
        }

        .sf-input-group.is-suffix .input-group-text {
            border-left: none;
            border-radius: 0 10px 10px 0;
        }

        .sf-input-group .form-control {
            border: 1px solid #D1D5DB;
            padding: 0.62rem 0.9rem;
            font-size: 0.85rem;
            font-weight: 500;
            color: #1F2937;
            background-color: #FFFFFF;
        }

        .sf-input-group .form-control:focus,
        .sf-textarea:focus {
            border-color: #ED6B1D;
            box-shadow: 0 0 0 3px rgba(237, 107, 29, 0.14);
        }

        .sf-textarea {
            width: 100%;
            border: 1px solid #D1D5DB;
            border-radius: 10px;
            padding: 0.7rem 0.9rem;
            font-size: 0.84rem;
            color: #1F2937;
            resize: vertical;
            min-height: 92px;
        }

        .sf-textarea::placeholder {
            color: #9CA3AF;
        }

        .btn-sf-reset {
            background-color: #FFFFFF;
            color: #111827;
            border: 1px solid #D1D5DB;
            border-radius: 10px;
            font-size: 0.82rem;
            font-weight: 700;
            padding: 0.55rem 1.25rem;
        }

        .btn-sf-reset:hover {
            background-color: #F9FAFB;
            color: #111827;
        }

        .btn-sf-save {
            background-color: #0F0F0F;
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            font-size: 0.82rem;
            font-weight: 700;
            padding: 0.55rem 1.4rem;
        }

        .btn-sf-save:hover {
            background-color: #262626;
            color: #FFFFFF;
        }

        /* Banner Notifikasi Simpan */
        .sf-save-alert {
            background-color: #E3F5EA;
            border: 1px solid #C6EBD5;
            color: #1F2937;
            border-radius: 10px;
            padding: 0.8rem 1.1rem;
            font-size: 0.84rem;
            margin-bottom: 1.25rem;
        }

        /* Kartu Riwayat Log Perubahan */
        .sf-log-title {
            font-size: 0.95rem;
            font-weight: 800;
            color: #111827;
            margin-bottom: 1.15rem;
        }

        .sf-log-item {
            padding-bottom: 1rem;
            margin-bottom: 1rem;
            border-bottom: 1px solid #E5E7EB;
        }

        .sf-log-item:last-child {
            margin-bottom: 0;
        }

        .sf-log-meta {
            font-size: 0.76rem;
            font-weight: 700;
            color: #785A4E;
        }

        .sf-log-time {
            font-size: 0.74rem;
            color: #6B7280;
            font-weight: 500;
            white-space: nowrap;
        }

        .sf-log-note {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            margin-top: 0.45rem;
            font-size: 0.84rem;
            color: #1F2937;
            font-weight: 500;
        }

        .sf-log-dot {
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background-color: #ED6B1D;
            margin-top: 0.48rem;
            flex-shrink: 0;
        }
    </style>
</head>

<body class="admin-body">
    <div class="alert alert-warning m-3" role="status">Pratinjau fitur: pengaturan dan pengajuan di halaman ini disimpan di browser ini. Belum memproses atau memindahkan dana.</div>

    <!-- 1. Header Navbar Oranye Admin -->
    <nav class="navbar navbar-admin sticky-top">
        <div class="navbar-admin-container">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/admin/dashboard">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                    <path d="M12 2L20.66 7V17L12 22L3.34 17V7L12 2Z" fill="#ED6B1D" stroke="#1A1A1A" stroke-width="1.8" stroke-linejoin="round" />
                    <path d="M12 2L20.66 7L12 12L3.34 7L12 2Z" fill="#FDBA74" stroke="#1A1A1A" stroke-width="1.5" stroke-linejoin="round" />
                    <path d="M12 12V22" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L20.66 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L3.34 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 4.5L16.5 7L12 9.5L7.5 7L12 4.5Z" fill="#FED7AA" stroke="#1A1A1A" stroke-width="1" stroke-linejoin="round" />
                </svg>
                <span class="brand-text text-white fw-bold fs-6">IndoFX</span>
            </a>

            <div class="admin-dropdown-wrap">
                <button type="button" class="btn-admin-profile" id="adminDropdownBtn">
                    <span class="avatar-admin-badge"><?= htmlspecialchars($adminInitials) ?></span>
                    <span><?= htmlspecialchars($adminName) ?></span>
                </button>

                <div class="admin-dropdown-menu" id="adminDropdownMenu">
                    <a href="/logout" class="admin-logout-btn text-danger">
                        Keluar
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- 2. Kontainer Layout Utama -->
    <div class="admin-layout-container">

        <!-- Sidebar Kiri -->
        <aside class="admin-sidebar">
            <nav class="nav flex-column">
                <a href="/admin/dashboard" class="admin-sidebar-link">
                    <span><i class="bi bi-speedometer2 me-2"></i>Ringkasan Sistem</span>
                </a>
                <a href="/admin/assets" class="admin-sidebar-link">
                    <span><i class="bi bi-card-checklist me-2"></i>Moderasi Aset</span>
                    <span class="admin-sidebar-badge" id="sidebarModerationBadge">0</span>
                </a>
                <a href="/admin/categories" class="admin-sidebar-link">
                    <span><i class="bi bi-tags me-2"></i>Kelola Kategori</span>
                </a>
                <a href="/admin/users" class="admin-sidebar-link">
                    <span><i class="bi bi-people-fill me-2"></i>Kelola Pengguna</span>
                </a>
                <a href="/admin/seller-requests" class="admin-sidebar-link">
                    <span><i class="bi bi-person-badge me-2"></i>Pengajuan Penjual</span>
                    <span class="admin-sidebar-badge" id="sidebarSellerReqBadge">0</span>
                </a>
                <a href="/admin/transactions" class="admin-sidebar-link">
                    <span><i class="bi bi-currency-dollar me-2"></i>Monitor Transaksi</span>
                </a>
                <a href="/admin/payouts" class="admin-sidebar-link">
                    <span><i class="bi bi-person-check me-2"></i>Verifikasi Payout</span>
                    <span class="admin-sidebar-badge" id="sidebarPayoutBadge">0</span>
                </a>
                <a href="/admin/service-fees" class="admin-sidebar-link active">
                    <span><i class="bi bi-bank me-2"></i>Biaya Layanan</span>
                </a>
            </nav>
        </aside>

        <!-- Konten Utama Kanan -->
        <main class="admin-main-content">
            <h1 class="admin-page-title mb-4">Pengaturan Biaya Layanan &amp; Komisi Penjualan</h1>

            <!-- Notifikasi Berhasil Simpan -->
            <div class="sf-save-alert d-none align-items-center justify-content-between" id="sfSaveAlert" role="alert">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-check-circle-fill fs-5 text-dark"></i>
                    <span id="sfSaveAlertText">Persentase komisi platform berhasil diperbarui.</span>
                </div>
                <button type="button" class="btn-close position-static p-1 ms-3" id="btnCloseSfAlert" aria-label="Tutup"></button>
            </div>

            <div class="row g-4 align-items-start">
                <!-- Kolom Kiri: Form Pengaturan Komisi -->
                <div class="col-12 col-lg-7">
                    <div class="sf-card">
                        <form id="formServiceFees">
                            <!-- Persentase Komisi -->
                            <div class="mb-3">
                                <label for="sfCommissionInput" class="sf-label d-block">Persentase Komisi</label>
                                <div class="input-group sf-input-group is-suffix">
                                    <input type="number" class="form-control" id="sfCommissionInput" value="15" min="0" max="100" step="0.5" required>
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>

                            <!-- Catatan Log Perubahan -->
                            <div class="mb-4">
                                <label for="sfLogNoteInput" class="sf-label d-block">Catatan Log Perubahan</label>
                                <textarea class="sf-textarea" id="sfLogNoteInput" placeholder="Tambahkan catatan..."></textarea>
                            </div>

                            <!-- Tombol Aksi -->
                            <div class="d-flex justify-content-end align-items-center gap-2">
                                <button type="button" class="btn btn-sf-reset" id="btnResetDefaultFee">Reset Default</button>
                                <button type="submit" class="btn btn-sf-save">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Kolom Kanan: Riwayat Log Perubahan -->
                <div class="col-12 col-lg-5">
                    <div class="sf-card">
                        <h5 class="sf-log-title">Riwayat Log Perubahan</h5>
                        <div id="sfLogList"></div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- 3. Footer -->
    <footer class="footer-main">
        <div class="container-figma">
            <div class="footer-center-content">
                <h5 class="footer-brand-title-center">IndoFX</h5>
                <p class="footer-brand-desc-center">
                    Portal distribusi dan marketplace aset CG &amp; VFX berkualitas tinggi buatan lokal, dioptimalkan sepenuhnya untuk industri game Indonesia.
                </p>
                <div style="font-size: 0.85rem; color: #1a1a1a; margin-top: 10px;">
                    <strong style="font-weight: 800;">Kontak dan Email:</strong>
                    <span style="margin: 0 16px;">08123456xxxx</span>
                    <span>helpdesk@indofx.com</span>
                </div>
            </div>
            <div class="footer-bottom-bar">
                <span>&copy; 2026 IndoFX. Hak Cipta Dilindungi Undang-Undang.</span>
                <span>Dibuat dengan bangga untuk Game Developer Indonesia</span>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const FEE_CONFIG_KEY = 'indofx_platform_fees';
            const FEE_LOGS_KEY = 'indofx_platform_fee_logs';

            const DEFAULT_FEES = {
                service_fee: 0,
                commission_percent: 15,
                tax_percent: 0
            };

            const DEFAULT_LOGS = [{
                    commission_percent: 15,
                    time: '01 Des 2026, 17:00',
                    note: 'Penyesuaian komisi platform sebesar 15% dari penjualan aset kreator.'
                },
                {
                    commission_percent: 10,
                    time: '01 Okt 2026, 09:00',
                    note: 'Konfigurasi awal komisi platform IndoFX.'
                }
            ];

            // Dropdown Profil Admin
            const btn = document.getElementById('adminDropdownBtn');
            const menu = document.getElementById('adminDropdownMenu');
            if (btn && menu) {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    menu.classList.toggle('show');
                });
                document.addEventListener('click', function(e) {
                    if (!menu.contains(e.target) && !btn.contains(e.target)) {
                        menu.classList.remove('show');
                    }
                });
            }

            function syncSidebarBadges() {
                try {
                    const modQueue = JSON.parse(localStorage.getItem('indofx_moderation_queue')) || [];
                    const pendingMod = modQueue.filter(a => a.status === 'Pending' || a.status === 'Pending Review').length;
                    document.getElementById('sidebarModerationBadge').textContent = pendingMod;
                } catch (e) {}

                try {
                    const sellerReqs = JSON.parse(localStorage.getItem('indofx_seller_requests')) || [];
                    const pendingReq = sellerReqs.filter(r => r.status === 'Menunggu').length;
                    document.getElementById('sidebarSellerReqBadge').textContent = pendingReq;
                } catch (e) {}

                try {
                    const payouts = JSON.parse(localStorage.getItem('indofx_payout_requests')) || [];
                    const pendingPayout = payouts.filter(p => p.status === 'Menunggu').length;
                    document.getElementById('sidebarPayoutBadge').textContent = pendingPayout;
                } catch (e) {}
            }

            function getCurrentFeeConfig() {
                try {
                    const stored = JSON.parse(localStorage.getItem(FEE_CONFIG_KEY));
                    if (stored && typeof stored === 'object') {
                        return {
                            service_fee: 0,
                            commission_percent: stored.commission_percent !== undefined ? Number(stored.commission_percent) : DEFAULT_FEES.commission_percent,
                            tax_percent: 0
                        };
                    }
                } catch (e) {}
                localStorage.setItem(FEE_CONFIG_KEY, JSON.stringify(DEFAULT_FEES));
                return {
                    ...DEFAULT_FEES
                };
            }

            function getFeeLogs() {
                try {
                    const storedLogs = JSON.parse(localStorage.getItem(FEE_LOGS_KEY));
                    if (Array.isArray(storedLogs) && storedLogs.length > 0) {
                        return storedLogs;
                    }
                } catch (e) {}
                localStorage.setItem(FEE_LOGS_KEY, JSON.stringify(DEFAULT_LOGS));
                return [...DEFAULT_LOGS];
            }

            function formatNowShort() {
                const now = new Date();
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                const dd = String(now.getDate()).padStart(2, '0');
                const mmm = months[now.getMonth()];
                const yyyy = now.getFullYear();
                const hh = String(now.getHours()).padStart(2, '0');
                const min = String(now.getMinutes()).padStart(2, '0');
                return `${dd} ${mmm} ${yyyy}, ${hh}:${min}`;
            }

            function escapeHtml(str) {
                return String(str || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function renderFeeFormAndLogs() {
                syncSidebarBadges();
                const cfg = getCurrentFeeConfig();
                document.getElementById('sfCommissionInput').value = cfg.commission_percent;

                const logs = getFeeLogs();
                const logListEl = document.getElementById('sfLogList');
                logListEl.innerHTML = logs.map(item => `
                    <div class="sf-log-item">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="sf-log-meta">Komisi Platform ${item.commission_percent}%</span>
                            <span class="sf-log-time">${escapeHtml(item.time)}</span>
                        </div>
                        <div class="sf-log-note">
                            <span class="sf-log-dot"></span>
                            <span>&ldquo;${escapeHtml(item.note)}&rdquo;</span>
                        </div>
                    </div>
                `).join('');
            }

            const formEl = document.getElementById('formServiceFees');
            formEl.addEventListener('submit', function(e) {
                e.preventDefault();

                const commVal = Math.max(0, Math.min(100, parseFloat(document.getElementById('sfCommissionInput').value) || 0));
                const noteRaw = document.getElementById('sfLogNoteInput').value.trim();

                const newConfig = {
                    service_fee: 0,
                    commission_percent: commVal,
                    tax_percent: 0,
                    updated_at: Date.now()
                };
                localStorage.setItem(FEE_CONFIG_KEY, JSON.stringify(newConfig));

                const logs = getFeeLogs();
                logs.unshift({
                    commission_percent: commVal,
                    time: formatNowShort(),
                    note: noteRaw || `Pembaruan persentase komisi platform menjadi ${commVal}%.`
                });
                localStorage.setItem(FEE_LOGS_KEY, JSON.stringify(logs));

                document.getElementById('sfLogNoteInput').value = '';
                renderFeeFormAndLogs();

                const alertEl = document.getElementById('sfSaveAlert');
                const alertText = document.getElementById('sfSaveAlertText');
                alertText.innerHTML = `Pengaturan berhasil disimpan: <strong>Komisi Platform ${commVal}%</strong> langsung berlaku pada perhitungan pendapatan penjual dan admin.`;
                alertEl.classList.remove('d-none');
                alertEl.classList.add('d-flex');
            });

            document.getElementById('btnCloseSfAlert').addEventListener('click', function() {
                const alertEl = document.getElementById('sfSaveAlert');
                alertEl.classList.remove('d-flex');
                alertEl.classList.add('d-none');
            });

            document.getElementById('btnResetDefaultFee').addEventListener('click', function() {
                document.getElementById('sfCommissionInput').value = DEFAULT_FEES.commission_percent;
                document.getElementById('sfLogNoteInput').value = '';
            });

            renderFeeFormAndLogs();
        });
    </script>
</body>

</html>
