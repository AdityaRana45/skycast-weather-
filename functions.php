<?php
// ============================================================
// functions.php - Simple, Fast & Beginner-Friendly PHP Helpers
// ============================================================

require_once __DIR__ . '/config.php';

/**
 * 1. Simple cURL helper: calls any API URL and returns JSON as an array
 */
function callApi($url)
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_USERAGENT, 'SkyCastWeather/1.0');

    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ($res && $code < 400) ? json_decode($res, true) : null;
}

/**
 * 2. Auto-detect visitor's city dynamically (works on localhost & live hosting)
 */
function getVisitorCity()
{
    $rawIp = $_SERVER['HTTP_CF_CONNECTING_IP']
        ?? $_SERVER['HTTP_X_FORWARDED_FOR']
        ?? $_SERVER['REMOTE_ADDR']
        ?? '';
    $ip = trim(explode(',', $rawIp)[0]);

    // Check if IP is public (on localhost, call IP_API without IP so it detects your machine)
    $isPublic = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    $data = callApi($isPublic ? IP_API . urlencode($ip) : IP_API);

    if (!empty($data['success'])) {
        return [
            'name' => $data['city'] ?: ($data['region'] ?: BACKUP_CITY),
            'subtitle' => $data['country'] ?: '',
            'lat' => (float) $data['latitude'],
            'lon' => (float) $data['longitude'],
        ];
    }

    return [
        'name' => BACKUP_CITY,
        'subtitle' => BACKUP_COUNTRY,
        'lat' => BACKUP_LAT,
        'lon' => BACKUP_LON,
    ];
}

/**
 * 3. Search cities by name using Open-Meteo Geocoding
 */
function searchCity($query)
{
    $query = trim($query);
    if (strlen($query) < 2) return [];

    $data = callApi(SEARCH_API . '?name=' . urlencode($query) . '&count=6&language=en&format=json');
    if (empty($data['results'])) return [];

    $list = [];
    foreach ($data['results'] as $item) {
        $sub = array_filter([$item['admin1'] ?? '', $item['country'] ?? '']);
        $list[] = [
            'name' => $item['name'],
            'subtitle' => implode(', ', $sub),
            'lat' => round((float) $item['latitude'], 4),
            'lon' => round((float) $item['longitude'], 4),
        ];
    }
    return $list;
}

/**
 * 4. Turn map click / GPS coordinates into a city name
 */
function getCityFromCoords($lat, $lon)
{
    $data = callApi("https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=$lat&lon=$lon&zoom=10&accept-language=en");
    $a = $data['address'] ?? [];
    $name = $a['city'] ?? $a['town'] ?? $a['village'] ?? $a['state'] ?? '';

    if ($name !== '') {
        return ['name' => $name, 'subtitle' => $a['country'] ?? ''];
    }
    return ['name' => round($lat, 2) . '°, ' . round($lon, 2) . '°', 'subtitle' => 'Selected Location'];
}

/**
 * 5. Weather code -> readable label, cartoon icon key, sky theme, and phrase
 */
function getWeatherInfo($code, $isDay = true)
{
    if ($code === 0) {
        return [
            'label' => $isDay ? 'Sunny' : 'Clear Night',
            'icon' => $isDay ? 'sun' : 'moon',
            'theme' => $isDay ? 'sunny' : 'night',
            'phrase' => $isDay ? 'Bright sunny skies ahead!' : 'Clear starry night ahead!',
        ];
    }
    if ($code === 1 || $code === 2) {
        return [
            'label' => $code === 1 ? ($isDay ? 'Mostly Sunny' : 'Mostly Clear') : 'Partly Cloudy',
            'icon' => $isDay ? 'partly-sun' : 'partly-moon',
            'theme' => $isDay ? 'partly' : 'night',
            'phrase' => 'A nice mix of sky and soft clouds.',
        ];
    }
    if ($code === 3) {
        return ['label' => 'Cloudy', 'icon' => 'cloud', 'theme' => 'cloudy', 'phrase' => 'Cozy cloudy skies today.'];
    }
    if ($code === 45 || $code === 48) {
        return ['label' => 'Foggy', 'icon' => 'fog', 'theme' => 'fog', 'phrase' => 'Misty and foggy conditions outside.'];
    }
    if (($code >= 51 && $code <= 67) || ($code >= 80 && $code <= 82)) {
        return ['label' => 'Rainy', 'icon' => 'rain', 'theme' => 'rain', 'phrase' => 'Grab an umbrella — rain is expected!'];
    }
    if (($code >= 71 && $code <= 77) || $code === 85 || $code === 86) {
        return ['label' => 'Snow', 'icon' => 'snow', 'theme' => 'snow', 'phrase' => 'Snowflakes are on the way!'];
    }
    if ($code >= 95) {
        return ['label' => 'Thunderstorm', 'icon' => 'storm', 'theme' => 'storm', 'phrase' => 'Thunderstorms possible — stay indoors!'];
    }
    return ['label' => 'Fair', 'icon' => $isDay ? 'partly-sun' : 'partly-moon', 'theme' => 'partly', 'phrase' => 'Pleasant weather conditions.'];
}

