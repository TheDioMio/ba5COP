// Função global que inicia o mapa em read-only.
window.initCopMapReadOnly = function (opts) {
    const elId = opts.elId || 'map';

    if (!opts.imageUrl) {
        console.error('initCopMapReadOnly: imageUrl é obrigatório');
        return;
    }

    if (opts.mode !== 'image') {
        throw new Error('Este mapa está preparado apenas para mode=image');
    }

    const IMG_W = Number(opts.imageWidth);
    const IMG_H = Number(opts.imageHeight);

    if (!IMG_W || !IMG_H) {
        console.error('initCopMapReadOnly: imageWidth e imageHeight são obrigatórios');
        return;
    }

    const map = L.map(elId, {
        crs: L.CRS.Simple,
        minZoom: opts.minZoom ?? -2,
        maxZoom: opts.maxZoom ?? 4,
        zoomControl: false,
        zoomDelta: 0.25,
        zoomSnap: 0.01,
        attributionControl: false,
        scrollWheelZoom: opts.scrollWheelZoom ?? false,
    });

    if (opts.zoomControls) {
        L.control.zoom({position: 'topleft', zoomInTitle: 'Ampliar', zoomOutTitle: 'Reduzir'}).addTo(map);
    }
    const bounds = [[0, 0], [IMG_H, IMG_W]];

    L.imageOverlay(opts.imageUrl, bounds).addTo(map);

    let geoJsonLayer = null;
    let allMapLayers = [];
    let lastUpdateControl = null;
    let refreshTimer = null;
    const refreshInterval = Number(opts.refreshInterval ?? 30000);

    const activeFilters = {
        statusRed: true,
        statusYellow: true,
        statusGreen: true,
        roads: true,
        buildings: true,
        vedation: true,
        pts: true,
        navids: true,
        criticalPoints: true,
        incidents: true,
        tasks: true,
        lodgingSites: true,
        others: true,
    };

    const visibleFilters = {
        statusRed: true,
        statusYellow: true,
        statusGreen: true,
        roads: true,
        buildings: true,
        vedation: true,
        pts: true,
        navids: true,
        criticalPoints: true,
        incidents: false,
        tasks: false,
        lodgingSites: true,
        others: true,
    };

    const filterLabels = {
        statusRed: 'INOP',
        statusYellow: 'Alerta',
        statusGreen: 'Operacional',
        roads: 'Vias e corredores logísticos',
        buildings: 'Edifícios',
        vedation: 'Vedação',
        pts: "PT's",
        navids: 'NAVids',
        criticalPoints: 'Pontos críticos',
        incidents: 'Incidentes',
        tasks: 'Tarefas WO',
        lodgingSites: 'Alojamentos',
        others: 'Outros',
    };

    createFilterControl();
    createLastUpdateControl();

    function createFilterControl() {
        const FilterControl = L.Control.extend({
            options: {
                position: 'topright'
            },

            onAdd: function () {
                const wrapper = L.DomUtil.create('div', 'cop-layer-filter-wrapper');

                wrapper.innerHTML = `
                <button type="button" class="cop-layer-filter-toggle" title="Filtros do mapa" aria-label="Filtros do mapa" aria-expanded="false">
                    <i class="fas fa-layer-group"></i>
                </button>

                <div class="cop-layer-filter-panel is-closed" hidden>
                    <div class="cop-layer-filter-header">
                        <div>
                            <strong class="cop-layer-filter-title">Filtros</strong>
                        </div>
                    </div>

                    <div class="cop-layer-filter-list">
                        ${Object.entries(filterLabels)
                    .filter(([key]) => visibleFilters[key] === true)
                    .map(([key, label]) => `
                                <label class="cop-layer-filter-item">
                                    <input
                                        type="checkbox"
                                        data-filter="${key}"
                                        ${activeFilters[key] ? 'checked' : ''}
                                    >
                                    <span class="cop-layer-filter-check"></span>
                                    <span class="cop-layer-filter-text">${label}</span>
                                </label>
                            `).join('')}
                    </div>
                </div>
            `;

                L.DomEvent.disableClickPropagation(wrapper);
                L.DomEvent.disableScrollPropagation(wrapper);

                const toggleBtn = wrapper.querySelector('.cop-layer-filter-toggle');
                const panel = wrapper.querySelector('.cop-layer-filter-panel');

                toggleBtn.addEventListener('click', function () {
                    toggleBtn.setAttribute('aria-expanded', String(panel.classList.toggle('is-open')));
                    panel.hidden = panel.classList.toggle('is-closed');
                });

                wrapper.querySelectorAll('input[type="checkbox"]').forEach(input => {
                    input.addEventListener('change', function () {
                        activeFilters[this.dataset.filter] = this.checked;
                        applyFilters();
                    });
                });

                return wrapper;
            }
        });

        map.addControl(new FilterControl());
    }

    function createLastUpdateControl() {
        const LastUpdateControl = L.Control.extend({
            options: {
                position: 'bottomright'
            },

            onAdd: function () {
                const wrapper = L.DomUtil.create('div', 'cop-last-update-control');

                wrapper.innerHTML = `
                <i class="fas fa-sync-alt"></i>
                <span>Mapa · --</span>
            `;

                L.DomEvent.disableClickPropagation(wrapper);
                L.DomEvent.disableScrollPropagation(wrapper);

                lastUpdateControl = wrapper;

                return wrapper;
            }
        });

        map.addControl(new LastUpdateControl());
    }

    function setLastUpdateSuccess() {
        if (!lastUpdateControl) {
            return;
        }

        const now = new Date();

        lastUpdateControl.classList.remove('is-error');
        lastUpdateControl.classList.add('is-success');

        lastUpdateControl.innerHTML = `
        <i class="fas fa-sync-alt"></i>
        <span>Mapa · ${now.toLocaleTimeString('pt-PT', {timeZone: 'Europe/Lisbon'})}</span>
    `;
    }

    function setLastUpdateError() {
        if (!lastUpdateControl) {
            return;
        }

        lastUpdateControl.classList.remove('is-success');
        lastUpdateControl.classList.add('is-error');

        lastUpdateControl.innerHTML = `
        <i class="fas fa-exclamation-triangle"></i>
        <span>Atualização falhou</span>
    `;
    }

    function fitContain() {
        map.invalidateSize(true);
        map.fitBounds(bounds, { animate: false });
        map.setMaxBounds(bounds);
    }

    fitContain();

    const container = map.getContainer();
    let resizeFrame;
    function resizeMap() {
        cancelAnimationFrame(resizeFrame);
        resizeFrame = requestAnimationFrame(() => {
            if (container.clientWidth && container.clientHeight) {
                fitContain();
            }
        });
    }

    if (typeof ResizeObserver !== 'undefined') {
        const observer = new ResizeObserver(resizeMap);
        observer.observe(container);
        map.once('unload', () => observer.disconnect());
    } else {
        window.addEventListener('resize', resizeMap);
        map.once('unload', () => window.removeEventListener('resize', resizeMap));
    }

    function getStatusColor(status) {
        switch (status) {
            case 'CRÍTICO':
            case 'RED':
                return '#ff3b3b';

            case 'ALERTA':
            case 'YELLOW':
                return '#ffb300';

            case 'OK':
            case 'GREEN':
                return '#00c853';

            default:
                return '#3388ff';
        }
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function bedColor(item) {
        const free = Number(item.capacity_available);
        const total = Number(item.capacity_total);
        // Mesmos limites usados em LodgingSite::getAvailableBeds().
        if (item.capacity_available == null || !Number.isFinite(free)) return 'default';
        if (free <= 0) return 'red';
        if (!(total > 0)) return 'default';
        return free / total < 0.20 ? 'yellow' : 'green';
    }

    function getLocationIcon(entityType, locationTypeId, statusType, item) {
        const base = opts.iconsBaseUrl || '';

        if (entityType === 'lodging_site') {
            return L.icon({
                iconUrl: base + '/house-' + bedColor(item) + '.png',
                iconSize: [26, 26],
                iconAnchor: [13, 13],
                popupAnchor: [0, -12]
            });
        }

        if (Number(locationTypeId) === 1) {
            let file = 'building-default.png';

            switch (statusType) {
                case 'RED':
                case 'CRÍTICO':
                    file = 'building-red.png';
                    break;
                case 'YELLOW':
                case 'ALERTA':
                    file = 'building-yellow.png';
                    break;
                case 'GREEN':
                case 'OK':
                    file = 'building-green.png';
                    break;
            }

            return L.icon({
                iconUrl: base + '/' + file,
                iconSize: [26, 26],
                iconAnchor: [13, 13],
                popupAnchor: [0, -12]
            });
        }

        if (Number(locationTypeId) === 7) {
            let file = 'navid-default.png';

            switch (statusType) {
                case 'CRÍTICO':
                case 'RED':
                    file = 'navid-red.png';
                    break;
                case 'ALERTA':
                case 'YELLOW':
                    file = 'navid-yellow.png';
                    break;
                case 'OK':
                case 'GREEN':
                    file = 'navid-green.png';
                    break;
            }

            return L.icon({
                iconUrl: base + '/' + file,
                iconSize: [26, 26],
                iconAnchor: [13, 13],
                popupAnchor: [0, -12]
            });
        }

        if (Number(locationTypeId) === 8) {
            let file = 'pt-default.png';

            switch (statusType) {
                case 'CRÍTICO':
                case 'RED':
                    file = 'pt-red.png';
                    break;
                case 'ALERTA':
                case 'YELLOW':
                    file = 'pt-yellow.png';
                    break;
                case 'OK':
                case 'GREEN':
                    file = 'pt-green.png';
                    break;
            }

            return L.icon({
                iconUrl: base + '/' + file,
                iconSize: [26, 26],
                iconAnchor: [13, 13],
                popupAnchor: [0, -12]
            });
        }

        return null;
    }

    function getLayerFilters(layer) {
        const item = layer.feature?.properties || {};
        const entityType = item.entity_type || 'location';
        const locationTypeId = Number(item.location_type_id);
        const statusType = item.status_type_name ?? item.status_type ?? null;

        const filters = [];

        if (statusType === 'RED' || statusType === 'CRÍTICO') {
            filters.push('statusRed');
        }

        if (statusType === 'YELLOW' || statusType === 'ALERTA') {
            filters.push('statusYellow');
        }

        if (statusType === 'GREEN' || statusType === 'OK') {
            filters.push('statusGreen');

        }

        if (Number(item.is_critical)) {
            filters.push('criticalPoints');
        }

        if (entityType === 'lodging_site') {
            filters.push('lodgingSites');
        } else if (entityType === 'incident') {
            filters.push('incidents');
        } else if (entityType === 'task') {
            filters.push('tasks');
        } else if (locationTypeId === 1) {
            filters.push('buildings');
        } else if (locationTypeId === 4) {
            filters.push('roads');
        } else if (locationTypeId === 5) {
            filters.push('vedation');
        } else if (locationTypeId === 7) {
            filters.push('navids');
        } else if (locationTypeId === 8) {
            filters.push('pts');
        } else if (Number(item.is_critical)) {
            filters.push('criticalPoints');
        } else {
            filters.push('others');
        }

        return filters;
    }

    function applyFilters() {
        allMapLayers.forEach(layer => {
            const filters = getLayerFilters(layer);

            const shouldShow = filters.every(filterKey => {
                return activeFilters[filterKey] !== false;
            });

            if (shouldShow) {
                if (!map.hasLayer(layer)) {
                    layer.addTo(map);
                }
            } else {
                if (map.hasLayer(layer)) {
                    map.removeLayer(layer);
                }
            }
        });
    }

    function renderFeatures(featureCollection) {
        if (!featureCollection || !Array.isArray(featureCollection.features)) {
            console.warn('initCopMapReadOnly: featureCollection inválida');
            throw new Error('Dados do mapa inválidos');
        }

        allMapLayers.forEach(layer => {
            if (map.hasLayer(layer)) {
                map.removeLayer(layer);
            }
        });

        allMapLayers = [];

        geoJsonLayer = L.geoJSON(featureCollection, {
            onEachFeature: function (feature, layer) {
                const item = feature.properties || {};
                const entityType = item.entity_type || 'location';

                const beds = entityType === 'lodging_site'
                    ? ' · ' + (item.capacity_available ?? '—') + '/' + (item.capacity_total ?? '—') + ' camas livres'
                    : '';
                const label = (item.name || 'Local') + beds;
                layer.bindTooltip(escapeHtml(label), {className: 'cop-map-label', direction: 'auto'});
                if (layer instanceof L.Marker) layer.options.alt = label;

                if (entityType === 'location') {
                    const locationType = item.location_type_name ?? item.location_type ?? '—';

                    const popupHtml = `
                        <div class="cop-popup">
                            <div class="cop-popup__head">
                                <div class="cop-popup__title-wrap">
                                    <span class="cop-popup__title">${escapeHtml(item.name ?? 'Sem nome')}</span>
                                    ${
                        Number(item.is_critical)
                            ? '<span class="cop-popup__badge cop-popup__badge--critical">Crítico</span>'
                            : '<span class="cop-popup__badge cop-popup__badge--normal">Normal</span>'
                    }
                                </div>
                            </div>

                            <div class="cop-popup__body">
                                <div class="cop-popup__row">
                                    <span class="cop-popup__label">Tipo</span>
                                    <span class="cop-popup__value">${escapeHtml(locationType ?? '—')}</span>
                                </div>

                                ${
                        item.notes
                            ? `
                                        <div class="cop-popup__notes">
                                            <span class="cop-popup__label">Notas</span>
                                            <div class="cop-popup__notes-text">${escapeHtml(item.notes)}</div>
                                        </div>
                                        `
                            : ''
                    }
                            </div>
                        </div>
                    `;

                    layer.bindPopup(popupHtml, {
                        className: 'cop-leaflet-popup',
                        maxWidth: 320,
                        minWidth: 240
                    });

                    return;
                }

                if (entityType === 'lodging_site') {
                    const popupHtml = `
                        <div class="cop-popup">
                            <div class="cop-popup__head">
                                <div class="cop-popup__title-wrap">
                                    <span class="cop-popup__title">${escapeHtml(item.name ?? 'Sem nome')}</span>
                                    <span class="cop-popup__badge cop-popup__badge--normal">Alojamento</span>
                                </div>
                            </div>

                            <div class="cop-popup__body">
                                <div class="cop-popup__row">
                                    <span class="cop-popup__label">Tipo</span>
                                    <span class="cop-popup__value">Alojamento</span>
                                </div>

                                <div class="cop-popup__row">
                                    <span class="cop-popup__label">Capacidade total</span>
                                    <span class="cop-popup__value">${escapeHtml(item.capacity_total ?? '—')}</span>
                                </div>

                                <div class="cop-popup__row">
                                    <span class="cop-popup__label">Disponíveis</span>
                                    <span class="cop-popup__value">${escapeHtml(item.capacity_available ?? '—')}</span>
                                </div>

                                ${
                        item.notes
                            ? `
                                        <div class="cop-popup__notes">
                                            <span class="cop-popup__label">Notas</span>
                                            <div class="cop-popup__notes-text">${escapeHtml(item.notes)}</div>
                                        </div>
                                        `
                            : ''
                    }
                            </div>
                        </div>
                    `;

                    layer.bindPopup(popupHtml, {
                        className: 'cop-leaflet-popup',
                        maxWidth: 320,
                        minWidth: 240
                    });
                }
            },

            style: function (feature) {
                const item = feature.properties || {};
                const entityType = item.entity_type || 'location';

                if (entityType === 'lodging_site') {
                    return {
                        color: getStatusColor(bedColor(item).toUpperCase()),
                        weight: 3,
                        fillOpacity: 0.2
                    };
                }

                const statusType = item.status_type_name ?? item.status_type ?? null;
                const color = getStatusColor(statusType);

                return {
                    color: color,
                    weight: 3,
                    fillOpacity: 0.2
                };
            },

            pointToLayer: function (feature, latlng) {
                const item = feature.properties || {};
                const entityType = item.entity_type || 'location';
                const statusType = item.status_type_name ?? item.status_type ?? null;

                const color = entityType === 'lodging_site'
                    ? '#4dabf7'
                    : getStatusColor(statusType);

                const customIcon = getLocationIcon(entityType, item.location_type_id, statusType, item);

                if (customIcon) {
                    return L.marker(latlng, {
                        icon: customIcon
                    });
                }

                return L.circleMarker(latlng, {
                    radius: 6,
                    color: color,
                    fillColor: color,
                    fillOpacity: 0.9
                });
            }
        });

        geoJsonLayer.eachLayer(function (layer) {
            allMapLayers.push(layer);
        });

        applyFilters();
    }

    function loadFeatures() {
        if (opts.featureCollection && Array.isArray(opts.featureCollection.features)) {
            renderFeatures(opts.featureCollection);
            setLastUpdateSuccess();
            return;
        }

        if (opts.locationsIndexUrl) {
            fetch(opts.locationsIndexUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                }
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    return response.json();
                })
                .then(function (data) {
                    renderFeatures(data);
                    setLastUpdateSuccess();
                })
                .catch(function (error) {
                    console.error('Erro ao carregar itens do mapa:', error);
                    setLastUpdateError();
                });

            return;
        }

        console.warn('initCopMapReadOnly: nem featureCollection nem locationsIndexUrl foram fornecidos');
    }

    loadFeatures();

    if (refreshInterval > 0 && opts.locationsIndexUrl) {
        refreshTimer = setInterval(loadFeatures, refreshInterval);
    }

    return {
        map: map,
        fitContain: fitContain,
        reload: loadFeatures,
        stopAutoRefresh: function () {
            if (refreshTimer) {
                clearInterval(refreshTimer);
                refreshTimer = null;
            }
        }
    };
};