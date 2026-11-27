# SkyCast Weather — PHP, Bootstrap 5 & Free Weather API
https://cyberportal.22web.org

A modern, beginner-friendly weather & air-quality forecast web app built with **PHP**, **HTML5**, **CSS3**, **Bootstrap 5**, **Chart.js**, and **Leaflet**, powered by **100% free APIs with zero API keys required**.

## Screenshots
### Welcome Page (`index.php`)
![Welcome Page](Screenshot_1.png)

### Live Weather & AQI Dashboard (`weather.php`)
![Weather Dashboard](Screenshot_2.png)

## Features
- **Dynamic City Detection:** Auto-detects the visitor's city via IP on load, plus **My Location (GPS)**, live autocomplete search, quick world city chips, and click-anywhere map lookup.
- **Cartoon Weather Animations & Sky Themes:** Cute animated cartoon weather characters and dynamic sky effects (sunbeams, drifting clouds, raindrops, lightning flashes, snowflakes, and starry night skies).
- **Current Weather & Air Quality:** Live temperature (`°C / °F`), feels-like, US AQI badge, wind speed + direction arrow, humidity, visibility, pressure, and dew point.
- **8-Day & Hourly Forecast:** *Yesterday*, *Today*, and next 6 days with smooth gradient Chart.js curves, 10 metric tabs, and a Chart/List toggle.
- **Interactive Weather Map:** OpenStreetMap + RainViewer live precipitation radar.

## Simple File Structure
```text
├── index.php       # Animated cartoon Welcome Page ("Hi! Welcome to SkyCast Weather")
├── weather.php     # Main Bootstrap 5 Weather Dashboard & city search handler
├── config.php      # API URLs, optional API key slot, and backup settings
├── functions.php   # Simple cURL function, cartoon SVG icons & weather/AQI helpers
├── style.css       # Glassmorphism UI, sky themes & cartoon animations
├── script.js       # Weather animations, Chart.js graph, search & Leaflet map
├── .gitignore      # Standard Git ignore rules
└── README.md       # Project documentation
```

## Run Locally
Inside this folder, run:

```bash
php -S localhost:8000
```

Then open `http://localhost:8000` in your browser.

## Free APIs Used (No API Key Needed)
- [Open-Meteo](https://open-meteo.com/) — Forecast, Air Quality & Geocoding
- [ipwho.is](https://ipwho.is/) — Dynamic IP-to-City Lookup
- [OpenStreetMap & Nominatim](https://www.openstreetmap.org/) — Map Tiles & Reverse Geocoding
- [RainViewer](https://www.rainviewer.com/) — Live Precipitation Radar
