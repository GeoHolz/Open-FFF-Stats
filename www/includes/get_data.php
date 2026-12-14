<?php
// includes/get_data.php
date_default_timezone_set('Europe/Paris');

function recupererCalendrierGlobal($saison = null, $phase_demandee = null) {
    $config_file = __DIR__ . "/../config/config.json";
    $config_json = @file_get_contents($config_file);
    if (!$config_json) die("Erreur : Fichier de configuration unique introuvable.");
    
    $config_global = json_decode($config_json, true);
    $saison_active = $saison ?? ($config_global['saison_par_defaut'] ?? '2026_2027');
    $club_info = $config_global['club'] ?? ['nom_court' => 'MON CLUB', 'nom_complet' => 'Mon Club FC'];

    if (!isset($config_global['saisons'][$saison_active])) {
        return [];
    }

    $competitions = $config_global['saisons'][$saison_active];
    $tous_les_matchs = [];
    $toutes_phases = [];

    foreach ($competitions as $slug => $conf) {
        if (!empty($conf['phases'])) {
            foreach (array_keys($conf['phases']) as $p_id) {
                $toutes_phases[(int)$p_id] = (int)$p_id;
            }
        }

        $donnees = recupererDonnees($slug, $phase_demandee, $saison_active);
        $equipe_cible = $donnees['equipe_cible'];

        foreach ($donnees['matches'] as $m) {
            if ($m['home'] === $equipe_cible || $m['away'] === $equipe_cible) {
                $m['categorie'] = strtoupper($slug);
                $m['titre_categorie'] = $donnees['titre'];
                $tous_les_matchs[] = $m;
            }
        }
    }

    sort($toutes_phases);
    $phase_active = ($phase_demandee !== null && in_array((int)$phase_demandee, $toutes_phases, true))
        ? (int)$phase_demandee
        : (!empty($toutes_phases) ? end($toutes_phases) : 1);

    usort($tous_les_matchs, function($a, $b) {
        return strcmp($a['raw_date'], $b['raw_date']);
    });

    return [
        'club' => $club_info,
        'saison_active' => $saison_active,
        'liste_saisons' => array_keys($config_global['saisons']),
        'phase_active' => $phase_active,
        'liste_phases' => array_values($toutes_phases),
        'matches' => $tous_les_matchs
    ];
}

