<?php
require_once __DIR__ . '/functions.php';

// Live city autocomplete handler
if (isset($_GET['suggest'])) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(searchCity((string) $_GET['suggest']));
    exit;
}

// Pick city dynamically: URL coordinates -> Search query -> Visitor IP detection
$error = '';
$lat = isset($_GET['lat']) ? (float) $_GET['lat'] : null;
$lon = isset($_GET['lon']) ? (float) $_GET['lon'] : null;
$search = trim((string) ($_GET['city'] ?? ''));

if ($lat !== null && $lon !== null && $lat >= -90 && $lat <= 90 && $lon >= -180 && $lon <= 180) {
    $city = [
        'name' => trim((string) ($_GET['name'] ?? '')),
        'subtitle' => trim((string) ($_GET['subtitle'] ?? '')),
        'lat' => $lat,
        'lon' => $lon,
    ];
} elseif ($search !== '') {
    $found = searchCity($search);
    if (!empty($found)) {
        $city = $found[0];
    } else {
        $error = 'City "' . htmlspecialchars($search) . '" not found. Showing your detected location.';
        $city = getVisitorCity();
    }
} else {
    $city = getVisitorCity();
}

$weather = getWeather((float) $city['lat'], (float) $city['lon'], (string) $city['name'], (string) ($city['subtitle'] ?? ''));
if (!$weather) {
    $error = 'Unable to load weather right now. Please check your internet connection.';
}

$loc = $weather['location'] ?? ['name' => 'Unknown', 'subtitle' => '', 'lat' => 0, 'lon' => 0, 'localTime' => '--'];
$cur = $weather['current'] ?? [];
$daily = $weather['daily'] ?? [];
$theme = $cur['theme'] ?? 'sunny';
$titleText = trim($loc['name'] . ($loc['subtitle'] !== '' ? ', ' . $loc['subtitle'] : ''));

