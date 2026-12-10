<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

$canReview = isset($canReview)
    ? (bool) $canReview
    : (strtolower((string) ($_SESSION['role'] ?? '')) === 'buyer');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Saya - IndoFX</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">

    <style>
        body {
            background-color: var(--indofx-cream-bg, #FAF0E6);
            font-family: 'Inter', sans-serif;
            color: #3C2A21;
        }

        .library-title {
            font-size: 1.85rem;
            font-weight: 800;
            color: #1A1A1A;
            line-height: 1.2;
        }

        .library-sub {
            font-size: 0.88rem;
            color: #7A685D;
        }

        .filter-tab-btn {
            background: transparent;
            border: none;
            padding: 4px 2px;
            font-size: 0.88rem;
            font-weight: 500;
            color: #7A685D;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: all 0.15s ease;
        }

        .filter-tab-btn.active {
            color: #1A1A1A;
            font-weight: 800;
            border-bottom-color: #1A1A1A;
        }

        .empty-library-card {
            background-color: #ffffff;
            border: 1.5px dashed #8C7B70;
            border-radius: 10px;
            min-height: 360px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 40px 20px;
        }

        .empty-library-card a.empty-inline-link {
            color: #1A1A1A;
            font-weight: 800;
            text-decoration: none;
        }

        .empty-library-card a.empty-inline-link:hover {
            color: #ED6B1D;
            text-decoration: underline;
        }

        .library-item-card {
            background-color: #ffffff;
            border: 1.2px solid #D9C8BC;
            border-radius: 8px;
            padding: 12px 18px 12px 14px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 3px 10px rgba(60, 42, 33, 0.04);
            margin-bottom: 12px;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .library-item-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(60, 42, 33, 0.09);
        }

        .library-item-thumb {
            width: 175px;
            height: 98px;
            flex-shrink: 0;
            border-radius: 6px;
            overflow: hidden;
            background-color: #241E24;
        }

        .library-item-thumb img,
        .library-item-thumb svg {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .library-item-content {
            flex-grow: 1;
            min-width: 0;
        }

        .status-badge-paid {
            color: #16A34A;
            font-size: 0.75rem;
            font-weight: 800;
            letter-spacing: 0.4px;
        }

        .status-badge-free {
            color: #0D6EFD;
            font-size: 0.75rem;
            font-weight: 800;
            letter-spacing: 0.4px;
        }

        .library-asset-heading {
            font-size: 1.12rem;
            font-weight: 800;
            color: #1A1A1A;
            margin: 0;
        }

        .badge-tag-custom {
            display: inline-block;
            font-size: 0.62rem;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 4px;
            color: #ffffff;
            line-height: 1.2;
        }

        .badge-hdrp { background-color: #4f378b; }
        .badge-urp { background-color: #a3161c; }
        .badge-builtin { background-color: #0088ff; }

        .btn-action-review {
            background-color: #0B72B9;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            font-size: 0.82rem;
            font-weight: 700;
            padding: 8px 18px;
            white-space: nowrap;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .btn-action-review:hover {
            background-color: #095C96;
        }

        .btn-already-reviewed {
            background-color: #ffffff;
            color: #9C8F86;
            border: 1px solid #D9C8BC;
            border-radius: 6px;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 8px 16px;
            white-space: nowrap;
            cursor: not-allowed;
        }

        /* Modal Ulasan Sesuai Figma */
        .modal-review-figma .modal-content {
            border-radius: 12px;
            border: 1px solid #E5DDD5;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.14);
            overflow: hidden;
        }

        .modal-review-figma .modal-header {
            padding: 18px 24px;
            border-bottom: 1px solid #EFE4DC;
        }

        .modal-review-figma .modal-title {
            font-size: 1.2rem;
            font-weight: 800;
            color: #1A1A1A;
        }

        .modal-review-figma .modal-body {
            padding: 22px 24px;
        }

        .modal-review-figma .modal-footer {
            padding: 14px 24px;
            border-top: 1px solid #EFE4DC;
            gap: 10px;
        }

        .form-label-figma {
            display: block;
            font-size: 0.84rem;
            font-weight: 700;
            color: #1A1A1A;
            margin-bottom: 6px;
        }

        .interactive-stars-box {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 8px 0;
        }

        .interactive-stars-box i {
            font-size: 1.85rem;
            cursor: pointer;
            color: #1A1A1A;
            transition: transform 0.12s ease, color 0.12s ease;
        }

        .interactive-stars-box i.bi-star-fill {
            color: #ED6B1D;
        }

        .interactive-stars-box i:hover {
            transform: scale(1.12);
        }

        .input-review-figma {
            border: 1px solid #D9C8BC;
            border-radius: 8px;
            font-size: 0.88rem;
            padding: 10px 14px;
        }

        .input-review-figma:focus {
            border-color: #ED6B1D;
            box-shadow: 0 0 0 3px rgba(237, 107, 29, 0.14);
        }

        .btn-modal-cancel {
            background-color: #ffffff;
            color: #1A1A1A;
            border: 1px solid #D9C8BC;
            border-radius: 6px;
            font-size: 0.86rem;
            font-weight: 700;
            padding: 8px 20px;
            cursor: pointer;
        }

        .btn-modal-upload {
            background-color: #ED6B1D;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            font-size: 0.86rem;
            font-weight: 700;
            padding: 8px 24px;
            cursor: pointer;
        }

        .btn-modal-upload:hover:not(:disabled) {
            background-color: #D85A0E;
        }

        .review-success-message {
            text-align: center;
            font-size: 1.25rem;
            font-weight: 800;
            color: #1A1A1A;
            padding: 36px 12px;
            margin: 0;
        }

        @media (max-width: 767.98px) {
            .library-title {
                font-size: 1.5rem;
            }

            .filter-nav-tabs {
                width: 100%;
                border-bottom: 1px solid #e6d5c9;
                padding-bottom: 6px;
            }

            .library-item-card {
                flex-direction: column !important;
                align-items: stretch !important;
                padding: 14px !important;
                gap: 12px !important;
            }

            .library-item-thumb {
                width: 100% !important;
                height: 165px !important;
            }

            .library-item-content {
                width: 100% !important;
            }

            .library-actions-wrap {
                width: 100% !important;
                display: flex !important;
                justify-content: flex-end !important;
                gap: 8px !important;
                padding-top: 10px;
                border-top: 1px solid #f0e6df;
            }

            .library-actions-wrap button {
                flex: 1 1 auto;
                text-align: center;
                justify-content: center;
            }
        }
    </style>
</head>

<body class="d-flex flex-column min-vh-100">

    <svg class="d-none">
        <defs>
            <g id="lib-art-castle">
                <rect width="175" height="98" fill="#241E24" />
                <ellipse cx="87" cy="55" rx="75" ry="25" fill="#433742" opacity="0.5" />
                <polygon points="45,25 35,90 55,90" fill="#151115" />
                <polygon points="87,15 72,95 102,95" fill="#100D10" />
                <polygon points="130,22 120,90 140,90" fill="#151115" />
            </g>
        </defs>
    </svg>

    <!-- Header Navbar -->
    <nav class="navbar navbar-orange sticky-top">
        <div class="container-figma d-flex justify-content-between align-items-center w-100">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                    <path d="M12 2L20.66 7V17L12 22L3.34 17V7L12 2Z" fill="#ED6B1D" stroke="#1A1A1A" stroke-width="1.8" stroke-linejoin="round" />
                    <path d="M12 2L20.66 7L12 12L3.34 7L12 2Z" fill="#FDBA74" stroke="#1A1A1A" stroke-width="1.5" stroke-linejoin="round" />
                    <path d="M12 12V22" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L20.66 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L3.34 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 4.5L16.5 7L12 9.5L7.5 7L12 4.5Z" fill="#FED7AA" stroke="#1A1A1A" stroke-width="1" stroke-linejoin="round" />
                </svg>
                <span class="brand-text text-white fw-bold">IndoFX</span>
            </a>

            <div class="d-flex align-items-center gap-3">
                <?php
                $authPartial = BASE_PATH . '/resources/views/partials/navbar-auth.php';
                if (file_exists($authPartial)) {
                    require $authPartial;
                }
                ?>
            </div>
        </div>
    </nav>

    <!-- Konten Utama Library -->
    <main class="flex-grow-1 py-5">
        <div class="container-figma">
            <div class="d-flex justify-content-between align-items-sm-end align-items-start mb-4 flex-wrap gap-2">
                <div>
                    <h1 class="library-title mb-1">Library Saya</h1>
                    <p class="library-sub mb-0">Semua aset visual Unity yang telah Anda peroleh</p>
                </div>

                <div class="filter-nav-tabs d-flex align-items-center gap-3">
                    <button type="button" class="filter-tab-btn active" onclick="setFilter('semua', this)">Semua</button>
                    <button type="button" class="filter-tab-btn" onclick="setFilter('berbayar', this)">Berbayar</button>
                    <button type="button" class="filter-tab-btn" onclick="setFilter('gratis', this)">Gratis</button>
                </div>
            </div>

            <?php if (!empty($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger py-2 small mb-3">
                    <?= htmlspecialchars((string) $_SESSION['error_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['error_msg']); ?>
            <?php endif; ?>

            <div id="libraryContainer"></div>
            <nav id="libraryMobilePaging" class="d-none d-md-none align-items-center justify-content-between gap-2 mt-3"
                aria-label="Halaman Library">
                <button type="button" id="libraryPrev" class="btn btn-outline-dark py-2">Kembali</button>
                <span id="libraryPageInfo" class="small text-center" aria-live="polite"></span>
                <button type="button" id="libraryNext" class="btn btn-outline-dark py-2">Berikutnya</button>
            </nav>
        </div>
    </main>

    <!-- Footer Resmi IndoFX -->
    <?php
    $footerPartial = BASE_PATH . '/resources/views/partials/footer.php';
    if (file_exists($footerPartial)) {
        require $footerPartial;
    } else {
    ?>
        <footer class="footer-main mt-auto">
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
    <?php } ?>

    <?php if ($canReview): ?>
        <!-- Modal Ulasan Sesuai Figma -->
        <div class="modal fade modal-review-figma" id="reviewModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Ceritakan Pengalamanmu!</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div id="reviewFormView">
                        <div class="modal-body">
                            <input type="hidden" id="reviewAssetId">

                            <div class="mb-3">
                                <label class="form-label-figma">Rating (1-5)</label>
                                <div class="interactive-stars-box" id="starRatingGroup">
                                    <i class="bi bi-star" data-rating="1" onclick="selectStar(1)" onmouseover="hoverStar(1)" onmouseleave="resetStarHover()"></i>
                                    <i class="bi bi-star" data-rating="2" onclick="selectStar(2)" onmouseover="hoverStar(2)" onmouseleave="resetStarHover()"></i>
                                    <i class="bi bi-star" data-rating="3" onclick="selectStar(3)" onmouseover="hoverStar(3)" onmouseleave="resetStarHover()"></i>
                                    <i class="bi bi-star" data-rating="4" onclick="selectStar(4)" onmouseover="hoverStar(4)" onmouseleave="resetStarHover()"></i>
                                    <i class="bi bi-star" data-rating="5" onclick="selectStar(5)" onmouseover="hoverStar(5)" onmouseleave="resetStarHover()"></i>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label-figma" for="reviewTitleInput">Judul Ulasan</label>
                                <input type="text" class="form-control input-review-figma" id="reviewTitleInput" maxlength="150" placeholder="Contoh: Mudah dipelajari untuk prototipe">
                            </div>

                            <div class="mb-1">
                                <label class="form-label-figma" for="reviewCommentInput">Feedback</label>
                                <textarea class="form-control input-review-figma" id="reviewCommentInput" rows="4" maxlength="2000" placeholder="Ceritakan pengalamanmu selama menggunakan aset ini..."></textarea>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn-modal-upload" id="btnSubmitReview" onclick="submitUserReview()">Upload Ulasan</button>
                        </div>
                    </div>

                    <div id="reviewSuccessView" class="d-none">
                        <div class="modal-body">
                            <h4 class="review-success-message">Terima kasih atas ulasan Anda!</h4>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const libraryItemsFromDB = <?= json_encode($libraryItems ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
        const canUserReview = <?= $canReview ? 'true' : 'false' ?>;

        let currentFilter = 'semua';
        const mobileLibrary = matchMedia('(max-width: 767.98px)');
        const libraryPageSize = 10;
        let libraryPage = 1;
        let currentSelectedRating = 5;
        let reviewModalInstance = null;

        function escapeHtml(text) {
            return String(text === null || text === undefined ? '' : text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function openAssetDetail(assetId) {
            window.location.href = '/library/detail?id=' + encodeURIComponent(assetId);
        }

        function renderLibrary() {
            const container = document.getElementById('libraryContainer');
            if (!container) return;

            const items = Array.isArray(libraryItemsFromDB) ? libraryItemsFromDB : [];
            let filtered = items;

            if (currentFilter === 'berbayar') {
                filtered = items.filter(i => String(i.type || 'Berbayar').toLowerCase() !== 'gratis');
            } else if (currentFilter === 'gratis') {
                filtered = items.filter(i => String(i.type || '').toLowerCase() === 'gratis');
            }

            const paging = document.getElementById('libraryMobilePaging');
            const totalPages = Math.max(1, Math.ceil(filtered.length / libraryPageSize));
            libraryPage = Math.min(libraryPage, totalPages);
            const showPaging = mobileLibrary.matches && totalPages > 1;
            paging.classList.toggle('d-none', !showPaging);
            paging.classList.toggle('d-flex', showPaging);
            document.getElementById('libraryPrev').disabled = libraryPage <= 1;
            document.getElementById('libraryNext').disabled = libraryPage >= totalPages;
            document.getElementById('libraryPageInfo').textContent = `Halaman ${libraryPage} dari ${totalPages}`;

            if (filtered.length === 0) {
                container.innerHTML = `
                    <div class="empty-library-card">
                        <i class="bi bi-exclamation-circle fs-1 text-dark mb-2"></i>
                        <h5 class="fw-bold mb-1" style="color: #1A1A1A;">Belum ada aset</h5>
                        <p class="text-muted small mb-0">
                            Tambah aset dari <a href="/" class="empty-inline-link">beranda</a> atau <a href="/catalog/explore" class="empty-inline-link">katalog</a>
                        </p>
                    </div>
                `;
                return;
            }

            const offset = (libraryPage - 1) * libraryPageSize;
            const visibleItems = mobileLibrary.matches ? filtered.slice(offset, offset + libraryPageSize) : filtered;
            container.innerHTML = visibleItems.map(item => {
                const assetId = parseInt(item.id, 10) || 0;
                const safeTitle = escapeHtml(item.title || 'Aset IndoFX');
                const safeCreator = escapeHtml(item.creator || 'Kreator IndoFX');
                const safeDate = escapeHtml(item.date || '-');
                const isFree = String(item.type || '').toLowerCase() === 'gratis';
                const statusBadgeCls = isFree ? 'status-badge-free' : 'status-badge-paid';
                const statusText = escapeHtml(item.source_text || (isFree ? 'GRATIS' : 'DIBELI'));

                const pipelines = Array.isArray(item.pipelines) && item.pipelines.length > 0 ? item.pipelines : ['URP'];
                const badgesHtml = pipelines.map(p => {
                    const lower = String(p).toLowerCase();
                    let cls = 'badge-urp';
                    if (lower.includes('hdrp')) cls = 'badge-hdrp';
                    if (lower.includes('built')) cls = 'badge-builtin';
                    return `<span class="badge-tag-custom ${cls}">${escapeHtml(p)}</span>`;
                }).join(' ');

                const safeThumb = item.thumbnail ? escapeHtml(item.thumbnail) : '';
                const thumbHtml = safeThumb
                    ? `<img src="${safeThumb}" alt="${safeTitle}" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"><svg style="display:none;" viewBox="0 0 175 98"><use href="#lib-art-castle" /></svg>`
                    : `<svg viewBox="0 0 175 98"><use href="#lib-art-castle" /></svg>`;

                let actionButtonHtml = '';
                if (canUserReview) {
                    actionButtonHtml = item.is_reviewed
                        ? `<button type="button" class="btn-already-reviewed" disabled onclick="event.stopPropagation()">Sudah Diulas</button>`
                        : `<button type="button" class="btn-action-review" onclick="event.stopPropagation(); openReviewModal(${assetId})">Beri Ulasan</button>`;
                }

                return `
                    <div class="library-item-card" onclick="openAssetDetail(${assetId})" title="Klik untuk membuka detail dan unduh aset">
                        <div class="library-item-thumb">${thumbHtml}</div>
                        <div class="library-item-content">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="${statusBadgeCls}">${statusText}</span>
                                <span class="text-muted small">Perolehan: ${safeDate}</span>
                            </div>
                            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                <h5 class="library-asset-heading">${safeTitle}</h5>
                                <div class="d-flex flex-wrap gap-1">${badgesHtml}</div>
                            </div>
                            <p class="text-muted small m-0">Oleh ${safeCreator}</p>
                        </div>
                        ${actionButtonHtml ? `<div class="library-actions-wrap">${actionButtonHtml}</div>` : ''}
                    </div>
                `;
            }).join('');
        }

        function setFilter(filterType, el) {
            currentFilter = filterType;
            libraryPage = 1;
            document.querySelectorAll('.filter-tab-btn').forEach(btn => btn.classList.remove('active'));
            if (el) el.classList.add('active');
            renderLibrary();
        }

        function updateStarUI(rating) {
            document.querySelectorAll('#starRatingGroup i').forEach((star, index) => {
                star.className = index < rating ? 'bi bi-star-fill' : 'bi bi-star';
            });
        }

        function selectStar(rating) {
            currentSelectedRating = rating;
            updateStarUI(rating);
        }

        function hoverStar(rating) {
            updateStarUI(rating);
        }

        function resetStarHover() {
            updateStarUI(currentSelectedRating);
        }

        function openReviewModal(assetId) {
            if (!canUserReview) return;

            const target = libraryItemsFromDB.find(i => Number(i.id) === Number(assetId));
            if (target && target.is_reviewed) {
                alert('Anda sudah pernah memberikan ulasan untuk aset ini.');
                return;
            }

            document.getElementById('reviewAssetId').value = String(assetId);
            document.getElementById('reviewTitleInput').value = '';
            document.getElementById('reviewCommentInput').value = '';

            document.getElementById('reviewFormView').classList.remove('d-none');
            document.getElementById('reviewSuccessView').classList.add('d-none');

            selectStar(5);

            const modalEl = document.getElementById('reviewModal');
            if (!reviewModalInstance) {
                reviewModalInstance = new bootstrap.Modal(modalEl);
            }
            reviewModalInstance.show();
        }

        function submitUserReview() {
            const assetId = parseInt(document.getElementById('reviewAssetId').value, 10) || 0;
            const title   = document.getElementById('reviewTitleInput').value.trim();
            const comment = document.getElementById('reviewCommentInput').value.trim();
            const btn     = document.getElementById('btnSubmitReview');

            if (!comment) {
                alert('Silakan tuliskan feedback pengalaman Anda.');
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Menyimpan...';

            fetch('/api/reviews/add', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    asset_id: assetId,
                    rating: currentSelectedRating,
                    title: title,
                    comment: comment
                })
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.textContent = 'Upload Ulasan';

                if (data.success) {
                    const target = libraryItemsFromDB.find(i => Number(i.id) === assetId);
                    if (target) target.is_reviewed = true;

                    document.getElementById('reviewFormView').classList.add('d-none');
                    document.getElementById('reviewSuccessView').classList.remove('d-none');
                    renderLibrary();
                } else {
                    alert(data.message || 'Gagal menyimpan ulasan.');
                }
            })
            .catch(() => {
                btn.disabled = false;
                btn.textContent = 'Upload Ulasan';
                alert('Terjadi kesalahan jaringan.');
            });
        }

        function changeLibraryPage(delta) {
            libraryPage += delta;
            renderLibrary();
            document.getElementById('libraryContainer').scrollIntoView({block: 'start'});
        }

        document.getElementById('libraryPrev').addEventListener('click', () => changeLibraryPage(-1));
        document.getElementById('libraryNext').addEventListener('click', () => changeLibraryPage(1));
        mobileLibrary.addEventListener('change', () => {
            libraryPage = 1;
            renderLibrary();
        });
        document.addEventListener('DOMContentLoaded', renderLibrary);
    </script>
</body>

</html>