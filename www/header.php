<?php
// header.php
$header_config         = json_decode(@file_get_contents('config.json'), true);
$header_club_court     = $header_config['club']['nom_court'] ?? '';
$header_saison         = $saison_active ?? $saison_demandee ?? ($header_config['saison_par_defaut'] ?? '2026_2027');
$header_current_compet = $compet_slug ?? null;
$header_current_titre  = $titre ?? null;

// Calcul dynamique des URLs d'abonnement calendrier (.ics) si on est sur une catégorie
$header_has_ics = !empty($header_current_compet);
if ($header_has_ics) {
    $scheme          = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $host            = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base_url        = preg_replace('#^https?://#', '', $scheme . '://' . $host);
    $ics_http_url    = $scheme . '://' . $host . '/ics.php?compet=' . urlencode($header_current_compet) . '&saison=' . urlencode($header_saison);
    $ics_webcal_url  = 'webcal://' . $base_url . '/ics.php?compet=' . urlencode($header_current_compet) . '&saison=' . urlencode($header_saison);
    $google_sub_url  = "https://www.google.com/calendar/render?cid=" . urlencode($ics_http_url);
}
?>

<header class="app-header">
    <div class="app-header-inner">
        <!-- Logo & Nom du site -->
        <a href="index.php?saison=<?php echo htmlspecialchars($header_saison); ?>" class="app-brand" title="Retour à l'accueil Coup d'Envoi">
            <svg class="app-logo" width="34" height="34" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <rect width="40" height="40" rx="10" fill="#1a567d"/>
                <circle cx="20" cy="20" r="12" stroke="#ffffff" stroke-width="2.2"/>
                <polygon points="20,13 26.5,17.8 24,25.5 16,25.5 13.5,17.8" fill="#ffffff"/>
                <path d="M20 8V13M31.4 16.3L26.5 17.8M27 29.7L24 25.5M13 29.7L16 25.5M8.6 16.3L13.5 17.8" stroke="#ffffff" stroke-width="2" stroke-linecap="round"/>
                <circle cx="31" cy="9" r="4" fill="#28a745" stroke="#ffffff" stroke-width="1.5"/>
            </svg>
            <div class="app-brand-text">
                <span class="app-name">Coup d'Envoi</span>
                <?php if (!empty($header_club_court)): ?>
                    <span class="app-club-badge"><?php echo htmlspecialchars($header_club_court); ?></span>
                <?php endif; ?>
            </div>
        </a>

        <!-- Menu Utilisateur à droite -->
        <div class="app-user-menu">
            <button type="button" id="user-menu-toggle" class="user-menu-btn" aria-expanded="false" aria-haspopup="true" title="Menu rapide">
                <span class="user-menu-icon">☰</span>
                <span class="user-menu-label">Menu</span>
            </button>

            <div id="user-menu-dropdown" class="user-menu-dropdown" hidden>
                <!-- Raccourci Équipe Favorite -->
                <div id="fav-team-container"></div>

                <?php if ($header_current_compet): ?>
                    <button type="button" id="toggle-fav-btn" class="dropdown-item" 
                            data-slug="<?php echo htmlspecialchars($header_current_compet); ?>" 
                            data-title="<?php echo htmlspecialchars(explode('-', $header_current_titre)[0]); ?>">
                        ⭐ Épingler cette catégorie
                    </button>
                <?php endif; ?>

                <a href="global.php?saison=<?php echo htmlspecialchars($header_saison); ?>" class="dropdown-item">
                    📅 Calendrier Général
                </a>

                <?php if ($header_has_ics): ?>
                    <div class="dropdown-divider"></div>
                    <div class="dropdown-section-title">🗓️ Synchroniser l'agenda (<?php echo strtoupper(htmlspecialchars($header_current_compet)); ?>)</div>
                    <a href="<?php echo htmlspecialchars($google_sub_url); ?>" target="_blank" class="dropdown-item">
                        🌐 Google Calendar
                    </a>
                    <a href="<?php echo htmlspecialchars($ics_webcal_url); ?>" class="dropdown-item">
                        📱 Apple / iOS
                    </a>
                    <a href="<?php echo htmlspecialchars($ics_http_url); ?>" download class="dropdown-item">
                        📥 Télécharger (.ics)
                    </a>
                <?php endif; ?>

                <div class="dropdown-divider"></div>

                <!-- Option Mobile : Installer sur l'écran d'accueil -->
                <button type="button" id="btn-install-pwa" class="dropdown-item dropdown-item-highlight">
                    📲 Ajouter sur l'écran d'accueil
                </button>

                <!-- Option PC : QR Code pour basculer sur téléphone -->
                <button type="button" id="btn-show-qrcode" class="dropdown-item desktop-only-item">
                    📱 Ouvrir sur mon téléphone
                </button>
            </div>
        </div>
    </div>
