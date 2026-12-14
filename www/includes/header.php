<?php
// includes/header.php
$header_config        = json_decode(@file_get_contents(__DIR__ . '/../config/config.json'), true);
$header_club_court    = $header_config['club']['nom_court'] ?? 'MON CLUB';
$header_saison_defaut = $header_config['saison_par_defaut'] ?? '2026_2027';
$header_saisons_map   = $header_config['saisons'] ?? [];
$header_liste_saisons = array_keys($header_saisons_map);

$header_saison_active = $saison_active ?? $saison_demandee ?? ($_GET['saison'] ?? $header_saison_defaut);
if (!isset($header_saisons_map[$header_saison_active])) {
    $header_saison_active = $header_saison_defaut;
}

// Phases disponibles pour la saison active
$header_phases_set = [];
foreach (($header_saisons_map[$header_saison_active] ?? []) as $conf_cat) {
    if (!empty($conf_cat['phases'])) {
        foreach (array_keys($conf_cat['phases']) as $p_id) {
            $header_phases_set[(int)$p_id] = (int)$p_id;
        }
    }
}
sort($header_phases_set);

$header_phase_req    = $phase_active ?? $phase_demandee ?? (isset($_GET['phase']) ? (int)$_GET['phase'] : null);
$header_phase_active = ($header_phase_req !== null && in_array((int)$header_phase_req, $header_phases_set, true))
    ? (int)$header_phase_req
    : (!empty($header_phases_set) ? end($header_phases_set) : 1);

// Construction des URLs de changement de saison / phase en conservant la page courante
$current_script = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$current_compet = $_GET['compet'] ?? null;

$buildNavUrl = function (string $target_saison, ?int $target_phase = null) use ($current_script, $current_compet): string {
    $params = [];
    if ($current_script === 'show.php' && $current_compet) {
        $params['compet'] = $current_compet;
    }
    $params['saison'] = $target_saison;
    if ($target_phase !== null) {
        $params['phase'] = $target_phase;
    }
    return $current_script . '?' . http_build_query($params);
};

// Libellé compact de la saison (ex: "2026-2027" sur PC, "26/27" sur mobile)
$saison_full_label  = str_replace('_', '-', $header_saison_active);
$saison_parts       = explode('_', $header_saison_active);
$saison_short_label = (count($saison_parts) === 2)
    ? substr($saison_parts[0], -2) . '/' . substr($saison_parts[1], -2)
    : $saison_full_label;

// Contexte sous le nom du club (défini par show.php ou global.php)
$header_page_sub = $header_subtitle ?? '';

