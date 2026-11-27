// ============================================================
// script.js - Simple & Fast Weather Animations, Chart & Map
// ============================================================

document.addEventListener('DOMContentLoaded', () => {
    const data = window.WEATHER_DATA;
    if (!data || !data.daily) return;

    let unit = 'C';
    let dayIndex = Math.max(0, data.daily.findIndex(d => d.isToday));
    let metric = 'temp';
    let view = 'chart';
    let feelsLine = false;
    let chart = null;

    const METRICS = {
        temp:       { title: 'Overview', unit: '°', color: '#f59e0b', fill: 'rgba(245,158,11,0.2)' },
        precip:     { title: 'Precipitation', unit: '%', color: '#3b82f6', fill: 'rgba(59,130,246,0.2)' },
        wind:       { title: 'Wind', unit: ' km/h', color: '#06b6d4', fill: 'rgba(6,182,212,0.2)' },
        aqi:        { title: 'Air Quality (US AQI)', unit: '', color: '#a855f7', fill: 'rgba(168,85,247,0.2)' },
        humidity:   { title: 'Humidity', unit: '%', color: '#0ea5e9', fill: 'rgba(14,165,233,0.2)' },
        cloud:      { title: 'Cloud cover', unit: '%', color: '#64748b', fill: 'rgba(100,116,139,0.2)' },
        pressure:   { title: 'Pressure', unit: ' mb', color: '#6366f1', fill: 'rgba(99,102,241,0.2)' },
        uv:         { title: 'UV Index', unit: '', color: '#eab308', fill: 'rgba(234,179,8,0.2)' },
        visibility: { title: 'Visibility', unit: ' km', color: '#14b8a6', fill: 'rgba(20,184,166,0.2)' },
        feelsLike:  { title: 'Feels like', unit: '°', color: '#ef4444', fill: 'rgba(239,68,68,0.2)' }
    };

    const toUnit = c => (c === null || c === undefined) ? '--' : (unit === 'F' ? Math.round((c * 9) / 5 + 32) : Math.round(c));

    function miniCartoon(name) {
        const map = {
            sun: '<svg width="24" height="24" viewBox="0 0 64 64"><circle cx="32" cy="32" r="17" fill="#FFB703"/><circle cx="27" cy="30" r="2" fill="#451A03"/><circle cx="37" cy="30" r="2" fill="#451A03"/><path d="M28 36c2 2.5 6 2.5 8 0" stroke="#451A03" stroke-width="2" stroke-linecap="round" fill="none"/></svg>',
            moon: '<svg width="24" height="24" viewBox="0 0 64 64"><circle cx="32" cy="32" r="19" fill="#1E293B"/><path d="M36 18a12 12 0 1 0 11 16A10 10 0 0 1 36 18Z" fill="#FDE047"/></svg>',
            'partly-sun': '<svg width="24" height="24" viewBox="0 0 64 64"><circle cx="25" cy="25" r="12" fill="#FFB703"/><path d="M21 47h25a9 9 0 0 0 1-18 12 12 0 0 0-24-3 10 10 0 0 0-2 21Z" fill="#fff" stroke="#CBD5E1" stroke-width="2"/></svg>',
            'partly-moon': '<svg width="24" height="24" viewBox="0 0 64 64"><path d="M28 16a11 11 0 1 0 11 14A9 9 0 0 1 28 16Z" fill="#FDE047"/><path d="M21 47h25a9 9 0 0 0 1-18 12 12 0 0 0-24-3 10 10 0 0 0-2 21Z" fill="#CBD5E1"/></svg>',
            cloud: '<svg width="24" height="24" viewBox="0 0 64 64"><path d="M20 46h26a10 10 0 0 0 1-20 13 13 0 0 0-25-3 11 11 0 0 0-2 23Z" fill="#E2E8F0" stroke="#94A3B8" stroke-width="2"/></svg>',
            rain: '<svg width="24" height="24" viewBox="0 0 64 64"><path d="M20 38h25a9 9 0 0 0 1-18 12 12 0 0 0-24-3 10 10 0 0 0-2 21Z" fill="#CBD5E1"/><circle cx="26" cy="50" r="3" fill="#3B82F6"/><circle cx="38" cy="50" r="3" fill="#3B82F6"/></svg>',
            storm: '<svg width="24" height="24" viewBox="0 0 64 64"><path d="M20 38h25a9 9 0 0 0 1-18 12 12 0 0 0-24-3 10 10 0 0 0-2 21Z" fill="#64748B"/><polygon points="34,39 26,50 32,50 29,59 40,46 34,46" fill="#FACC15"/></svg>',
            snow: '<svg width="24" height="24" viewBox="0 0 64 64"><path d="M20 38h25a9 9 0 0 0 1-18 12 12 0 0 0-24-3 10 10 0 0 0-2 21Z" fill="#E2E8F0"/><circle cx="26" cy="50" r="3" fill="#60A5FA"/><circle cx="38" cy="50" r="3" fill="#60A5FA"/></svg>',
            fog: '<svg width="24" height="24" viewBox="0 0 64 64"><path d="M20 35h25a9 9 0 0 0 1-18 12 12 0 0 0-24-3 10 10 0 0 0-2 21Z" fill="#CBD5E1"/><line x1="18" y1="46" x2="46" y2="46" stroke="#94A3B8" stroke-width="4"/></svg>'
        };
        return map[name] || map['partly-sun'];
    }

    // 1. Live Cartoon Sky Particles
    (function startSkyFx(theme) {
        const bg = document.getElementById('weatherBgFx');
        const hero = document.getElementById('heroWeatherFx');
        if (!bg || !hero) return;

        if (theme === 'sunny' || theme === 'partly') hero.innerHTML = '<div class="fx-sunbeam"></div>';
        if (theme === 'cloudy' || theme === 'partly' || theme === 'fog') {
            for (let i = 0; i < 4; i++) {
                const c = document.createElement('div');
                c.className = 'fx-cloud';
                c.style.cssText = `width:${120 + i * 45}px;height:${34 + i * 10}px;top:${8 + i * 15}%;animation-duration:${25 + i * 7}s;animation-delay:${-i * 5}s`;
                bg.appendChild(c);
            }
        }
        if (theme === 'rain' || theme === 'storm') {
            if (theme === 'storm') hero.innerHTML += '<div class="fx-storm-flash"></div>';
            for (let i = 0; i < 26; i++) {
                const d = document.createElement('div');
                d.className = 'fx-raindrop';
                d.style.cssText = `left:${Math.random() * 100}%;animation-duration:${0.7 + Math.random() * 0.5}s;animation-delay:${Math.random() * 1.5}s`;
                hero.appendChild(d);
            }
        }
        if (theme === 'snow') {
            for (let i = 0; i < 22; i++) {
                const s = document.createElement('div');
                s.className = 'fx-snowflake';
                s.style.cssText = `left:${Math.random() * 100}%;animation-duration:${3 + Math.random() * 3}s;animation-delay:${Math.random() * 3}s`;
                hero.appendChild(s);
            }
        }
        if (theme === 'night') {
            for (let i = 0; i < 36; i++) {
                const st = document.createElement('div');
                st.className = 'fx-star';
                st.style.cssText = `left:${Math.random() * 100}%;top:${Math.random() * 60}%;animation-duration:${2 + Math.random() * 3}s;animation-delay:${Math.random() * 2}s`;
                bg.appendChild(st);
            }
        }
    })(data.current.theme || 'sunny');

    // 2. Render Hourly Chart + List
    function renderHourly() {
        const day = data.daily[dayIndex];
        if (!day || !day.hours) return;

        const m = METRICS[metric];
        document.getElementById('hourlyPanelTitle').textContent = `${m.title} — ${day.dayLabel}`;
        document.getElementById('sunTimesBadge').innerHTML =
            `<i class="bi bi-sunrise-fill text-warning me-1"></i>${day.sunrise} &nbsp;|&nbsp; <i class="bi bi-sunset-fill text-danger me-1"></i>${day.sunset}`;
        document.getElementById('feelsLikeSwitchWrap').classList.toggle('d-none', metric !== 'temp');

        const hours = day.hours.filter((_, i) => i % 2 === 0);
        const values = hours.map(h => (metric === 'temp' || metric === 'feelsLike') ? toUnit(h[metric]) : h[metric]);

        document.getElementById('hourlyIconsRow').innerHTML = hours.map((h, i) => `
            <div class="hour-mini">
                <div class="text-muted">${h.label}</div>
                <div class="my-1">${miniCartoon(h.icon)}</div>
                <div class="fw-bold text-dark">${values[i] !== null ? values[i] + m.unit : '--'}</div>
            </div>
        `).join('');

        const canvas = document.getElementById('hourlyChart');
        const ctx = canvas.getContext('2d');
        if (chart) chart.destroy();

        // Smooth vertical gradient under the curve
        const grad = ctx.createLinearGradient(0, 0, 0, 220);
        grad.addColorStop(0, m.fill);
        grad.addColorStop(1, 'rgba(255, 255, 255, 0)');

        const datasets = [{
            label: m.title, data: values, borderColor: m.color, backgroundColor: grad,
            borderWidth: 3, tension: 0.42, fill: true, pointRadius: 3.5, pointBackgroundColor: '#fff',
            pointBorderColor: m.color, pointBorderWidth: 2, spanGaps: true
        }];
        if (metric === 'temp' && feelsLine) {
            datasets.push({
                label: 'Feels like', data: hours.map(h => toUnit(h.feelsLike)),
                borderColor: '#ef4444', borderDash: [5, 5], borderWidth: 2, tension: 0.42, fill: false, pointRadius: 2
            });
        }

        chart = new Chart(ctx, {
            type: 'line',
            data: { labels: hours.map(h => h.label), datasets },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { display: metric === 'temp' && feelsLine },
                    tooltip: { callbacks: { label: c => `${c.dataset.label}: ${c.parsed.y}${m.unit}` } }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { grid: { color: 'rgba(148,163,184,0.14)' }, ticks: { callback: v => `${v}${m.unit}` } }
                }
            }
        });

        document.getElementById('hourlyListBody').innerHTML = day.hours.map(h => `
            <tr>
                <td class="fw-semibold">${h.label}</td>
                <td><span class="me-1">${miniCartoon(h.icon)}</span> ${h.condition}</td>
                <td class="fw-bold">${toUnit(h.temp)}°${unit}</td>
                <td>${toUnit(h.feelsLike)}°${unit}</td>
                <td>${h.precip}%</td><td>${h.wind} km/h</td><td>${h.humidity}%</td>
                <td>${h.aqi ?? '--'}</td>
            </tr>
        `).join('');
    }

    // 3. UI Controls
    document.querySelectorAll('.unit-btn').forEach(btn => btn.addEventListener('click', () => {
        unit = btn.dataset.unit;
        document.querySelectorAll('.unit-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        document.querySelectorAll('.unit-symbol').forEach(el => el.textContent = '°' + unit);
        document.querySelectorAll('.temp-val').forEach(el => {
            el.textContent = toUnit(parseFloat(el.dataset.c)) + (el.textContent.trim().endsWith('°') ? '°' : '');
        });
        renderHourly();
    }));

    document.querySelectorAll('.day-card').forEach(card => card.addEventListener('click', () => {
        dayIndex = parseInt(card.dataset.dayIndex, 10);
        document.querySelectorAll('.day-card').forEach(c => c.classList.remove('active'));
        card.classList.add('active');
        renderHourly();
    }));

    document.querySelectorAll('.pill-tab').forEach(tab => tab.addEventListener('click', () => {
        metric = tab.dataset.metric;
        document.querySelectorAll('.pill-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        renderHourly();
    }));

    document.querySelectorAll('.view-btn').forEach(btn => btn.addEventListener('click', () => {
        view = btn.dataset.view;
        document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('chartViewWrap').classList.toggle('d-none', view !== 'chart');
        document.getElementById('listViewWrap').classList.toggle('d-none', view !== 'list');
    }));

    document.getElementById('feelsLikeToggle').addEventListener('change', e => {
        feelsLine = e.target.checked;
        renderHourly();
    });

    renderHourly();

    // 4. City Search Autocomplete & GPS
    const input = document.getElementById('citySearchInput');
    const resultsBox = document.getElementById('searchResults');
    let timer = null;

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 2) return resultsBox.classList.add('d-none');

        timer = setTimeout(async () => {
            try {
                const cities = await (await fetch(`weather.php?suggest=${encodeURIComponent(q)}`)).json();
                if (!Array.isArray(cities) || !cities.length) return resultsBox.classList.add('d-none');

                resultsBox.innerHTML = cities.map(c => `
                    <button type="button" class="search-item" data-lat="${c.lat}" data-lon="${c.lon}" data-name="${c.name}" data-subtitle="${c.subtitle}">
                        <div class="fw-semibold">${c.name}</div>
                        <div class="small text-muted">${c.subtitle}</div>
                    </button>
                `).join('');
                resultsBox.classList.remove('d-none');

                resultsBox.querySelectorAll('.search-item').forEach(el => el.addEventListener('click', () => {
                    const p = new URLSearchParams({ lat: el.dataset.lat, lon: el.dataset.lon, name: el.dataset.name, subtitle: el.dataset.subtitle });
                    window.location.href = `weather.php?${p.toString()}`;
                }));
            } catch (e) { console.error(e); }
        }, 280);
    });

    document.addEventListener('click', e => {
        if (!e.target.closest('.search-form')) resultsBox.classList.add('d-none');
    });

    document.getElementById('gpsBtn').addEventListener('click', () => {
        if (!navigator.geolocation) return alert('Geolocation not supported.');
        const btn = document.getElementById('gpsBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Locating...';
        navigator.geolocation.getCurrentPosition(
            p => window.location.href = `weather.php?lat=${p.coords.latitude.toFixed(4)}&lon=${p.coords.longitude.toFixed(4)}`,
            () => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-crosshair me-1 text-primary"></i>My Location';
                alert('Location access denied. Search any city above.');
            }
        );
    });

    // 5. Interactive Leaflet Map + RainViewer Radar
    const { lat, lon, name } = data.location;
    const map = L.map('weatherMap', { zoomControl: false }).setView([lat, lon], 7);
    L.control.zoom({ position: 'topright' }).addTo(map);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);

    let radar = null, marker = null;

    function setBadge(layer) {
        if (marker) map.removeLayer(marker);
        const text = layer === 'wind' ? `${name} • ${data.current.windSpeed} km/h`
            : layer === 'aqi'  ? `${name} • AQI ${data.current.aqi ?? '--'}`
            : layer === 'rain' ? `${name} • Radar`
            : `${name} • ${data.current.temp}°C`;
        marker = L.marker([lat, lon], {
            icon: L.divIcon({ className: '', html: `<div class="weather-map-badge">${text}</div>`, iconSize: [140, 28], iconAnchor: [70, 14] })
        }).addTo(map);
    }

    async function setRadar(on) {
        if (radar) { map.removeLayer(radar); radar = null; }
        if (!on) return;
        try {
            const rv = await (await fetch('https://api.rainviewer.com/public/weather-maps.json')).json();
            const past = rv.radar?.past || [];
            if (past.length) radar = L.tileLayer(`${rv.host}${past[past.length - 1].path}/256/{z}/{x}/{y}/2/1_1.png`, { opacity: 0.65 }).addTo(map);
        } catch (e) { console.warn(e); }
    }

    setBadge('temp');

    document.querySelectorAll('.map-layer-btn').forEach(btn => btn.addEventListener('click', () => {
        document.querySelectorAll('.map-layer-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        setBadge(btn.dataset.layer);
        setRadar(btn.dataset.layer === 'rain');
    }));

    map.on('click', e => {
        document.getElementById('mapStatusText').textContent = 'Loading weather for clicked spot...';
        window.location.href = `weather.php?lat=${e.latlng.lat.toFixed(4)}&lon=${e.latlng.lng.toFixed(4)}`;
    });

    let fullMap = null;
    document.getElementById('mapModal').addEventListener('shown.bs.modal', () => {
        if (!fullMap) {
            fullMap = L.map('fullWeatherMap').setView([lat, lon], 7);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(fullMap);
            L.marker([lat, lon]).addTo(fullMap).bindPopup(`<b>${name}</b><br>${data.current.temp}°C • ${data.current.condition}`).openPopup();
            fullMap.on('click', e => window.location.href = `weather.php?lat=${e.latlng.lat.toFixed(4)}&lon=${e.latlng.lng.toFixed(4)}`);
        } else {
            fullMap.invalidateSize();
        }
    });
});
