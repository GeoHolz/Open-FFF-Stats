<?php
// index.php
require_once __DIR__ . '/includes/get_data.php';

$saison_param = $_GET['saison'] ?? null;
$phase_param  = isset($_GET['phase']) ? (int)$_GET['phase'] : null;

$data_saison  = recupererDonnees(null, $phase_param, $saison_param);

$saison_active = $data_saison['saison_active'];
$phase_active  = $data_saison['phase_active'];
$configs       = $data_saison['competitions'];

$config_brut   = json_decode(@file_get_contents(__DIR__ . '/config/config.json'), true);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coup d'Envoi - Suivi des Championnats</title>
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

    <div class="container">
        <!-- Bouton Calendrier Global -->
        <div style="margin-bottom: 22px;">
            <a href="global.php?saison=<?php echo urlencode($saison_active); ?>&phase=<?php echo (int)$phase_active; ?>" class="btn-global-calendar">
                📅 Calendrier Général <?php echo htmlspecialchars($config_brut['club']['nom_court'] ?? ''); ?>
            </a>
        </div>

        <div class="links-grid">
            <?php foreach ($configs as $slug => $data): ?>
                <?php 
                    $titre_complet = $data['titre'];
                    $parts = explode('-', $titre_complet);
                    $titre_principal = trim($parts[0]);
                    $sous_titre = isset($parts[1]) ? trim($parts[1]) : '';
                ?>
                
                <a href="show.php?compet=<?php echo urlencode($slug); ?>&saison=<?php echo urlencode($saison_active); ?>&phase=<?php echo (int)$phase_active; ?>" class="link-card">
                    🏆 <?php echo htmlspecialchars($titre_principal); ?>
                    <?php if ($sous_titre): ?>
                        <span>(<?php echo htmlspecialchars($sous_titre); ?>)</span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- ENCADRÉ D'INFORMATION CHAMPIONNAT VS COUPES -->
        <div class="info-banner-warning">
            📌 <strong>Information aux parents et éducateurs :</strong><br>
            Cet outil recense uniquement les matchs et classements des <strong>championnats réguliers</strong>. Les rencontres de Coupe (Coupe FFF, Festival Pitch U13, etc.) et les matchs amicaux ne sont pas intégrés ici. Seuls les entraîneurs détiennent les informations officielles pour l'ensemble des convocations.
        </div>

        <?php 
        $nom_club_footer = $config_brut['club']['nom_complet'] ?? 'Mon Club'; 
        ?>        
        <div class="footer">
            <p class="footer-meta">Mise à jour automatique toutes les 4 heures.</p>
            <p>
                Propulsé par 
                <a href="https://github.com/GeoHolz/Open-FFF-Stats/" target="_blank" style="display: inline-flex; align-items: center;">
                    <img src="https://github.githubassets.com/images/modules/logos_page/GitHub-Mark.png" 
                         width="20" 
                         height="20" 
                         style="margin-right: 8px; background: #fff; border-radius: 50%; padding: 1px;" 
                         alt="GitHub">
                    Open-FFF-Stats
                </a> 
                - <?php echo htmlspecialchars($nom_club_footer); ?>
            </p>
        </div>
    </div>
</body>
</html>