// Détection de la compétition courante pour le bouton Favori (uniquement sur show.php)
$header_current_slug  = isset($compet_slug) ? $compet_slug : null;
$header_current_title = isset($titre) ? $titre : null;
?>
<header class="app-header"
        x-data="headerMenu(
            '<?php echo htmlspecialchars($header_saison_active, ENT_QUOTES, 'UTF-8'); ?>',
            <?php echo (int)$header_phase_active; ?>,
            <?php echo htmlspecialchars(json_encode($header_current_slug), ENT_QUOTES, 'UTF-8'); ?>,
            <?php echo htmlspecialchars(json_encode($header_current_title), ENT_QUOTES, 'UTF-8'); ?>
        )">
    <div class="app-header-inner">
        <!-- Gauche : Logo SVG + Nom + Contexte Club / Compétition -->
        <a href="index.php?saison=<?php echo urlencode($header_saison_active); ?>&phase=<?php echo (int)$header_phase_active; ?>" class="app-brand" title="Retour à l'accueil">
            <svg class="app-logo" width="32" height="32" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <rect width="36" height="36" rx="9" fill="#10b981"/>
                <circle cx="18" cy="18" r="11" stroke="white" stroke-width="2.2"/>
                <circle cx="18" cy="18" r="2.2" fill="white"/>
                <line x1="18" y1="7" x2="18" y2="29" stroke="white" stroke-width="2"/>
            </svg>
            <div class="app-brand-text">
                <span class="app-name">Coup d'Envoi</span>
                <?php if ($header_page_sub !== ''): ?>
                    <span class="app-club-stack">
                        <span class="app-club-main"><?php echo htmlspecialchars($header_club_court); ?></span>
                        <span class="app-club-sub"><?php echo htmlspecialchars($header_page_sub); ?></span>
                    </span>
                <?php else: ?>
                    <span class="app-club-badge"><?php echo htmlspecialchars($header_club_court); ?></span>
                <?php endif; ?>
            </div>
        </a>

        <!-- Droite : Pilule Saison/Phase + Menu Utilisateur -->
        <div class="header-controls">
            <!-- Sélecteur Saison & Phase -->
            <div class="app-user-menu" @click.outside="seasonMenuOpen = false">
                <button type="button" class="season-pill-btn" @click="seasonMenuOpen = !seasonMenuOpen; menuOpen = false" :aria-expanded="seasonMenuOpen" title="Changer de saison ou de phase">
                    <span class="hide-mobile"><?php echo htmlspecialchars($saison_full_label); ?></span>
                    <span class="show-mobile"><?php echo htmlspecialchars($saison_short_label); ?></span>
                    <?php if (!empty($header_phases_set)): ?>
                        <span class="season-phase-tag">Ph.<?php echo (int)$header_phase_active; ?></span>
                    <?php endif; ?>
                    <span aria-hidden="true">▾</span>
                </button>

                <div class="user-menu-dropdown season-dropdown" x-show="seasonMenuOpen" x-transition x-cloak>
                    <div class="dropdown-section-title">Saison</div>
                    <?php foreach ($header_liste_saisons as $s_item):
                        $is_s_active = ($s_item === $header_saison_active);
                        $s_label     = str_replace('_', ' - ', $s_item) . (($s_item === $header_saison_defaut) ? ' (En cours)' : '');
                    ?>
                        <a href="<?php echo htmlspecialchars($buildNavUrl($s_item, null), ENT_QUOTES, 'UTF-8'); ?>"
                           class="dropdown-item <?php echo $is_s_active ? 'dropdown-item-active' : ''; ?>">
                            <span><?php echo $is_s_active ? '●' : '○'; ?></span>
                            <span><?php echo htmlspecialchars($s_label); ?></span>
                        </a>
                    <?php endforeach; ?>

                    <?php if (count($header_phases_set) > 1): ?>
                        <div class="dropdown-divider"></div>
                        <div class="dropdown-section-title">Phase</div>
                        <?php foreach ($header_phases_set as $p_item):
                            $is_p_active = ($p_item === $header_phase_active);
                            $p_label     = 'Phase ' . $p_item . ($p_item === 1 ? ' (Automne)' : ($p_item === 2 ? ' (Printemps)' : ''));
                        ?>
                            <a href="<?php echo htmlspecialchars($buildNavUrl($header_saison_active, $p_item), ENT_QUOTES, 'UTF-8'); ?>"
                               class="dropdown-item <?php echo $is_p_active ? 'dropdown-item-active' : ''; ?>">
                                <span><?php echo $is_p_active ? '●' : '○'; ?></span>
                                <span><?php echo htmlspecialchars($p_label); ?></span>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Menu Utilisateur -->
            <div class="app-user-menu" @click.outside="menuOpen = false">
                <button type="button" class="user-menu-btn" @click="menuOpen = !menuOpen; seasonMenuOpen = false" :aria-expanded="menuOpen">
                    <span>Menu</span>
                    <span aria-hidden="true">▾</span>
                </button>

                <div class="user-menu-dropdown" x-show="menuOpen" x-transition x-cloak>
                    <!-- Accès rapide au favori enregistré -->
                    <a x-show="fav && fav.slug" :href="favUrl" class="dropdown-item dropdown-fav-link">
                        <span>⭐</span>
                        <span x-text="fav?.title || ''"></span>
                    </a>

                    <!-- Ajouter / Retirer la page courante des favoris -->
                    <?php if ($header_current_slug): ?>
                        <button type="button" class="dropdown-item" @click="toggleFavorite()"
                                x-text="isCurrentFav ? '★ Retirer cette équipe des favoris' : '☆ Définir comme équipe favorite'">
                        </button>
                    <?php endif; ?>

                    <a href="index.php?saison=<?php echo urlencode($header_saison_active); ?>&phase=<?php echo (int)$header_phase_active; ?>" class="dropdown-item">
                        🏠 Accueil des championnats
                    </a>
                    <a href="global.php?saison=<?php echo urlencode($header_saison_active); ?>&phase=<?php echo (int)$header_phase_active; ?>" class="dropdown-item">
                        📅 Calendrier Général <?php echo htmlspecialchars($header_club_court); ?>
                    </a>

                    <?php if ($header_current_slug): ?>
                        <div class="dropdown-divider"></div>
                        <div class="dropdown-section-title">Synchronisation Agenda (.ics)</div>
                        <a href="ics.php?compet=<?php echo urlencode($header_current_slug); ?>&saison=<?php echo urlencode($header_saison_active); ?>" class="dropdown-item dropdown-item-highlight">
                            📥 Télécharger le calendrier (.ics)
                        </a>
                    <?php endif; ?>

                    <div class="dropdown-divider"></div>

                    <!-- Bascule Thème Sombre / Clair -->
                    <button type="button" class="dropdown-item" @click="toggleTheme()"
                            x-text="theme === 'dark' ? '☀️ Passer en mode clair' : '🌙 Passer en mode nuit'">
                    </button>

                    <!-- Option Mobile : Installer sur l'écran d'accueil -->
                    <button type="button" class="dropdown-item" x-show="!isStandalone" @click="triggerInstall()">
                        📲 Installer l'application
                    </button>

                    <!-- Option PC : Partager vers mobile via QR Code -->
                    <button type="button" class="dropdown-item desktop-only-item" @click="openQrModal()">
                        📱 Ouvrir sur mobile (QR Code)
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modale QR Code (PC -> Mobile) -->
    <dialog x-ref="qrModal" class="match-modal" @click="closeOnBackdrop($event, $refs.qrModal)">
        <div class="match-modal-content" style="text-align: center;">
            <div class="match-modal-header">
                <span id="modal-journee">📱 Ouvrir sur votre téléphone</span>
                <button type="button" class="modal-close-btn" @click="$refs.qrModal.close()" aria-label="Fermer">✕</button>
            </div>
            <p style="font-size: 0.92em; margin-bottom: 16px;">
                Scannez ce QR code avec l'appareil photo de votre smartphone pour ouvrir cette page directement :
            </p>
            <img :src="qrUrl" alt="QR Code vers cette page" width="200" height="200" style="border-radius: 12px; border: 1px solid var(--border-strong); padding: 8px; background: #fff;">
        </div>
    </dialog>

    <!-- Modale Aide Installation PWA (iOS / navigateur sans prompt natif) -->
    <dialog x-ref="pwaModal" class="match-modal" @click="closeOnBackdrop($event, $refs.pwaModal)">
        <div class="match-modal-content">
            <div class="match-modal-header">
                <span id="modal-journee">📲 Installer Coup d'Envoi</span>
                <button type="button" class="modal-close-btn" @click="$refs.pwaModal.close()" aria-label="Fermer">✕</button>
            </div>
            <div x-show="isIos">
                <p style="font-size: 0.92em; margin-bottom: 10px;">Pour ajouter l'application sur votre écran d'accueil iPhone / iPad :</p>
                <ol style="padding-left: 20px; font-size: 0.9em; line-height: 1.6; color: var(--text-main);">
                    <li>Appuyez sur le bouton <strong>Partager</strong> (carré avec une flèche vers le haut) en bas de Safari.</li>
                    <li>Faites défiler et sélectionnez <strong>« Sur l'écran d'accueil »</strong>.</li>
                    <li>Appuyez sur <strong>Ajouter</strong>.</li>
                </ol>
            </div>
            <div x-show="!isIos">
                <p style="font-size: 0.92em; margin-bottom: 10px;">Pour installer l'application sur Android / Chrome :</p>
                <ol style="padding-left: 20px; font-size: 0.9em; line-height: 1.6; color: var(--text-main);">
                    <li>Ouvrez le menu <strong>⋮</strong> en haut à droite de votre navigateur.</li>
                    <li>Sélectionnez <strong>« Ajouter à l'écran d'accueil »</strong> ou <strong>« Installer l'application »</strong>.</li>
                </ol>
            </div>
        </div>
    </dialog>
</header>