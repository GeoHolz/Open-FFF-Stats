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
// A. Préparation du calendrier du club :
//    À venir (chronologique) puis joués (du plus récent au plus ancien)
// ============================================================
$club_upcoming = [];
$club_played   = [];

foreach ($matches as $m) {
    if ($m['home'] !== $equipe_cible && $m['away'] !== $equipe_cible) {
        continue;
    }
    if (($m['vainqueur'] ?? 'À venir') === 'À venir') {
        $club_upcoming[] = $m;
    } else {
        $club_played[] = $m;
    }
}

$club_played = array_reverse($club_played);

$club_matches_ordered = [];
foreach ($club_upcoming as $idx => $m) {
    $m['_is_highlight']    = ($idx === 0);
    $m['_highlight_label'] = ($idx === 0) ? '⏭️ Prochain match' : '';
    $club_matches_ordered[] = $m;
}
foreach ($club_played as $idx => $m) {
    $m['_is_highlight']    = ($idx === 0);
    $m['_highlight_label'] = ($idx === 0) ? '🏁 Dernier résultat' : '';
    $club_matches_ordered[] = $m;
}

$club_highlight_count = count(array_filter($club_matches_ordered, fn($m) => $m['_is_highlight']));

// ============================================================
// B. Préparation des matchs de la poule :
//    Repérage de la dernière journée jouée et de la prochaine journée
// ============================================================
$last_played_group   = null;
$next_upcoming_group = null;

foreach ($matches as $m) {
    $group_key = !empty($m['journee']) ? 'J' . $m['journee'] : ($m['raw_date'] ?? '');
    if (($m['vainqueur'] ?? 'À venir') !== 'À venir') {
        $last_played_group = $group_key;
    } elseif ($next_upcoming_group === null) {
        $next_upcoming_group = $group_key;
    }
}

$key_round_count = 0;
$dates_with_key_round = [];
$matches_meta = [];

foreach ($matches as $idx => $m) {
    $group_key    = !empty($m['journee']) ? 'J' . $m['journee'] : ($m['raw_date'] ?? '');
    $is_key_round = ($last_played_group === null && $next_upcoming_group === null)
        || ($group_key === $last_played_group)
        || ($group_key === $next_upcoming_group);

    $matches[$idx]['_is_key_round'] = $is_key_round;
    if ($is_key_round) {
        $key_round_count++;
        $dates_with_key_round[$m['raw_date'] ?? ''] = true;
    }

    $matches_meta[] = [
        'home'         => $m['home_display'],
        'away'         => $m['away_display'],
        'is_key_round' => $is_key_round,
    ];
}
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

    <div class="container" x-data="matchBoard(<?php echo count($matches); ?>, <?php echo htmlspecialchars(json_encode($matches_meta), ENT_QUOTES, 'UTF-8'); ?>)">

        <?php if (isset($poule_vide) && $poule_vide === true): ?>
            <div class="alert-banner-cache">
                ⚠️ Note : L'API FFF a renvoyé des données vides (Poule modifiée ou terminée). Affichage des dernières données du cache préservées.
            </div>
        <?php endif; ?>

        <?php if (!$mode_calendrier_seul): ?>
            <!-- 1. TABLEAU DU CLASSEMENT ÉPURÉ + FORME + SÉLECTEUR MOBILE FOTMOB -->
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
                                          :class="{ 'is-active': activeTeam === <?php echo $nom_js; ?> }"
                                          @click="toggleTeam(<?php echo $nom_js; ?>)"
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

            <hr>
        <?php endif; ?>

        <!-- 2. CARTES DU CALENDRIER DU CLUB (Prochain + Dernier par défaut) -->
        <h2 <?php echo $mode_calendrier_seul ? 'style="margin-top: 0;"' : ''; ?>>
            Calendrier : <?php echo htmlspecialchars($equipe_cible); ?>
            <span class="section-count-badge"><?php echo count($club_matches_ordered); ?></span>
        </h2>

        <div class="match-list" id="equipe_focus">
            <?php foreach ($club_matches_ordered as $m): 
                renderMatchCard($m, [
                    'equipe_cible'      => $equipe_cible,
                    'perspective_club'  => true,
                    'enable_filter'     => false,
                    'is_club_card'      => true,
                    'is_club_highlight' => $m['_is_highlight'],
                    'highlight_label'   => $m['_highlight_label'],
                ]);
            endforeach; ?>
        </div>

        <?php if (count($club_matches_ordered) > $club_highlight_count): ?>
            <div class="list-toggle-wrapper">
                <button type="button" class="btn-toggle-list" @click="showAllClubMatches = !showAllClubMatches"
                        x-text="showAllClubMatches ? '▲ Réduire le calendrier' : '▼ Voir tout le calendrier (<?php echo count($club_matches_ordered); ?> matchs)'">
                </button>
            </div>
        <?php endif; ?>

        <?php if (!$mode_calendrier_seul): ?>
            <!-- 3. CARTES DES MATCHS DE LA POULE (Dernière & prochaine journée par défaut) -->
            <hr>

            <h2 id="section-tous-matchs">
                <span x-text="activeTeam ? 'Matchs de la poule' : (showAllPoolMatches ? 'Tous les matchs de la poule' : 'Journées récente & à venir')">Journées récente &amp; à venir</span>
                <span class="section-count-badge" x-text="visiblePoolMatchCount"><?php echo $key_round_count; ?></span>
            </h2>
            
            <!-- BANDEAU DE FILTRE ACTIF PAR ÉQUIPE -->
            <div id="filter-banner" x-show="activeTeam" style="display: flex;" x-cloak>
                <span>🔍 Matchs de : <strong x-text="activeTeam"></strong></span>
                <button type="button" id="reset-filter-btn" @click="activeTeam = null">
                    Tout afficher ✕
                </button>
            </div>

            <div class="match-list" id="match_detail">
                <?php 
                $previous_date = null;
                foreach ($matches as $m): 
                    $raw_date = $m['raw_date'] ?? '';
                    if ($previous_date !== $raw_date):
                        $previous_date = $raw_date;
                        $header_label  = $m['date_clean'] ?: $m['display_date'];
                        if (!empty($m['journee'])) {
                            $header_label .= ' • Journée ' . $m['journee'];
                        }
                        $has_key_round = !empty($dates_with_key_round[$raw_date]);
                ?>
                    <div class="match-date-divider" x-show="isPoolDividerVisible(<?php echo $has_key_round ? 'true' : 'false'; ?>)">
                        <?php echo htmlspecialchars($header_label); ?>
                    </div>
                <?php endif; ?>

                <?php
                    renderMatchCard($m, [
                        'equipe_cible'     => $equipe_cible,
                        'perspective_club' => false,
                        'enable_filter'    => true,
                        'is_key_round'     => $m['_is_key_round'],
                    ]);
                endforeach; ?>
            </div>

            <?php if (count($matches) > $key_round_count): ?>
                <div class="list-toggle-wrapper" x-show="!activeTeam">
                    <button type="button" class="btn-toggle-list" @click="showAllPoolMatches = !showAllPoolMatches"
                            x-text="showAllPoolMatches ? '▲ Revenir aux journées récente & à venir' : '▼ Afficher toutes les journées (<?php echo count($matches); ?> matchs)'">
                    </button>
                </div>
            <?php endif; ?>
        <?php endif; ?>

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