function recupererDonnees($compet_slug, $phase_demandee = null, $saison = null) {
    // =============================================================
    // 1. CHARGEMENT CONFIGURATION UNIQUE (CENTRALISÉE)
    // =============================================================
    $config_file = __DIR__ . "/../config/config.json";
    $config_json = @file_get_contents($config_file);
    if (!$config_json) die("Erreur : Fichier de configuration unique '$config_file' introuvable.");
    
    $config_global = json_decode($config_json, true);
    $club_info = $config_global['club'] ?? ['nom_court' => 'MON CLUB', 'nom_complet' => 'Mon Club FC'];
    
    // Extraction de la saison par défaut si non spécifiée
    $saison_par_defaut = $config_global['saison_par_defaut'] ?? '2026_2027';
    if ($saison === null || !isset($config_global['saisons'][$saison])) {
        $saison = $saison_par_defaut;
    }
    
    // Sécurité API : La saison active pour la FFF est celle définie par défaut dans config.json
    $saison_actuelle = $saison_par_defaut; 
    $competitions_saison = $config_global['saisons'][$saison];

    // Extraction des compétitions & phases pour l'accueil si le slug est vide (index.php)
    if ($compet_slug === null) {
        $toutes_phases = [];
        foreach ($competitions_saison as $conf_item) {
            if (!empty($conf_item['phases'])) {
                foreach (array_keys($conf_item['phases']) as $p_id) {
                    $toutes_phases[(int)$p_id] = (int)$p_id;
                }
            }
        }
        sort($toutes_phases);
        $phase_active = ($phase_demandee !== null && in_array((int)$phase_demandee, $toutes_phases, true))
            ? (int)$phase_demandee
            : (!empty($toutes_phases) ? end($toutes_phases) : 1);

        return [
            'club' => $club_info,
            'saison_active' => $saison,
            'liste_saisons' => array_keys($config_global['saisons']),
            'phase_active' => $phase_active,
            'liste_phases' => array_values($toutes_phases),
            'competitions' => $competitions_saison
        ];
    }

    if (!isset($competitions_saison[$compet_slug])) {
        die("Erreur : Compétition '$compet_slug' non trouvée pour la saison $saison.");
    }

    $conf = $competitions_saison[$compet_slug];
    
    // SÉLECTION DE LA PHASE (avec repli automatique sur la plus récente disponible)
    if (!isset($conf['phases']) || empty($conf['phases'])) {
        die("Erreur : Aucune phase configurée pour la catégorie '$compet_slug' en saison $saison.");
    }

    if ($phase_demandee === null || !isset($conf['phases'][$phase_demandee])) {
        $les_phases = array_keys($conf['phases']);
        rsort($les_phases);
        $phase_demandee = $les_phases[0];
    }

    // On extrait la configuration de la phase sélectionnée
    $api = $conf['phases'][$phase_demandee];
    $api['phase_id'] = $phase_demandee;
    
    // Le nom du cache intègre la saison ET le numéro de la phase
    $cache_file = __DIR__ . "/../cache/cache_{$saison}_{$compet_slug}_phase{$api['phase_id']}.json";
    
    // =============================================================
    // 2. VÉRIFICATION DU CACHE & LOGIQUE DE GEL
    // =============================================================
    $duree_cache = 14400; // Cache de 4 heures
    $doit_telecharger = false;

    // RÈGLE D'OR : On ne télécharge QUE si c'est la saison en cours
    if ($saison === $saison_actuelle) {
        if (!file_exists($cache_file) || (time() - filemtime($cache_file) > $duree_cache)) {
            $doit_telecharger = true;
        }
    }

    $alerte_poule_vide = false;

    // =============================================================
    // 3. TÉLÉCHARGEMENT SÉCURISÉ (BASCULE AUTOMATIQUE RESULTAT / MATCHS)
    // =============================================================
    if ($doit_telecharger) {
        if (!empty($api['cl_no'])) {
            $url = "https://api-dofa.fff.fr/api/compets/{$api['compet_id']}/phases/{$api['phase_id']}/poules/{$api['poule_id']}/matchs?clNo={$api['cl_no']}&page=1&itemsPerPage=100";
        } else {
            $url = "https://api-dofa.fff.fr/api/compets/{$api['compet_id']}/phases/{$api['phase_id']}/poules/{$api['poule_id']}/resultat";
            $url .= "?ma_dat%5Bafter%5D={$api['date_start']}&ma_dat%5Bbefore%5D={$api['date_end']}&itemsPerPage=100";
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_2_0);
        curl_setopt($ch, CURLOPT_ENCODING, 'gzip, deflate, br, zstd');

        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36',
            'Accept: application/json, text/plain, */*',
            'Accept-Language: fr-FR,fr;q=0.9,en-US;q=0.8,en;q=0.7',
            'Sec-Ch-Ua: "Chromium";v="128", "Not;A=Brand";v="24", "Google Chrome";v="128"',
            'Sec-Ch-Ua-Mobile: ?0',
            'Sec-Ch-Ua-Platform: "Windows"',
            'Sec-Fetch-Dest: empty',
            'Sec-Fetch-Mode: cors',
            'Sec-Fetch-Site: same-site',
            'Origin: https://www.fff.fr',
            'Referer: https://www.fff.fr/'
        ]);

        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $json_api = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($json_api && $http_code === 200 && strpos($json_api, '<!doctype html>') === false) {
            $data_verif = json_decode($json_api, true);
            if (isset($data_verif['hydra:member']) && count($data_verif['hydra:member']) > 0) {
                file_put_contents($cache_file, $json_api);
            } elseif (file_exists($cache_file)) {
                $alerte_poule_vide = true;
                touch($cache_file);
            }
        } elseif (file_exists($cache_file)) {
            $alerte_poule_vide = true;
            touch($cache_file); 
        }
    }

    // =============================================================
    // 4. TRAITEMENT ET FORMATAGE
    // =============================================================
    if (!file_exists($cache_file)) die("Erreur : Données introuvables en cache pour la saison $saison (Phase " . $api['phase_id'] . ")");
    
    $json_content = file_get_contents($cache_file);
    $data = json_decode($json_content, true);
    
    if (!$data || !isset($data['hydra:member'])) {
        unlink($cache_file);
        die("Erreur : Cache corrompu.");
    }

    $matches = $data['hydra:member'];

    // Tri chronologique brut en amont pour garantir l'ordre exact de la "Forme" (5 derniers matchs)
    usort($matches, function($a, $b) {
        $da = substr($a['date'] ?? $a['initial_date'] ?? '', 0, 10);
        $db = substr($b['date'] ?? $b['initial_date'] ?? '', 0, 10);
        return strcmp($da, $db);
    });

    $titre_dynamique = $conf['titre'];
    $poule_reelle = $matches[0]['poule']['name'] ?? '';
    if (!empty($poule_reelle) && strpos(strtoupper($titre_dynamique), strtoupper($poule_reelle)) === false) {
        $titre_dynamique .= " - " . $poule_reelle;
    }

    $last_update = date("d/m/Y H:i", filemtime($cache_file));
    $equipe_cible = $conf['equipe_cible'];
    $mode_calendrier_seul = $conf['mode_calendrier_seul'] ?? false;

    $classement = [];
    $matches_formatted = [];
    $today_date = date('Y-m-d');

    foreach ($matches as $match) {
        if (!isset($match['home']) || !isset($match['away'])) continue;

        $home_team = $match['home']['short_name'] ?? 'Inconnu';
        $away_team = $match['away']['short_name'] ?? 'Inconnu';
        
        $home_code = $match['home']['code'] ?? 0;
        $away_code = $match['away']['code'] ?? 0;
        $home_num = ($home_code > 0) ? ($home_code % 10) : null;
        $away_num = ($away_code > 0) ? ($away_code % 10) : null;

        $home_display = $home_num ? $home_team . ' ' . $home_num : $home_team;
        $away_display = $away_num ? $away_team . ' ' . $away_num : $away_team;

        // --- DÉTECTION FINE DES FORFAITS ---
        $is_forfeit_home = (($match['home_is_forfeit'] ?? 'N') === 'O') || in_array($match['home_resu'] ?? '', ['FM', 'FG']);
        $is_forfeit_away = (($match['away_is_forfeit'] ?? 'N') === 'O') || in_array($match['away_resu'] ?? '', ['FM', 'FG']);
        $is_forfeit      = ($is_forfeit_home || $is_forfeit_away);

        $date_api = $match['date'] ?? null;
        $status_label = $match['status_label'] ?? '';
        $display_date = '';
        $date_pour_tri = $date_api;
        $is_postponed = (empty($date_api) || $status_label === 'Reporté');

        $date_clean = !empty($date_api) ? date("d/m/Y", strtotime($date_api)) : '';
        $initial_date_clean = !empty($match['initial_date']) ? date("d/m/Y", strtotime($match['initial_date'])) : '';

        if ($is_postponed) {
            $display_date = "REPORTÉ";
            if (!empty($match['initial_date'])) {
                $date_pour_tri = $match['initial_date'];
                $display_date .= "<br><small style='color:#888;'>(" . $initial_date_clean . ")</small>";
            }
        } else {
            $display_date = $date_clean;
        }

        $raw_date_str = substr($date_pour_tri ?? '', 0, 10);

        // --- GESTION DES SCORES & FORFAITS GÉNÉRAUX DYNAMIQUES ---
        $raw_home_score = $match['home_score'] ?? null;
        $home_score = isset($match['home_score']) ? (int)$match['home_score'] : -1;
        $away_score = isset($match['away_score']) ? (int)$match['away_score'] : -1;

        $is_forfeit_general = false;

        if (($match['status'] ?? '') === 'E' && $raw_home_score === null && $is_forfeit) {
            $is_forfeit_general = true;

            if ($raw_date_str <= $today_date) {
                if ($is_forfeit_home) {
                    $home_score = 0;
                    $away_score = 3;
                } else {
                    $home_score = 3;
                    $away_score = 0;
                }
            }
        }

        // Formatage de l'adresse du terrain pour GPS / Google / ICS / Popup
        $terrain_name = $match['terrain']['name'] ?? '';
        $adresse      = $match['terrain']['address'] ?? '';
        $cp           = $match['terrain']['zip_code'] ?? '';
        $ville        = $match['terrain']['city'] ?? '';
        $adresse_gps  = trim(implode(', ', array_filter([$adresse, trim($cp . ' ' . $ville)])));
        $maps_url     = !empty($adresse_gps) ? "https://www.google.com/maps/search/?api=1&query=" . urlencode($adresse_gps) : "";

        $google_cal_link = "";
        if (!$is_postponed && !empty($date_pour_tri)) {
            $heure_format = str_replace(['H', 'h'], ':', $match['time'] ?? '00:00');
            $timestamp_start = strtotime(substr($date_pour_tri, 0, 10) . ' ' . $heure_format);
            if ($timestamp_start) {
                $start_google = date("Ymd\THis", $timestamp_start);
                $end_google   = date("Ymd\THis", $timestamp_start + 5400); 
                $google_cal_link = "https://www.google.com/calendar/render?action=TEMPLATE" 
                    . "&text=" . urlencode("Foot : " . $home_display . " vs " . $away_display)
                    . "&dates=" . $start_google . "/" . $end_google
                    . "&location=" . urlencode($adresse_gps)
                    . "&ctz=Europe/Paris";
            }
        }

        // --- GÉNÉRATION DU LIEN DE LA FICHE DU MATCH FFF ---
        $ma_no = $match['ma_no'] ?? null;
        $match_url = null;
        if ($ma_no) {
            $slug_home = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $home_team), '-'));
            $slug_away = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $away_team), '-'));
            $match_url = "https://epreuves.fff.fr/competition/match/{$ma_no}-{$slug_home}-{$slug_away}/match";
        }

        if (!$mode_calendrier_seul) {
            $teams_init = [
                $home_team => ['logo' => $match['home']['club']['logo'] ?? '', 'display' => $home_display],
                $away_team => ['logo' => $match['away']['club']['logo'] ?? '', 'display' => $away_display]
            ];

            foreach ($teams_init as $team_raw => $info) {
                if (!isset($classement[$team_raw])) {
                    $classement[$team_raw] = [
                        'Logo' => $info['logo'], 'Nom' => $info['display'], 
                        'Joué' => 0, 'Gagné' => 0, 'Nul' => 0, 'Perdu' => 0, 'BP' => 0, 'BC' => 0, 'Points' => 0, 'Diff' => 0,
                        'Forme' => []
                    ];
                }
            }

            if ($home_score >= 0 && $away_score >= 0) {
                $classement[$home_team]['Joué']++; $classement[$away_team]['Joué']++;
                $classement[$home_team]['BP'] += $home_score; $classement[$home_team]['BC'] += $away_score;
                $classement[$away_team]['BP'] += $away_score; $classement[$away_team]['BC'] += $home_score;

                if ($home_score > $away_score) {
                    $classement[$home_team]['Gagné']++;
                    $classement[$home_team]['Points'] += 3;
                    $classement[$home_team]['Forme'][] = 'V';
                    $classement[$away_team]['Perdu']++;
                    $classement[$away_team]['Forme'][] = 'D';
                } elseif ($home_score < $away_score) {
                    $classement[$away_team]['Gagné']++;
                    $classement[$away_team]['Points'] += 3;
                    $classement[$away_team]['Forme'][] = 'V';
                    $classement[$home_team]['Perdu']++;
                    $classement[$home_team]['Forme'][] = 'D';
                } else {
                    $classement[$home_team]['Nul']++;
                    $classement[$home_team]['Points']++;
                    $classement[$home_team]['Forme'][] = 'N';
                    $classement[$away_team]['Nul']++;
                    $classement[$away_team]['Points']++;
                    $classement[$away_team]['Forme'][] = 'N';
                }
            }
        }

        $style_home = ''; $style_away = '';
        if ($home_score >= 0 && $away_score >= 0) {
            $colors = ['win' => '#d4edda', 'lose' => '#f8d7da', 'draw' => '#fff3cd'];
            if ($home_score > $away_score) {
                if ($home_team === $equipe_cible) $style_home = "background:{$colors['win']};font-weight:bold;";
                if ($away_team === $equipe_cible) $style_away = "background:{$colors['lose']};font-weight:bold;";
            } elseif ($home_score < $away_score) {
                if ($home_team === $equipe_cible) $style_home = "background:{$colors['lose']};font-weight:bold;";
                if ($away_team === $equipe_cible) $style_away = "background:{$colors['win']};font-weight:bold;";
            } else {
                if ($home_team === $equipe_cible) $style_home = "background:{$colors['draw']};font-weight:bold;";
                if ($away_team === $equipe_cible) $style_away = "background:{$colors['draw']};font-weight:bold;";
            }
        }

        $matches_formatted[] = [
            'ma_no' => $ma_no,
            'competition_name' => $match['competition']['name'] ?? '',
            'poule_name' => $match['poule']['name'] ?? '',
            'raw_date' => $raw_date_str,
            'date_clean' => $date_clean,
            'initial_date_clean' => $initial_date_clean,
            'is_postponed' => $is_postponed,
            'is_inverted' => ($match['ma_inver'] ?? 'N') === 'O',
            'display_date' => $display_date,
            'heure' => $match['time'] ?? '',
            'journee' => $match['poule_journee']['name'] ?? '',
            'home' => $home_team,
            'away' => $away_team,
            'home_display' => $home_display,
            'away_display' => $away_display,
            'home_logo' => $match['home']['club']['logo'] ?? '',
            'away_logo' => $match['away']['club']['logo'] ?? '',
            'score_txt' => ($home_score >= 0) ? "$home_score - $away_score" : "vs",
            'is_forfeit' => $is_forfeit,
            'is_forfeit_general' => $is_forfeit_general,
            'style_home' => $style_home,
            'style_away' => $style_away,
            'status' => [
                'label' => ($home_score >= 0) ? ($is_forfeit_general ? 'Forfait Général' : ($is_forfeit ? 'Forfait' : 'Terminé')) : ($is_postponed ? 'Reporté' : 'À venir'), 
                'class' => ($home_score >= 0) ? 'badge-finished' : ($is_postponed ? 'badge-postponed' : 'badge-upcoming')
            ],
            'vainqueur' => ($home_score >= 0) ? (($home_score > $away_score ? $home_team : ($away_score > $home_score ? $away_team : 'Nul'))) : 'À venir',
            'terrain_name' => $terrain_name,
            'surface' => $match['terrain']['libelle_surface'] ?? '',
            'address_gps' => $adresse_gps,
            'maps_url' => $maps_url,
            'google_cal_link' => $google_cal_link,
            'match_url' => $match_url
        ];
    }

    // Tri chronologique des matchs de la poule (inclut les matchs reportés à leur date d'origine)
    usort($matches_formatted, function($a, $b) {
        return strcmp($a['raw_date'], $b['raw_date']);
    });
