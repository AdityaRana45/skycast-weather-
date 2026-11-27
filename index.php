<?php
require_once __DIR__ . '/functions.php';
$quickCities = ['Chandigarh', 'Mumbai', 'London', 'Tokyo', 'New York'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - <?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body class="theme-sunny welcome-body">

<!-- Floating Cartoon Clouds in Sky -->
<div class="weather-bg-fx">
    <div class="fx-cloud" style="width:150px;height:42px;top:12%;animation-duration:28s;animation-delay:-4s;"></div>
    <div class="fx-cloud" style="width:210px;height:52px;top:26%;animation-duration:36s;animation-delay:-14s;"></div>
    <div class="fx-cloud" style="width:170px;height:44px;top:72%;animation-duration:32s;animation-delay:-9s;"></div>
</div>

<main class="min-vh-100 d-flex align-items-center justify-content-center p-3 position-relative z-1">
    <div class="welcome-card weather-card p-4 p-md-5 text-center shadow-lg">

        <!-- Cute Animated Cartoon Mascots -->
        <div class="d-flex justify-content-center align-items-center gap-3 mb-3 welcome-characters">
            <div class="welcome-pop" style="animation-delay: 0.1s;">
                <?= drawCartoonIcon('sun', 94) ?>
            </div>
            <div class="welcome-pop" style="animation-delay: 0.25s;">
                <?= drawCartoonIcon('partly-sun', 96) ?>
            </div>
            <div class="welcome-pop" style="animation-delay: 0.4s;">
                <?= drawCartoonIcon('rain', 84) ?>
            </div>
        </div>

        <!-- Greeting Badge -->
        <div class="d-inline-flex align-items-center gap-2 greeting-pill mb-3">
            <span class="wave-hand">👋</span>
            <span>Hi there!</span>
        </div>

        <h1 class="display-5 fw-bolder mb-2 welcome-title">
            Welcome to <span class="text-primary"><?= htmlspecialchars(APP_NAME) ?></span>
        </h1>
        <p class="text-secondary fs-6 mb-4 mx-auto" style="max-width: 480px;">
            Check live forecasts, 8-day outlooks, air quality (AQI), and interactive radar maps for your city — completely free.
        </p>

        <!-- Primary Action Buttons -->
        <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
            <a href="weather.php" id="enterWeatherBtn" class="btn btn-primary btn-lg rounded-pill px-4 fw-bold shadow-sm welcome-cta">
                <i class="bi bi-cloud-sun-fill me-2"></i>Check My Weather
            </a>
            <button type="button" id="welcomeGpsBtn" class="btn btn-light btn-lg rounded-pill px-4 fw-semibold border shadow-sm">
                <i class="bi bi-crosshair me-2 text-primary"></i>Use Exact GPS
            </button>
        </div>

        <!-- Quick Search Bar -->
        <form action="weather.php" method="get" class="mx-auto mb-4" style="max-width: 420px;">
            <div class="input-group rounded-pill overflow-hidden bg-white border shadow-sm p-1">
                <span class="input-group-text bg-white border-0 ps-3">
                    <i class="bi bi-search text-muted"></i>
                </span>
                <input type="text" name="city" class="form-control border-0 shadow-none" placeholder="Or search any city (e.g. Delhi, Tokyo)..." required>
                <button type="submit" class="btn btn-warning rounded-pill px-4 fw-bold">Search</button>
            </div>
        </form>

        <!-- Quick World Cities -->
        <div class="d-flex justify-content-center align-items-center gap-2 flex-wrap">
            <span class="small text-muted fw-semibold">Try:</span>
            <?php foreach ($quickCities as $qc): ?>
                <a href="weather.php?city=<?= urlencode($qc) ?>" class="quick-chip"><?= htmlspecialchars($qc) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</main>

<script>
// GPS button on the Welcome page
document.getElementById('welcomeGpsBtn').addEventListener('click', () => {
    if (!navigator.geolocation) return alert('Geolocation is not supported by your browser.');
    const btn = document.getElementById('welcomeGpsBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Locating...';
    navigator.geolocation.getCurrentPosition(
        pos => window.location.href = `weather.php?lat=${pos.coords.latitude.toFixed(4)}&lon=${pos.coords.longitude.toFixed(4)}`,
        () => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-crosshair me-2 text-primary"></i>Use Exact GPS';
            alert('Location permission denied. Click "Check My Weather" or search a city!');
        }
    );
});
</script>
</body>
</html>
