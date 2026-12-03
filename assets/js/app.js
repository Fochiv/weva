(() => {
    const toastRegion = document.querySelector("[data-toast-region]");
    const lang = document.body.dataset.locale === "en" ? "en" : "fr";
    const basePath = document.body.dataset.basePath || "";
    const toastDefault = lang === "en" ? "Done in this demo." : "Action effectuée dans cette démonstration.";

    function showToast(message = toastDefault) {
        if (!toastRegion) return;
        const toast = document.createElement("div");
        toast.className = "toast-message";
        toast.innerHTML = `<i class="bi bi-check-circle-fill" aria-hidden="true"></i><span></span>`;
        toast.querySelector("span").textContent = message;
        toastRegion.append(toast);
        window.setTimeout(() => toast.remove(), 3600);
    }

    function readIds(key) {
        try {
            const value = JSON.parse(localStorage.getItem(key) || "[]");
            return Array.isArray(value) ? value.map(String) : [];
        } catch {
            return [];
        }
    }

    function saveIds(key, ids) {
        try {
            localStorage.setItem(key, JSON.stringify(ids));
            return true;
        } catch {
            showToast(lang === "en" ? "Your browser could not save this selection." : "Le navigateur n’a pas pu enregistrer cette sélection.");
            return false;
        }
    }

    function readBodyIds(dataKey) {
        try {
            const value = JSON.parse(document.body.dataset[dataKey] || "[]");
            return Array.isArray(value) ? value.map(String) : [];
        } catch {
            return [];
        }
    }

    const authenticated = document.body.dataset.authenticated === "true";
    const collectionEndpoint = document.body.dataset.collectionsUrl || "";
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || "";
    const loginUrl = document.body.dataset.loginUrl || `/${lang}/?p=login`;
    let favoriteIds = new Set(authenticated
        ? readBodyIds("collectionFavorites")
        : readIds("weva-demo-favorites"));
    const compareKey = "weva-demo-compare";
    let comparisonIds = new Set(authenticated
        ? readBodyIds("collectionComparisons")
        : readIds(compareKey));

    function updateCompareTray(selected) {
        if (document.body.classList.contains("admin-body")) return;
        const count = selected.length;
        let tray = document.querySelector("[data-compare-tray]");
        if (count < 2) {
            tray?.remove();
            return;
        }
        if (!tray) {
            tray = document.createElement("aside");
            tray.className = "compare-tray compare-tray--floating";
            tray.dataset.compareTray = "";
            tray.innerHTML = `<div><strong></strong><span></span></div><a class="button button--primary button--small"></a>`;
            document.body.append(tray);
        }
        tray.querySelector("strong").textContent = lang === "en" ? `Compare ${count} spaces` : `Comparer ${count} espaces`;
        tray.querySelector("span").textContent = lang === "en" ? "See rent, move-in costs and amenities side by side." : "Comparez loyers, coûts d’entrée et équipements.";
        const link = tray.querySelector("a");
        link.href = `${basePath}/${lang}/?p=compare`;
        link.textContent = lang === "en" ? "Compare →" : "Comparer →";
    }

    function updateCollectionControls() {
        document.querySelectorAll("[data-favorite]").forEach((button) => {
            const isSaved = favoriteIds.has(String(button.dataset.favorite));
            button.setAttribute("aria-pressed", String(isSaved));
            button.setAttribute("aria-label", isSaved
                ? (button.dataset.favoriteRemoveLabel || (lang === "en" ? "Remove from favorites" : "Retirer des favoris"))
                : (button.dataset.favoriteAddLabel || (lang === "en" ? "Add to favorites" : "Ajouter aux favoris")));
        });
        document.querySelectorAll("[data-compare]").forEach((control) => {
            const isSelected = comparisonIds.has(String(control.dataset.compare));
            if (control instanceof HTMLInputElement) {
                control.checked = isSelected;
            } else {
                control.setAttribute("aria-pressed", String(isSelected));
            }
        });
        updateCompareTray([...comparisonIds]);
    }

    async function sendCollectionRequest(payload) {
        const response = await fetch(collectionEndpoint, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json",
                "X-CSRF-Token": csrfToken,
            },
            body: JSON.stringify(payload),
        });
        const result = await response.json().catch(() => null);
        if (!response.ok || !result?.ok) {
            throw new Error(result?.error || "save_failed");
        }
        return result;
    }

    function showCollectionLoginPrompt() {
        let prompt = document.querySelector("[data-collection-login-prompt]");
        if (!prompt) {
            prompt = document.createElement("div");
            prompt.className = "notice notice--soft collection-login-prompt";
            prompt.dataset.collectionLoginPrompt = "";
            prompt.setAttribute("role", "status");
            const message = document.createElement("span");
            message.textContent = lang === "en"
                ? "Your selection stays in this browser. Sign in to find it on all your devices."
                : "Votre sélection reste dans ce navigateur. Connectez-vous pour la retrouver sur tous vos appareils.";
            const link = document.createElement("a");
            link.className = "text-link";
            link.href = loginUrl;
            link.textContent = lang === "en" ? "Sign in" : "Se connecter";
            prompt.append(message, link);
            document.querySelector("main.app-shell")?.prepend(prompt);
        }
    }

    let collectionReady = Promise.resolve();
    if (authenticated) {
        const pendingFavorites = readIds("weva-demo-favorites");
        const pendingComparisons = readIds(compareKey);
        if (pendingFavorites.length || pendingComparisons.length) {
            collectionReady = sendCollectionRequest({
                action: "sync",
                favorites: pendingFavorites,
                comparisons: pendingComparisons,
            }).then((result) => {
                favoriteIds = new Set((result.favorites || []).map(String));
                comparisonIds = new Set((result.comparisons || []).map(String));
                localStorage.removeItem("weva-demo-favorites");
                localStorage.removeItem(compareKey);
                updateCollectionControls();
            }).catch(() => {
                showToast(lang === "en"
                    ? "Your browser choices have not synced yet. Reload this page to try again."
                    : "Vos choix du navigateur n’ont pas encore été synchronisés. Réessayez en rechargeant cette page.");
            });
        }
    }
    updateCollectionControls();

    document.querySelectorAll("[data-favorite]").forEach((button) => {
        button.addEventListener("click", async () => {
            await collectionReady;
            const id = String(button.dataset.favorite);
            const saved = !favoriteIds.has(id);
            if (authenticated) {
                button.disabled = true;
                try {
                    const result = await sendCollectionRequest({ action: "favorite", listing_id: Number(id), saved });
                    favoriteIds = new Set((result.favorites || []).map(String));
                    updateCollectionControls();
                    if (new URLSearchParams(location.search).get("p") === "favorites") applyListingFilters();
                    showToast(saved
                        ? (lang === "en" ? "Listing added to your favorites." : "Annonce ajoutée à vos favoris.")
                        : (lang === "en" ? "Listing removed from your favorites." : "Annonce retirée de vos favoris."));
                } catch {
                    showToast(lang === "en"
                        ? "Your selection could not be saved. Check your connection and try again."
                        : "La sélection n’a pas pu être enregistrée. Vérifiez votre connexion et réessayez.");
                } finally {
                    button.disabled = false;
                }
                return;
            }

            const pending = new Set(readIds("weva-demo-favorites"));
            if (saved) pending.add(id);
            else pending.delete(id);
            if (!saveIds("weva-demo-favorites", [...pending])) return;
            favoriteIds = pending;
            updateCollectionControls();
            showCollectionLoginPrompt();
        });
    });

    document.querySelectorAll("[data-compare]").forEach((control) => {
        const id = String(control.dataset.compare);
        const changeSelection = async (shouldSelect) => {
            await collectionReady;
            const selected = new Set(comparisonIds);
            if (shouldSelect) selected.add(id);
            else selected.delete(id);
            if (selected.size > 3) {
                updateCollectionControls();
                showToast(lang === "en"
                    ? "Compare up to three listings at a time."
                    : "Vous pouvez comparer jusqu’à trois annonces.");
                return;
            }

            if (authenticated) {
                try {
                    const result = await sendCollectionRequest({
                        action: "compare",
                        listing_ids: [...selected].map(Number),
                    });
                    comparisonIds = new Set((result.comparisons || []).map(String));
                } catch {
                    updateCollectionControls();
                    showToast(lang === "en"
                        ? "Your selection could not be saved. Check your connection and try again."
                        : "La sélection n’a pas pu être enregistrée. Vérifiez votre connexion et réessayez.");
                    return;
                }
            } else {
                if (!saveIds(compareKey, [...selected])) {
                    updateCollectionControls();
                    return;
                }
                comparisonIds = selected;
                if (shouldSelect) showCollectionLoginPrompt();
            }

            updateCollectionControls();
            if (new URLSearchParams(location.search).get("p") === "compare") {
                location.assign(`${basePath}/${lang}/?p=compare`);
            }
        };

        if (control instanceof HTMLInputElement) {
            control.addEventListener("change", () => changeSelection(control.checked));
        } else {
            control.addEventListener("click", () => changeSelection(!comparisonIds.has(id)));
        }
    });

    const menuToggle = document.querySelector("[data-menu-toggle]");
    const mobileMenu = document.querySelector("[data-mobile-menu]");
    menuToggle?.addEventListener("click", () => {
        const opened = menuToggle.getAttribute("aria-expanded") === "true";
        menuToggle.setAttribute("aria-expanded", String(!opened));
        mobileMenu.hidden = opened;
    });

    document.querySelectorAll("[data-demo-form]").forEach((form) => {
        form.addEventListener("submit", (event) => {
            event.preventDefault();
            if (!form.reportValidity()) return;
            showToast(form.dataset.success || toastDefault);
        });
    });

    document.querySelector("[data-admin-login]")?.addEventListener("submit", (event) => {
        event.preventDefault();
        if (!event.currentTarget.reportValidity()) return;
        window.location.assign(`${location.pathname}?p=dashboard`);
    });

    document.querySelectorAll("[data-toast]").forEach((button) => {
        button.addEventListener("click", () => showToast(button.dataset.toast || toastDefault));
    });

    document.querySelectorAll("[data-select-card]").forEach((card) => {
        card.addEventListener("click", () => {
            document.querySelectorAll("[data-select-card]").forEach((item) => item.classList.remove("is-selected"));
            card.classList.add("is-selected");
        });
    });

    document.querySelectorAll("[data-camera]").forEach((button) => {
        button.addEventListener("click", () => {
            window.location.href = button.dataset.camera;
        });
    });

    document.querySelectorAll("[data-upload-demo]").forEach((button) => {
        button.addEventListener("click", () => {
            const input = document.createElement("input");
            input.type = "file";
            input.accept = ".pdf,.jpg,.jpeg,.png";
            input.addEventListener("change", () => {
                if (input.files?.length) showToast(lang === "en" ? "File selected locally for this demo; nothing was uploaded." : "Fichier sélectionné localement ; rien n’a été envoyé.");
            });
            input.click();
        });
    });

    document.querySelectorAll("[data-upload-input]").forEach((input) => {
        const maxFiles = Number(input.dataset.maxFiles) || 4;
        const maxBytes = Number(input.dataset.maxBytes) || 1572864;
        const validateUpload = () => {
            const files = Array.from(input.files || []);
            let message = "";
            if (files.length > maxFiles) {
                message = lang === "en"
                    ? `Choose no more than ${maxFiles} files per upload.`
                    : `Choisissez au maximum ${maxFiles} fichiers par envoi.`;
            } else if (files.some((file) => file.size > maxBytes)) {
                message = lang === "en"
                    ? "Each file must be 1.5 MB or smaller."
                    : "Chaque fichier doit peser 1,5 Mo maximum.";
            }
            input.setCustomValidity(message);
            return message === "";
        };
        input.addEventListener("change", validateUpload);
        input.closest("form")?.addEventListener("submit", (event) => {
            if (!validateUpload()) {
                event.preventDefault();
                input.reportValidity();
            }
        });
    });

    document.querySelectorAll("[data-switch]").forEach((button) => {
        button.addEventListener("click", () => {
            const isOn = button.classList.toggle("is-on");
            button.setAttribute("aria-checked", String(isOn));
        });
    });

    document.querySelectorAll(".choice-card input, .choice-pills input").forEach((input) => {
        input.addEventListener("change", () => {
            const group = input.closest("fieldset") || input.closest(".choice-pills");
            group?.querySelectorAll(".is-selected").forEach((item) => item.classList.remove("is-selected"));
            input.closest("label")?.classList.add("is-selected");
        });
    });

    document.querySelectorAll("[data-filter-open]").forEach((button) => {
        button.addEventListener("click", () => {
            const drawer = document.querySelector("[data-filter-drawer]");
            if (drawer) drawer.hidden = !drawer.hidden;
        });
    });
    document.querySelector("[data-close-filters]")?.addEventListener("click", () => {
        document.querySelector("[data-filter-drawer]")?.setAttribute("hidden", "");
        applyListingFilters();
    });
    document.querySelector("[data-filter-verified]")?.addEventListener("change", () => {
        applyListingFilters();
    });

    const searchInput = document.querySelector("[data-search-input]");
    const minPriceInput = document.querySelector("[data-min-price]");
    const maxPriceInput = document.querySelector("[data-max-price]");
    const typeSelect = document.querySelector("[data-filter-type]");
    const availabilitySelect = document.querySelector("[data-filter-availability]");
    const sortSelect = document.querySelector("[data-sort]");
    const listingContainer = document.querySelector("[data-listings]");
    const originalOrder = listingContainer ? [...listingContainer.querySelectorAll("[data-listing-card]")] : [];
    const favoritesPage = new URLSearchParams(location.search).get("p") === "favorites";
    const favoritesEmpty = document.querySelector("[data-favorites-empty]");
    const favoritesCount = document.querySelector("[data-favorites-count]");
    let activeCategory = new URLSearchParams(location.search).get("category") || "";
    let activeFavoriteCategory = "all";
    function applyListingFilters() {
        const query = searchInput?.value.trim().toLocaleLowerCase() || "";
        const minPrice = Number(minPriceInput?.value) || 0;
        const maxPrice = Number(maxPriceInput?.value) || Number.POSITIVE_INFINITY;
        const selectedType = typeSelect?.value || "";
        const selectedAvailability = availabilitySelect?.value || "";
        const verifiedControl = document.querySelector("[data-filter-verified]");
        const verifiedOnly = verifiedControl instanceof HTMLInputElement
            ? verifiedControl.checked
            : (verifiedControl?.classList.contains("is-selected") || false);
        if (favoritesCount) favoritesCount.textContent = String(favoriteIds.size);
        let visible = 0;
        document.querySelectorAll("[data-listing-card]").forEach((card) => {
            const favoriteId = card.querySelector("[data-favorite]")?.dataset.favorite;
            const favoriteMatches = !favoritesPage || (favoriteId !== undefined && favoriteIds.has(favoriteId));
            const categoryMatches = (!activeCategory || card.dataset.category === activeCategory)
                && (activeFavoriteCategory === "all" || card.dataset.category === activeFavoriteCategory)
                && favoriteMatches
                && (!selectedType || card.dataset.category === selectedType)
                && (!selectedAvailability || card.dataset.availability === selectedAvailability)
                && (!verifiedOnly || card.dataset.verified === "true")
                && Number(card.dataset.price) >= minPrice
                && Number(card.dataset.price) <= maxPrice;
            const textMatches = !query || card.dataset.search.includes(query);
            card.hidden = !(categoryMatches && textMatches);
            if (!card.hidden) visible++;
        });
        if (listingContainer && sortSelect && sortSelect.value !== "recommended") {
            const direction = sortSelect.value === "price-desc" ? -1 : 1;
            [...originalOrder].sort((a, b) => (Number(a.dataset.price) - Number(b.dataset.price)) * direction)
                .forEach((card) => listingContainer.append(card));
        } else if (listingContainer) {
            originalOrder.forEach((card) => listingContainer.append(card));
        }
        const empty = document.querySelector("[data-empty-state]");
        if (empty) empty.hidden = visible > 0;
        if (favoritesEmpty) favoritesEmpty.hidden = !favoritesPage || visible > 0;
    }
    [searchInput, minPriceInput, maxPriceInput, typeSelect, availabilitySelect, sortSelect].forEach((control) => {
        control?.addEventListener("input", applyListingFilters);
        control?.addEventListener("change", applyListingFilters);
    });
    document.querySelectorAll("[data-favorite-category]").forEach((button) => {
        button.addEventListener("click", () => {
            activeFavoriteCategory = button.dataset.favoriteCategory;
            document.querySelectorAll("[data-favorite-category]").forEach((item) => item.classList.remove("is-selected"));
            button.classList.add("is-selected");
            applyListingFilters();
        });
    });
    applyListingFilters();

    document.querySelector("[data-toggle-map]")?.addEventListener("click", (event) => {
        const map = document.querySelector("[data-map-placeholder]");
        const cards = document.querySelector("[data-listings]");
        if (!map || !cards) return;
        const showing = map.hidden;
        map.hidden = !showing;
        cards.hidden = showing;
        event.currentTarget.querySelector("[data-map-label]").textContent = showing
            ? (lang === "en" ? "List" : "Liste")
            : (lang === "en" ? "Map" : "Carte");
    });

    document.querySelector("[data-expand-copy]")?.addEventListener("click", (event) => {
        const copy = event.currentTarget.previousElementSibling;
        copy?.classList.toggle("is-expanded");
        event.currentTarget.textContent = copy?.classList.contains("is-expanded")
            ? (lang === "en" ? "Show less" : "Lire moins")
            : (lang === "en" ? "Read more" : "Lire la suite");
    });

    document.querySelectorAll("[data-request-tab]").forEach((button) => {
        button.addEventListener("click", () => {
            document.querySelectorAll("[data-request-tab]").forEach((item) => item.classList.remove("is-active"));
            button.classList.add("is-active");
            const tab = button.dataset.requestTab || "all";
            document.querySelectorAll("[data-request-card]").forEach((card) => {
                const status = card.dataset.requestStatus;
                const matches = tab === "all"
                    || (tab === "active" && ["pending", "accepted"].includes(status))
                    || (tab === "done" && ["refused", "cancelled", "expired"].includes(status))
                    || (tab === "pending" && status === "pending")
                    || (tab === "accepted" && status === "accepted");
                card.hidden = !matches;
            });
        });
    });

    document.querySelectorAll("[data-bulk-accept]").forEach((form) => {
        const checkboxes = [...form.querySelectorAll("[data-bulk-request]")];
        const countElement = form.querySelector("[data-bulk-count]");
        const totalElement = form.querySelector("[data-bulk-total]");
        const submitButton = form.querySelector("[data-bulk-submit]");
        const affordabilityNotice = form.querySelector("[data-bulk-affordability]");
        const numberFormatter = new Intl.NumberFormat(lang === "en" ? "en-US" : "fr-FR");

        const refreshQuote = () => {
            const selectedCount = checkboxes.filter((checkbox) => checkbox.checked).length;
            const groupFiveStart = Number(form.dataset.groupFiveStart || 5);
            const groupTenStart = Number(form.dataset.groupTenStart || 10);
            const rate = selectedCount >= groupTenStart
                ? Number(form.dataset.groupTenRate || 0)
                : (selectedCount >= groupFiveStart
                    ? Number(form.dataset.groupFiveRate || 0)
                    : Number(form.dataset.individualRate || 0));
            const firstContactFree = form.dataset.firstFree === "1";
            const total = Math.max(0, selectedCount - (firstContactFree && selectedCount > 0 ? 1 : 0)) * rate;
            const walletBalance = Number(form.dataset.walletBalance ?? -1);
            const insufficient = walletBalance >= 0 && total > walletBalance;

            if (countElement) countElement.textContent = String(selectedCount);
            if (totalElement) totalElement.textContent = `${numberFormatter.format(total)} FCFA`;
            if (submitButton) submitButton.disabled = selectedCount < 2 || insufficient;
            if (affordabilityNotice) affordabilityNotice.hidden = selectedCount < 2 || !insufficient;
        };

        checkboxes.forEach((checkbox) => checkbox.addEventListener("change", refreshQuote));
        refreshQuote();
    });

    document.querySelector("[data-tour-start]")?.addEventListener("click", () => {
        showToast(lang === "en" ? "Tour capture preview — camera access is not enabled." : "Aperçu de la visite — l’accès à la caméra n’est pas activé.");
    });

    let deferredInstallPrompt = null;
    window.addEventListener("beforeinstallprompt", (event) => {
        event.preventDefault();
        deferredInstallPrompt = event;
    });
    document.querySelectorAll("[data-install]").forEach((button) => {
        button.addEventListener("click", async () => {
            if (!deferredInstallPrompt) {
                showToast(lang === "en" ? "Use your browser menu to install Weva." : "Utilisez le menu du navigateur pour installer Weva.");
                return;
            }
            deferredInstallPrompt.prompt();
            await deferredInstallPrompt.userChoice;
            deferredInstallPrompt = null;
        });
    });

    if ("serviceWorker" in navigator && location.protocol.startsWith("http")) {
        window.addEventListener("load", () => navigator.serviceWorker.register(`${basePath}/sw.js`).catch(() => {}));
    }
})();
