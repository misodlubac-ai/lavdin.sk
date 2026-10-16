(function () {
    function initkatalog() {
        const filterForm = document.getElementById('katalogFilterForm');

        function submitFormAjax(e) {
            if (e) e.preventDefault();
            if (!filterForm) return;

            const formData = new FormData(filterForm);
            
            // Also grab selects that have form="katalogFilterForm"
            const externalSelects = document.querySelectorAll('select[form="katalogFilterForm"]');
            externalSelects.forEach(sel => {
                if (sel.name && sel.value !== '') {
                    formData.set(sel.name, sel.value);
                }
            });

            const params = new URLSearchParams();
            for (const [key, value] of formData.entries()) {
                if (value !== '') {
                    params.append(key, value);
                }
            }
            
            // On new filter, reset page
            if (e && e.type !== 'submit') {
                params.delete('page');
            }

            const url = '/katalog?' + params.toString();
            if (window.loadPage) {
                window.loadPage(url);
            } else {
                window.location.href = url;
            }
        }

        if (filterForm && !filterForm.dataset.eventsBound) {
            filterForm.dataset.eventsBound = '1';
            filterForm.addEventListener('submit', submitFormAjax);
            
            filterForm.addEventListener('change', function(e) {
                if (e.target.name === 'cat') {
                    const hiddenCat = document.getElementById('hiddenCat');
                    if (hiddenCat) hiddenCat.value = e.target.value;
                }
                
                if (e.target.matches('select, input[type="checkbox"], input[type="radio"]')) {
                    submitFormAjax(e);
                }
            });

            const locInput = document.getElementById('locInput');
            if (locInput) {
                locInput.addEventListener('input', function () {
                    document.getElementById('gpsLat').value = '';
                    document.getElementById('gpsLng').value = '';
                });
            }
        }
        
        // Bind external selects
        const externalSelects = document.querySelectorAll('select[form="katalogFilterForm"], .f-sort, .f-rating-filter, .f-category-select');
        externalSelects.forEach(sel => {
            if (!sel.dataset.eventsBound) {
                sel.dataset.eventsBound = '1';
                sel.addEventListener('change', function(e) {
                    if (sel.classList.contains('f-category-select')) {
                        const hiddenCat = document.getElementById('hiddenCat');
                        if (hiddenCat) hiddenCat.value = sel.value;
                    }
                    submitFormAjax(e);
                });
            }
        });

        // Bind category chips
        const catButtons = document.querySelectorAll('.f-cat-btn, .f-cat-chips button');
        catButtons.forEach(btn => {
            if (!btn.dataset.eventsBound) {
                btn.dataset.eventsBound = '1';
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const newCat = this.getAttribute('data-category') || '';
                    const hiddenCat = document.getElementById('hiddenCat');
                    if (hiddenCat) {
                        hiddenCat.value = newCat;
                    }
                    const desktopSelect = document.querySelector('select.f-category-select');
                    if (desktopSelect) {
                        desktopSelect.value = newCat || 'any';
                    }
                    submitFormAjax(e);
                });
            }
        });

        const gpsBtn = document.getElementById('gpsBtn');
                if (gpsBtn && !gpsBtn.dataset.eventsBound) {
                    gpsBtn.dataset.eventsBound = '1';
                    gpsBtn.addEventListener('click', async function () {
                        const originalIcon = gpsBtn.innerHTML;
                        gpsBtn.innerHTML = '<i class="fas fa-spinner fa-spin text-primary"></i>';
                        gpsBtn.disabled = true;

                        const setLocationAndSubmit = (lat, lng, city) => {
                            document.getElementById('gpsLat').value = lat;
                            document.getElementById('gpsLng').value = lng;
                            document.getElementById('locInput').value = city;
                            document.getElementById('sortSelect') && (document.getElementById('sortSelect').value = 'distance');
                            submitFormAjax();
                        };

                        const tryBrowserGeolocation = () => {
                            return new Promise((resolve, reject) => {
                                if (!navigator.geolocation) {
                                    reject(new Error('Geolocation not supported'));
                                    return;
                                }
                                navigator.geolocation.getCurrentPosition(resolve, reject, {
                                    enableHighAccuracy: true,
                                    timeout: 15000,
                                    maximumAge: 0
                                });
                            });
                        };

                        try {
                            const position = await tryBrowserGeolocation();
                            const lat = position.coords.latitude;
                            const lng = position.coords.longitude;

                            let city = 'Moja Poloha';
                            try {
                                const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&accept-language=sk&email=support@lavdin.sk`);
                                if (response.ok) {
                                    const data = await response.json();
                                    if (data.address) {
                                        city = data.address.city || data.address.town || data.address.village || data.address.municipality || data.address.suburb || data.address.county || data.address.state_district || 'Moja Poloha';
                                    }
                                }
                            } catch (e) {
                                console.warn('Reverse geocoding failed, continuing with coordinates:', e);
                            }

                            setLocationAndSubmit(lat, lng, city);
                        } catch (error) {
                            console.warn('Browser geolocation failed:', error);
                            gpsBtn.innerHTML = originalIcon;
                            gpsBtn.disabled = false;

                            let msg = 'Nepodarilo sa získať presnú polohu. Skontrolujte nastavenia GPS a či máte signál.';
                            if (error && error.code === 1) {
                                msg = 'Prístup k polohe bol odmietnutý. Musíte povoliť polohu v nastaveniach prehliadača alebo zariadenia.';
                            } else if (error && error.code === 2) {
                                msg = 'Poloha je momentálne nedostupná. Zapnite si prosím GPS na vašom zariadení.';
                            } else if (error && error.code === 3) {
                                msg = 'Získanie polohy trvalo príliš dlho. Uistite sa, že máte zapnuté GPS a ste na mieste so signálom.';
                            }
                            alert(msg);
                        }
                    });
                }

                // Map View Logic
                const mapContainer = document.getElementById('katalogMap');
                const gridContainer = document.getElementById('katalogGrid');
                const viewRadios = document.querySelectorAll('input[name="viewModeToggle"]');
                let katalogMap = null;
                let markersGroup = null;

                function initLeafletMap() {
                    if (katalogMap) return;
                    if (typeof L === 'undefined') return;

                    L.Icon.Default.imagePath = 'https://unpkg.com/leaflet@1.9.4/dist/images/';

                    var mc = document.getElementById('katalogMap');
                    if (!mc) return;
                    if (mc._leaflet_id) {
                        mc._leaflet_id = null;
                        mc.innerHTML = '';
                    }

                    katalogMap = L.map('katalogMap').setView([48.669, 19.699], 8); // Default to Slovakia center
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '© OpenStreetMap'
                    }).addTo(katalogMap);

                    if (window.katalog_COMPANIES && window.katalog_COMPANIES.length > 0) {
                        markersGroup = L.featureGroup().addTo(katalogMap);
                        window.katalog_COMPANIES.forEach(comp => {
                            if (comp.lat && comp.lng) {
                                const lat = parseFloat(comp.lat);
                                const lng = parseFloat(comp.lng);
                                if (!isNaN(lat) && !isNaN(lng)) {
                                    const logo = comp.company_logo ? `<img src="${comp.company_logo}" style="width:35px; height:35px; object-fit:cover; border-radius:50%; margin-right:10px; border: 1px solid #eee;" />` : '';
                                    const rating = comp.rating ? `<span class="badge bg-warning text-dark px-2 py-1"><i class="fas fa-star me-1"></i> ${parseFloat(comp.rating).toFixed(1)}</span>` : '';
                                    
                                    const popupContent = `
                                        <div class="p-3" style="min-width: 200px;">
                                            <div class="d-flex align-items-center mb-3">
                                                ${logo}
                                                <h6 class="fw-bold mb-0 m-0 text-truncate" style="max-width: 150px;" title="${comp.name}">${comp.name}</h6>
                                            </div>
                                            <p class="small text-muted mb-3 d-flex align-items-center"><i class="fas fa-map-marker-alt me-2 text-primary"></i> ${comp.address || comp.city || 'Slovensko'}</p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                ${rating}
                                                <a href="/booking?company=${comp.subdomain}" class="btn btn-sm btn-primary premium-btn px-3">Zobraziť</a>
                                            </div>
                                        </div>
                                    `;
                                    const marker = L.marker([lat, lng]).bindPopup(popupContent, { minWidth: 240 });
                                    markersGroup.addLayer(marker);
                                }
                            }
                        });
                        
                        if (markersGroup.getLayers().length > 0) {
                            katalogMap.fitBounds(markersGroup.getBounds(), { padding: [50, 50] });
                        }
                    }
                }

                if (viewRadios.length > 0 && mapContainer && gridContainer) {
                    viewRadios.forEach(radio => {
                        if (radio.dataset.eventsBound) return;
                        radio.dataset.eventsBound = '1';
                        radio.addEventListener('change', (e) => {
                            if (e.target.value === 'map') {
                                gridContainer.classList.add('d-none');
                                mapContainer.classList.remove('d-none');
                                initLeafletMap();
                                if (katalogMap) {
                                    setTimeout(() => katalogMap.invalidateSize(), 250);
                                }
                            } else {
                                mapContainer.classList.add('d-none');
                                gridContainer.classList.remove('d-none');
                            }
                        });
                    });
                }

                setTimeout(() => {
                    if (window.LavdinUI && typeof window.LavdinUI.initReveals === 'function') {
                        window.LavdinUI.initReveals();
                    }
                }, 50);
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initkatalog);
            } else {
                initkatalog();
            }

            window.addEventListener('lavdin:pageLoaded', function() {
                if (document.getElementById('katalogFilterForm') || document.getElementById('katalogMap')) {
                    initkatalog();
                }
            });
        })();
