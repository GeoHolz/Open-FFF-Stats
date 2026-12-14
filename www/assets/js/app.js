// assets/js/app.js — Composants Alpine.js pour Coup d'Envoi

document.addEventListener('alpine:init', () => {
    // ============================================================
    // 1. COMPOSANT HEADER (Saison/Phase, Menu utilisateur, Favori, PWA, QR, Thème)
    // ============================================================
    Alpine.data('headerMenu', (saisonActive, phaseActive = 1, currentSlug = null, currentTitle = null) => ({
        menuOpen: false,
        seasonMenuOpen: false,
        fav: null,
        deferredPrompt: null,
        isStandalone: false,
        isIos: /iphone|ipad|ipod/i.test(navigator.userAgent),
        qrUrl: '',
        theme: localStorage.getItem('coup_denvoi_theme') || 'dark',

        init() {
            this.applyTheme(this.theme);

            try {
                this.fav = JSON.parse(localStorage.getItem('coup_denvoi_fav') || 'null');
            } catch (e) {
                this.fav = null;
            }

            this.isStandalone =
                window.matchMedia('(display-mode: standalone)').matches ||
                window.navigator.standalone === true;

            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                this.deferredPrompt = e;
            });
        },

        applyTheme(t) {
            this.theme = t;
            if (t === 'light') {
                document.documentElement.setAttribute('data-theme', 'light');
            } else {
                document.documentElement.removeAttribute('data-theme');
            }
            const metaTheme = document.querySelector('meta[name="theme-color"]');
            if (metaTheme) {
                metaTheme.setAttribute('content', t === 'light' ? '#1a567d' : '#0b1222');
            }
        },

        toggleTheme() {
            const next = this.theme === 'dark' ? 'light' : 'dark';
            localStorage.setItem('coup_denvoi_theme', next);
            this.applyTheme(next);
        },

        get isCurrentFav() {
            return Boolean(this.fav && currentSlug && this.fav.slug === currentSlug);
        },

        get favUrl() {
            if (!this.fav?.slug) return '#';
            return `show.php?compet=${encodeURIComponent(this.fav.slug)}&saison=${encodeURIComponent(saisonActive)}&phase=${encodeURIComponent(phaseActive)}`;
        },

        toggleFavorite() {
            if (!currentSlug) return;
            if (this.isCurrentFav) {
                localStorage.removeItem('coup_denvoi_fav');
                this.fav = null;
            } else {
                this.fav = { slug: currentSlug, title: (currentTitle || '').trim() };
                localStorage.setItem('coup_denvoi_fav', JSON.stringify(this.fav));
            }
        },

        async triggerInstall() {
            this.menuOpen = false;
            if (this.deferredPrompt) {
                this.deferredPrompt.prompt();
                await this.deferredPrompt.userChoice;
                this.deferredPrompt = null;
            } else {
                this.$refs.pwaModal.showModal();
            }
        },

        openQrModal() {
            this.menuOpen = false;
            this.qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(window.location.href)}`;
            this.$refs.qrModal.showModal();
        },

        closeOnBackdrop(event, dialogEl) {
            const rect = dialogEl.getBoundingClientRect();
            const inside =
                rect.top <= event.clientY &&
                event.clientY <= rect.top + rect.height &&
                rect.left <= event.clientX &&
                event.clientX <= rect.left + rect.width;
            if (!inside) {
                dialogEl.close();
            }
        }
    }));

    // ============================================================
    // 2. COMPOSANT TABLEAU DE MATCHS & CLASSEMENT (Modale + Filtres)
    // ============================================================
    Alpine.data('matchBoard', (totalMatches = 0, matchesMeta = []) => ({
        selectedMatch: null,
        activeTeam: null,
        standingsView: 'simple',
        showAllClubMatches: false,
        showAllPoolMatches: false,
        showAllGlobalMatches: false,
        selectedCategory: 'all',
        totalMatches,
        matchesMeta,

        // --- Gestion de la modale ---
        openModal(matchData) {
            this.selectedMatch = matchData;
            this.$refs.matchModal.showModal();
        },

        closeModal() {
            this.$refs.matchModal.close();
        },

        closeOnBackdrop(event, dialogEl) {
            const rect = dialogEl.getBoundingClientRect();
            const inside =
                rect.top <= event.clientY &&
                event.clientY <= rect.top + rect.height &&
                rect.left <= event.clientX &&
                event.clientX <= rect.left + rect.width;
            if (!inside) {
                dialogEl.close();
            }
        },

        get formattedDateTime() {
            const m = this.selectedMatch;
            if (!m) return '';
            if (m.is_postponed) {
                let html = '<span style="color:#d9534f; font-weight:bold;">Match reporté</span>';
                if (m.initial_date_clean) {
                    html += ` <span style="color:#666;">(initialement prévu le ${m.initial_date_clean}${m.heure ? ' à ' + m.heure : ''})</span>`;
                }
                return html;
            }
            return `${m.date_clean || 'Date non définie'}${m.heure ? ' à ' + m.heure : ''}`;
        },

        // --- Filtre par équipe & journées clés (show.php) ---
        toggleTeam(teamName) {
            if (this.activeTeam === teamName) {
                this.activeTeam = null;
                return;
            }
            this.activeTeam = teamName;
            const target = document.getElementById('section-tous-matchs');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        },

        isPoolMatchVisible(home, away, isKeyRound) {
            if (this.activeTeam) {
                return home === this.activeTeam || away === this.activeTeam;
            }
            if (this.showAllPoolMatches) {
                return true;
            }
            return Boolean(isKeyRound);
        },

        isPoolDividerVisible(hasKeyRound) {
            if (this.activeTeam) return false;
            if (this.showAllPoolMatches) return true;
            return Boolean(hasKeyRound);
        },

        get visiblePoolMatchCount() {
            if (this.activeTeam) {
                return this.matchesMeta.filter(
                    (m) => m.home === this.activeTeam || m.away === this.activeTeam
                ).length;
            }
            if (this.showAllPoolMatches) {
                return this.totalMatches;
            }
            return this.matchesMeta.filter((m) => m.is_key_round).length;
        },

        // --- Filtres rapides par catégorie & journées clés (global.php) ---
        toggleCategory(cat) {
            this.selectedCategory = this.selectedCategory === cat ? 'all' : cat;
        },

        isGlobalMatchVisible(catSlug, isKeyRound) {
            if (this.selectedCategory !== 'all') {
                return catSlug === this.selectedCategory;
            }
            if (this.showAllGlobalMatches) {
                return true;
            }
            return Boolean(isKeyRound);
        },

        isGlobalDateGroupVisible(rawDate) {
            return this.matchesMeta.some(
                (m) => m.raw_date === rawDate && this.isGlobalMatchVisible(m.cat, m.is_key_round)
            );
        },

        get visibleGlobalCount() {
            return this.matchesMeta.filter((m) =>
                this.isGlobalMatchVisible(m.cat, m.is_key_round)
            ).length;
        }
    }));
});