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

// URLs dynamiques pour les différentes plateformes
$scheme   = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'];
$base_url = preg_replace('#^https?://#', '', $scheme . '://' . $host);

$ics_http_url   = $scheme . '://' . $host . '/ics.php?compet=' . $compet_slug . '&saison=' . $saison_demandee;
$ics_webcal_url = 'webcal://' . $base_url . '/ics.php?compet=' . $compet_slug . '&saison=' . $saison_demandee;
$google_sub_url = "https://www.google.com/calendar/render?cid=" . urlencode($ics_http_url);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($titre); ?></title> 
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
    
    <div class="page-header">
        <a href="index.php?saison=<?php echo $saison_demandee; ?>" class="back-button-abs">← Retour</a>
        <h1>🏆 <?php echo htmlspecialchars($titre); ?></h1>
    </div>

    <p style="text-align: center;">Mise à jour FFF : <?php echo $last_update; ?></p>

    <?php if (isset($poule_vide) && $poule_vide === true): ?>
        <div style="background: #fff3cd; color: #856404; border: 1px solid #ffeeba; padding: 10px; border-radius: 6px; margin-bottom: 20px; font-size: 0.9em; font-weight: bold;">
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

    <!-- BLOC D'ABONNEMENT PLIABLE -->
    <details class="sync-accordion">
        <summary>🗓️ Synchroniser le calendrier avec votre téléphone ▼</summary>
        <div class="sync-box">
            <!-- Option 1 : Google Calendar (Android / PC) -->
            <a href="<?php echo $google_sub_url; ?>" target="_blank"
               style="display: inline-flex; align-items: center; padding: 6px 12px; background-color: #4285F4; color: white; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 0.85em;">
                🌐 Google Calendar
            </a>

            <!-- Option 2 : Apple / Webcal (iPhone, iPad, Mac) -->
            <a href="<?php echo $ics_webcal_url; ?>" 
               style="display: inline-flex; align-items: center; padding: 6px 12px; background-color: #28a745; color: white; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 0.85em;">
                📱 Apple / iOS
            </a>

            <!-- Option 3 : Fichier .ics direct (Outlook / Fichier brut) -->
            <a href="<?php echo $ics_http_url; ?>" download 
               style="display: inline-flex; align-items: center; padding: 6px 12px; background-color: #6c757d; color: white; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 0.85em;">
                📥 Télécharger (.ics)
            </a>
        </div>
    </details>

    <?php if (!$mode_calendrier_seul): ?>
        <!-- 1. TABLEAU DU CLASSEMENT -->
        <h2>Classement</h2>
        <div class="table-responsive">   
            <table>
                <thead>
                    <tr>
                        <th>Pos.</th>
                        <th class="col-equipe">Équipe</th>
                        <th>Pts</th><th>J</th><th>G</th><th>N</th><th>P</th><th>Diff</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $pos = 1; foreach ($classement as $equipe): ?>
                    <tr>
                        <td><?php echo $pos++; ?></td>
                        <td class="col-equipe" style="font-weight: bold;">
                            <?php if ($equipe['Logo']): ?>
                                <img src="<?php echo $equipe['Logo']; ?>" style="width: 20px; vertical-align:middle; margin-right:5px;">
                            <?php endif; ?>
                            <span class="team-filter-link" 
                                  data-team="<?php echo htmlspecialchars($equipe['Nom']); ?>" 
                                  title="Voir tous les matchs de <?php echo htmlspecialchars($equipe['Nom']); ?>"
                                  style="cursor: pointer; border-bottom: 1px dashed #888;">
                                <?php echo htmlspecialchars($equipe['Nom']); ?>
                            </span>
                        </td>
                        <td style="font-weight:bold;"><?php echo $equipe['Points']; ?></td>
                        <td><?php echo $equipe['Joué']; ?></td>
                        <td><?php echo $equipe['Gagné']; ?></td>
                        <td><?php echo $equipe['Nul']; ?></td>
                        <td><?php echo $equipe['Perdu']; ?></td>
                        <td><?php echo $equipe['Diff']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <hr>
    <?php endif; ?>

    <!-- 2. TABLEAU DU CALENDRIER DU CLUB -->
    <h2>Calendrier des matchs : <?php echo htmlspecialchars($equipe_cible); ?></h2>
    <div class="table-responsive">
        <table id="equipe_focus">
            <thead>
                <tr>
                    <th>Date / Heure</th>
                    <th class="team-wrap" style="text-align: right;">Domicile</th>
                    <th style="text-align: center;">Score</th>
                    <th class="team-wrap" style="text-align: left;">Extérieur</th>
                    <th style="text-align: center;">FFF</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($matches as $m): 
                if ($m['home'] !== $equipe_cible && $m['away'] !== $equipe_cible) continue;
            ?>
                <tr>
                    <td style="font-size: 0.9em; text-align: center;">
                        <?php echo $m['display_date']; ?><br>
                        
                        <?php if ($m['status']['label'] !== 'Reporté'): ?>
                            <span style="font-size: 0.85em; color: #666;"><?php echo $m['heure']; ?></span>
                            
                            <?php if (!empty($m['google_cal_link'])): ?>
                                <a href="<?php echo $m['google_cal_link']; ?>" 
                                target="_blank" 
                                title="Ajouter à Google Calendar" 
                                style="text-decoration:none; margin-left:3px; vertical-align: middle;">📅</a>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="font-size: 0.8em; color: #999; text-decoration: line-through;"><?php echo $m['heure']; ?></span>
                        <?php endif; ?>
                    </td>
                    
                    <td class="team-wrap" style="text-align: right; <?php echo $m['style_home']; ?>">
                        <?php if (!$mode_calendrier_seul): ?>
                            <span class="team-filter-link" 
                                  data-team="<?php echo htmlspecialchars($m['home_display']); ?>" 
                                  title="Voir tous les matchs de <?php echo htmlspecialchars($m['home_display']); ?>"
                                  style="cursor: pointer; border-bottom: 1px dashed #888;">
                                <?php echo $m['home_display']; ?>
                            </span>
                        <?php else: ?>
                            <?php echo $m['home_display']; ?>
                        <?php endif; ?>
                        <?php if ($m['home_logo']): ?><img src="<?php echo $m['home_logo']; ?>" style="width:20px; vertical-align:middle; margin-left:4px;"><?php endif; ?>
                    </td>
                    <td style="text-align: center; font-weight: bold; background:#fdfdfd;">
                        <?php echo $m['score_txt']; ?>
                        <?php if (!empty($m['is_forfeit_general'])): ?>
                            <br><small style="color:red; font-size:0.7em; display:block;">FORFAIT GÉNÉRAL</small>
                        <?php elseif (!empty($m['is_forfeit'])): ?>
                            <br><small style="color:red; font-size:0.7em; display:block;">FORFAIT</small>
                        <?php endif; ?>
                    </td>
                    <td class="team-wrap" style="text-align: left; <?php echo $m['style_away']; ?>">
                        <?php if ($m['away_logo']): ?><img src="<?php echo $m['away_logo']; ?>" style="width:20px; vertical-align:middle; margin-right:4px;"><?php endif; ?>
                        <?php if (!$mode_calendrier_seul): ?>
                            <span class="team-filter-link" 
                                  data-team="<?php echo htmlspecialchars($m['away_display']); ?>" 
                                  title="Voir tous les matchs de <?php echo htmlspecialchars($m['away_display']); ?>"
                                  style="cursor: pointer; border-bottom: 1px dashed #888;">
                                <?php echo $m['away_display']; ?>
                            </span>
                        <?php else: ?>
                            <?php echo $m['away_display']; ?>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: center;">
                        <?php if (!empty($m['match_url'])): ?>
                            <a href="<?php echo htmlspecialchars($m['match_url']); ?>" 
                               target="_blank" 
                               title="Fiche officielle du match" 
                               style="text-decoration: none; font-size: 1.1em;">🔗</a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (!$mode_calendrier_seul): ?>
        <!-- 3. TABLEAU TOUS LES MATCHS (Ignoré si mode_calendrier_seul) -->
        <hr>

        <h2 id="section-tous-matchs">Tous les matchs de la poule (<span id="match-count"><?php echo count($matches); ?></span>)</h2>
        
        <!-- BANDEAU DE FILTRE ACTIF -->
        <div id="filter-banner" style="display: none; align-items: center; justify-content: space-between; background: #e8f4fd; border: 1px solid #b6d4fe; color: #084298; padding: 10px 14px; border-radius: 6px; margin-bottom: 12px; font-size: 0.9em;">
            <span>🔍 Matchs de : <strong id="filter-team-name"></strong></span>
            <button type="button" id="reset-filter-btn" style="background: #0d6efd; color: white; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer; font-weight: bold; font-size: 0.85em;">
                Tout afficher ✕
            </button>
        </div>

        <?php 
        $previous_date = null; 
        $current_bg = ''; 
        ?>

        <div class="table-responsive">
            <table id="match_detail">
                <thead>
                    <tr>
                        <th>Date / Heure</th>
                        <th class="team-wrap">Domicile</th>
                        <th>Score</th>
                        <th class="team-wrap">Extérieur</th>
                        <th style="text-align: center;">FFF</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($matches as $m): 
                    if ($previous_date !== $m['raw_date'] && $previous_date !== null) {
                        $current_bg = ($current_bg === '') ? 'background-color: #f0f0f0;' : '';
                    }
                    $previous_date = $m['raw_date'];
                    
                    $home_name_html = ($m['home'] === $equipe_cible) ? '<strong>'.$m['home_display'].'</strong>' : $m['home_display'];
                    $away_name_html = ($m['away'] === $equipe_cible) ? '<strong>'.$m['away_display'].'</strong>' : $m['away_display'];

                    $style_home_all = '';
                    $style_away_all = '';
                    
                    if ($m['vainqueur'] !== 'À venir') {
                        $colors = ['win' => '#d4edda', 'lose' => '#f8d7da', 'draw' => '#fff3cd'];
                        
                        if ($m['vainqueur'] === $m['home']) {
                            $style_home_all = "background:{$colors['win']}; font-weight:bold;";
                            $style_away_all = "background:{$colors['lose']};";
                        } elseif ($m['vainqueur'] === $m['away']) {
                            $style_home_all = "background:{$colors['lose']};";
                            $style_away_all = "background:{$colors['win']}; font-weight:bold;";
                        } else {
                            $style_home_all = "background:{$colors['draw']};";
                            $style_away_all = "background:{$colors['draw']};";
                        }
                    }
                ?>
                    <tr data-home="<?php echo htmlspecialchars($m['home_display']); ?>" 
                        data-away="<?php echo htmlspecialchars($m['away_display']); ?>" 
                        data-raw-date="<?php echo htmlspecialchars($m['raw_date']); ?>"
                        style="<?php echo $current_bg; ?>">
                        <td style="text-align: center;">
                            <?php echo $m['display_date']; ?><br>
                            
                            <span style="font-size: 0.85em; color: #666;">
                                <?php if ($m['status']['label'] === 'Reporté'): ?>
                                    <span style="text-decoration: line-through; color: #999;"><?php echo $m['heure']; ?></span>
                                <?php else: ?>
                                    <?php echo $m['heure']; ?>
                                <?php endif; ?>
                                
                                <div class="info-tooltip">?
                                    <span class="tooltiptext">
                                        <strong>Journée :</strong> <?php echo $m['journee']; ?><br>
                                        <strong>Terrain :</strong> <?php echo $m['surface']; ?><br>
                                        <span class="<?php echo $m['status']['class']; ?>"><?php echo $m['status']['label']; ?></span>
                                    </span>
                                </div>
                            </span>
                        </td>
                        
                        <td class="team-wrap" style="text-align: right; <?php echo $style_home_all; ?>">
                            <span class="team-filter-link" 
                                  data-team="<?php echo htmlspecialchars($m['home_display']); ?>" 
                                  title="Filtrer les matchs de <?php echo htmlspecialchars($m['home_display']); ?>"
                                  style="cursor: pointer;">
                                <?php echo $home_name_html; ?>
                            </span>
                            <?php if ($m['home_logo']): ?><img src="<?php echo $m['home_logo']; ?>" style="width:20px; vertical-align:middle; margin-left:4px;"><?php endif; ?>
                        </td>
                        
                        <td style="text-align: center; font-weight: bold; background:#fdfdfd;">
                            <?php echo $m['score_txt']; ?>
                            <?php if (!empty($m['is_forfeit_general'])): ?>
                                <br><small style="color:red; font-size:0.7em; display:block;">FORFAIT GÉNÉRAL</small>
                            <?php elseif (!empty($m['is_forfeit'])): ?>
                                <br><small style="color:red; font-size:0.7em; display:block;">FORFAIT</small>
                            <?php endif; ?>
                        </td>
                        
                        <td class="team-wrap" style="text-align: left; <?php echo $style_away_all; ?>">
                            <?php if ($m['away_logo']): ?><img src="<?php echo $m['away_logo']; ?>" style="width:20px; vertical-align:middle; margin-right:4px;"><?php endif; ?>
                            <span class="team-filter-link" 
                                  data-team="<?php echo htmlspecialchars($m['away_display']); ?>" 
                                  title="Filtrer les matchs de <?php echo htmlspecialchars($m['away_display']); ?>"
                                  style="cursor: pointer;">
                                <?php echo $away_name_html; ?>
                            </span>
                        </td>
                        
                        <td style="text-align: center;">
                            <?php if (!empty($m['match_url'])): ?>
                                <a href="<?php echo htmlspecialchars($m['match_url']); ?>" 
                                   target="_blank" 
                                   title="Fiche officielle du match" 
                                   style="text-decoration: none; font-size: 1.1em;">🔗</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php 
    $config_brut = json_decode(@file_get_contents('config.json'), true);
    $nom_club_footer = $config_brut['club']['nom_complet'] ?? $equipe_cible; 
    ?>
    <div class="footer">
        <p>Propulsé par <a href="https://github.com/GeoHolz/Open-FFF-Stats/" target="_blank">Open-FFF-Stats</a> • <?php echo htmlspecialchars($nom_club_footer); ?></p>
    </div>
    </div>

    <?php if (!$mode_calendrier_seul): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const filterLinks = document.querySelectorAll('.team-filter-link');
        const rows = document.querySelectorAll('#match_detail tbody tr');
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

            rows.forEach((row) => {
                const home = row.getAttribute('data-home');
                const away = row.getAttribute('data-away');

                if (home === teamName || away === teamName) {
                    row.style.display = '';
                    row.style.backgroundColor = (visibleCount % 2 === 1) ? '#f9f9f9' : '#ffffff';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            filterTeamName.textContent = teamName;
            matchCount.textContent = visibleCount;
            filterBanner.style.display = 'flex';

            if (shouldScroll && targetSection) {
                targetSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        function resetFilter() {
            activeTeam = null;
            let prevDate = null;
            let currentBg = '';

            rows.forEach((row) => {
                const rawDate = row.getAttribute('data-raw-date');
                if (prevDate !== rawDate && prevDate !== null) {
                    currentBg = (currentBg === '') ? '#f0f0f0' : '';
                }
                prevDate = rawDate;

                row.style.display = '';
                row.style.backgroundColor = currentBg;
            });

            matchCount.textContent = rows.length;
            filterBanner.style.display = 'none';
        }

        filterLinks.forEach((link) => {
            link.addEventListener('click', function () {
                const team = this.getAttribute('data-team');
                if (team) {
                    applyTeamFilter(team, true);
                }
            });
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', resetFilter);
        }
    });
    </script>
    <?php endif; ?>
</body>
</html>