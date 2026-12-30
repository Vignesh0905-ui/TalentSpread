
// TalentSpread Production Portal
document.addEventListener("DOMContentLoaded", () => {

    // 1. Portal Navigation
    const sectionIds = ["home", "openings", "applications", "profiles"];

    const sections = sectionIds
        .map(id => document.getElementById(id))
        .filter(Boolean);

    const navLinks = document.querySelectorAll(
        "[data-prod-nav][href^='#']"
    );

    function showSection() {
        let activeId = window.location.hash.slice(1);

        if (!sectionIds.includes(activeId)) {
            activeId = "home";
        }

        sections.forEach(section => {
            section.hidden = section.id !== activeId;
        });

        navLinks.forEach(link => {
            const isActive =
                link.getAttribute("href") === `#${activeId}`;

            link.classList.toggle("active", isActive);

            if (isActive) {
                link.setAttribute("aria-current", "page");
            } else {
                link.removeAttribute("aria-current");
            }
        });

        window.scrollTo({ top: 0, behavior: "auto" });
    }

    showSection();
    window.addEventListener("hashchange", showSection);

    // Simple sidebar hover expand/collapse (works alongside CSS :hover)
    const prodSidebar = document.querySelector("aside.portal-sidebar");
    if (prodSidebar) {
        prodSidebar.addEventListener("mouseenter", () => {
            prodSidebar.classList.add("is-expanded");
        });
        prodSidebar.addEventListener("mouseleave", () => {
            prodSidebar.classList.remove("is-expanded");
        });
    }


    // 2. Mouse-Following Red Spotlight
    const cards = document.querySelectorAll(".card");

    cards.forEach(card => {

        card.addEventListener("pointermove", event => {
            const rect = card.getBoundingClientRect();

            const x = event.clientX - rect.left;
            const y = event.clientY - rect.top;

            card.style.setProperty("--mx", `${x}px`);
            card.style.setProperty("--my", `${y}px`);
        });

        card.addEventListener("pointerleave", () => {
            card.style.setProperty("--mx", "50%");
            card.style.setProperty("--my", "50%");
        });

    });

    // 3. My Openings client-side search & status filter
    const openingSearch = document.getElementById("openingSearch");
    const openingStatusFilter = document.getElementById("openingStatusFilter");
    const openingItems = document.querySelectorAll(".opening-card-item");
    const openingsEmptyFilter = document.getElementById("openingsEmptyFilter");

    if ((openingSearch || openingStatusFilter) && openingItems.length > 0) {
        const applyOpeningFilter = () => {
            const term = openingSearch ? openingSearch.value.trim().toLowerCase() : "";
            const status = openingStatusFilter ? openingStatusFilter.value : "all";
            let visible = 0;

            openingItems.forEach(item => {
                const matchesStatus = status === "all" || item.dataset.openingStatus === status;
                const haystack = item.dataset.openingSearch || "";
                const matchesTerm = term === "" || haystack.includes(term);
                const show = matchesStatus && matchesTerm;
                item.hidden = !show;
                if (show) visible++;
            });

            if (openingsEmptyFilter) {
                openingsEmptyFilter.hidden = visible > 0;
            }
        };

        if (openingSearch) openingSearch.addEventListener("input", applyOpeningFilter);
        if (openingStatusFilter) openingStatusFilter.addEventListener("change", applyOpeningFilter);
    }

    // 4. Production Profiles detail modal
    const houseModal = document.getElementById("houseProfileModal");
    if (houseModal) {
        houseModal.addEventListener("show.bs.modal", event => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const setText = (id, value) => {
                const el = document.getElementById(id);
                if (el) el.textContent = value || "";
            };

            setText("houseProfileModalTitle", trigger.getAttribute("data-house-name"));
            setText("houseProfileModalLocation", trigger.getAttribute("data-house-location"));
            setText("houseProfileModalDesc", trigger.getAttribute("data-house-description"));
            setText("houseProfileModalOpenings", trigger.getAttribute("data-house-openings"));
            setText("houseProfileModalRegistered", trigger.getAttribute("data-house-registered"));

            const websiteWrap = document.getElementById("houseProfileModalWebsiteWrap");
            const websiteLink = document.getElementById("houseProfileModalWebsite");
            const website = trigger.getAttribute("data-house-website") || "";

            if (websiteWrap && websiteLink) {
                if (/^https?:\/\//i.test(website)) {
                    websiteLink.setAttribute("href", website);
                    websiteWrap.hidden = false;
                } else {
                    websiteLink.setAttribute("href", "#");
                    websiteWrap.hidden = true;
                }
            }
        });
    }

    // 5. Custom owner-controlled Home Hero Media timing & transitions
    const customHero = document.getElementById("productionPortalCarousel");
    if (customHero && customHero.dataset.customHero === "1") {
        const slides = Array.from(customHero.querySelectorAll(".carousel-item"));
        const autoplay = customHero.dataset.heroAutoplay === "1";
        const nextIntervalMs = Math.max(0, parseInt(customHero.dataset.heroNextInterval || "0", 10)) * 1000;
        let currentIdx = Math.max(0, slides.findIndex(s => s.classList.contains("active")));
        let timer = null;

        const applyTransition = slide => {
            const sec = Math.max(0, parseInt(slide.dataset.itemTransition || "1", 10));
            slide.style.transitionDuration = `${sec}s`;
        };

        const showSlide = nextIdx => {
            if (slides.length === 0) return;
            const prev = slides[currentIdx];
            currentIdx = (nextIdx + slides.length) % slides.length;
            const next = slides[currentIdx];
            if (prev === next) return;

            applyTransition(prev);
            applyTransition(next);
            prev.classList.remove("active");
            const prevVid = prev.querySelector("video");
            if (prevVid) prevVid.pause();

            next.classList.add("active");
            const nextVid = next.querySelector("video");
            if (nextVid) {
                nextVid.currentTime = 0;
                nextVid.play().catch(() => {});
            }
            scheduleNext();
        };

        const scheduleNext = () => {
            if (timer) {
                clearTimeout(timer);
                timer = null;
            }
            if (!autoplay || slides.length <= 1) return;
            const cur = slides[currentIdx];
            const durMs = Math.max(1, parseInt(cur.dataset.itemDuration || "5", 10)) * 1000;
            timer = setTimeout(() => showSlide(currentIdx + 1), durMs + nextIntervalMs);
        };

        const prevBtn = document.getElementById("heroPrevBtn");
        const nextBtn = document.getElementById("heroNextBtn");
        if (prevBtn) prevBtn.addEventListener("click", () => showSlide(currentIdx - 1));
        if (nextBtn) nextBtn.addEventListener("click", () => showSlide(currentIdx + 1));

        slides.forEach(applyTransition);
        scheduleNext();
    }

    // 6. Applicant profile & authorized phone modal
    const appModal = document.getElementById("applicantProfileModal");
    if (appModal) {
        appModal.addEventListener("show.bs.modal", event => {
            const t = event.relatedTarget;
            if (!t) return;
            const setText = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.textContent = val || "";
            };
            setText("applicantProfileTitle", t.getAttribute("data-applicant-name"));
            setText("applicantProfileSubtitle", [t.getAttribute("data-applicant-category"), t.getAttribute("data-applicant-headline")].filter(Boolean).join(" · "));
            setText("applicantProfileBio", t.getAttribute("data-applicant-bio"));
            setText("applicantProfileLocation", t.getAttribute("data-applicant-location"));
            setText("applicantProfileExp", t.getAttribute("data-applicant-experience"));
            setText("applicantProfileSkills", t.getAttribute("data-applicant-skills") || "None listed");
            setText("applicantProfileOpening", t.getAttribute("data-applicant-opening"));
            setText("applicantProfileCover", t.getAttribute("data-applicant-cover"));

            const phoneWrap = document.getElementById("applicantProfilePhoneWrap");
            if (phoneWrap) {
                const phone = (t.getAttribute("data-applicant-phone") || "").trim();
                phoneWrap.innerHTML = "";
                if (phone) {
                    const a = document.createElement("a");
                    a.href = "tel:" + phone.replace(/[^0-9+]/g, "");
                    a.className = "text-warning fw-semibold text-decoration-none";
                    a.textContent = phone;
                    phoneWrap.appendChild(a);
                } else {
                    const span = document.createElement("span");
                    span.className = "text-secondary";
                    span.textContent = "Phone number not shared / unavailable";
                    phoneWrap.appendChild(span);
                }
            }

            const srWrap = document.getElementById("applicantProfileShowreelWrap");
            const srLink = document.getElementById("applicantProfileShowreel");
            const srUrl = (t.getAttribute("data-applicant-showreel") || "").trim();
            if (srWrap && srLink) {
                if (/^https?:\/\//i.test(srUrl)) {
                    srLink.href = srUrl;
                    srWrap.hidden = false;
                } else {
                    srWrap.hidden = true;
                }
            }

            const mediaSec = document.getElementById("applicantProfileMediaSection");
            const mediaList = document.getElementById("applicantProfileMediaList");
            if (mediaSec && mediaList) {
                mediaList.innerHTML = "";
                let items = [];
                try {
                    items = JSON.parse(t.getAttribute("data-applicant-media") || "[]");
                } catch (_) {
                    items = [];
                }
                if (Array.isArray(items) && items.length > 0) {
                    items.forEach(item => {
                        if (!item || !item.url) return;
                        if (!/^(https?:\/\/|\.\.\/uploads\/)/i.test(item.url)) return;
                        const a = document.createElement("a");
                        a.href = item.url;
                        a.target = "_blank";
                        a.rel = "noopener noreferrer";
                        a.className = "btn btn-outline-light btn-sm";
                        a.textContent = item.title || item.media_type || "View media";
                        mediaList.appendChild(a);
                    });
                    mediaSec.hidden = mediaList.children.length === 0;
                } else {
                    mediaSec.hidden = true;
                }
            }
        });
    }

});
