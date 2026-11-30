<?php
$isLoggedIn = isset($_SESSION['user_id']);
$userKey    = (string) ($_SESSION['user_id'] ?? $_SESSION['name'] ?? 'default_user');
$userName   = (string) ($_SESSION['name'] ?? $_SESSION['user_name'] ?? 'Pengguna');

$creatorParam = $_GET['name'] ?? $_GET['creator'] ?? null;
$isOwnProfile = isset($_GET['me']) && $_GET['me'] === '1';

if ($creatorParam !== null && trim($creatorParam) !== '') {
    $profileName = trim($creatorParam);
    $profileBio  = 'Game Asset Creator & VFX Artist';
} elseif ($isOwnProfile && $isLoggedIn) {
    $profileName = $userName;
    $profileBio  = !empty($_SESSION['bio']) ? $_SESSION['bio'] : 'Pengembang independen aset visual Unity berkualitas tinggi.';
} else {
    $profileName = $userName ?: 'Arga Studio';
    $profileBio  = !empty($_SESSION['bio']) ? $_SESSION['bio'] : 'Pengembang independen aset visual Unity berkualitas tinggi.';
}

$profileInitials = '';
$nameParts = preg_split('/\s+/', trim($profileName)) ?: [];
foreach (array_slice($nameParts, 0, 2) as $p) {
    $profileInitials .= mb_strtoupper(mb_substr($p, 0, 1));
}
if ($profileInitials === '') {
    $profileInitials = 'AS';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($profileName, ENT_QUOTES, 'UTF-8') ?> - IndoFX</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">

    <style>
        body {
            background-color: var(--ifx-cream-bg, #FAF0E6);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: 'Inter', sans-serif;
        }

        /* 1. KARTU PROFIL PENJUAL SESUAI FIGMA */
        .seller-figma-card {
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(60, 42, 33, 0.08);
            border: 1px solid #ebdcd1;
            margin-bottom: 36px;
        }

        .seller-figma-banner {
            height: 175px;
            background-color: #35211B;
            width: 100%;
        }

        .seller-figma-body {
            padding: 0 36px 32px 36px;
            display: flex;
            align-items: flex-start;
            gap: 28px;
            position: relative;
        }

        .seller-avatar-large {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            border: 5px solid #ffffff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
            margin-top: -65px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.8rem;
            font-weight: 800;
            color: #35211B;
            background-color: #FAF4EF;
        }

        .seller-info-content {
            padding-top: 16px;
            flex-grow: 1;
        }

        .seller-title-row {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 6px;
        }

        .seller-name-heading {
            font-size: 2.1rem;
            font-weight: 800;
            color: #2B1D16;
            margin: 0;
            letter-spacing: -0.5px;
        }

        .badge-verified-figma {
            background-color: #28a745;
            color: #ffffff;
            font-size: 0.74rem;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .seller-bio-text {
            color: #5C4B41;
            font-size: 0.95rem;
            line-height: 1.55;
            margin-bottom: 22px;
            max-width: 720px;
        }

        .seller-social-links {
            display: flex;
            align-items: center;
            gap: 26px;
            flex-wrap: wrap;
        }

        .seller-social-link {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 0.88rem;
            font-weight: 600;
            color: #6C5A50;
            text-decoration: none;
            transition: color 0.15s ease;
        }

        .seller-social-link:hover {
            color: var(--ifx-orange, #ED6B1D);
        }

        .seller-social-link i {
            font-size: 1.15rem;
        }

        /* 2. DAFTAR ASET TOKO FIGMA */
        .catalog-seller-heading {
            font-size: 1.4rem;
            font-weight: 800;
            color: #2B1D16;
            margin-bottom: 20px;
        }

        .catalog-seller-heading span {
            font-weight: 800;
        }

        .card-asset-figma {
            background-color: #ffffff;
            border: 1px solid #ebdcd1;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(60, 42, 33, 0.04);
            display: flex;
            flex-direction: column;
            height: 100%;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .card-asset-figma:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(60, 42, 33, 0.08);
        }

        .card-asset-thumb {
            height: 175px;
            width: 100%;
            background-color: #2b2129;
            overflow: hidden;
        }

        .card-asset-thumb svg,
        .card-asset-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .card-asset-body {
            padding: 12px 14px 14px 14px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex-grow: 1;
        }

        .card-asset-studio {
            font-size: 0.74rem;
            color: #7A685D;
            margin-bottom: 2px;
            display: block;
        }

        .card-asset-title {
            font-size: 0.92rem;
            font-weight: 800;
            color: #2B1D16;
            text-decoration: none;
            display: block;
            margin-bottom: 8px;
            line-height: 1.35;
        }

        .card-asset-title:hover {
            color: var(--ifx-orange, #ED6B1D);
        }

        .card-asset-price {
            font-size: 0.88rem;
            font-weight: 800;
            color: #2B1D16;
        }

        .pipe-badge {
            font-size: 0.65rem;
            font-weight: 700;
            padding: 1.5px 6px;
            border-radius: 3px;
            color: #ffffff;
            display: inline-block;
        }

        .pipe-urp {
            background-color: #c92a2a;
        }

        .pipe-hdrp {
            background-color: #5c3582;
        }

        .pipe-builtin {
            background-color: #0b72b9;
        }

        @media (max-width: 768px) {
            .seller-figma-body {
                flex-direction: column;
                align-items: center;
                text-align: center;
                padding: 0 20px 24px 20px;
            }

            .seller-avatar-large {
                margin-top: -60px;
            }

            .seller-title-row {
                justify-content: center;
            }

            .seller-social-links {
                justify-content: center;
                gap: 16px;
            }
        }
    </style>
</head>

<body>

    <!-- SVG Helper Cadangan -->
    <svg class="d-none">
        <defs>
            <g id="castle-asset-thumb">
                <rect width="400" height="220" fill="#241E24" />
                <ellipse cx="200" cy="120" rx="170" ry="40" fill="#433742" opacity="0.5" />
                <polygon points="100,50 80,190 125,190" fill="#151115" />
                <polygon points="200,35 165,195 235,195" fill="#100D10" />
                <polygon points="300,45 275,190 320,190" fill="#151115" />
                <circle cx="200" cy="85" r="8" fill="#C4B5A5" opacity="0.8" />
            </g>
            <g id="forest-mist-art">
                <rect width="400" height="220" fill="#1E2A28" />
                <ellipse cx="200" cy="130" rx="180" ry="45" fill="#4E6D66" opacity="0.45" />
                <polygon points="70,45 40,200 100,200" fill="#141E1C" />
                <polygon points="150,30 115,210 185,210" fill="#182421" />
                <polygon points="260,25 220,215 300,215" fill="#0E1615" />
                <polygon points="340,40 310,200 370,200" fill="#141E1C" />
                <circle cx="200" cy="100" r="7" fill="#E8F1EF" opacity="0.75" />
            </g>
        </defs>
    </svg>

    <!-- Header Navbar -->
    <nav class="navbar navbar-orange sticky-top">
        <div class="navbar-figma-container">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                    <path d="M12 2L20.66 7V17L12 22L3.34 17V7L12 2Z" fill="#ED6B1D" stroke="#1A1A1A" stroke-width="1.8" stroke-linejoin="round" />
                    <path d="M12 2L20.66 7L12 12L3.34 7L12 2Z" fill="#FDBA74" stroke="#1A1A1A" stroke-width="1.5" stroke-linejoin="round" />
                    <path d="M12 12V22" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L20.66 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L3.34 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 4.5L16.5 7L12 9.5L7.5 7L12 4.5Z" fill="#FED7AA" stroke="#1A1A1A" stroke-width="1" stroke-linejoin="round" />
                </svg>
                <span class="brand-text">IndoFX</span>
            </a>

            <div class="search-box-header d-none d-md-flex align-items-center">
                <i class="bi bi-search search-icon-header"></i>
                <input type="text" class="form-control search-input-header" placeholder="Cari aset...">
            </div>

            <div class="d-flex align-items-center gap-2">
                <?php
                $authPartial = BASE_PATH . '/resources/views/partials/navbar-auth.php';
                if (file_exists($authPartial)) {
                    require $authPartial;
                }
                ?>
            </div>
        </div>
    </nav>

    <!-- Konten Profil Kreator / Pengguna -->
    <main class="py-5 flex-grow-1">
        <div class="container-figma">

            <!-- 1. KARTU BANNER & IDENTITAS KREATOR -->
            <div class="seller-figma-card">
                <div class="seller-figma-banner"></div>

                <div class="seller-figma-body">
                    <div class="seller-avatar-large" id="creatorAvatarText">
                        <?= htmlspecialchars($profileInitials, ENT_QUOTES, 'UTF-8') ?>
                    </div>

                    <div class="seller-info-content">
                        <div class="seller-title-row">
                            <h1 class="seller-name-heading" id="creatorNameText"><?= htmlspecialchars($profileName, ENT_QUOTES, 'UTF-8') ?></h1>
                            <span id="roleBadgeContainer">
                                <span class="badge-verified-figma">
                                    <i class="bi bi-patch-check-fill"></i> Penjual Terverifikasi
                                </span>
                            </span>
                        </div>

                        <p class="seller-bio-text" id="creatorBioText"><?= htmlspecialchars($profileBio, ENT_QUOTES, 'UTF-8') ?></p>

                        <!-- Tautan Sosial Khusus Penjual -->
                        <div class="seller-social-links" id="sellerSocialLinksContainer">
                            <a href="#" id="linkArtStation" target="_blank" class="seller-social-link">
                                <i class="bi bi-palette"></i> <span>ArtStation</span>
                            </a>
                            <a href="#" id="linkGithub" target="_blank" class="seller-social-link">
                                <i class="bi bi-github"></i> <span>Github</span>
                            </a>
                            <a href="#" id="linkEmail" class="seller-social-link">
                                <i class="bi bi-envelope"></i> <span>Kontak E-Mail</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. SEKSI KATALOG: DARI [NAMA KREATOR] -->
            <section class="mb-5">
                <h3 class="catalog-seller-heading" id="sectionCatalogTitle">
                    Dari <span id="sectionStoreName"><?= htmlspecialchars($profileName, ENT_QUOTES, 'UTF-8') ?></span>
                </h3>

                <!-- Wadah Kartu Aset Dinamis -->
                <div class="row g-3" id="assetsDisplayContainer"></div>
            </section>

        </div>
    </main>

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
        function escapeHtml(text) {
            return String(text === null || text === undefined ? '' : text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function computeInitials(name) {
            const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
            let out = '';
            parts.slice(0, 2).forEach(p => out += p.charAt(0).toUpperCase());
            return out || 'AS';
        }

        function formatPriceLabel(rawPrice) {
            if (typeof rawPrice === 'number') {
                return rawPrice <= 0 ? 'Gratis' : ('Rp' + rawPrice.toLocaleString('id-ID'));
            }
            const str = String(rawPrice || '').trim();
            if (!str || str.toLowerCase() === 'gratis') return 'Gratis';
            const digits = str.replace(/[^0-9]/g, '');
            const num = digits ? parseInt(digits, 10) : 0;
            return num <= 0 ? 'Gratis' : ('Rp' + num.toLocaleString('id-ID'));
        }

        function resolveNumericPrice(rawPrice) {
            if (typeof rawPrice === 'number') return rawPrice;
            const digits = String(rawPrice || '').replace(/[^0-9]/g, '');
            return digits ? parseInt(digits, 10) : 0;
        }

        function renderThumbHtml(asset) {
            const img = asset.image || (Array.isArray(asset.images) && asset.images[0]) || '';
            if (typeof img === 'string' && (img.includes('/') || img.startsWith('data:'))) {
                return `<img src="${escapeHtml(img)}" alt="${escapeHtml(asset.title || 'Aset IndoFX')}" loading="lazy">`;
            }
            const isShaderOrForest = (asset.art === 'forest' || asset.art === 'forest-mist-art' ||
                String(asset.category || '').toLowerCase().includes('shader'));
            const artId = isShaderOrForest ? 'forest-mist-art' : 'castle-asset-thumb';
            return `<svg viewBox="0 0 400 220" preserveAspectRatio="xMidYMid slice"><use href="#${artId}" /></svg>`;
        }

        document.addEventListener('DOMContentLoaded', function() {
            const userKey = <?= json_encode($userKey, JSON_UNESCAPED_UNICODE) ?>;
            const currentUserName = <?= json_encode($userName, JSON_UNESCAPED_UNICODE) ?>;
            const creatorParam = <?= json_encode($creatorParam, JSON_UNESCAPED_UNICODE) ?>;
            const isOwnProfile = <?= $isOwnProfile ? 'true' : 'false' ?>;
            const initialProfileName = <?= json_encode($profileName, JSON_UNESCAPED_UNICODE) ?>;

            const container = document.getElementById('assetsDisplayContainer');
            const socialLinks = document.getElementById('sellerSocialLinksContainer');
            const badgeContainer = document.getElementById('roleBadgeContainer');
            const titleHeading = document.getElementById('sectionCatalogTitle');
            const storeNameSpan = document.getElementById('sectionStoreName');

            const hasExplicitCreatorParam = Boolean(creatorParam && String(creatorParam).trim() !== '');

            // Cek profil penjual milik akun yang sedang login (jika membuka ?me=1)
            let ownSellerProfile = null;
            if (userKey) {
                const rawOwn = localStorage.getItem('indofx_seller_profile_' + userKey);
                if (rawOwn) {
                    try {
                        const parsed = JSON.parse(rawOwn);
                        if (parsed && (parsed.is_seller === true || parsed.status === 'approved')) {
                            ownSellerProfile = parsed;
                        }
                    } catch (e) {}
                }
            }

            // Tentukan apakah halaman menampilkan Profil Publik Kreator atau Profil Pembeli Pribadi
            const showCreatorStorefront = hasExplicitCreatorParam || Boolean(ownSellerProfile) || !isOwnProfile;

            if (showCreatorStorefront) {
                const targetCreatorName = hasExplicitCreatorParam
                    ? String(creatorParam).trim()
                    : ((ownSellerProfile && ownSellerProfile.store_name) || initialProfileName || currentUserName);

                const normTarget = targetCreatorName.toLowerCase();

                // Cari detail profil toko kreator dari seluruh penyimpanan lokal
                let matchedProfile = ownSellerProfile &&
                    String(ownSellerProfile.store_name || '').toLowerCase() === normTarget
                    ? ownSellerProfile
                    : null;

                if (!matchedProfile) {
                    Object.keys(localStorage).forEach(k => {
                        if (k.startsWith('indofx_seller_profile_')) {
                            try {
                                const p = JSON.parse(localStorage.getItem(k)) || {};
                                const candidates = [p.store_name, p.owner_name, p.name]
                                    .map(v => String(v || '').trim().toLowerCase())
                                    .filter(Boolean);
                                if (candidates.includes(normTarget)) {
                                    matchedProfile = p;
                                }
                            } catch (e) {}
                        }
                    });
                }

                // Cek juga data pendaftaran penjual dari antrean admin
                let matchedRequest = null;
                try {
                    const reqs = JSON.parse(localStorage.getItem('indofx_seller_requests')) || [];
                    matchedRequest = reqs.find(r => {
                        const cands = [r.store_name, r.name, r.full_name]
                            .map(v => String(v || '').trim().toLowerCase())
                            .filter(Boolean);
                        return cands.includes(normTarget);
                    }) || null;
                } catch (e) {}

                const displayStoreName = (matchedProfile && matchedProfile.store_name)
                    ? matchedProfile.store_name
                    : targetCreatorName;

                const displayBio = (matchedProfile && matchedProfile.bio)
                    ? matchedProfile.bio
                    : ((matchedRequest && matchedRequest.reason)
                        ? matchedRequest.reason
                        : 'Pengembang aset visual & VFX untuk Unity Engine di IndoFX Marketplace.');

                document.title = displayStoreName + ' - IndoFX';
                document.getElementById('creatorNameText').innerText = displayStoreName;
                document.getElementById('creatorAvatarText').innerText = computeInitials(displayStoreName);
                document.getElementById('creatorBioText').innerText = displayBio;
                if (storeNameSpan) storeNameSpan.innerText = displayStoreName;

                badgeContainer.innerHTML = `
                    <span class="badge-verified-figma">
                        <i class="bi bi-patch-check-fill"></i> Penjual Terverifikasi
                    </span>
                `;

                // Tautan portofolio & kontak kreator
                socialLinks.style.display = 'flex';
                const linkArtStation = document.getElementById('linkArtStation');
                const linkGithub = document.getElementById('linkGithub');
                const linkEmail = document.getElementById('linkEmail');

                const artUrl = (matchedProfile && matchedProfile.portfolio_url) ||
                    (matchedRequest && matchedRequest.portfolio && matchedRequest.portfolio !== '-' ? matchedRequest.portfolio : '');
                const gitUrl = (matchedProfile && matchedProfile.website_url) || '';
                const emailAddr = (matchedProfile && (matchedProfile.contact_email || matchedProfile.email)) ||
                    (matchedRequest && matchedRequest.email) || '';

                if (linkArtStation) {
                    if (artUrl) {
                        linkArtStation.href = artUrl.startsWith('http') ? artUrl : ('https://' + artUrl);
                        linkArtStation.style.display = 'inline-flex';
                    } else {
                        linkArtStation.style.display = 'none';
                    }
                }
                if (linkGithub) {
                    if (gitUrl) {
                        linkGithub.href = gitUrl.startsWith('http') ? gitUrl : ('https://' + gitUrl);
                        linkGithub.style.display = 'inline-flex';
                    } else {
                        linkGithub.style.display = 'none';
                    }
                }
                if (linkEmail) {
                    if (emailAddr) {
                        linkEmail.href = 'mailto:' + emailAddr;
                        linkEmail.style.display = 'inline-flex';
                    } else {
                        linkEmail.style.display = 'none';
                    }
                }

                // Kumpulkan aset milik kreator ini dari seluruh sumber data
                const creatorNormSet = new Set(
                    [
                        displayStoreName,
                        targetCreatorName,
                        matchedProfile && matchedProfile.owner_name,
                        matchedRequest && matchedRequest.name,
                        matchedRequest && matchedRequest.full_name
                    ]
                        .map(v => String(v || '').trim().toLowerCase())
                        .filter(Boolean)
                );

                function belongsToCreator(item) {
                    if (!item) return false;
                    const fields = [item.creator, item.seller, item.seller_name, item.studio]
                        .map(v => String(v || '').trim().toLowerCase())
                        .filter(Boolean);
                    return fields.some(f => creatorNormSet.has(f));
                }

                function renderCreatorAssetsGrid(rawList) {
                    const dedupMap = new Map();

                    rawList.forEach(item => {
                        if (!belongsToCreator(item)) return;
                        const statusStr = String(item.status || 'Published').toLowerCase();
                        const isApproved = statusStr === 'published' || statusStr === 'disetujui' || !item.status;
                        if (!isApproved && !isOwnProfile) return;

                        const key = String(item.title || item.id || '').trim().toLowerCase();
                        if (!key) return;

                        const existing = dedupMap.get(key);
                        const itemImg = item.image || (Array.isArray(item.images) && item.images[0]) || '';
                        const existingImg = existing ? (existing.image || (Array.isArray(existing.images) && existing.images[0]) || '') : '';

                        if (!existing || (itemImg && !existingImg)) {
                            dedupMap.set(key, Object.assign({}, existing || {}, item, {
                                image: itemImg || existingImg
                            }));
                        }
                    });

                    const creatorAssets = Array.from(dedupMap.values());

                    if (creatorAssets.length === 0) {
                        container.innerHTML = `
                            <div class="col-12">
                                <div class="card border rounded-3 text-center p-5 bg-white shadow-sm" style="border-color: #ebdcd1 !important;">
                                    <i class="bi bi-shop fs-1 text-secondary mb-2"></i>
                                    <h5 class="fw-bold text-dark mb-1">Belum Ada Aset dari ${escapeHtml(displayStoreName)}</h5>
                                    <p class="text-muted small mb-0">Kreator ini belum memiliki aset terpublikasi di katalog IndoFX.</p>
                                </div>
                            </div>
                        `;
                        return;
                    }

                    container.innerHTML = creatorAssets.map(asset => {
                        const title = asset.title || 'Aset Game';
                        const category = asset.category || 'VFX Partikel';
                        const pipes = Array.isArray(asset.pipelines) && asset.pipelines.length > 0
                            ? asset.pipelines
                            : [asset.pipeline || asset.render_pipeline || 'URP'];
                        const primaryPipe = pipes[0] || 'URP';
                        const numericPrice = resolveNumericPrice(asset.price_num !== undefined ? asset.price_num : asset.price);

                        const pipesHtml = pipes.map(p => {
                            const pLow = String(p).toLowerCase();
                            let cls = 'pipe-urp';
                            if (pLow.includes('hdrp')) cls = 'pipe-hdrp';
                            if (pLow.includes('built')) cls = 'pipe-builtin';
                            return `<span class="pipe-badge ${cls} me-1">${escapeHtml(p)}</span>`;
                        }).join('');

                        const detailUrl = `/asset/detail?id=${encodeURIComponent(asset.id || '')}` +
                            `&title=${encodeURIComponent(title)}` +
                            `&category=${encodeURIComponent(category)}` +
                            `&creator=${encodeURIComponent(displayStoreName)}` +
                            `&price=${encodeURIComponent(numericPrice)}` +
                            `&pipeline=${encodeURIComponent(pipes.join(', '))}`;

                        return `
                            <div class="col-12 col-sm-6 col-md-3">
                                <div class="card-asset-figma">
                                    <a href="${detailUrl}" class="card-asset-thumb d-block">
                                        ${renderThumbHtml(asset)}
                                    </a>
                                    <div class="card-asset-body">
                                        <div>
                                            <span class="card-asset-studio">${escapeHtml(displayStoreName)}</span>
                                            <a href="${detailUrl}" class="card-asset-title text-truncate" title="${escapeHtml(title)}">${escapeHtml(title)}</a>
                                            <div class="d-flex flex-wrap gap-1 mb-2">
                                                ${pipesHtml}
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-1">
                                            <span class="card-asset-price">${formatPriceLabel(numericPrice)}</span>
                                            <a href="${detailUrl}" class="text-muted text-decoration-none" title="Lihat Detail">
                                                <i class="bi bi-arrow-up-right-square"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                    }).join('');
                }

                // Gabungkan dari localStorage terlebih dahulu, lalu lengkapi dengan assets.json
                let collected = [];
                try {
                    const pub = JSON.parse(localStorage.getItem('indofx_public_catalog')) || [];
                    collected = collected.concat(pub);
                } catch (e) {}

                try {
                    const queue = JSON.parse(localStorage.getItem('indofx_moderation_queue')) || [];
                    collected = collected.concat(queue);
                } catch (e) {}

                Object.keys(localStorage).forEach(k => {
                    if (k.startsWith('indofx_seller_assets_')) {
                        try {
                            const sList = JSON.parse(localStorage.getItem(k)) || [];
                            collected = collected.concat(sList);
                        } catch (e) {}
                    }
                });

                renderCreatorAssetsGrid(collected);

                fetch('/assets/data/assets.json')
                    .then(res => res.ok ? res.json() : null)
                    .then(payload => {
                        if (payload && Array.isArray(payload.data)) {
                            renderCreatorAssetsGrid(collected.concat(payload.data));
                        }
                    })
                    .catch(() => {});

            } else {
                // KONDISI 2: PROFIL PRIBADI PEMBELI BIASA (?me=1)
                socialLinks.style.display = 'none';
                badgeContainer.innerHTML = `<span class="badge bg-light text-secondary border px-2 py-1" style="font-size: 0.72rem;">Member Pembeli</span>`;
                titleHeading.innerHTML = `Aset Dimiliki (<span id="buyerAssetCount">0</span>)`;

                let ownedAssets = [];
                if (userKey) {
                    try {
                        ownedAssets = JSON.parse(localStorage.getItem('indofx_library_' + userKey)) || [];
                    } catch (e) {
                        ownedAssets = [];
                    }
                }

                // Bangun indeks gambar asli untuk melengkapi item library
                const imageMap = new Map();
                try {
                    const pub = JSON.parse(localStorage.getItem('indofx_public_catalog')) || [];
                    pub.forEach(p => {
                        const img = p.image || (Array.isArray(p.images) && p.images[0]) || '';
                        if (img) {
                            if (p.id) imageMap.set(String(p.id).toLowerCase(), img);
                            if (p.title) imageMap.set(String(p.title).toLowerCase().trim(), img);
                        }
                    });
                } catch (e) {}

                const buyerCount = document.getElementById('buyerAssetCount');
                if (buyerCount) buyerCount.innerText = ownedAssets.length;

                if (ownedAssets.length === 0) {
                    container.innerHTML = `
                        <div class="col-12">
                            <div class="card border rounded-3 text-center p-5 bg-white shadow-sm" style="border-color: #ebdcd1 !important;">
                                <i class="bi bi-box-seam text-secondary fs-1 mb-2"></i>
                                <h5 class="fw-bold text-dark mb-1">Belum Ada Aset Dimiliki</h5>
                                <p class="text-muted small mb-3">Aset yang Anda beli atau klaim gratis akan tersimpan di Library Anda.</p>
                                <div><a href="/catalog/explore" class="btn btn-hero-orange px-4 py-2">Jelajahi Katalog</a></div>
                            </div>
                        </div>
                    `;
                    return;
                }

                container.innerHTML = ownedAssets.map(asset => {
                    const title = asset.title || 'Game Asset Pack';
                    const studio = asset.creator || 'Studio Kreator';
                    const resolvedImg = asset.image ||
                        imageMap.get(String(asset.id || '').toLowerCase()) ||
                        imageMap.get(String(title).toLowerCase().trim()) || '';
                    const enriched = Object.assign({}, asset, { image: resolvedImg });
                    const detailUrl = `/asset/detail?id=${encodeURIComponent(asset.id || '1')}&title=${encodeURIComponent(title)}`;

                    return `
                        <div class="col-12 col-sm-6 col-md-3">
                            <div class="card-asset-figma">
                                <a href="${detailUrl}" class="card-asset-thumb d-block">
                                    ${renderThumbHtml(enriched)}
                                </a>
                                <div class="card-asset-body">
                                    <div>
                                        <span class="card-asset-studio">${escapeHtml(studio)}</span>
                                        <a href="${detailUrl}" class="card-asset-title text-truncate" title="${escapeHtml(title)}">${escapeHtml(title)}</a>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-2">
                                        <span class="small fw-bold text-success">
                                            <i class="bi bi-check-circle-fill me-1"></i>Dimiliki
                                        </span>
                                        <a href="/library" class="text-decoration-none text-muted small fw-bold">
                                            Unduh <i class="bi bi-download ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            }
        });
    </script>
</body>

</html>