$quickCities = ['Chandigarh', 'Mumbai', 'London', 'Tokyo', 'New York', 'Reykjavik'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titleText . ' - ' . APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body class="theme-<?= htmlspecialchars($theme) ?>">

<!-- Live Cartoon Sky Backdrop -->
<div id="weatherBgFx" class="weather-bg-fx"></div>

<div class="weather-shell py-3 py-md-4 position-relative">
    <div class="container-xl">

        <!-- Top Navbar -->
        <header class="glass-bar rounded-4 px-3 py-2 mb-2 d-flex flex-wrap align-items-center justify-content-between gap-2 shadow-sm">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="index.php" class="brand-badge text-decoration-none" title="Back to Welcome Page">
                    <i class="bi bi-cloud-sun-fill"></i>
                </a>
                <h1 class="h6 mb-0 fw-bold location-title">
                    <i class="bi bi-geo-alt-fill text-primary me-1"></i><?= htmlspecialchars($titleText) ?>
                </h1>
                <a href="weather.php" class="btn btn-light btn-sm rounded-circle icon-circle-btn" title="Auto-detect my city">
                    <i class="bi bi-house-door"></i>
                </a>
                <button type="button" id="gpsBtn" class="btn btn-light btn-sm rounded-pill px-3 fw-medium">
                    <i class="bi bi-crosshair me-1 text-primary"></i>My Location
                </button>
            </div>

            <div class="d-flex align-items-center gap-2 ms-auto flex-wrap">
                <form action="weather.php" method="get" class="position-relative search-form">
                    <div class="input-group input-group-sm rounded-pill overflow-hidden bg-white border">
                        <span class="input-group-text bg-white border-0 ps-3"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="city" id="citySearchInput" class="form-control border-0 shadow-none"
                               placeholder="Search any city..." autocomplete="off" value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="btn btn-primary px-3 rounded-pill m-1 btn-sm fw-semibold">Go</button>
                    </div>
                    <div id="searchResults" class="search-dropdown shadow-lg d-none"></div>
                </form>

                <div class="btn-group btn-group-sm rounded-pill overflow-hidden bg-white p-1 border">
                    <button type="button" class="btn btn-sm rounded-pill unit-btn active" data-unit="C">°C</button>
                    <button type="button" class="btn btn-sm rounded-pill unit-btn" data-unit="F">°F</button>
                </div>
            </div>
        </header>

        <!-- Quick World City Chips -->
        <div class="d-flex align-items-center gap-2 flex-wrap mb-3 px-1">
            <span class="small fw-semibold quick-label"><i class="bi bi-compass me-1"></i>Explore:</span>
            <?php foreach ($quickCities as $qc): ?>
                <a href="weather.php?city=<?= urlencode($qc) ?>"
                   class="quick-chip <?= strcasecmp($loc['name'], $qc) === 0 ? 'active' : '' ?>">
                    <?= htmlspecialchars($qc) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-warning alert-dismissible fade show rounded-4 shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($weather): ?>
        <!-- Row 1: Current Weather + Interactive Map -->
        <div class="row g-3 mb-4">

            <!-- Current Weather Card -->
            <div class="col-lg-6">
                <div class="weather-card hero-card p-4 h-100 d-flex flex-column justify-content-between position-relative overflow-hidden">
                    <div id="heroWeatherFx" class="hero-weather-fx"></div>

                    <div class="position-relative z-1">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="live-dot"></span>
                                <div>
                                    <div class="fw-bold text-dark lh-sm">Current weather</div>
                                    <small class="text-muted">Local time &bull; <?= htmlspecialchars($loc['localTime']) ?></small>
                                </div>
                            </div>
                            <a href="<?= htmlspecialchars('weather.php?lat=' . $loc['lat'] . '&lon=' . $loc['lon'] . '&name=' . urlencode($loc['name']) . '&subtitle=' . urlencode($loc['subtitle'])) ?>"
                               class="btn btn-light btn-sm rounded-pill px-3 shadow-sm border fw-medium">
                                <i class="bi bi-arrow-clockwise me-1"></i>Refresh
                            </a>
                        </div>

                        <div class="d-flex align-items-center gap-3 gap-md-4 my-3 py-1">
                            <div class="hero-cartoon-stage flex-shrink-0">
                                <?= drawCartoonIcon($cur['icon'], 98) ?>
                            </div>
                            <div class="display-3 fw-bolder mb-0 temp-display">
                                <span class="temp-val" data-c="<?= $cur['temp'] ?>"><?= $cur['temp'] ?></span><span class="unit-symbol fs-2 align-top">°C</span>
                            </div>
                            <div>
                                <span class="condition-badge mb-1 d-inline-block"><?= htmlspecialchars($cur['condition']) ?></span>
                                <div class="text-muted small mt-1">
                                    Feels like <span class="fw-bold text-dark temp-val" data-c="<?= $cur['feelsLike'] ?>"><?= $cur['feelsLike'] ?>°</span>
                                </div>
                            </div>
                        </div>

                        <p class="mb-4 text-secondary fw-medium summary-banner">
                            <i class="bi bi-stars text-warning me-1"></i><?= htmlspecialchars($cur['summary']) ?>
                        </p>
                    </div>

                    <!-- 6-Metric Bottom Strip -->
                    <div class="row row-cols-2 row-cols-sm-3 row-cols-md-6 g-2 pt-3 border-top position-relative z-1">
                        <div class="col">
                            <div class="metric-box h-100">
                                <div class="metric-label"><i class="bi bi-lungs text-purple me-1"></i>AQI</div>
                                <div class="metric-value d-flex align-items-center gap-1">
                                    <span class="aqi-dot" style="background: <?= htmlspecialchars($cur['aqiColor']) ?>"></span>
                                    <span><?= $cur['aqi'] ?? '--' ?></span>
                                </div>
                                <div class="metric-sub" style="color: <?= htmlspecialchars($cur['aqiColor']) ?>"><?= htmlspecialchars($cur['aqiLabel']) ?></div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="metric-box h-100">
                                <div class="metric-label"><i class="bi bi-wind text-info me-1"></i>Wind</div>
                                <div class="metric-value">
                                    <?= $cur['windSpeed'] ?> <small class="fw-semibold">km/h</small>
                                    <i class="bi bi-cursor-fill wind-arrow" style="transform: rotate(<?= ($cur['windDir'] + 180) ?>deg);"></i>
                                </div>
                                <div class="metric-sub text-muted"><?= htmlspecialchars($cur['windCompass']) ?></div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="metric-box h-100">
                                <div class="metric-label"><i class="bi bi-droplet-fill text-primary me-1"></i>Humidity</div>
                                <div class="metric-value"><?= $cur['humidity'] ?>%</div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="metric-box h-100">
                                <div class="metric-label"><i class="bi bi-eye-fill text-teal me-1"></i>Visibility</div>
                                <div class="metric-value"><?= $cur['visibility'] ?> km</div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="metric-box h-100">
                                <div class="metric-label"><i class="bi bi-speedometer2 text-indigo me-1"></i>Pressure</div>
                                <div class="metric-value"><?= $cur['pressure'] ?> mb</div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="metric-box h-100">
                                <div class="metric-label"><i class="bi bi-thermometer-half text-warning me-1"></i>Dew pt</div>
                                <div class="metric-value"><span class="temp-val" data-c="<?= $cur['dewPoint'] ?>"><?= $cur['dewPoint'] ?>°</span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Interactive Map Card -->
            <div class="col-lg-6">
                <div class="weather-card map-card h-100 position-relative overflow-hidden">
                    <div id="weatherMap" class="w-100 h-100"></div>

                    <div class="map-layer-bar shadow-sm">
                        <button type="button" class="map-layer-btn active" data-layer="temp" title="Temperature"><i class="bi bi-thermometer-half"></i></button>
                        <button type="button" class="map-layer-btn" data-layer="rain" title="Precipitation Radar"><i class="bi bi-droplet-fill"></i></button>
                        <button type="button" class="map-layer-btn" data-layer="wind" title="Wind"><i class="bi bi-wind"></i></button>
                        <button type="button" class="map-layer-btn" data-layer="aqi" title="Air Quality"><i class="bi bi-lungs-fill"></i></button>
                    </div>

                    <div class="map-bottom-bar d-flex justify-content-between align-items-center px-3 py-2">
                        <span class="small text-white text-truncate" id="mapStatusText">
                            <i class="bi bi-cursor me-1"></i>Click anywhere on map to inspect weather
                        </span>
                        <button type="button" class="btn btn-sm btn-light rounded-pill px-3 py-1 fw-semibold ms-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#mapModal">
                            <i class="bi bi-arrows-fullscreen me-1"></i>Open Map
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 2: Hourly Metric Tabs + Chart/List Switch -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h2 class="h6 fw-bold mb-0 me-1 section-heading">Hourly</h2>
                <div class="d-flex align-items-center gap-1 flex-wrap" id="metricTabs">
                    <button type="button" class="pill-tab active" data-metric="temp">Overview</button>
                    <button type="button" class="pill-tab" data-metric="precip">Precipitation</button>
                    <button type="button" class="pill-tab" data-metric="wind">Wind</button>
                    <button type="button" class="pill-tab" data-metric="aqi">Air Quality</button>
                    <button type="button" class="pill-tab" data-metric="humidity">Humidity</button>
                    <button type="button" class="pill-tab" data-metric="cloud">Cloud cover</button>
                    <button type="button" class="pill-tab" data-metric="pressure">Pressure</button>
                    <button type="button" class="pill-tab" data-metric="uv">UV</button>
                    <button type="button" class="pill-tab" data-metric="visibility">Visibility</button>
                    <button type="button" class="pill-tab" data-metric="feelsLike">Feels like</button>
                </div>
            </div>

            <div class="view-toggle shadow-sm">
                <button type="button" class="view-btn active" data-view="chart"><i class="bi bi-graph-up me-1"></i>Chart</button>
                <button type="button" class="view-btn" data-view="list"><i class="bi bi-list-ul me-1"></i>List</button>
            </div>
        </div>

        <!-- Row 3: 8-Day Forecast Strip -->
        <div class="daily-strip d-flex gap-2 overflow-auto pb-0" id="dailyStrip">
            <?php foreach ($daily as $idx => $day): ?>
                <button type="button" class="day-card <?= $day['isToday'] ? 'active' : '' ?>" data-day-index="<?= $idx ?>">
                    <div class="d-flex justify-content-between align-items-center w-100 small mb-2">
                        <span class="fw-bold text-dark"><?= htmlspecialchars($day['dayNum']) ?></span>
                        <span class="day-badge <?= $day['isToday'] ? 'today' : '' ?>"><?= htmlspecialchars($day['dayLabel']) ?></span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between w-100 gap-2">
                        <div class="d-flex align-items-center gap-1">
                            <?= drawCartoonIcon($day['icon'], 40) ?>
                            <?php if ($day['isToday']): ?>
                                <?= drawCartoonIcon('moon', 30) ?>
                            <?php endif; ?>
                        </div>
                        <div class="text-end lh-sm">
                            <div class="fw-bold text-dark temp-val" data-c="<?= $day['high'] ?>"><?= $day['high'] ?>°</div>
                            <div class="small text-muted temp-val" data-c="<?= $day['low'] ?>"><?= $day['low'] ?>°</div>
                        </div>
                    </div>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Row 4: Hourly Chart & List Panel -->
        <div class="weather-card hourly-panel p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <h3 class="h6 fw-bold mb-0" id="hourlyPanelTitle">Overview</h3>
                    <span class="small text-muted bg-light px-3 py-1 rounded-pill border" id="sunTimesBadge"></span>
                </div>
                <div class="form-check form-switch mb-0" id="feelsLikeSwitchWrap">
                    <input class="form-check-input" type="checkbox" role="switch" id="feelsLikeToggle">
                    <label class="form-check-label small fw-semibold" for="feelsLikeToggle">Feels like</label>
                </div>
            </div>

            <div id="chartViewWrap">
                <div class="hourly-icons-row d-flex justify-content-between align-items-center px-2 mb-2" id="hourlyIconsRow"></div>
                <div class="chart-container"><canvas id="hourlyChart"></canvas></div>
            </div>

            <div id="listViewWrap" class="d-none">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Time</th><th>Condition</th><th>Temp</th><th>Feels Like</th>
                                <th>Rain %</th><th>Wind</th><th>Humidity</th><th>AQI</th>
                            </tr>
                        </thead>
                        <tbody id="hourlyListBody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <footer class="text-center small mt-4 pb-2 footer-note">
            Free live data from <a href="https://open-meteo.com/" target="_blank" rel="noopener">Open-Meteo</a>,
            <a href="https://www.openstreetmap.org/" target="_blank" rel="noopener">OpenStreetMap</a> &amp;
            <a href="https://www.rainviewer.com/" target="_blank" rel="noopener">RainViewer</a>
        </footer>
        <?php endif; ?>

    </div>
</div>

<!-- Fullscreen Map Modal -->
<div class="modal fade" id="mapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content rounded-4 overflow-hidden">
            <div class="modal-header py-2 px-3">
                <h5 class="modal-title fs-6 fw-semibold">
                    <i class="bi bi-map me-2 text-primary"></i>Interactive Weather Map — <?= htmlspecialchars($titleText) ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0"><div id="fullWeatherMap" style="height: 70vh; width: 100%;"></div></div>
        </div>
    </div>
</div>

<script>window.WEATHER_DATA = <?= json_encode($weather, JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="script.js"></script>
</body>
</html>