</header>

<!-- MODALE INSTALLATION MOBILE (Android / iOS) -->
<dialog id="pwa-install-modal" class="match-modal">
    <div class="match-modal-content">
        <div class="match-modal-header">
            <div class="match-modal-meta">
                <span style="font-weight:bold; color:#1a567d; font-size:1.05em;">📲 Installer Coup d'Envoi</span>
                <span class="modal-mano">Accès direct depuis votre écran d'accueil</span>
            </div>
            <button type="button" class="modal-close-btn" data-close-dialog="pwa-install-modal" aria-label="Fermer">✕</button>
        </div>

        <div id="pwa-ios-instructions" style="display:none; font-size:0.92em; line-height:1.5; color:#333;">
            <p style="margin:0 0 12px 0; font-size:0.95em; text-align:left;">Pour installer l'application sur votre <strong>iPhone / iPad</strong> :</p>
            <ol style="padding-left:20px; margin:0 0 15px 0; text-align:left;">
                <li style="margin-bottom:8px;">Appuyez sur le bouton <strong>Partager</strong> <span style="display:inline-block; background:#eee; padding:2px 6px; border-radius:4px;">⬆️</span> en bas de Safari.</li>
                <li>Faites défiler et choisissez <strong>« Sur l'écran d'accueil »</strong> <span style="display:inline-block; background:#eee; padding:2px 6px; border-radius:4px;">➕</span>.</li>
            </ol>
        </div>

        <div id="pwa-android-instructions" style="display:none; font-size:0.92em; line-height:1.5; color:#333;">
            <p style="margin:0 0 12px 0; font-size:0.95em; text-align:left;">Pour ajouter <strong>Coup d'Envoi</strong> sur votre téléphone :</p>
            <ol style="padding-left:20px; margin:0 0 15px 0; text-align:left;">
                <li style="margin-bottom:8px;">Appuyez sur le menu <strong>⋮</strong> en haut à droite de votre navigateur.</li>
                <li>Sélectionnez <strong>« Ajouter à l'écran d'accueil »</strong> ou <strong>« Installer l'application »</strong>.</li>
            </ol>
        </div>
    </div>
</dialog>

