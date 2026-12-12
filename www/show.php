<?php
// show.php
require_once 'get_data.php';

// 1. Récupération des paramètres de l'URL
$compet_slug     = $_GET['compet'] ?? 'u11';
$phase_demandee  = isset($_GET['phase']) ? (int)$_GET['phase'] : null;
$saison_demandee = $_GET['saison'] ?? '2025_2026';

// 2. Appel de notre fonction
$data = recupererDonnees($compet_slug, $phase_demandee, $saison_demandee);

// On extrait les variables pour l'affichage
$titre                = $data['titre'];
$last_update          = $data['last_update'];
$equipe_cible         = $data['equipe_cible'];
$classement           = $data['classement'];
$matches              = $data['matches'];
$poule_vide           = $data['poule_vide'];
$phase_active         = $data['phase_active'];
$liste_phases         = $data['liste_phases'];
$mode_calendrier_seul = $data['mode_calendrier_seul'] ?? false;

// Helper d'affichage pour déterminer la classe de résultat d'une carte match
function getMatchCardResultClass(array $m, string $equipe_cible, bool $perspective_club = true): string {
    if (!empty($m['is_postponed']) || ($m['status']['label'] ?? '') === 'Reporté') {
        return 'result-postponed';
    }
    if (($m['vainqueur'] ?? 'À venir') === 'À venir') {
        return 'result-upcoming';
    }
    if ($m['vainqueur'] === 'Nul') {
        return 'result-draw';
    }
    if ($perspective_club) {
        return ($m['vainqueur'] === $equipe_cible) ? 'result-win' : 'result-lose';
    }
    // Pour la liste générale de la poule : on colore uniquement si notre club joue
    if ($m['home'] === $equipe_cible || $m['away'] === $equipe_cible) {
        return ($m['vainqueur'] === $equipe_cible) ? 'result-win' : 'result-lose';
    }
    return '';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coup d'Envoi - <?php echo htmlspecialchars($titre); ?></title> 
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
        <a href="index.php?saison=<?php echo $saison_demandee; ?>" class="back-button-abs">← Retour</a>
        <h1>🏆 <?php echo htmlspecialchars($titre); ?></h1>
    </div>

    <p style="text-align: center;">Mise à jour FFF : <?php echo $last_update; ?></p>

    <?php if (isset($poule_vide) && $poule_vide === true): ?>
        <div style="background: #fff3cd; color: #856404; border: 1px solid #ffeeba; padding: 10px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9em; font-weight: bold;">
            ⚠️ Note : L'API FFF a renvoyé des données vides (Poule modifiée ou terminée). Affichage des dernières données du cache préservées.
        </div>
    <?php endif; ?>

    <?php if (isset($liste_phases) && count($liste_phases) > 1): ?>
        <div class="phase-tabs">
            <?php foreach ($liste_phases as $p): 
                $isActive = ($p == $phase_active) ? 'active' : '';
            ?>
                <a href="show.php?compet=<?php echo $compet_slug; ?>&phase=<?php echo $p; ?>&saison=<?php echo $saison_demandee; ?>" class="phase-tab <?php echo $isActive; ?>">
                    Phase <?php echo $p; ?> <?php echo ($p == 1) ? '(Automne)' : '(Printemps)'; ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!$mode_calendrier_seul): ?>
        <!-- 1. TABLEAU DU CLASSEMENT ÉPURÉ -->
        <h2>Classement</h2>
        <div class="table-responsive">   
            <table class="standings-table">
                <thead>
                    <tr>
                        <th>Pos.</th>
                        <th class="col-equipe">Équipe</th>
                        <th>Pts</th>
                        <th>J</th>
                        <th class="col-hide-mobile">G</th>
                        <th class="col-hide-mobile">N</th>
                        <th class="col-hide-mobile">P</th>
                        <th>Diff</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $pos = 1; foreach ($classement as $equipe): 
                        $is_target = (mb_strtolower(trim($equipe['Nom'])) === mb_strtolower(trim($equipe_cible)));
                        $pos_class = ($pos <= 3) ? 'pos-' . $pos : '';
                    ?>
                    <tr class="<?php echo $is_target ? 'is-target-team' : ''; ?>">
                        <td>
                            <span class="pos-badge <?php echo $pos_class; ?>"><?php echo $pos++; ?></span>
                        </td>
                        <td class="col-equipe">
                            <div class="standings-team-cell">
                                <?php if ($equipe['Logo']): ?>
                                    <img src="<?php echo $equipe['Logo']; ?>" alt="">
                                <?php endif; ?>
                                <span class="team-filter-link" 
                                      data-team="<?php echo htmlspecialchars($equipe['Nom']); ?>" 
                                      title="Voir tous les matchs de <?php echo htmlspecialchars($equipe['Nom']); ?>">
                                    <?php echo htmlspecialchars($equipe['Nom']); ?>
                                </span>
                            </div>
                        </td>
                        <td><span class="pts-pill"><?php echo $equipe['Points']; ?></span></td>
                        <td><?php echo $equipe['Joué']; ?></td>
                        <td class="col-hide-mobile"><?php echo $equipe['Gagné']; ?></td>
                        <td class="col-hide-mobile"><?php echo $equipe['Nul']; ?></td>
                        <td class="col-hide-mobile"><?php echo $equipe['Perdu']; ?></td>
                        <td><?php echo $equipe['Diff']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <hr>
    <?php endif; ?>

    <!-- 2. CARTES DU CALENDRIER DU CLUB -->
    <?php
    $club_matches = array_filter($matches, function ($m) use ($equipe_cible) {
        return ($m['home'] === $equipe_cible || $m['away'] === $equipe_cible);
    });
    ?>
    <h2>
        Calendrier : <?php echo htmlspecialchars($equipe_cible); ?>
        <span class="section-count-badge"><?php echo count($club_matches); ?></span>
    </h2>

    <div class="match-list" id="equipe_focus">
        <?php foreach ($club_matches as $m): 
            $match_json   = htmlspecialchars(json_encode($m), ENT_QUOTES, 'UTF-8');
            $result_class = getMatchCardResultClass($m, $equipe_cible, true);
            $is_postponed = ($m['status']['label'] === 'Reporté');
            $home_is_club = ($m['home'] === $equipe_cible);
            $away_is_club = ($m['away'] === $equipe_cible);
        ?>
            <div class="match-card <?php echo $result_class; ?>" data-match="<?php echo $match_json; ?>">
                <!-- Colonne gauche / En-tête mobile : Date & Heure -->
                <div class="match-card-meta">
                    <div class="match-card-meta-left">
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
                        <?php if (!$mode_calendrier_seul): ?>
                            <span class="team-filter-link" 
                                  data-team="<?php echo htmlspecialchars($m['home_display']); ?>" 
                                  title="Voir tous les matchs de <?php echo htmlspecialchars($m['home_display']); ?>">
                                <?php echo $m['home_display']; ?>
                            </span>
                        <?php else: ?>
                            <span><?php echo $m['home_display']; ?></span>
                        <?php endif; ?>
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
                        <?php if (!$mode_calendrier_seul): ?>
                            <span class="team-filter-link" 
                                  data-team="<?php echo htmlspecialchars($m['away_display']); ?>" 
                                  title="Voir tous les matchs de <?php echo htmlspecialchars($m['away_display']); ?>">
                                <?php echo $m['away_display']; ?>
                            </span>
                        <?php else: ?>
                            <span><?php echo $m['away_display']; ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Colonne droite (PC) : Bouton Infos -->
                <div class="match-card-action">
                    <button type="button" class="btn-match-info" title="Détails du match, terrain et FFF">ℹ️</button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (!$mode_calendrier_seul): ?>
        <!-- 3. CARTES DE TOUS LES MATCHS DE LA POULE -->
        <hr>

        <h2 id="section-tous-matchs">
            Tous les matchs de la poule
            <span class="section-count-badge" id="match-count"><?php echo count($matches); ?></span>
        </h2>
        
        <!-- BANDEAU DE FILTRE ACTIF -->
        <div id="filter-banner" style="display: none;">
            <span>🔍 Matchs de : <strong id="filter-team-name"></strong></span>
            <button type="button" id="reset-filter-btn">
                Tout afficher ✕
            </button>
        </div>

        <div class="match-list" id="match_detail">
            <?php 
            $previous_date = null;
            foreach ($matches as $m): 
                // Séparateur visuel à chaque changement de date
                if ($previous_date !== $m['raw_date']):
                    $previous_date = $m['raw_date'];
                    $header_label = $m['date_clean'] ?: $m['display_date'];
                    if (!empty($m['journee'])) {
                        $header_label .= ' • Journée ' . $m['journee'];
                    }
            ?>
                <div class="match-date-divider"><?php echo htmlspecialchars($header_label); ?></div>
            <?php endif; ?>

            <?php
                $match_json   = htmlspecialchars(json_encode($m), ENT_QUOTES, 'UTF-8');
                $result_class = getMatchCardResultClass($m, $equipe_cible, false);
                $is_postponed = ($m['status']['label'] === 'Reporté');
                $home_is_club = ($m['home'] === $equipe_cible);
                $away_is_club = ($m['away'] === $equipe_cible);
            ?>
                <div class="match-card <?php echo $result_class; ?>" 
                     data-home="<?php echo htmlspecialchars($m['home_display']); ?>" 
                     data-away="<?php echo htmlspecialchars($m['away_display']); ?>" 
                     data-match="<?php echo $match_json; ?>">

                    <!-- Colonne gauche / En-tête mobile -->
                    <div class="match-card-meta">
                        <div class="match-card-meta-left">
                            <span class="match-card-date"><?php echo $m['display_date']; ?></span>
                            <span class="match-card-time <?php echo $is_postponed ? 'is-postponed' : ''; ?>">
                                • <?php echo $m['heure']; ?>
                            </span>
                        </div>
                        <span class="match-card-mobile-hint">ℹ️</span>
                    </div>

                    <!-- Centre : Duel -->
                    <div class="match-card-duel">
                        <div class="match-team home <?php echo $home_is_club ? 'is-club-team' : ''; ?>">
                            <span class="team-filter-link" 
                                  data-team="<?php echo htmlspecialchars($m['home_display']); ?>" 
                                  title="Filtrer les matchs de <?php echo htmlspecialchars($m['home_display']); ?>">
                                <?php echo $m['home_display']; ?>
                            </span>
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
                            <span class="team-filter-link" 
                                  data-team="<?php echo htmlspecialchars($m['away_display']); ?>" 
                                  title="Filtrer les matchs de <?php echo htmlspecialchars($m['away_display']); ?>">
                                <?php echo $m['away_display']; ?>
                            </span>
                        </div>
                    </div>

                    <!-- Colonne droite (PC) -->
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

    <?php 
    $config_brut = json_decode(@file_get_contents('config.json'), true);
    $nom_club_footer = $config_brut['club']['nom_complet'] ?? $equipe_cible; 
    ?>
    <div class="footer">
        <p>Propulsé par <a href="https://github.com/GeoHolz/Open-FFF-Stats/" target="_blank">Open-FFF-Stats</a> • <?php echo htmlspecialchars($nom_club_footer); ?></p>
    </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // ============================================================
        // 1. FILTRE INTERACTIF PAR ÉQUIPE
        // ============================================================
        const filterLinks = document.querySelectorAll('.team-filter-link');
        const pouleCards = document.querySelectorAll('#match_detail .match-card');
        const dateDividers = document.querySelectorAll('#match_detail .match-date-divider');
        const filterBanner = document.getElementById('filter-banner');
        const filterTeamName = document.getElementById('filter-team-name');
        const resetBtn = document.getElementById('reset-filter-btn');
        const matchCount = document.getElementById('match-count');
        const targetSection = document.getElementById('section-tous-matchs');

        let activeTeam = null;

        function applyTeamFilter(teamName, shouldScroll = true) {
            if (activeTeam === teamName) {
                resetFilter();
                return;
            }

            activeTeam = teamName;
            let visibleCount = 0;

            filterLinks.forEach((el) => {
                if (el.getAttribute('data-team') === teamName) {
                    el.classList.add('is-active');
                } else {
                    el.classList.remove('is-active');
                }
            });

            // Masquer les séparateurs de date pendant le filtre pour une liste continue
            dateDividers.forEach((div) => {
                div.style.display = 'none';
            });

            pouleCards.forEach((card) => {
                const home = card.getAttribute('data-home');
                const away = card.getAttribute('data-away');

                if (home === teamName || away === teamName) {
                    card.style.display = '';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            if (filterTeamName) filterTeamName.textContent = teamName;
            if (matchCount) matchCount.textContent = visibleCount;
            if (filterBanner) filterBanner.style.display = 'flex';

            if (shouldScroll && targetSection) {
                targetSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        function resetFilter() {
            activeTeam = null;

            filterLinks.forEach((el) => el.classList.remove('is-active'));
            dateDividers.forEach((div) => {
                div.style.display = '';
            });
            pouleCards.forEach((card) => {
                card.style.display = '';
            });

            if (matchCount) matchCount.textContent = pouleCards.length;
            if (filterBanner) filterBanner.style.display = 'none';
        }

        filterLinks.forEach((link) => {
            link.addEventListener('click', function (e) {
                e.stopPropagation(); // Évite d'ouvrir la modale du match lors du clic sur un nom d'équipe
                const team = this.getAttribute('data-team');
                if (team) {
                    applyTeamFilter(team, true);
                }
            });
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', resetFilter);
        }

        // ============================================================
        // 2. POPUP FICHE DÉTAILLÉE DU MATCH (Clic sur toute la carte)
        // ============================================================
        const modal = document.getElementById('match-modal');
        const closeModalBtn = document.getElementById('close-match-modal');
        const allMatchCards = document.querySelectorAll('.match-card');

        function openMatchModal(m) {
            const journeeTxt = m.journee ? `Journée ${m.journee}` : (m.competition_name || 'Rencontre');
            document.getElementById('modal-journee').textContent = journeeTxt;
            document.getElementById('modal-mano').textContent = m.ma_no ? `Match n° ${m.ma_no}` : '';

            const statusEl = document.getElementById('modal-status');
            statusEl.textContent = m.status ? m.status.label : '';
            statusEl.className = 'modal-status-badge ' + (m.status ? m.status.class : '');

            const invertedEl = document.getElementById('modal-inverted');
            invertedEl.style.display = m.is_inverted ? 'inline-block' : 'none';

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

            const addressBlock = document.getElementById('modal-address-block');
            if (m.address_gps) {
                document.getElementById('modal-address').textContent = m.address_gps;
                addressBlock.style.display = 'flex';
            } else {
                addressBlock.style.display = 'none';
            }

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