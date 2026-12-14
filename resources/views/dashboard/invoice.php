<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

$userName = (string) ($_SESSION['name'] ?? $_SESSION['user_name'] ?? 'Pengguna');
$userKey  = (string) ($_SESSION['user_id'] ?? $_SESSION['name'] ?? 'default_user');

$initials = '';
$words = preg_split('/\s+/', trim($userName)) ?: [];
foreach (array_slice($words, 0, 2) as $word) {
    $initials .= mb_strtoupper(mb_substr($word, 0, 1));
}
if ($initials === '') {
    $initials = 'U';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi - IndoFX</title>

    <!-- Google Fonts & Bootstrap Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body>

    <!-- Header Navbar (Logo + Keranjang + Avatar & Nama Akun) -->
    <nav class="navbar navbar-orange sticky-top">
        <div class="navbar-figma-container">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/">
                <?php require BASE_PATH . '/resources/views/partials/brand-logo.php'; ?>
            </a>

            <div class="d-flex align-items-center gap-3">
                <a href="/cart" class="text-white text-decoration-none cart-icon-wrapper" title="Keranjang">
                    <i class="bi bi-cart3 fs-4"></i>
                    <span id="headerCartBadge" class="cart-badge-count">0</span>
                </a>

                <div class="profile-dropdown-wrapper">
                    <button type="button" class="btn-profile-trigger" id="profileDropdownBtn" aria-expanded="false">
                        <span class="avatar-circle-header" id="navAvatarInitials"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="fw-bold fs-6" id="navDisplayName"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></span>
                    </button>

                    <div class="profile-custom-menu" id="profileDropdownMenu">
                        <a href="/creator/profile?me=1" class="profile-custom-item fw-bold" id="dropdownMenuUserName">
                            <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <a href="/dashboard/ubahprofile" class="profile-custom-item">
                            Edit Profile
                        </a>
                        <a href="/invoice" class="profile-custom-item">
                            Histori Pembelian
                        </a>
                        <a href="/cart" class="profile-custom-item">
                            Keranjang
                        </a>
                        <a href="#footer" class="profile-custom-item" id="invoiceSupportLink">
                            Dukungan
                        </a>
                        <a href="/logout" class="profile-custom-item text-danger">
                            Keluar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Konten Riwayat Transaksi -->
    <main class="flex-grow-1 py-5">
        <div class="container-figma">
            <h1 class="page-title">Riwayat Transaksi</h1>

            <div class="row g-4 align-items-start">
                <div class="col-12 col-lg-7">
                    <div class="table-custom-container">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>No. Invoice</th>
                                    <th>Nama Aset</th>
                                    <th>Tanggal</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="transactionTableBody"></tbody>
                        </table>
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="invoice-preview-card" id="invoiceCard">
                        <div class="invoice-card-header">
                            <div>
                                <h4 class="invoice-card-title">INVOICE</h4>
                                <div class="invoice-no-text" id="invNoText">-</div>
                            </div>
                            <span class="badge-status-berhasil" id="invBadgeStatus">Berhasil</span>
                        </div>
                        <div class="invoice-date-text" id="invDateText">Tanggal: -</div>

                        <div class="invoice-section-label">PEMBELI</div>
                        <div class="invoice-section-value" id="invBuyerName"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="invoice-section-sub" id="invBuyerEmail">-</div>

                        <div class="invoice-section-label">METODE PEMBAYARAN</div>
                        <div class="invoice-section-value mb-4" id="invPaymentMethod">-</div>

                        <table class="invoice-items-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th class="text-end">Harga</th>
                                </tr>
                            </thead>
                            <tbody id="invItemsList"></tbody>
                        </table>

                        <div class="invoice-total-row">
                            <span class="invoice-total-label">Total Pembayaran</span>
                            <span class="invoice-total-amount" id="invTotalText">Rp0</span>
                        </div>

                        <button type="button" class="btn-print-invoice" onclick="printInvoice()">
                            Cetak Invoice
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer Resmi IndoFX Membentang Penuh di Dasar Halaman -->
    <?php
    $footerPartial = BASE_PATH . '/resources/views/partials/footer.php';
    if (file_exists($footerPartial)) {
        require $footerPartial;
    } else {
    ?>
        <footer id="footer" class="footer-main mt-auto">
            <div class="container-figma">
                <div class="footer-center-content">
                    <h5 class="footer-brand-title-center">IndoFX</h5>
                    <p class="footer-brand-desc-center">
                        Portal distribusi dan marketplace aset CG &amp; VFX berkualitas tinggi buatan lokal, dioptimalkan sepenuhnya untuk industri game Indonesia.
                    </p>
                    <div class="footer-contact-row mt-2">
                        <strong class="fw-bold">Kontak dan Email:</strong>
                        <span class="mx-3">08123456xxxx</span>
                        <span>helpdesk@indofx.com</span>
                    </div>
                </div>
                <div class="footer-bottom-bar">
                    <span>&copy; 2026 IndoFX. Hak Cipta Dilindungi Undang-Undang.</span>
                    <span>Dibuat dengan bangga untuk Game Developer Indonesia</span>
                </div>
            </div>
        </footer>
    <?php } ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const userKey = '<?= $userKey ?>';
        const defaultUserName = <?= json_encode($userName, JSON_UNESCAPED_UNICODE) ?>;
        const cartStorageKey = 'indofx_cart_' + userKey;
        const txKey = 'indofx_transactions_' + userKey;
        let userTransactions = [];

        function computeInitials(nameStr) {
            const parts = String(nameStr || '').trim().split(/\s+/).filter(Boolean);
            let res = '';
            parts.slice(0, 2).forEach(p => {
                res += p.charAt(0).toUpperCase();
            });
            return res || 'U';
        }

        function syncHeaderIdentity() {
            let resolvedName = defaultUserName;

            try {
                const userProf = JSON.parse(localStorage.getItem('indofx_user_profile_' + userKey) || 'null');
                if (userProf && userProf.name) {
                    resolvedName = userProf.name;
                }

                const sellerProf = JSON.parse(localStorage.getItem('indofx_seller_profile_' + userKey) || 'null');
                if (sellerProf && (sellerProf.is_seller === true || sellerProf.status === 'approved') && sellerProf.store_name) {
                    resolvedName = sellerProf.store_name;
                }
            } catch (e) {}

            const initialsEl = document.getElementById('navAvatarInitials');
            const nameEl = document.getElementById('navDisplayName');
            const dropdownNameEl = document.getElementById('dropdownMenuUserName');

            if (initialsEl) initialsEl.textContent = computeInitials(resolvedName);
            if (nameEl) nameEl.textContent = resolvedName;
            if (dropdownNameEl) dropdownNameEl.textContent = resolvedName;
        }

        function updateHeaderCartBadge() {
            const badge = document.getElementById('headerCartBadge');
            if (!badge) return;

            let count = 0;
            try {
                const items = JSON.parse(localStorage.getItem(cartStorageKey)) || [];
                if (Array.isArray(items)) {
                    count = items.length;
                }
            } catch (e) {
                count = 0;
            }

            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : String(count);
                badge.classList.add('show');
            } else {
                badge.textContent = '0';
                badge.classList.remove('show');
            }
        }

        function getTransactions() {
            try {
                return JSON.parse(localStorage.getItem(txKey)) || [];
            } catch (e) {
                return [];
            }
        }

        function loadTransactions() {
            userTransactions = getTransactions();
            const tbody = document.getElementById('transactionTableBody');
            const card = document.getElementById('invoiceCard');

            if (userTransactions.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="empty-history-box">
                            <i class="bi bi-receipt text-secondary fs-1 d-block mb-2"></i>
                            <h6 class="fw-bold text-dark mb-1">Belum Ada Riwayat Transaksi</h6>
                            <p class="small text-muted mb-0">Transaksi pembelian aset berbayar Anda akan tercatat secara otomatis di sini.</p>
                        </td>
                    </tr>
                `;
                if (card) card.style.display = 'none';
                return;
            }

            if (card) card.style.display = 'block';

            tbody.innerHTML = userTransactions.map((tx, idx) => {
                const firstItemTitle = tx.items && tx.items.length > 0 ? tx.items[0].title : 'Aset Visual IndoFX';
                const moreItemsCount = tx.items && tx.items.length > 1 ? ` (+${tx.items.length - 1} aset lainnya)` : '';
                const displayTitle = firstItemTitle + moreItemsCount;
                const totalDisplay = tx.total ? `Rp${tx.total.toLocaleString('id-ID')}` : 'Gratis';

                return `
                    <tr>
                        <td><strong>${tx.invoice_no}</strong></td>
                        <td>${displayTitle}</td>
                        <td>${tx.short_date || tx.date}</td>
                        <td><strong>${totalDisplay}</strong></td>
                        <td><span class="badge-status-berhasil">${tx.status || 'Berhasil'}</span></td>
                        <td>
                            <a href="javascript:void(0)" class="btn-view-invoice" onclick="selectInvoice(${idx})">
                                Lihat Invoice
                            </a>
                        </td>
                    </tr>
                `;
            }).join('');

            selectInvoice(0);
        }

        function selectInvoice(index) {
            const tx = userTransactions[index];
            if (!tx) return;

            document.getElementById('invNoText').innerText = tx.invoice_no;
            document.getElementById('invBadgeStatus').innerText = tx.status || 'Berhasil';
            document.getElementById('invDateText').innerText = 'Tanggal: ' + (tx.full_date || tx.date);
            document.getElementById('invBuyerName').innerText = tx.buyer_name || defaultUserName;
            document.getElementById('invBuyerEmail').innerText = tx.buyer_email || 'user@email.com';
            document.getElementById('invPaymentMethod').innerText = tx.payment_method || 'QRIS (GoPay)';

            const itemsContainer = document.getElementById('invItemsList');
            if (tx.items && tx.items.length > 0) {
                itemsContainer.innerHTML = tx.items.map(it => `
                    <tr>
                        <td><strong>${it.title}</strong></td>
                        <td class="text-end"><strong>Rp${(parseFloat(it.price) || 0).toLocaleString('id-ID')}</strong></td>
                    </tr>
                `).join('');
            } else {
                itemsContainer.innerHTML = `
                    <tr>
                        <td><strong>${tx.asset_title || 'Aset Visual IndoFX'}</strong></td>
                        <td class="text-end"><strong>Rp${(parseFloat(tx.total) || 0).toLocaleString('id-ID')}</strong></td>
                    </tr>
                `;
            }

            document.getElementById('invTotalText').innerText = 'Rp' + (parseFloat(tx.total) || 0).toLocaleString('id-ID');
        }

        function printInvoice() {
            window.print();
        }

        document.addEventListener('DOMContentLoaded', function() {
            syncHeaderIdentity();
            updateHeaderCartBadge();
            loadTransactions();

            const dropdownBtn = document.getElementById('profileDropdownBtn');
            const dropdownMenu = document.getElementById('profileDropdownMenu');
            const supportLink = document.getElementById('invoiceSupportLink');

            if (dropdownBtn && dropdownMenu) {
                dropdownBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    dropdownMenu.classList.toggle('show');
                });

                document.addEventListener('click', function(e) {
                    if (!dropdownMenu.contains(e.target) && !dropdownBtn.contains(e.target)) {
                        dropdownMenu.classList.remove('show');
                    }
                });
            }

            if (supportLink) {
                supportLink.addEventListener('click', function(e) {
                    const targetFooter = document.getElementById('footer') || document.querySelector('footer');
                    if (targetFooter) {
                        e.preventDefault();
                        if (dropdownMenu) dropdownMenu.classList.remove('show');
                        targetFooter.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            }

            window.addEventListener('storage', function(e) {
                if (!e.key) return;
                if (e.key === cartStorageKey) updateHeaderCartBadge();
                if (e.key.startsWith('indofx_user_profile_') || e.key.startsWith('indofx_seller_profile_')) {
                    syncHeaderIdentity();
                }
            });
        });
    </script>
</body>

</html>