<!-- MODALE QR CODE (PC -> Mobile) -->
<dialog id="qrcode-modal" class="match-modal">
    <div class="match-modal-content" style="text-align:center;">
        <div class="match-modal-header">
            <div class="match-modal-meta" style="text-align:left;">
                <span style="font-weight:bold; color:#1a567d; font-size:1.05em;">📱 Ouvrir sur mobile</span>
                <span class="modal-mano">Scannez avec l'appareil photo de votre téléphone</span>
            </div>
            <button type="button" class="modal-close-btn" data-close-dialog="qrcode-modal" aria-label="Fermer">✕</button>
        </div>
        <div style="padding: 15px 0;">
            <img id="qrcode-img" src="" alt="QR Code vers cette page" width="200" height="200" style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px; background: #fff;">
            <p style="font-size:0.85em; color:#64748b; margin:12px 0 0 0;">Vous pourrez ensuite l'ajouter sur votre écran d'accueil !</p>
        </div>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const menuBtn = document.getElementById('user-menu-toggle');
    const dropdown = document.getElementById('user-menu-dropdown');
    const favContainer = document.getElementById('fav-team-container');
    const toggleFavBtn = document.getElementById('toggle-fav-btn');
    const installBtn = document.getElementById('btn-install-pwa');
    const qrBtn = document.getElementById('btn-show-qrcode');
    const saisonActive = <?php echo json_encode($header_saison); ?>;

    // 1. Ouverture / fermeture du menu
    if (menuBtn && dropdown) {
        menuBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isHidden = dropdown.hasAttribute('hidden');
            if (isHidden) {
                dropdown.removeAttribute('hidden');
                menuBtn.setAttribute('aria-expanded', 'true');
            } else {
                dropdown.setAttribute('hidden', '');
                menuBtn.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('click', function (e) {
            if (!dropdown.contains(e.target) && !menuBtn.contains(e.target)) {
                dropdown.setAttribute('hidden', '');
                menuBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // 2. Gestion de la catégorie favorite (localStorage)
    function renderFavorite() {
        const saved = JSON.parse(localStorage.getItem('coup_denvoi_fav') || 'null');
        favContainer.innerHTML = '';

        if (saved && saved.slug) {
            const link = document.createElement('a');
            link.href = `show.php?compet=${encodeURIComponent(saved.slug)}&saison=${encodeURIComponent(saisonActive)}`;
            link.className = 'dropdown-item dropdown-fav-link';
            link.innerHTML = `⭐ <span>Mon équipe : <strong>${saved.title}</strong></span>`;
            favContainer.appendChild(link);
        }

        if (toggleFavBtn) {
            const currentSlug = toggleFavBtn.getAttribute('data-slug');
            if (saved && saved.slug === currentSlug) {
                toggleFavBtn.innerHTML = '✖️ Retirer des favoris';
            } else {
                toggleFavBtn.innerHTML = '⭐ Épingler cette catégorie';
            }
        }
    }

    if (toggleFavBtn) {
        toggleFavBtn.addEventListener('click', function () {
            const slug = this.getAttribute('data-slug');
            const title = this.getAttribute('data-title').trim();
            const saved = JSON.parse(localStorage.getItem('coup_denvoi_fav') || 'null');

            if (saved && saved.slug === slug) {
                localStorage.removeItem('coup_denvoi_fav');
            } else {
                localStorage.setItem('coup_denvoi_fav', JSON.stringify({ slug, title }));
            }
            renderFavorite();
        });
    }
    renderFavorite();

    // 3. Installation PWA (Android natif + guide iOS/Fallback)
    let deferredPrompt = null;
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
    });

    if (installBtn) {
        if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
            installBtn.style.display = 'none';
        }

        installBtn.addEventListener('click', async function () {
            dropdown.setAttribute('hidden', '');
            if (deferredPrompt) {
                deferredPrompt.prompt();
                await deferredPrompt.userChoice;
                deferredPrompt = null;
            } else {
                const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
                document.getElementById('pwa-ios-instructions').style.display = isIos ? 'block' : 'none';
                document.getElementById('pwa-android-instructions').style.display = isIos ? 'none' : 'block';
                document.getElementById('pwa-install-modal').showModal();
            }
        });
    }

    // 4. QR Code (PC vers Mobile)
    if (qrBtn) {
        qrBtn.addEventListener('click', function () {
            dropdown.setAttribute('hidden', '');
            const currentUrl = encodeURIComponent(window.location.href);
            document.getElementById('qrcode-img').src = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${currentUrl}`;
            document.getElementById('qrcode-modal').showModal();
        });
    }

    // Fermeture des modales du header
    document.querySelectorAll('[data-close-dialog]').forEach((btn) => {
        btn.addEventListener('click', function () {
            const dlg = document.getElementById(this.getAttribute('data-close-dialog'));
            if (dlg) dlg.close();
        });
    });

    ['pwa-install-modal', 'qrcode-modal'].forEach((id) => {
        const dlg = document.getElementById(id);
        if (dlg) {
            dlg.addEventListener('click', function (e) {
                const rect = dlg.getBoundingClientRect();
                if (e.clientY < rect.top || e.clientY > rect.top + rect.height || e.clientX < rect.left || e.clientX > rect.left + rect.width) {
                    dlg.close();
                }
            });
        }
    });
});
</script>