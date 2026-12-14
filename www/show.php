<?php
// show.php
require_once __DIR__ . '/includes/get_data.php';
require_once __DIR__ . '/includes/ui_helpers.php';

// 1. Récupération des paramètres de l'URL
$compet_slug     = $_GET['compet'] ?? 'u11';
$phase_demandee  = isset($_GET['phase']) ? (int)$_GET['phase'] : null;
$saison_demandee = $_GET['saison'] ?? null;

// 2. Appel de notre fonction
$data = recupererDonnees($compet_slug, $phase_demandee, $saison_demandee);

// On extrait les variables pour l'affichage
$titre                = $data['titre'];
$poule_name           = $data['poule_name'] ?? '';
$last_update          = $data['last_update'];
$equipe_cible         = $data['equipe_cible'];
$classement           = $data['classement'];
$matches              = $data['matches'];
$poule_vide           = $data['poule_vide'];
$phase_active         = $data['phase_active'];
$liste_phases         = $data['liste_phases'];
$saison_active        = $data['saison_active'];
$mode_calendrier_seul = $data['mode_calendrier_seul'] ?? false;

// Sous-titre affiché dans le header sous le nom du club (ex: "U11 • POULE J")
$header_subtitle = strtoupper($compet_slug) . ($poule_name !== '' ? ' • ' . $poule_name : '');

// ============================================================
// A. Préparation de la liste des équipes pour le sélecteur
//    (Club cible épinglé en premier, puis toutes les équipes)
// ============================================================
$club_teams_options  = [];
$other_teams_options = [];

foreach ($matches as $m) {
    foreach (['home', 'away'] as $side) {
        $raw_name     = $m[$side] ?? '';
        $display_name = $m[$side . '_display'] ?? '';
        if ($display_name === '') continue;

        if (mb_strtolower(trim($raw_name)) === mb_strtolower(trim($equipe_cible))) {
            $club_teams_options[$display_name] = $display_name;
        } else {
            $other_teams_options[$display_name] = $display_name;
        }
    }
}
asort($club_teams_options);
asort($other_teams_options);

// ============================================================
// B. Repérage de la journée cible pour l'atterrissage auto
//    (Prochaine journée réellement à venir, ou dernière jouée)
// ============================================================
$next_upcoming_date = null;
$last_played_date   = null;
$matches_meta       = [];
$today              = date('Y-m-d');

foreach ($matches as $m) {
    $raw_date     = $m['raw_date'] ?? '';
    $is_postponed = !empty($m['is_postponed']);
    $is_past_date = (preg_match('/^\d{4}-\d{2}-\d{2}/', $raw_date) && substr($raw_date, 0, 10) < $today);
    $is_upcoming  = (($m['vainqueur'] ?? 'À venir') === 'À venir') && !$is_postponed && !$is_past_date;

    if (($m['vainqueur'] ?? 'À venir') !== 'À venir') {
        if ($raw_date !== '') {
            $last_played_date = $raw_date;
        }
    } elseif ($is_upcoming && $next_upcoming_date === null && $raw_date !== '') {
        $next_upcoming_date = $raw_date;
    }

    $matches_meta[] = [
        'raw_date'  => $raw_date,
        'home'      => $m['home_display'],
        'away'      => $m['away_display'],
        'upcoming'  => $is_upcoming,
        'postponed' => $is_postponed,
    ];
}

