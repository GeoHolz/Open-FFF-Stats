<?php
// global.php
require_once __DIR__ . '/includes/get_data.php';
require_once __DIR__ . '/includes/ui_helpers.php';

// 1. Récupération de la saison et de la phase choisies dans l'URL
$saison_demandee = $_GET['saison'] ?? null;
$phase_demandee  = isset($_GET['phase']) ? (int)$_GET['phase'] : null;

// 2. Appel du calendrier général
$donnees_globales = recupererCalendrierGlobal($saison_demandee, $phase_demandee);
$saison_active    = $donnees_globales['saison_active'];
$phase_active     = $donnees_globales['phase_active'];
$raw_matches      = $donnees_globales['matches'];

// Extraction dynamique des informations du club
$nom_club_court   = $donnees_globales['club']['nom_court'] ?? 'MON CLUB';
$nom_club_complet = $donnees_globales['club']['nom_complet'] ?? 'Mon Club';

// Sous-titre affiché dans le header sous le nom du club
$header_subtitle = 'Calendrier Général';

// ============================================================
// Tri & repérage des journées clés (même logique que show.php) :
// 1. Matchs à venir (du plus proche au plus lointain)
// 2. Matchs passés (du plus récent au plus ancien)
// ============================================================
$today_ymd = date('Y-m-d');
$upcoming_matches = [];
$past_matches     = [];

foreach ($raw_matches as $m) {
    $raw_date     = $m['raw_date'] ?? '';
    $is_postponed = (($m['status']['label'] ?? '') === 'Reporté');
    $is_future    = ($raw_date !== '' && $raw_date >= $today_ymd);

    if (($m['vainqueur'] ?? 'À venir') === 'À venir' && !$is_postponed && $is_future) {
        $upcoming_matches[] = $m;
    } else {
        $past_matches[] = $m;
    }
}

$past_matches = array_reverse($past_matches);

$next_upcoming_date = !empty($upcoming_matches) ? ($upcoming_matches[0]['raw_date'] ?? null) : null;
$last_played_date   = !empty($past_matches) ? ($past_matches[0]['raw_date'] ?? null) : null;

$matches = array_merge($upcoming_matches, $past_matches);

$categories_disponibles = [];
$matches_meta           = [];
$key_round_count        = 0;

foreach ($matches as $idx => $m) {
    $cat_label = trim($m['categorie'] ?? '');
    $cat_slug  = strtolower($cat_label);
    $raw_date  = $m['raw_date'] ?? '';

    if ($cat_slug !== '' && !isset($categories_disponibles[$cat_slug])) {
        $categories_disponibles[$cat_slug] = $cat_label;
    }

    $is_next_date = ($next_upcoming_date !== null && $raw_date !== '' && $raw_date === $next_upcoming_date);
    $is_last_date = ($last_played_date !== null && $raw_date !== '' && $raw_date === $last_played_date);
    $is_key_round = ($next_upcoming_date === null && $last_played_date === null) || $is_next_date || $is_last_date;

    $highlight_label = '';
    if ($is_next_date) {
        $highlight_label = '⏭️ Prochain match';
    } elseif ($is_last_date) {
        $highlight_label = '🏁 Dernier résultat';
    }

    $matches[$idx]['_is_key_round']    = $is_key_round;
    $matches[$idx]['_highlight_label'] = $highlight_label;

    if ($is_key_round) {
        $key_round_count++;
    }

    $matches_meta[] = [
        'raw_date'     => $raw_date,
        'cat'          => $cat_slug,
        'is_key_round' => $is_key_round,
    ];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coup d'Envoi - Calendrier Général <?php echo htmlspecialchars($nom_club_court); ?></title>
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

        <p style="text-align: center; margin-top: 0;">
            <span x-text="selectedCategory !== 'all' ? 'Rencontres de la catégorie' : (showAllGlobalMatches ? 'Toutes les rencontres de la phase' : 'Prochaine & dernière journées')">Prochaine &amp; dernière journées</span>
            • <span class="section-count-badge"><span x-text="visibleGlobalCount"><?php echo $key_round_count; ?></span> match(s)</span>
        </p>

        <?php if (empty($matches)): ?>
            <p style="text-align: center; margin: 40px 0;">Aucun match trouvé pour cette période.</p>
        <?php else: ?>
            <!-- BARRE DE FILTRES RAPIDES PAR CATÉGORIE -->
            <div class="global-filters-bar">
                <div class="filter-pills-group">
                    <button type="button" 
                            class="filter-pill" 
                            :class="{ 'is-active': selectedCategory === 'all' }" 
                            @click="selectedCategory = 'all'">
                        Toutes
                    </button>
                    <?php foreach ($categories_disponibles as $slug => $label): ?>
                        <button type="button" 
                                class="filter-pill" 
                                :class="{ 'is-active': selectedCategory === '<?php echo htmlspecialchars($slug, ENT_QUOTES, 'UTF-8'); ?>' }" 
                                @click="toggleCategory('<?php echo htmlspecialchars($slug, ENT_QUOTES, 'UTF-8'); ?>')">
                            <?php echo htmlspecialchars($label); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- LISTE DES MATCHS -->
            <div class="match-list" id="equipe_focus">
                <?php 
                $previous_date = null;

                foreach ($matches as $m): 
                    $raw_date = $m['raw_date'] ?? '';
                    if ($previous_date !== $raw_date):
                        $previous_date = $raw_date;
                        $header_label  = $m['date_clean'] ?: $m['display_date'];
                        $raw_date_attr = htmlspecialchars($raw_date, ENT_QUOTES, 'UTF-8');
                ?>
                    <div class="match-date-divider" x-show="isGlobalDateGroupVisible('<?php echo $raw_date_attr; ?>')">
                        <?php echo htmlspecialchars($header_label); ?>
                    </div>
                <?php endif; ?>

                <?php
                    renderMatchCard($m, [
                        'nom_club_court'  => $nom_club_court,
                        'show_category'   => true,
                        'is_key_round'    => $m['_is_key_round'],
                        'highlight_label' => $m['_highlight_label'],
                    ]);
                endforeach; ?>
            </div>

            <?php if (count($matches) > $key_round_count): ?>
                <div class="list-toggle-wrapper" x-show="selectedCategory === 'all'">
                    <button type="button" class="btn-toggle-list" @click="showAllGlobalMatches = !showAllGlobalMatches"
                            x-text="showAllGlobalMatches ? '▲ Revenir aux journées récente & à venir' : '▼ Afficher tout le calendrier (<?php echo count($matches); ?> matchs)'">
                    </button>
                </div>
            <?php endif; ?>

            <p x-show="visibleGlobalCount === 0" x-cloak style="text-align: center; margin: 35px 0;">
                Aucun match ne correspond à cette catégorie.
            </p>
        <?php endif; ?>

        <!-- POPUP FICHE MATCH -->
        <?php renderMatchModal(); ?>

        <div class="footer">
            <p>Propulsé par <a href="https://github.com/GeoHolz/Open-FFF-Stats/" target="_blank">Open-FFF-Stats</a> • <?php echo htmlspecialchars($nom_club_complet); ?></p>
        </div>
    </div>
</body>
</html>