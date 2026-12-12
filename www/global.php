<?php
// global.php
require_once 'get_data.php';

// 1. Récupération de la saison choisie dans l'URL
$saison_demandee = $_GET['saison'] ?? null;

// 2. Appel du calendrier général
$donnees_globales = recupererCalendrierGlobal($saison_demandee);
$saison_active    = $donnees_globales['saison_active'];
$matches          = $donnees_globales['matches'];

// Extraction dynamique des informations du club
$nom_club_court   = $donnees_globales['club']['nom_court'] ?? 'MON CLUB';
$nom_club_complet = $donnees_globales['club']['nom_complet'] ?? 'Mon Club';

// Helper pour déterminer le style de résultat et l'équipe du club sur chaque rencontre
function getGlobalMatchCardMeta(array $m, string $nom_club_court): array {
    $style_home = $m['style_home'] ?? '';
    $style_away = $m['style_away'] ?? '';
    $styles_all = $style_home . ' ' . $style_away;

    $home_is_club = ($style_home !== '') || (stripos($m['home'] ?? '', $nom_club_court) !== false);
    $away_is_club = ($style_away !== '') || (stripos($m['away'] ?? '', $nom_club_court) !== false);

    if (!empty($m['is_postponed']) || ($m['status']['label'] ?? '') === 'Reporté') {
        $result_class = 'result-postponed';
    } elseif (($m['vainqueur'] ?? 'À venir') === 'À venir') {
        $result_class = 'result-upcoming';
    } elseif (strpos($styles_all, '#d4edda') !== false) {
        $result_class = 'result-win';
    } elseif (strpos($styles_all, '#f8d7da') !== false) {
        $result_class = 'result-lose';
    } elseif (strpos($styles_all, '#fff3cd') !== false || ($m['vainqueur'] ?? '') === 'Nul') {
        $result_class = 'result-draw';
    } else {
        $result_class = '';
    }

    return [
        'result_class' => $result_class,
        'home_is_club' => $home_is_club,
        'away_is_club' => $away_is_club,
    ];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coup d'Envoi - Calendrier Général <?php echo htmlspecialchars($nom_club_court); ?></title>
    <link rel="stylesheet" href="style.css?v=<?php echo filemtime('style.css'); ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        
        <div class="page-header">
            <a href="index.php?saison=<?php echo $saison_active; ?>" class="back-button-abs">← Retour</a>
            <h1>Calendrier Championnat <?php echo htmlspecialchars($nom_club_court); ?></h1> 
        </div>

        <p style="text-align: center;">Ensemble des rencontres programmées pour la saison <strong><?php echo str_replace('_', ' - ', $saison_active); ?></strong></p>

        <?php if (empty($matches)): ?>
            <p style="text-align: center; margin: 40px 0; color: #888;">Aucun match trouvé pour cette saison.</p>
        <?php else: ?>
            <div class="match-list" id="equipe_focus">
                <?php 
                $previous_date = null;

                foreach ($matches as $m): 
                    // Séparateur visuel à chaque changement de date
                    if ($previous_date !== $m['raw_date']):
                        $previous_date = $m['raw_date'];
                        $header_label  = $m['date_clean'] ?: $m['display_date'];
                ?>
                    <div class="match-date-divider"><?php echo htmlspecialchars($header_label); ?></div>
                <?php endif; ?>

                <?php
                    $cat_class    = 'cat-' . strtolower(trim($m['categorie']));
                    $match_json   = htmlspecialchars(json_encode($m), ENT_QUOTES, 'UTF-8');
                    $card_meta    = getGlobalMatchCardMeta($m, $nom_club_court);
                    $result_class = $card_meta['result_class'];
                    $home_is_club = $card_meta['home_is_club'];
                    $away_is_club = $card_meta['away_is_club'];
                    $is_postponed = ($m['status']['label'] === 'Reporté');
                ?>
                    <div class="match-card <?php echo $result_class; ?>" data-match="<?php echo $match_json; ?>">
                        <!-- Colonne gauche / En-tête mobile : Catégorie + Date + Heure -->
                        <div class="match-card-meta">
                            <div class="match-card-meta-left">
                                <span class="badge-cat <?php echo $cat_class; ?>"><?php echo htmlspecialchars($m['categorie']); ?></span>
                                <span class="match-card-date"><?php echo $m['display_date']; ?></span>
                                <span class="match-card-time <?php echo $is_postponed ? 'is-postponed' : ''; ?>">
                                    • <?php echo $m['heure']; ?>
                                </span>
                            </div>
                            <span class="match-card-mobile-hint">ℹ️</span>
                        </div>

                        <!-- Centre : Duel Domicile / Score / Extérieur -->
                        <div class="match-card-duel">
                            <div class="match-team home <?php echo $home_is_club ? 'is-club-team' : ''; ?>">
                                <span><?php echo $m['home_display']; ?></span>
                                <?php if ($m['home_logo']): ?>
                                    <img src="<?php echo $m['home_logo']; ?>" alt="">
                                <?php endif; ?>
                            </div>

                            <div class="match-score-box">
                                <span class="match-score-pill"><?php echo $m['score_txt']; ?></span>
                                <?php if (!empty($m['is_forfeit_general'])): ?>
                                    <span class="match-forfeit-tag">FORFAIT GÉNÉRAL</span>
                                <?php elseif (!empty($m['is_forfeit'])): ?>
                                    <span class="match-forfeit-tag">FORFAIT</span>
                                <?php endif; ?>
                            </div>

                            <div class="match-team away <?php echo $away_is_club ? 'is-club-team' : ''; ?>">
                                <?php if ($m['away_logo']): ?>
                                    <img src="<?php echo $m['away_logo']; ?>" alt="">
                                <?php endif; ?>
                                <span><?php echo $m['away_display']; ?></span>
                            </div>
                        </div>

                        <!-- Colonne droite (PC) : Bouton Infos -->
                        <div class="match-card-action">
                            <button type="button" class="btn-match-info" title="Détails du match, terrain et FFF">ℹ️</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- POPUP FICHE MATCH -->
        <dialog id="match-modal" class="match-modal">
            <div class="match-modal-content">
                <div class="match-modal-header">
                    <div class="match-modal-meta">
                        <span id="modal-journee"></span>
                        <span id="modal-mano" class="modal-mano"></span>
                    </div>
                    <button type="button" id="close-match-modal" class="modal-close-btn" aria-label="Fermer">✕</button>
                </div>

                <div class="match-modal-status-row">
                    <span id="modal-cat-badge" class="badge-cat" style="display: none;"></span>
                    <span id="modal-status" class="modal-status-badge"></span>
                    <span id="modal-inverted" class="modal-inverted-badge" style="display: none;">⚠️ Terrain inversé</span>
                </div>

                <div class="match-modal-scoreboard">
                    <div class="modal-team">
                        <img id="modal-home-logo" src="" alt="" style="display: none;">
                        <span id="modal-home-name"></span>
                    </div>
                    <div class="modal-score" id="modal-score"></div>
                    <div class="modal-team">
                        <img id="modal-away-logo" src="" alt="" style="display: none;">
                        <span id="modal-away-name"></span>
                    </div>
                </div>

                <div class="match-modal-details">
                    <div class="modal-detail-item">
                        <span class="modal-detail-icon">🗓️</span>
                        <div>
                            <strong>Date &amp; Heure</strong>
                            <div id="modal-datetime"></div>
                        </div>
                    </div>

                    <div class="modal-detail-item" id="modal-terrain-block">
                        <span class="modal-detail-icon">🏟️</span>
                        <div>
                            <strong>Stade &amp; Surface</strong>
                            <div id="modal-terrain"></div>
                        </div>
                    </div>

                    <div class="modal-detail-item" id="modal-address-block">
                        <span class="modal-detail-icon">📍</span>
                        <div>
                            <strong>Adresse</strong>
                            <div id="modal-address"></div>
                        </div>
                    </div>
                </div>

                <div class="match-modal-actions">
                    <a id="modal-btn-maps" href="#" target="_blank" class="modal-action-btn btn-maps">📍 Itinéraire GPS</a>
                    <a id="modal-btn-cal" href="#" target="_blank" class="modal-action-btn btn-cal">📅 Agenda</a>
                    <a id="modal-btn-fff" href="#" target="_blank" class="modal-action-btn btn-fff">🔗 Fiche FFF</a>
                </div>
            </div>
        </dialog>

        <div class="footer">
            <p>Propulsé par <a href="https://github.com/GeoHolz/Open-FFF-Stats/" target="_blank">Open-FFF-Stats</a> • <?php echo htmlspecialchars($nom_club_complet); ?></p>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('match-modal');
        const closeModalBtn = document.getElementById('close-match-modal');
        const allMatchCards = document.querySelectorAll('.match-card');

        function openMatchModal(m) {
            // Journée & N° match FFF
            const journeeTxt = m.journee ? `Journée ${m.journee}` : (m.competition_name || 'Rencontre');
            document.getElementById('modal-journee').textContent = journeeTxt;
            document.getElementById('modal-mano').textContent = m.ma_no ? `Match n° ${m.ma_no}` : '';

            // Badge catégorie
            const catBadge = document.getElementById('modal-cat-badge');
            if (m.categorie) {
                catBadge.textContent = m.categorie;
                catBadge.className = 'badge-cat cat-' + m.categorie.toLowerCase().trim();
                catBadge.style.display = 'inline-block';
            } else {
                catBadge.style.display = 'none';
            }

            // Statut & Terrain inversé
            const statusEl = document.getElementById('modal-status');
            statusEl.textContent = m.status ? m.status.label : '';
            statusEl.className = 'modal-status-badge ' + (m.status ? m.status.class : '');

            const invertedEl = document.getElementById('modal-inverted');
            invertedEl.style.display = m.is_inverted ? 'inline-block' : 'none';

            // Équipes, logos & score
            document.getElementById('modal-home-name').textContent = m.home_display || m.home;
            document.getElementById('modal-away-name').textContent = m.away_display || m.away;
            document.getElementById('modal-score').textContent = m.score_txt || 'vs';

            const homeLogo = document.getElementById('modal-home-logo');
            if (m.home_logo) {
                homeLogo.src = m.home_logo;
                homeLogo.style.display = 'block';
            } else {
                homeLogo.style.display = 'none';
            }

            const awayLogo = document.getElementById('modal-away-logo');
            if (m.away_logo) {
                awayLogo.src = m.away_logo;
                awayLogo.style.display = 'block';
            } else {
                awayLogo.style.display = 'none';
            }

            // Date & Heure
            let dateTimeHtml = '';
            if (m.is_postponed) {
                dateTimeHtml = '<span style="color:#d9534f; font-weight:bold;">Match reporté</span>';
                if (m.initial_date_clean) {
                    dateTimeHtml += ` <span style="color:#666;">(initialement prévu le ${m.initial_date_clean}${m.heure ? ' à ' + m.heure : ''})</span>`;
                }
            } else {
                dateTimeHtml = `${m.date_clean || 'Date non définie'}${m.heure ? ' à ' + m.heure : ''}`;
            }
            document.getElementById('modal-datetime').innerHTML = dateTimeHtml;

            // Stade & Surface
            const terrainBlock = document.getElementById('modal-terrain-block');
            const terrainParts = [];
            if (m.terrain_name) terrainParts.push(m.terrain_name);
            if (m.surface) terrainParts.push(`<span class="modal-surface-tag">${m.surface}</span>`);
            if (terrainParts.length > 0) {
                document.getElementById('modal-terrain').innerHTML = terrainParts.join(' • ');
                terrainBlock.style.display = 'flex';
            } else {
                terrainBlock.style.display = 'none';
            }

            // Adresse
            const addressBlock = document.getElementById('modal-address-block');
            if (m.address_gps) {
                document.getElementById('modal-address').textContent = m.address_gps;
                addressBlock.style.display = 'flex';
            } else {
                addressBlock.style.display = 'none';
            }

            // Boutons d'action
            const btnMaps = document.getElementById('modal-btn-maps');
            if (m.maps_url) {
                btnMaps.href = m.maps_url;
                btnMaps.style.display = 'inline-flex';
            } else {
                btnMaps.style.display = 'none';
            }

            const btnCal = document.getElementById('modal-btn-cal');
            if (m.google_cal_link) {
                btnCal.href = m.google_cal_link;
                btnCal.style.display = 'inline-flex';
            } else {
                btnCal.style.display = 'none';
            }

            const btnFff = document.getElementById('modal-btn-fff');
            if (m.match_url) {
                btnFff.href = m.match_url;
                btnFff.style.display = 'inline-flex';
            } else {
                btnFff.style.display = 'none';
            }

            modal.showModal();
        }

        allMatchCards.forEach((card) => {
            card.addEventListener('click', function () {
                const raw = this.getAttribute('data-match');
                if (raw) {
                    openMatchModal(JSON.parse(raw));
                }
            });
        });

        if (closeModalBtn) {
            closeModalBtn.addEventListener('click', () => modal.close());
        }

        if (modal) {
            modal.addEventListener('click', function (e) {
                const rect = modal.getBoundingClientRect();
                const isInDialog = (
                    rect.top <= e.clientY &&
                    e.clientY <= rect.top + rect.height &&
                    rect.left <= e.clientX &&
                    e.clientX <= rect.left + rect.width
                );
                if (!isInDialog) {
                    modal.close();
                }
            });
        }
    });
    </script>
</body>
</html>