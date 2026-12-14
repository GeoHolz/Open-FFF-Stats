<?php
// ui_helpers.php

/**
 * Détermine la classe CSS de bordure/pastille selon le résultat du match.
 */
function getMatchCardResultClass(array $m, ?string $equipe_cible = null, bool $perspective_club = true, ?string $nom_club_court = null): string {
    if (!empty($m['is_postponed']) || ($m['status']['label'] ?? '') === 'Reporté') {
        return 'result-postponed';
    }
    if (($m['vainqueur'] ?? 'À venir') === 'À venir') {
        return 'result-upcoming';
    }
    if (($m['vainqueur'] ?? '') === 'Nul') {
        return 'result-draw';
    }

    // Cas 1 : Page compétition (show.php)
    if ($equipe_cible !== null) {
        if ($perspective_club) {
            return ($m['vainqueur'] === $equipe_cible) ? 'result-win' : 'result-lose';
        }
        if ($m['home'] === $equipe_cible || $m['away'] === $equipe_cible) {
            return ($m['vainqueur'] === $equipe_cible) ? 'result-win' : 'result-lose';
        }
        return '';
    }

    // Cas 2 : Calendrier général (global.php)
    $styles_all = ($m['style_home'] ?? '') . ' ' . ($m['style_away'] ?? '');
    if (strpos($styles_all, '#d4edda') !== false) return 'result-win';
    if (strpos($styles_all, '#f8d7da') !== false) return 'result-lose';
    if (strpos($styles_all, '#fff3cd') !== false) return 'result-draw';

    return '';
}

/**
 * Affiche une carte de match unifiée (compatible show.php et global.php).
 */
function renderMatchCard(array $m, array $options = []): void {
    $equipe_cible      = $options['equipe_cible'] ?? null;
    $nom_club_court    = $options['nom_club_court'] ?? null;
    $perspective_club  = $options['perspective_club'] ?? true;
    $enable_filter     = $options['enable_filter'] ?? false;
    $show_category     = $options['show_category'] ?? false;
    $is_club_card      = $options['is_club_card'] ?? false;
    $is_club_highlight = $options['is_club_highlight'] ?? true;
    $highlight_label   = $options['highlight_label'] ?? '';
    $is_key_round      = $options['is_key_round'] ?? true;

    $result_class = getMatchCardResultClass($m, $equipe_cible, $perspective_club, $nom_club_court);
    $is_postponed = (($m['status']['label'] ?? '') === 'Reporté');

    if ($equipe_cible !== null) {
        $home_is_club = ($m['home'] === $equipe_cible);
        $away_is_club = ($m['away'] === $equipe_cible);
    } else {
        $home_is_club = !empty($m['style_home']) || ($nom_club_court && stripos($m['home'] ?? '', $nom_club_court) !== false);
        $away_is_club = !empty($m['style_away']) || ($nom_club_court && stripos($m['away'] ?? '', $nom_club_court) !== false);
    }

    $cat_slug   = strtolower(trim($m['categorie'] ?? ''));
    $cat_class  = 'cat-' . $cat_slug;
    $match_json = htmlspecialchars(json_encode($m), ENT_QUOTES, 'UTF-8');
    $home_js    = htmlspecialchars(json_encode($m['home_display']), ENT_QUOTES, 'UTF-8');
    $away_js    = htmlspecialchars(json_encode($m['away_display']), ENT_QUOTES, 'UTF-8');
    $home_title = htmlspecialchars($m['home_display'], ENT_QUOTES, 'UTF-8');
    $away_title = htmlspecialchars($m['away_display'], ENT_QUOTES, 'UTF-8');
    ?>
    <div class="match-card <?php echo $result_class; ?>"
         <?php if ($show_category): ?>
             x-show="isGlobalMatchVisible('<?php echo $cat_slug; ?>', <?php echo $is_key_round ? 'true' : 'false'; ?>)"
         <?php elseif ($is_club_card): ?>
             x-show="showAllClubMatches || <?php echo $is_club_highlight ? 'true' : 'false'; ?>"
         <?php elseif ($enable_filter): ?>
             x-show="isPoolMatchVisible(<?php echo $home_js; ?>, <?php echo $away_js; ?>, <?php echo $is_key_round ? 'true' : 'false'; ?>)"
         <?php endif; ?>
         @click="openModal(<?php echo $match_json; ?>)">

        <!-- Colonne gauche / En-tête mobile -->
        <div class="match-card-meta">
            <div class="match-card-meta-left">
                <?php if ($show_category && !empty($m['categorie'])): ?>
                    <span class="badge-cat <?php echo $cat_class; ?>"><?php echo htmlspecialchars($m['categorie']); ?></span>
                <?php endif; ?>
                <?php if ($highlight_label !== ''): ?>
                    <span class="match-highlight-tag"><?php echo htmlspecialchars($highlight_label); ?></span>
                <?php endif; ?>
                <span class="match-card-date"><?php echo $m['display_date']; ?></span>
                <span class="match-card-time <?php echo $is_postponed ? 'is-postponed' : ''; ?>">
                    - <?php echo $m['heure']; ?>
                </span>
            </div>
            <span class="match-card-mobile-hint">ℹ️</span>
        </div>

        <!-- Centre : Duel Domicile / Score / Extérieur -->
        <div class="match-card-duel">
            <div class="match-team home <?php echo $home_is_club ? 'is-club-team' : ''; ?>">
                <?php if ($enable_filter): ?>
                    <span class="team-filter-link"
                          :class="{ 'is-active': activeTeam === <?php echo $home_js; ?> }"
                          @click.stop="toggleTeam(<?php echo $home_js; ?>)"
                          title="Filtrer les matchs de <?php echo $home_title; ?>">
                        <?php echo $m['home_display']; ?>
                    </span>
                <?php else: ?>
                    <span><?php echo $m['home_display']; ?></span>
                <?php endif; ?>
                <?php if (!empty($m['home_logo'])): ?>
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
                <?php if (!empty($m['away_logo'])): ?>
                    <img src="<?php echo $m['away_logo']; ?>" alt="">
                <?php endif; ?>
                <?php if ($enable_filter): ?>
                    <span class="team-filter-link"
                          :class="{ 'is-active': activeTeam === <?php echo $away_js; ?> }"
                          @click.stop="toggleTeam(<?php echo $away_js; ?>)"
                          title="Filtrer les matchs de <?php echo $away_title; ?>">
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
    <?php
}