// Détection automatique du match aller pour les rencontres retour
    $first_meetings = [];
    foreach ($matches_formatted as &$mf) {
        $pair = [$mf['home_display'], $mf['away_display']];
        sort($pair, SORT_STRING);
        $pair_key = implode('|||', $pair);

        if (!isset($first_meetings[$pair_key])) {
            $first_meetings[$pair_key] = $mf;
        } else {
            $prev = $first_meetings[$pair_key];
            if (($prev['vainqueur'] ?? 'À venir') !== 'À venir' && $prev['score_txt'] !== 'vs') {
                $mf['first_leg'] = [
                    'home_display' => $prev['home_display'],
                    'away_display' => $prev['away_display'],
                    'score_txt'    => $prev['score_txt'],
                    'date'         => $prev['date_clean'] ?: $prev['initial_date_clean'],
                    'journee'      => $prev['journee'] ?? '',
                ];
            }
        }
    }
    unset($mf);
    if (!$mode_calendrier_seul) {
        foreach ($classement as $nom_brut => $vals) { 
            $classement[$nom_brut]['Diff'] = $vals['BP'] - $vals['BC'];
            $classement[$nom_brut]['Forme'] = array_slice($vals['Forme'], -5);
        }
        
        usort($classement, function ($a, $b) { 
            return ($b['Points'] <=> $a['Points']) ?: ($b['Diff'] <=> $a['Diff']) ?: ($b['BP'] <=> $a['BP']); 
        });
    }

    $liste_phases = array_keys($conf['phases']);
    sort($liste_phases);

    return [
        'club' => $club_info,
        'titre' => $titre_dynamique,
        'poule_name' => $poule_reelle,
        'last_update' => $last_update,
        'equipe_cible' => $equipe_cible,
        'classement' => $classement,
        'matches' => $matches_formatted,
        'poule_vide' => $alerte_poule_vide,
        'phase_active' => $api['phase_id'], 
        'liste_phases' => $liste_phases,
        'saison_active' => $saison,
        'liste_saisons' => array_keys($config_global['saisons']),
        'mode_calendrier_seul' => $mode_calendrier_seul
    ];
}