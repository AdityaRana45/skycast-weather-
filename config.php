<?php
// ============================================================
// config.php - Simple Settings & Free API URLs
// ============================================================

define('APP_NAME', 'SkyCast Weather');
define('API_KEY', ''); // Open-Meteo is 100% free and needs NO API key!

// Free Weather, Air Quality, Search & Location APIs
define('WEATHER_API', 'https://api.open-meteo.com/v1/forecast');
define('AQI_API', 'https://air-quality-api.open-meteo.com/v1/air-quality');
define('SEARCH_API', 'https://geocoding-api.open-meteo.com/v1/search');
define('IP_API', 'https://ipwho.is/');

// Backup location (used only if internet/IP lookup fails)
define('BACKUP_CITY', 'New Delhi');
define('BACKUP_COUNTRY', 'India');
define('BACKUP_LAT', 28.6139);
define('BACKUP_LON', 77.2090);