/**
 * Affiche la modale <dialog> pilotée par Alpine.js (commune à show.php et global.php).
 */
function renderMatchModal(): void {
    ?>
    <dialog x-ref="matchModal" class="match-modal" @click="closeOnBackdrop($event, $refs.matchModal)">
        <div class="match-modal-content" x-show="selectedMatch">
            <div class="match-modal-header">
                <div class="match-modal-meta">
                    <span id="modal-journee" x-text="selectedMatch?.journee ? 'Journée ' + selectedMatch.journee : (selectedMatch?.competition_name || 'Rencontre')"></span>
                    <span class="modal-mano" x-show="selectedMatch?.ma_no" x-text="'Match n° ' + selectedMatch?.ma_no"></span>
                </div>
                <button type="button" class="modal-close-btn" @click="closeModal()" aria-label="Fermer">✕</button>
            </div>

            <div class="match-modal-status-row">
                <span class="badge-cat"
                      x-show="selectedMatch?.categorie"
                      :class="selectedMatch?.categorie ? 'cat-' + selectedMatch.categorie.toLowerCase().trim() : ''"
                      x-text="selectedMatch?.categorie"></span>
                <span class="modal-status-badge"
                      :class="selectedMatch?.status?.class || ''"
                      x-text="selectedMatch?.status?.label || ''"></span>
                <span class="modal-inverted-badge" x-show="selectedMatch?.is_inverted">⚠️ Terrain inversé</span>
            </div>

            <div class="match-modal-scoreboard">
                <div class="modal-team">
                    <img x-show="selectedMatch?.home_logo" :src="selectedMatch?.home_logo || ''" alt="">
                    <span x-text="selectedMatch?.home_display || selectedMatch?.home || ''"></span>
                </div>
                <div class="modal-score" x-text="selectedMatch?.score_txt || 'vs'"></div>
                <div class="modal-team">
                    <img x-show="selectedMatch?.away_logo" :src="selectedMatch?.away_logo || ''" alt="">
                    <span x-text="selectedMatch?.away_display || selectedMatch?.away || ''"></span>
                </div>
            </div>

            <div class="modal-first-leg" x-show="selectedMatch?.first_leg">
                <span class="modal-first-leg-tag">🔄 Match aller</span>
                <span class="modal-first-leg-score">
                    <span x-text="selectedMatch?.first_leg?.home_display"></span>
                    <strong x-text="' ' + (selectedMatch?.first_leg?.score_txt || '') + ' '"></strong>
                    <span x-text="selectedMatch?.first_leg?.away_display"></span>
                </span>
<span class="modal-first-leg-meta"
                      x-show="selectedMatch?.first_leg?.date"
                      x-text="'(' + (selectedMatch?.first_leg?.journee ? 'J' + selectedMatch.first_leg.journee + ' • ' : '') + (selectedMatch?.first_leg?.date || '') + ')'"></span>
            </div>

            <div class="match-modal-details">
                <div class="modal-detail-item">
                    <span class="modal-detail-icon">🗓️</span>
                    <div>
                        <strong>Date &amp; Heure</strong>
                        <div x-html="formattedDateTime"></div>
                    </div>
                </div>

                <div class="modal-detail-item" x-show="selectedMatch?.terrain_name || selectedMatch?.surface">
                    <span class="modal-detail-icon">🏟️</span>
                    <div>
                        <strong>Stade &amp; Surface</strong>
                        <div>
                            <span x-text="selectedMatch?.terrain_name || ''"></span>
                            <span x-show="selectedMatch?.terrain_name && selectedMatch?.surface"> • </span>
                            <span class="modal-surface-tag" x-show="selectedMatch?.surface" x-text="selectedMatch?.surface"></span>
                        </div>
                    </div>
                </div>

                <div class="modal-detail-item" x-show="selectedMatch?.address_gps">
                    <span class="modal-detail-icon">📍</span>
                    <div>
                        <strong>Adresse</strong>
                        <div x-text="selectedMatch?.address_gps || ''"></div>
                    </div>
                </div>
            </div>

            <div class="match-modal-actions">
                <a x-show="selectedMatch?.maps_url" :href="selectedMatch?.maps_url || '#'" target="_blank" class="modal-action-btn btn-maps">📍 Itinéraire GPS</a>
                <a x-show="selectedMatch?.google_cal_link" :href="selectedMatch?.google_cal_link || '#'" target="_blank" class="modal-action-btn btn-cal">📅 Agenda</a>
                <a x-show="selectedMatch?.match_url" :href="selectedMatch?.match_url || '#'" target="_blank" class="modal-action-btn btn-fff">🔗 Fiche FFF</a>
            </div>
        </div>
    </dialog>
    <?php
}