/**
 * 6. Air Quality (US AQI) label & color
 */
function getAqiInfo($aqi)
{
    if ($aqi === null) return ['label' => 'N/A', 'color' => '#94a3b8'];
    if ($aqi <= 50)   return ['label' => 'Good', 'color' => '#22c55e'];
    if ($aqi <= 100)  return ['label' => 'Moderate', 'color' => '#eab308'];
    if ($aqi <= 150)  return ['label' => 'Sensitive', 'color' => '#f97316'];
    if ($aqi <= 200)  return ['label' => 'Unhealthy', 'color' => '#ef4444'];
    if ($aqi <= 300)  return ['label' => 'Very Unhealthy', 'color' => '#a855f7'];
    return ['label' => 'Hazardous', 'color' => '#7f1d1d'];
}

/**
 * 7. Wind degrees -> compass direction
 */
function getWindCompass($deg)
{
    $dirs = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'];
    return $dirs[(int) round(($deg % 360) / 45) % 8];
}

/**
 * 8. Draw cute animated CARTOON SVG weather icons
 */
function drawCartoonIcon($icon, $size = 54)
{
    $id = uniqid('c');

    switch ($icon) {
        case 'sun':
            return "<svg class='cartoon-svg' width='$size' height='$size' viewBox='0 0 80 80' fill='none'>
                <defs><radialGradient id='$id' cx='38%' cy='35%' r='65%'>
                    <stop offset='0%' stop-color='#FFF07C'/><stop offset='65%' stop-color='#FFB703'/><stop offset='100%' stop-color='#FB8500'/>
                </radialGradient></defs>
                <g class='c-rays' stroke='#FFB703' stroke-width='4' stroke-linecap='round'>
                    <line x1='40' y1='6' x2='40' y2='14'/><line x1='40' y1='66' x2='40' y2='74'/>
                    <line x1='6' y1='40' x2='14' y2='40'/><line x1='66' y1='40' x2='74' y2='40'/>
                    <line x1='16' y1='16' x2='22' y2='22'/><line x1='58' y1='58' x2='64' y2='64'/>
                    <line x1='64' y1='16' x2='58' y2='22'/><line x1='22' y1='58' x2='16' y2='64'/>
                </g>
                <circle cx='40' cy='40' r='21' fill='url(#$id)' stroke='#F97316' stroke-width='2'/>
                <circle cx='30' cy='43' r='3' fill='#FB7185' opacity='0.55'/>
                <circle cx='50' cy='43' r='3' fill='#FB7185' opacity='0.55'/>
                <g class='c-eyes' fill='#451A03'>
                    <circle cx='33' cy='37' r='2.3'/><circle cx='47' cy='37' r='2.3'/>
                </g>
                <path d='M34 44c2.5 3.5 9.5 3.5 12 0' stroke='#451A03' stroke-width='2.3' stroke-linecap='round'/>
            </svg>";

        case 'moon':
            return "<svg class='cartoon-svg c-float' width='$size' height='$size' viewBox='0 0 80 80' fill='none'>
                <circle cx='40' cy='40' r='26' fill='#1E293B' stroke='#334155' stroke-width='2'/>
                <path d='M45 21a17 17 0 1 0 15 23A14 14 0 0 1 45 21Z' fill='#FDE047' stroke='#EAB308' stroke-width='1.5'/>
                <circle cx='35' cy='40' r='2' fill='#713F12'/><path d='M36 46c2 2 5 2 7 0' stroke='#713F12' stroke-width='2' stroke-linecap='round'/>
                <circle cx='56' cy='25' r='2.2' fill='#FEF08A' class='c-twinkle'/>
                <circle cx='61' cy='35' r='1.5' fill='#FEF08A' class='c-twinkle'/>
            </svg>";

        case 'partly-sun':
            return "<svg class='cartoon-svg' width='$size' height='$size' viewBox='0 0 80 80' fill='none'>
                <g class='c-sun-peek'>
                    <circle cx='28' cy='29' r='14' fill='#FFB703' stroke='#F97316' stroke-width='2'/>
                    <circle cx='24' cy='27' r='1.6' fill='#451A03'/><circle cx='32' cy='27' r='1.6' fill='#451A03'/>
                    <path d='M25 32c1.5 2 4.5 2 6 0' stroke='#451A03' stroke-width='1.8' stroke-linecap='round'/>
                </g>
                <g class='c-float'>
                    <path d='M25 58h32a11 11 0 0 0 1-22 15 15 0 0 0-29-3 12 12 0 0 0-4 25Z' fill='#FFFFFF' stroke='#CBD5E1' stroke-width='2.2'/>
                    <circle cx='35' cy='49' r='2.3' fill='#FDA4AF'/><circle cx='51' cy='49' r='2.3' fill='#FDA4AF'/>
                    <circle cx='38' cy='45' r='2' fill='#334155'/><circle cx='48' cy='45' r='2' fill='#334155'/>
                    <path d='M40 50c1.8 2 4.2 2 6 0' stroke='#334155' stroke-width='2' stroke-linecap='round'/>
                </g>
            </svg>";

        case 'partly-moon':
            return "<svg class='cartoon-svg' width='$size' height='$size' viewBox='0 0 80 80' fill='none'>
                <path d='M33 17a13 13 0 1 0 13 17A11 11 0 0 1 33 17Z' fill='#FDE047'/>
                <g class='c-float'>
                    <path d='M25 58h32a11 11 0 0 0 1-22 15 15 0 0 0-29-3 12 12 0 0 0-4 25Z' fill='#E2E8F0' stroke='#94A3B8' stroke-width='2'/>
                    <circle cx='38' cy='46' r='1.9' fill='#334155'/><circle cx='48' cy='46' r='1.9' fill='#334155'/>
                    <path d='M40 51c1.8 1.5 4.2 1.5 6 0' stroke='#334155' stroke-width='1.8' stroke-linecap='round'/>
                </g>
            </svg>";

        case 'cloud':
            return "<svg class='cartoon-svg c-float' width='$size' height='$size' viewBox='0 0 80 80' fill='none'>
                <path d='M22 55h35a12 12 0 0 0 1-24 16 16 0 0 0-31-3 13 13 0 0 0-5 27Z' fill='#F8FAFC' stroke='#94A3B8' stroke-width='2.2'/>
                <circle cx='32' cy='46' r='2.5' fill='#FDA4AF'/><circle cx='50' cy='46' r='2.5' fill='#FDA4AF'/>
                <circle cx='35' cy='41' r='2.1' fill='#334155'/><circle cx='47' cy='41' r='2.1' fill='#334155'/>
                <path d='M38 46c2 2 4 2 6 0' stroke='#334155' stroke-width='2' stroke-linecap='round'/>
            </svg>";

        case 'rain':
            return "<svg class='cartoon-svg c-float' width='$size' height='$size' viewBox='0 0 80 80' fill='none'>
                <path d='M22 48h35a11 11 0 0 0 1-22 15 15 0 0 0-30-3 12 12 0 0 0-6 25Z' fill='#CBD5E1' stroke='#64748B' stroke-width='2'/>
                <circle cx='35' cy='36' r='2' fill='#1E293B'/><circle cx='47' cy='36' r='2' fill='#1E293B'/>
                <path d='M38 41c2-1.5 4-1.5 6 0' stroke='#1E293B' stroke-width='2' stroke-linecap='round'/>
                <g class='c-rain' fill='#3B82F6'>
                    <path d='M28 53c0 0-4 6-4 8.5a4 4 0 0 0 8 0C32 59 28 53 28 53Z'/>
                    <path d='M41 55c0 0-4 6-4 8.5a4 4 0 0 0 8 0C45 61 41 55 41 55Z'/>
                    <path d='M54 53c0 0-4 6-4 8.5a4 4 0 0 0 8 0C58 59 54 53 54 53Z'/>
                </g>
            </svg>";

        case 'storm':
            return "<svg class='cartoon-svg c-float' width='$size' height='$size' viewBox='0 0 80 80' fill='none'>
                <path d='M22 47h35a11 11 0 0 0 1-22 15 15 0 0 0-30-3 12 12 0 0 0-6 25Z' fill='#64748B' stroke='#475569' stroke-width='2'/>
                <path d='M32 34l5 2.5' stroke='#F8FAFC' stroke-width='2' stroke-linecap='round'/>
                <path d='M49 34l-5 2.5' stroke='#F8FAFC' stroke-width='2' stroke-linecap='round'/>
                <polygon class='c-zap' points='43,48 33,61 40,61 36,73 50,57 42,57' fill='#FACC15' stroke='#CA8A04' stroke-width='1.2'/>
            </svg>";

        case 'snow':
            return "<svg class='cartoon-svg c-float' width='$size' height='$size' viewBox='0 0 80 80' fill='none'>
                <path d='M22 48h35a11 11 0 0 0 1-22 15 15 0 0 0-30-3 12 12 0 0 0-6 25Z' fill='#F1F5F9' stroke='#94A3B8' stroke-width='2'/>
                <circle cx='35' cy='36' r='2' fill='#334155'/><circle cx='47' cy='36' r='2' fill='#334155'/>
                <path d='M38 41c2 2 4 2 6 0' stroke='#334155' stroke-width='2' stroke-linecap='round'/>
                <g class='c-rain' fill='#60A5FA'>
                    <circle cx='28' cy='58' r='3.5'/><circle cx='41' cy='63' r='3.5'/><circle cx='54' cy='58' r='3.5'/>
                </g>
            </svg>";

        default: // fog
            return "<svg class='cartoon-svg c-float' width='$size' height='$size' viewBox='0 0 80 80' fill='none'>
                <path d='M22 45h35a11 11 0 0 0 1-22 15 15 0 0 0-30-3 12 12 0 0 0-6 25Z' fill='#E2E8F0' stroke='#94A3B8' stroke-width='2'/>
                <circle cx='35' cy='34' r='2' fill='#475569'/><circle cx='47' cy='34' r='2' fill='#475569'/>
                <line x1='20' y1='54' x2='60' y2='54' stroke='#94A3B8' stroke-width='4' stroke-linecap='round'/>
                <line x1='26' y1='62' x2='54' y2='62' stroke='#CBD5E1' stroke-width='4' stroke-linecap='round'/>
            </svg>";
    }
}