$anchor_date = $next_upcoming_date ?? $last_played_date;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coup d'Envoi - <?php echo htmlspecialchars($titre); ?></title> 
    <meta name="theme-color" content="#0b1222">
    <script>if(localStorage.getItem('coup_denvoi_theme')==='light')document.documentElement.setAttribute('data-theme','light');</script>
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo filemtime('assets/css/style.css'); ?>">
    <link rel="icon" type="image/png" href="/assets/icons/favicon-96x96.png" sizes="96x96">
    <link rel="icon" type="image/svg+xml" href="/assets/icons/favicon.svg">
    <link rel="shortcut icon" href="/assets/icons/favicon.ico">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-title" content="Coup d'Envoi">
    <link rel="manifest" href="/site.webmanifest">
    <script src="assets/js/app.js?v=<?php echo filemtime('assets/js/app.js'); ?>" defer></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="container" x-data="matchBoard(<?php echo count($matches); ?>, <?php echo htmlspecialchars(json_encode($matches_meta), ENT_QUOTES, 'UTF-8'); ?>, <?php echo $mode_calendrier_seul ? "'matchs'" : "'classement'"; ?>)">

        <?php if (isset($poule_vide) && $poule_vide === true): ?>
            <div class="alert-banner-cache">
                ⚠️ Note : L'API FFF a renvoyé des données vides (Poule modifiée ou terminée). Affichage des dernières données du cache préservées.
            </div>
        <?php endif; ?>

        <!-- BARRE STICKY UNIFIÉE (Onglets + Sélecteur d'équipe sur 1 seule ligne) -->
        <div class="sticky-subnav-dock" role="tablist" aria-label="Navigation compétition">
            <?php if (!$mode_calendrier_seul): ?>
                <button type="button"
                        role="tab"
                        class="fotmob-tab-btn"
                        :class="{ 'is-active': activeTab === 'classement', 'is-compact': activeTab === 'matchs' }"
                        :aria-selected="activeTab === 'classement'"
                        @click="switchTab('classement')">
                    <span aria-hidden="true">📊</span>
                    <span>Classement</span>
                </button>

                <button type="button"
                        role="tab"
                        class="fotmob-tab-btn"
                        x-show="activeTab === 'classement'"
                        :aria-selected="false"
                        @click="switchTab('matchs')">
                    <span aria-hidden="true">⚽</span>
                    <span>Matchs</span>
                    <span class="fotmob-tab-count"><?php echo count($matches); ?></span>
                </button>
            <?php endif; ?>

            <!-- Sélecteur d'équipe intégré sur la même ligne dès que l'onglet Matchs est actif -->
            <div class="inline-team-filter" x-show="activeTab === 'matchs'" <?php echo !$mode_calendrier_seul ? 'x-cloak' : ''; ?>>
                <select id="team-filter-select" x-model="activeTeam" @change="scrollToCurrentRound()" aria-label="Filtrer par équipe">
                    <option value="all">⚽ Toutes les équipes (<?php echo count($matches); ?>)</option>
                    <?php foreach ($club_teams_options as $team_opt): ?>
                        <option value="<?php echo htmlspecialchars($team_opt, ENT_QUOTES, 'UTF-8'); ?>">
                            ⭐ <?php echo htmlspecialchars($team_opt); ?>
                        </option>
                    <?php endforeach; ?>
                    <?php foreach ($other_teams_options as $team_opt): ?>
                        <option value="<?php echo htmlspecialchars($team_opt, ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo htmlspecialchars($team_opt); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="button"
                        class="btn-clear-team-compact"
                        x-show="activeTeam !== 'all'"
                        x-cloak
                        @click="activeTeam = 'all'; scrollToCurrentRound()"
                        title="Afficher toutes les équipes"
                        aria-label="Afficher toutes les équipes">
                    ✕
                </button>
            </div>
        </div>

        <?php if (!$mode_calendrier_seul): ?>
            <!-- ============================================================ -->
            <!-- ONGLET 1 : CLASSEMENT                                        -->
            <!-- ============================================================ -->
            <section x-show="activeTab === 'classement'" role="tabpanel">
                <div class="standings-header-row" style="margin-top: 0;">
                    <h2>Classement</h2>
                    <div class="standings-view-switcher" role="tablist" aria-label="Mode d'affichage du classement">
                        <button type="button" class="view-switch-btn" :class="{ 'is-active': standingsView === 'simple' }" @click="standingsView = 'simple'">Simple</button>
                        <button type="button" class="view-switch-btn" :class="{ 'is-active': standingsView === 'detail' }" @click="standingsView = 'detail'">Détaillé</button>
                        <button type="button" class="view-switch-btn" :class="{ 'is-active': standingsView === 'forme' }" @click="standingsView = 'forme'">Forme</button>
                    </div>
                </div>

                <div class="table-responsive" :class="'view-' + standingsView">   
                    <table class="standings-table">
                        <thead>
                            <tr>
                                <th>Pos.</th>
                                <th class="col-equipe">Équipe</th>
                                <th class="col-forme">Forme</th>
                                <th>Pts</th>
                                <th class="col-j">J</th>
                                <th class="col-gnp">G</th>
                                <th class="col-gnp">N</th>
                                <th class="col-gnp">P</th>
                                <th class="col-diff">Diff</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $pos = 1; foreach ($classement as $equipe): 
                                $is_target = (mb_strtolower(trim($equipe['Nom'])) === mb_strtolower(trim($equipe_cible)));
                                $pos_class = ($pos <= 3) ? 'pos-' . $pos : '';
                                $nom_js    = htmlspecialchars(json_encode($equipe['Nom']), ENT_QUOTES, 'UTF-8');
                                $nom_title = htmlspecialchars($equipe['Nom'], ENT_QUOTES, 'UTF-8');
                                $forme     = $equipe['Forme'] ?? [];
                                $nb_forme  = count($forme);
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
                                              @click="selectTeamAndViewMatches(<?php echo $nom_js; ?>)"
                                              title="Voir tous les matchs de <?php echo $nom_title; ?>">
                                            <?php echo htmlspecialchars($equipe['Nom']); ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="col-forme">
                                    <div class="form-pills-row" aria-label="Forme sur les 5 derniers matchs">
                                        <?php for ($i = 0; $i < 5; $i++): ?>
                                            <?php if ($i < $nb_forme): 
                                                $res = $forme[$i];
                                                $cls = ($res === 'V') ? 'form-win' : (($res === 'D') ? 'form-lose' : 'form-draw');
                                                $is_latest = ($i === $nb_forme - 1) ? ' is-latest' : '';
                                            ?>
                                                <span class="form-pill <?php echo $cls . $is_latest; ?>"><?php echo $res; ?></span>
                                            <?php else: ?>
                                                <span class="form-pill form-empty">-</span>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </div>
                                </td>
                                <td><span class="pts-pill"><?php echo $equipe['Points']; ?></span></td>
                                <td class="col-j"><?php echo $equipe['Joué']; ?></td>
                                <td class="col-gnp"><?php echo $equipe['Gagné']; ?></td>
                                <td class="col-gnp"><?php echo $equipe['Nul']; ?></td>
                                <td class="col-gnp"><?php echo $equipe['Perdu']; ?></td>
                                <td class="col-diff"><?php echo $equipe['Diff']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>

        <!-- ============================================================ -->
        <!-- ONGLET 2 : MATCHS DE LA PHASE                                -->
        <!-- ============================================================ -->
        <section x-show="activeTab === 'matchs'" <?php echo !$mode_calendrier_seul ? 'x-cloak' : ''; ?> role="tabpanel">
            <div class="match-list" id="match_detail">
                <?php 
                $previous_date  = null;
                $anchor_placed  = false;

                foreach ($matches as $m): 
                    $raw_date = $m['raw_date'] ?? '';
                    if ($previous_date !== $raw_date):
                        $previous_date = $raw_date;
                        $base_date     = $m['date_clean'] ?: trim(preg_replace('/\s+/', ' ', strip_tags(str_replace(['<br>', '<br/>', '<br />'], ' ', $m['display_date']))));
                        $header_label  = $base_date;
                        if (!empty($m['journee'])) {
                            $header_label .= ' • Journée ' . $m['journee'];
                        }
                        $raw_date_attr = htmlspecialchars($raw_date, ENT_QUOTES, 'UTF-8');

                        $is_anchor = (!$anchor_placed && $anchor_date !== null && $raw_date === $anchor_date);
                        if ($is_anchor) {
                            $anchor_placed = true;
                        }
                ?>
                    <div <?php echo $is_anchor ? 'id="next-matchday-anchor"' : ''; ?>
                         data-raw-date="<?php echo $raw_date_attr; ?>"
                         class="match-date-divider<?php echo $is_anchor ? ' is-current-round' : ''; ?>"
                         x-show="isPoolDateVisible('<?php echo $raw_date_attr; ?>')">
                        <span><?php echo htmlspecialchars($header_label); ?></span>
                        <?php if ($is_anchor && $next_upcoming_date !== null): ?>
                            <span class="round-anchor-badge">Prochaine journée</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php
                    renderMatchCard($m, [
                        'equipe_cible'     => $equipe_cible,
                        'perspective_club' => false,
                        'enable_filter'    => true,
                        'is_key_round'     => true,
                    ]);
                endforeach; ?>
            </div>
        </section>

        <!-- POPUP FICHE MATCH -->
        <?php renderMatchModal(); ?>

        <?php 
        $config_brut = json_decode(@file_get_contents(__DIR__ . '/config/config.json'), true);
        $nom_club_footer = $config_brut['club']['nom_complet'] ?? $equipe_cible; 
        ?>
        <div class="footer">
            <p class="footer-meta">Mise à jour FFF : <?php echo htmlspecialchars($last_update); ?></p>
            <p>Propulsé par <a href="https://github.com/GeoHolz/Open-FFF-Stats/" target="_blank">Open-FFF-Stats</a> • <?php echo htmlspecialchars($nom_club_footer); ?></p>
        </div>
    </div>
</body>
</html>