/**
 * 9. Fetch weather + AQI data and organize into a clean array
 */
function getWeather($lat, $lon, $cityName = '', $subtitle = '')
{
    if ($cityName === '') {
        $place = getCityFromCoords($lat, $lon);
        $cityName = $place['name'];
        $subtitle = $place['subtitle'];
    }

    $forecast = callApi(WEATHER_API . '?' . http_build_query([
        'latitude' => $lat,
        'longitude' => $lon,
        'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,is_day,weather_code,surface_pressure,wind_speed_10m,wind_direction_10m,dew_point_2m,visibility',
        'hourly' => 'temperature_2m,apparent_temperature,relative_humidity_2m,precipitation_probability,weather_code,surface_pressure,cloud_cover,visibility,wind_speed_10m,uv_index,is_day',
        'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,sunrise,sunset',
        'past_days' => 1,
        'forecast_days' => 7,
        'timezone' => 'auto',
    ]));

    if (!$forecast || empty($forecast['current'])) return null;

    $aqiData = callApi(AQI_API . '?' . http_build_query([
        'latitude' => $lat,
        'longitude' => $lon,
        'current' => 'us_aqi',
        'hourly' => 'us_aqi',
        'past_days' => 1,
        'forecast_days' => 6,
        'timezone' => 'auto',
    ])) ?? [];

    $aqiByTime = [];
    foreach ($aqiData['hourly']['time'] ?? [] as $i => $t) {
        $aqiByTime[$t] = $aqiData['hourly']['us_aqi'][$i] ?? null;
    }

    $cur = $forecast['current'];
    $todayDate = substr($cur['time'], 0, 10);
    $curInfo = getWeatherInfo((int) $cur['weather_code'], ((int) ($cur['is_day'] ?? 1)) === 1);
    $curAqi = isset($aqiData['current']['us_aqi']) ? (int) round($aqiData['current']['us_aqi']) : null;
    $aqiInfo = getAqiInfo($curAqi);

    $hourlyByDate = [];
    $h = $forecast['hourly'] ?? [];
    foreach ($h['time'] ?? [] as $i => $iso) {
        $date = substr($iso, 0, 10);
        $hInfo = getWeatherInfo((int) $h['weather_code'][$i], ((int) ($h['is_day'][$i] ?? 1)) === 1);
        $hAqi = $aqiByTime[$iso] ?? null;

        $hourlyByDate[$date][] = [
            'label' => date('g A', strtotime(substr($iso, 11, 5))),
            'temp' => round((float) $h['temperature_2m'][$i]),
            'feelsLike' => round((float) $h['apparent_temperature'][$i]),
            'precip' => (int) round((float) $h['precipitation_probability'][$i]),
            'wind' => round((float) $h['wind_speed_10m'][$i], 1),
            'aqi' => $hAqi !== null ? (int) round((float) $hAqi) : null,
            'humidity' => (int) round((float) $h['relative_humidity_2m'][$i]),
            'cloud' => (int) round((float) $h['cloud_cover'][$i]),
            'pressure' => (int) round((float) $h['surface_pressure'][$i]),
            'uv' => round((float) $h['uv_index'][$i], 1),
            'visibility' => round(((float) $h['visibility'][$i]) / 1000, 1),
            'condition' => $hInfo['label'],
            'icon' => $hInfo['icon'],
        ];
    }

    $daily = [];
    $d = $forecast['daily'] ?? [];
    $todayHigh = round((float) $cur['temperature_2m']);

    foreach ($d['time'] ?? [] as $i => $date) {
        $label = $i === 0 ? 'Yesterday' : (($date === $todayDate || $i === 1) ? 'Today' : date('D', strtotime($date)));
        $dInfo = getWeatherInfo((int) $d['weather_code'][$i], true);
        $high = round((float) $d['temperature_2m_max'][$i]);
        $low = round((float) $d['temperature_2m_min'][$i]);
        if ($label === 'Today') $todayHigh = $high;

        $daily[] = [
            'dayNum' => date('j', strtotime($date)),
            'dayLabel' => $label,
            'isToday' => $label === 'Today',
            'icon' => $dInfo['icon'],
            'high' => $high,
            'low' => $low,
            'sunrise' => !empty($d['sunrise'][$i]) ? date('g:i A', strtotime($d['sunrise'][$i])) : '--',
            'sunset' => !empty($d['sunset'][$i]) ? date('g:i A', strtotime($d['sunset'][$i])) : '--',
            'hours' => $hourlyByDate[$date] ?? [],
        ];
    }

    return [
        'location' => [
            'name' => $cityName,
            'subtitle' => $subtitle,
            'lat' => round($lat, 4),
            'lon' => round($lon, 4),
            'localTime' => date('g:i A', strtotime($cur['time'])),
        ],
        'current' => [
            'temp' => round((float) $cur['temperature_2m']),
            'feelsLike' => round((float) $cur['apparent_temperature']),
            'condition' => $curInfo['label'],
            'icon' => $curInfo['icon'],
            'theme' => $curInfo['theme'],
            'summary' => $curInfo['phrase'] . ' High of ' . $todayHigh . '° today.',
            'aqi' => $curAqi,
            'aqiLabel' => $aqiInfo['label'],
            'aqiColor' => $aqiInfo['color'],
            'windSpeed' => round((float) $cur['wind_speed_10m']),
            'windDir' => (int) round((float) $cur['wind_direction_10m']),
            'windCompass' => getWindCompass((float) $cur['wind_direction_10m']),
            'humidity' => (int) round((float) $cur['relative_humidity_2m']),
            'visibility' => round(((float) $cur['visibility']) / 1000, 1),
            'pressure' => (int) round((float) $cur['surface_pressure']),
            'dewPoint' => round((float) $cur['dew_point_2m']),
        ],
        'daily' => $daily,
    ];
}
