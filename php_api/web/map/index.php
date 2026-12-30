<?php
$appRoot = dirname(__FILE__, 3);
require_once($appRoot . DIRECTORY_SEPARATOR . 'config.php');

// Connecting, selecting database
$dbconn = pg_connect(DB_CONNECT_STRING)
   or die('{"status": "server_error", "message":"The web application was unable to connect to the database: ' . pg_last_error().'"}');

$query = <<<SQL
  SELECT TO_CHAR(date, 'dd. mm. yyyy') AS date
  FROM bev_date
SQL;

$pgQuery = pg_prepare($dbconn, "date_query", $query);
$dateResult = pg_execute($dbconn, "date_query", array());

$line = pg_fetch_array($dateResult, null, PGSQL_ASSOC);
$bevDate = $line['date'];

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <title>BEV Address Viewer</title>

    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" integrity="sha512-xodZBNTC5n17Xt2atTPuE1HxjVMSvLVW9ocqUKLsCC5CXdbqCmblAshOMAS6/keqq/sMZMZ19scR4PsZChSR7A==" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js" integrity="sha512-XQoYMqMTK8LvdxXYG3nZ448hOEQiglfqkJs1NOQV44cWnUrBc8PkAOcXy20w0vlaXaVUearIOBhiXZ5V3ynxwA==" crossorigin=""></script>
    <script src="leaflet.ajax.min.js"></script>
    <script src="leaflet-hash.js"></script>

    <link rel="stylesheet" href="leaflet-legend.css">
    <script src="leaflet-legend.js"></script>

    <link rel="stylesheet" href="easy-button.css">
    <script src="easy-button.js"></script>

    <style>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
        }

         #map {
            height: 100%;
            width: 100vw;
            z-index: 0;
        }

        .locator{
            font-size: 1.5em;
        }

        .house-number-label {
            background: transparent;
            border: 0;
            box-shadow: none;
            color: #111;
            font-size: 10px;
            font-weight: bold;
            padding: 0;
            text-shadow: 0 0 2px #fff, 0 0 2px #fff;
        }

        .overlap-count-label {
            background: transparent;
            border: 0;
            box-shadow: none;
            color: #fff;
            font-size: 11px;
            font-weight: bold;
            padding: 0;
            text-shadow: none;
            min-width: 24px;
            text-align: center;
            font-variant-numeric: tabular-nums;
        }

        .overlap-popup-scroll {
            max-height: 320px;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 4px;
        }

        .reverse-geocode-popup {
            max-width: min(500px, 70vw);
            max-height: 320px;
            overflow: auto;
            margin: 0;
        }

        .helpcontainer {
            position: absolute;
            z-index: 10;
            width: 100%;
            bottom: 20px;
        }

        .search-container {
            position: absolute;
            z-index: 1000;
            top: 10px;
            left: 52px;
            width: min(460px, calc(100vw - 72px));
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid #bbb;
            border-radius: 6px;
            box-shadow: 0 1px 5px rgba(0, 0, 0, 0.3);
            padding: 8px;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        .search-row {
            display: flex;
            gap: 6px;
        }

        .search-mode-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
        }

        .search-mode-left {
            display: flex;
            gap: 6px;
        }

        .search-mode-button {
            font-size: 12px;
            padding: 4px 8px;
            border: 1px solid #999;
            border-radius: 4px;
            background: #fff;
            cursor: pointer;
        }

        .search-mode-button.active {
            background: #2f6feb;
            color: #fff;
            border-color: #2f6feb;
        }

        .search-container.collapsed {
            display: none;
        }

        #address-search-query {
            flex: 1;
            font-size: 14px;
            padding: 6px 8px;
            border: 1px solid #999;
            border-radius: 4px;
        }

        #address-search-submit {
            font-size: 14px;
            padding: 6px 10px;
            border: 1px solid #777;
            border-radius: 4px;
            background: #f3f3f3;
            cursor: pointer;
        }

        .search-meta {
            margin-top: 6px;
            color: #555;
            font-size: 11px;
            line-height: 1.3;
        }

        .search-meta code {
            font-size: 11px;
            color: #444;
            background: #f3f3f3;
            border-radius: 3px;
            padding: 1px 3px;
        }

        .search-meta-list {
            margin: 4px 0 0 0;
            padding-left: 14px;
        }

        .search-meta-list li {
            margin: 2px 0;
        }

        #address-search-path {
            margin-top: 6px;
            font-size: 12px;
            color: #333;
        }

        #address-search-reset {
            font-size: 12px;
            padding: 3px 6px;
            border: 1px solid #999;
            border-radius: 4px;
            background: #fff;
            cursor: pointer;
        }

        #address-search-results {
            margin-top: 8px;
            max-height: 220px;
            overflow-y: auto;
        }

        .search-result-button {
            display: block;
            width: 100%;
            text-align: left;
            margin: 0 0 4px 0;
            padding: 6px 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background: #fff;
            cursor: pointer;
        }

        .search-result-button:hover {
            background: #f5f8ff;
            border-color: #9fb6ff;
        }

        #help {
            padding: 1em 2em;
            margin: 0 auto;
            width: fit-content;
            border-radius: 1.75em;
            background-color: rgb(255, 48, 48);
            display: none;
            text-align: center;
        }

    </style>
</head>
<body>

<div class="helpcontainer">
    <div id="help"></div>
</div>
<div class="search-container collapsed" id="address-search-container">
    <div id="address-search-body">
        <div class="search-mode-row">
            <div class="search-mode-left">
                <button id="address-search-mode-staged" class="search-mode-button active" type="button">Stufenweise</button>
                <button id="address-search-mode-free" class="search-mode-button" type="button">Freitext</button>
            </div>
            <button id="address-search-reset" type="button">Suche zurücksetzen</button>
        </div>
        <div class="search-row">
            <input id="address-search-query" type="text" placeholder="BEV-Adresse oder Koordinate suchen (z.B. Stephansplatz 2, 1010 Wien)">
            <button id="address-search-submit" type="button">Suchen</button>
        </div>
        <div id="address-search-path">Stufen: Ort → Katastralgemeinde → Straße → Hausnummer</div>
        <div class="search-meta">
            Koordinatenformate:
            <ul class="search-meta-list">
                <li>Lat/Lon: <code>47.90161/13.31697</code></li>
                <li>Dezimalgrad: <code>N 47.90161°, E 13.31697°</code></li>
                <li>Grad + Dezimalminuten: <code>N 47° 54.097', E 13° 19.018'</code></li>
                <li>Grad + Minuten + Sekunden: <code>N 47° 54' 05.8'', E 13° 19' 01.1''</code></li>
            </ul>
        </div>
        <div id="address-search-results"></div>
    </div>
</div>
<div id="map"></div>

<script>
    let helpTimeout = undefined;
    function helpDivTimeout() {
        if (helpTimeout !== undefined) {
            clearTimeout(helpTimeout);
            helpTimeout = undefined;
        }
        helpTimeout = window.setTimeout(function() {
            const help = document.getElementById('help');
            help.style.display = 'none';
            helpTimeout = undefined;
        }, 5000);
    }

    let clearButton = null;
    function addClearButton() {
        if (clearButton != null) {
            return null;
        }
        clearButton = L.easyButton( '<span class="locator"><b>C</b></span>', function(){
            minX = Infinity;
            maxX = -Infinity;
            minY = Infinity;
            maxY = -Infinity;

            window.location.search = "";
            window.history.pushState({}, "", window.location);
            map.removeControl(clearButton);
        }).addTo(map);
    }


    let minX = Infinity;
    let maxX = -Infinity;
    let minY = Infinity;
    let maxY = -Infinity;
    function getBounds(x, y) {
        if (x < minX) minX = x;
        if (x > maxX) maxX = x;
        if (y < minY) minY = y;
        if (y > maxY) maxY = y;
        console.log("getBounds", minX, minY, maxX, maxY);
        return [[minX, minY], [maxX, maxY]];
    }

    let adrcds = {};
    let streets = {};
    const markerGroups = new Map();
    const seenAddresses = new Set();
    const coincidentMarkerDiameter = 20;
    const collapsedOverlapColor = '#8a2be2';
    const collapsedOverlapMarkers = new Map();
    const houseNumberMarkers = [];
    const visibleHouseNumbers = new Set();
    const searchJumpMarkers = [];
    const addressSearchState = {
        query: '',
        mode: 'staged',
        gkz: null,
        municipality: '',
        postcode: '',
        okz: null,
        locality: '',
        street: ''
    };

    function setAddressSearchCollapsed(collapsed) {
        const container = document.getElementById('address-search-container');
        if (container === null) {
            return;
        }
        container.classList.toggle('collapsed', collapsed);
        if (!collapsed) {
            window.setTimeout(function() {
                const queryInput = document.getElementById('address-search-query');
                if (queryInput !== null) {
                    queryInput.focus();
                }
            }, 0);
        }
    }

    function toggleAddressSearchCollapsed() {
        const container = document.getElementById('address-search-container');
        if (container === null) {
            return;
        }
        const collapsed = container.classList.contains('collapsed');
        setAddressSearchCollapsed(!collapsed);
    }

    function clearSearchJumpMarkers() {
        while (searchJumpMarkers.length > 0) {
            map.removeLayer(searchJumpMarkers.pop());
        }
    }

    function addSearchJumpMarker(lat, lon, label) {
        clearSearchJumpMarkers();
        const marker = L.circleMarker([lat, lon], {
            color: '#0047ab',
            fillColor: '#4f88ff',
            radius: 9,
            fillOpacity: 0.85,
            weight: 2
        }).addTo(map);
        marker.bindPopup(label).openPopup();
        searchJumpMarkers.push(marker);
    }

    function renderAddressSearchResults() {
        const resultsContainer = document.getElementById('address-search-results');
        resultsContainer.innerHTML = '';
    }

    function updateAddressSearchModeButtons() {
        const stagedButton = document.getElementById('address-search-mode-staged');
        const freeButton = document.getElementById('address-search-mode-free');
        if (stagedButton !== null) {
            stagedButton.classList.toggle('active', addressSearchState.mode === 'staged');
        }
        if (freeButton !== null) {
            freeButton.classList.toggle('active', addressSearchState.mode === 'free');
        }
    }

    function setAddressSearchMode(mode) {
        if (mode !== 'staged' && mode !== 'free') {
            return;
        }
        addressSearchState.mode = mode;
        updateAddressSearchModeButtons();
        setAddressSearchPath();
        renderAddressSearchResults();
    }

    function setAddressSearchPath() {
        const path = [];
        if (addressSearchState.municipality !== '') {
            path.push('Ort: ' + addressSearchState.municipality + ' (' + addressSearchState.postcode + ')');
        }
        if (addressSearchState.locality !== '') {
            path.push('Katastralgemeinde: ' + addressSearchState.locality);
        }
        if (addressSearchState.street !== '') {
            path.push('Straße: ' + addressSearchState.street);
        }
        const pathDiv = document.getElementById('address-search-path');
        if (path.length === 0) {
            if (addressSearchState.mode === 'free') {
                pathDiv.textContent = 'Freitextsuche: Adresse, Straße, Ort oder Koordinate';
                return;
            }
            pathDiv.textContent = 'Stufen: Ort → Katastralgemeinde → Straße → Hausnummer';
            return;
        }
        pathDiv.textContent = path.join(' | ');
    }

    function createSearchResultButton(label, onClick) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'search-result-button';
        button.textContent = label;
        button.addEventListener('click', onClick);
        return button;
    }

    function showNoSearchResults(message) {
        const resultsContainer = document.getElementById('address-search-results');
        resultsContainer.textContent = message;
    }

    function zoomToResultBounds(result, fallbackZoom) {
        const minLat = Number(result.min_lat);
        const maxLat = Number(result.max_lat);
        const minLon = Number(result.min_lon);
        const maxLon = Number(result.max_lon);
        if (!Number.isNaN(minLat) && !Number.isNaN(maxLat) && !Number.isNaN(minLon) && !Number.isNaN(maxLon)) {
            const southWest = L.latLng(minLat, minLon);
            const northEast = L.latLng(maxLat, maxLon);
            const bounds = L.latLngBounds(southWest, northEast);
            if (bounds.isValid()) {
                if (minLat === maxLat && minLon === maxLon) {
                    map.setView([minLat, minLon], fallbackZoom);
                } else {
                    map.fitBounds(bounds.pad(0.15));
                }
                return true;
            }
        }

        const lat = Number(result.lat);
        const lon = Number(result.lon);
        if (Number.isNaN(lat) || Number.isNaN(lon)) {
            return false;
        }
        map.setView([lat, lon], fallbackZoom);
        return true;
    }

    function loadFreeAddressOptions() {
        renderAddressSearchResults();
        showNoSearchResults('Suche läuft...');
        fetchAddressSearchStep({
            step: 'free',
            q: addressSearchState.query
        }).then(function(data) {
            if (!data || data.status !== 'ok' || !Array.isArray(data.results)) {
                showNoSearchResults('Ungültige Antwort vom Suchdienst.');
                return;
            }
            if (data.results.length === 0) {
                showNoSearchResults('Keine Suchergebnisse gefunden.');
                return;
            }

            renderAddressSearchResults();
            const resultsContainer = document.getElementById('address-search-results');
            data.results.forEach(function(result) {
                const lat = Number(result.lat);
                const lon = Number(result.lon);
                if (Number.isNaN(lat) || Number.isNaN(lon)) {
                    return;
                }

                let label = '';
                let zoom = 16;
                if (result.kind === 'address') {
                    const houseNumber = (result.house_number === null || result.house_number === '') ? '' : (' ' + result.house_number);
                    label = (result.street || '') + houseNumber + ', ' + (result.postcode || '') + ' ' + (result.municipality || '');
                    if (result.locality && result.locality !== result.municipality) {
                        label += ' - ' + result.locality;
                    }
                    zoom = 19;
                } else if (result.kind === 'street') {
                    label = '[Straße] ' + result.street + ', ' + result.postcode + ' ' + result.municipality;
                    if (result.locality && result.locality !== result.municipality) {
                        label += ' - ' + result.locality;
                    }
                    if ('address_count' in result) {
                        label += ' [' + result.address_count + ']';
                    }
                    zoom = 16;
                } else if (result.kind === 'locality') {
                    label = '[Katastralgemeinde] ' + result.locality + ', ' + result.postcode + ' ' + result.municipality;
                    if ('address_count' in result) {
                        label += ' [' + result.address_count + ']';
                    }
                    zoom = 14;
                } else if (result.kind === 'municipality') {
                    label = '[Ort] ' + result.municipality + ' (' + result.postcode + ')';
                    if ('address_count' in result) {
                        label += ' [' + result.address_count + ']';
                    }
                    zoom = 13;
                } else {
                    return;
                }

                const button = createSearchResultButton(label, function() {
                    map.setView([lat, lon], zoom);
                    getBevData({lat: lat, lng: lon});
                    addSearchJumpMarker(lat, lon, label);
                });
                resultsContainer.appendChild(button);
            });

            if (resultsContainer.childElementCount === 0) {
                showNoSearchResults('Keine nutzbaren Suchergebnisse gefunden.');
            }
        }).catch(function(err) {
            console.error('Freitextsuche fehlgeschlagen:', err);
            showNoSearchResults('Freitextsuche fehlgeschlagen.');
        });
    }

    function fetchAddressSearchStep(params) {
        const query = new URLSearchParams(params);
        return fetch('api/searchBevAddressSteps/?' + query.toString())
            .then(function(response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            });
    }

    function coordinateSignByDirection(value, directionPositive) {
        return directionPositive ? Math.abs(value) : -Math.abs(value);
    }

    function normalizeCoordinateNumber(raw) {
        return Number(String(raw).replace(',', '.'));
    }

    function parseCoordinateQuery(query) {
        const normalized = query
            .replace(/[′’]/g, "'")
            .replace(/[″”]/g, '"')
            .replace(/\s+/g, ' ')
            .trim();

        let match = normalized.match(/^([+-]?\d+(?:[.,]\d+)?)\s*\/\s*([+-]?\d+(?:[.,]\d+)?)$/);
        if (match !== null) {
            const lat = normalizeCoordinateNumber(match[1]);
            const lon = normalizeCoordinateNumber(match[2]);
            if (!Number.isNaN(lat) && !Number.isNaN(lon) && lat >= -90 && lat <= 90 && lon >= -180 && lon <= 180) {
                return {lat: lat, lon: lon};
            }
        }

        match = normalized.match(/^([NS])\s*(\d+(?:[.,]\d+)?)\s*°?\s*,\s*([EW])\s*(\d+(?:[.,]\d+)?)\s*°?$/i);
        if (match !== null) {
            const lat = normalizeCoordinateNumber(match[2]);
            const lon = normalizeCoordinateNumber(match[4]);
            if (!Number.isNaN(lat) && !Number.isNaN(lon) && lat <= 90 && lon <= 180) {
                return {
                    lat: coordinateSignByDirection(lat, match[1].toUpperCase() === 'N'),
                    lon: coordinateSignByDirection(lon, match[3].toUpperCase() === 'E')
                };
            }
        }

        match = normalized.match(/^([NS])\s*(\d+)\s*°\s*(\d+(?:[.,]\d+)?)\s*'?\s*,\s*([EW])\s*(\d+)\s*°\s*(\d+(?:[.,]\d+)?)\s*'?$/i);
        if (match !== null) {
            const latDeg = Number(match[2]);
            const latMin = normalizeCoordinateNumber(match[3]);
            const lonDeg = Number(match[5]);
            const lonMin = normalizeCoordinateNumber(match[6]);
            if (!Number.isNaN(latDeg) && !Number.isNaN(latMin) && !Number.isNaN(lonDeg) && !Number.isNaN(lonMin)
                && latDeg <= 90 && lonDeg <= 180 && latMin >= 0 && latMin < 60 && lonMin >= 0 && lonMin < 60
            ) {
                const lat = latDeg + (latMin / 60);
                const lon = lonDeg + (lonMin / 60);
                return {
                    lat: coordinateSignByDirection(lat, match[1].toUpperCase() === 'N'),
                    lon: coordinateSignByDirection(lon, match[4].toUpperCase() === 'E')
                };
            }
        }

        match = normalized.match(/^([NS])\s*(\d+)\s*°\s*(\d+)\s*'\s*(\d+(?:[.,]\d+)?)\s*(?:"|'')?\s*,\s*([EW])\s*(\d+)\s*°\s*(\d+)\s*'\s*(\d+(?:[.,]\d+)?)\s*(?:"|'')?$/i);
        if (match !== null) {
            const latDeg = Number(match[2]);
            const latMin = Number(match[3]);
            const latSec = normalizeCoordinateNumber(match[4]);
            const lonDeg = Number(match[6]);
            const lonMin = Number(match[7]);
            const lonSec = normalizeCoordinateNumber(match[8]);
            if (!Number.isNaN(latDeg) && !Number.isNaN(latMin) && !Number.isNaN(latSec)
                && !Number.isNaN(lonDeg) && !Number.isNaN(lonMin) && !Number.isNaN(lonSec)
                && latDeg <= 90 && lonDeg <= 180
                && latMin >= 0 && latMin < 60 && lonMin >= 0 && lonMin < 60
                && latSec >= 0 && latSec < 60 && lonSec >= 0 && lonSec < 60
            ) {
                const lat = latDeg + (latMin / 60) + (latSec / 3600);
                const lon = lonDeg + (lonMin / 60) + (lonSec / 3600);
                return {
                    lat: coordinateSignByDirection(lat, match[1].toUpperCase() === 'N'),
                    lon: coordinateSignByDirection(lon, match[5].toUpperCase() === 'E')
                };
            }
        }

        return null;
    }

    function loadPlaceOptions() {
        renderAddressSearchResults();
        showNoSearchResults('Suche läuft...');
        fetchAddressSearchStep({
            step: 'places',
            q: addressSearchState.query
        }).then(function(data) {
            if (!data || data.status !== 'ok' || !Array.isArray(data.results)) {
                showNoSearchResults('Ungültige Antwort vom Suchdienst.');
                return;
            }
            if (data.results.length === 0) {
                showNoSearchResults('Keine Orte gefunden.');
                return;
            }

            renderAddressSearchResults();
            const resultsContainer = document.getElementById('address-search-results');
            data.results.forEach(function(result) {
                const label = result.municipality + ' (' + result.postcode + ') [' + result.address_count + ']';
                const button = createSearchResultButton(label, function() {
                    if (zoomToResultBounds(result, 13)) {
                        const lat = Number(result.lat);
                        const lon = Number(result.lon);
                        if (!Number.isNaN(lat) && !Number.isNaN(lon)) {
                            addSearchJumpMarker(lat, lon, label);
                        }
                    }
                    addressSearchState.gkz = result.gkz;
                    addressSearchState.municipality = result.municipality;
                    addressSearchState.postcode = result.postcode;
                    addressSearchState.okz = null;
                    addressSearchState.locality = '';
                    addressSearchState.street = '';
                    setAddressSearchPath();
                    loadKatastralgemeinden();
                });
                resultsContainer.appendChild(button);
            });
        }).catch(function(err) {
            console.error('Ortssuche fehlgeschlagen:', err);
            showNoSearchResults('Ortssuche fehlgeschlagen.');
        });
    }

    function loadKatastralgemeinden() {
        if (addressSearchState.gkz === null) {
            return;
        }
        renderAddressSearchResults();
        showNoSearchResults('Katastralgemeinden werden geladen...');
        fetchAddressSearchStep({
            step: 'katastralgemeinden',
            gkz: addressSearchState.gkz
        }).then(function(data) {
            if (!data || data.status !== 'ok' || !Array.isArray(data.results)) {
                showNoSearchResults('Ungültige Antwort vom Suchdienst.');
                return;
            }
            if (data.results.length === 0) {
                showNoSearchResults('Keine Katastralgemeinden gefunden.');
                return;
            }

            renderAddressSearchResults();
            const resultsContainer = document.getElementById('address-search-results');
            data.results.forEach(function(result) {
                const label = result.locality + ' [' + result.address_count + ']';
                const button = createSearchResultButton(label, function() {
                    if (zoomToResultBounds(result, 15)) {
                        const lat = Number(result.lat);
                        const lon = Number(result.lon);
                        if (!Number.isNaN(lat) && !Number.isNaN(lon)) {
                            addSearchJumpMarker(lat, lon, label);
                        }
                    }
                    addressSearchState.okz = result.okz;
                    addressSearchState.locality = result.locality;
                    addressSearchState.street = '';
                    setAddressSearchPath();
                    loadStreetOptions();
                });
                resultsContainer.appendChild(button);
            });
        }).catch(function(err) {
            console.error('Katastralgemeinde-Suche fehlgeschlagen:', err);
            showNoSearchResults('Katastralgemeinde-Suche fehlgeschlagen.');
        });
    }

    function loadStreetOptions() {
        if (addressSearchState.gkz === null || addressSearchState.okz === null) {
            return;
        }
        renderAddressSearchResults();
        showNoSearchResults('Straßen werden geladen...');
        fetchAddressSearchStep({
            step: 'streets',
            gkz: addressSearchState.gkz,
            okz: addressSearchState.okz
        }).then(function(data) {
            if (!data || data.status !== 'ok' || !Array.isArray(data.results)) {
                showNoSearchResults('Ungültige Antwort vom Suchdienst.');
                return;
            }
            if (data.results.length === 0) {
                showNoSearchResults('Keine Straßen gefunden.');
                return;
            }

            renderAddressSearchResults();
            const resultsContainer = document.getElementById('address-search-results');
            data.results.forEach(function(result) {
                const label = result.street + ' [' + result.address_count + ']';
                const button = createSearchResultButton(label, function() {
                    if (zoomToResultBounds(result, 16)) {
                        const lat = Number(result.lat);
                        const lon = Number(result.lon);
                        if (!Number.isNaN(lat) && !Number.isNaN(lon)) {
                            addSearchJumpMarker(lat, lon, label);
                        }
                    }
                    addressSearchState.street = result.street;
                    setAddressSearchPath();
                    loadHouseNumbers();
                });
                resultsContainer.appendChild(button);
            });
        }).catch(function(err) {
            console.error('Straßensuche fehlgeschlagen:', err);
            showNoSearchResults('Straßensuche fehlgeschlagen.');
        });
    }

    function loadHouseNumbers() {
        if (addressSearchState.gkz === null || addressSearchState.okz === null || addressSearchState.street === '') {
            return;
        }
        renderAddressSearchResults();
        showNoSearchResults('Hausnummern werden geladen...');
        fetchAddressSearchStep({
            step: 'numbers',
            gkz: addressSearchState.gkz,
            okz: addressSearchState.okz,
            street: addressSearchState.street
        }).then(function(data) {
            if (!data || data.status !== 'ok' || !Array.isArray(data.results)) {
                showNoSearchResults('Ungültige Antwort vom Suchdienst.');
                return;
            }
            if (data.results.length === 0) {
                showNoSearchResults('Keine Hausnummern gefunden.');
                return;
            }

            renderAddressSearchResults();
            const resultsContainer = document.getElementById('address-search-results');
            data.results.forEach(function(result) {
                const houseNumber = (result.house_number === null || result.house_number === '') ? '(ohne Nummer)' : result.house_number;
                const label = addressSearchState.street + ' ' + houseNumber;
                const button = createSearchResultButton(label, function() {
                    const lat = Number(result.lat);
                    const lon = Number(result.lon);
                    if (Number.isNaN(lat) || Number.isNaN(lon)) {
                        return;
                    }
                    map.setView([lat, lon], 19);
                    getBevData({lat: lat, lng: lon});
                    addSearchJumpMarker(lat, lon, label + ', ' + addressSearchState.postcode + ' ' + addressSearchState.municipality + ' - ' + addressSearchState.locality);
                });
                resultsContainer.appendChild(button);
            });
        }).catch(function(err) {
            console.error('Hausnummernsuche fehlgeschlagen:', err);
            showNoSearchResults('Hausnummernsuche fehlgeschlagen.');
        });
    }

    function resetAddressSearch() {
        addressSearchState.query = '';
        addressSearchState.gkz = null;
        addressSearchState.municipality = '';
        addressSearchState.postcode = '';
        addressSearchState.okz = null;
        addressSearchState.locality = '';
        addressSearchState.street = '';
        setAddressSearchPath();
        renderAddressSearchResults();
        clearSearchJumpMarkers();
    }

    function runAddressSearch() {
        const queryInput = document.getElementById('address-search-query');
        const query = queryInput.value.trim();
        if (query === '') {
            showNoSearchResults('Bitte Suchbegriff eingeben.');
            return;
        }
        const coordinate = parseCoordinateQuery(query);
        if (coordinate !== null) {
            resetAddressSearch();
            map.setView([coordinate.lat, coordinate.lon], 19);
            getBevData({lat: coordinate.lat, lng: coordinate.lon});
            addSearchJumpMarker(
                coordinate.lat,
                coordinate.lon,
                'Koordinate: ' + coordinate.lat.toFixed(6) + ', ' + coordinate.lon.toFixed(6)
            );
            showNoSearchResults('Koordinate erkannt und zentriert.');
            return;
        }
        resetAddressSearch();
        addressSearchState.query = query;
        setAddressSearchPath();
        if (addressSearchState.mode === 'free') {
            loadFreeAddressOptions();
            return;
        }
        loadPlaceOptions();
    }

    function positionCoincidentMarkers(entries) {
        const zoom = map.getZoom();
        const spreadMarkers = showCoincidentMarkerBlossom() && (zoom === 18 || zoom === 19 || zoom === 20);
        entries.forEach(function(entry, index) {
            if (!spreadMarkers || index === 0) {
                entry.marker.setLatLng(entry.originalLatLng);
                return;
            }
            const markerIndex = index - 1;
            let ring = 1;
            let ringStart = 0;
            let ringCount = 8;
            while (markerIndex >= ringStart + ringCount) {
                ringStart += ringCount;
                ring += 1;
                ringCount = 8 * ring;
            }
            const positionInRing = markerIndex - ringStart;
            const angle = (2 * Math.PI * positionInRing) / ringCount;
            const radius = ring * coincidentMarkerDiameter;
            const offset = [Math.cos(angle) * radius, Math.sin(angle) * radius];
            const point = map.project(entry.originalLatLng, zoom).add(L.point(offset));
            entry.marker.setLatLng(map.unproject(point, zoom));
        });
    }

    function countOverlappingHouseNumbers(entries) {
        let count = 0;
        entries.forEach(function(entry) {
            if (entry.hasHouseNumber) {
                count += 1;
            }
        });
        return count;
    }

    function getCollapsedOverlapPopup(entries, overlapCount) {
        const out = [];
        out.push("Überlappende Hausnummern: " + overlapCount + "<br/>");
        out.push('<div class="overlap-popup-scroll">');
        entries.forEach(function(entry) {
            if (!entry.hasHouseNumber) {
                return;
            }
            const props = entry.feature.properties || {};
            let address = '';
            if ('street' in props && props.street !== '') {
                address += props.street;
            }
            if ('house_number' in props && props.house_number !== '') {
                if (address !== '') { address += ' '; }
                address += props.house_number;
            }
            if ('postcode' in props && props.postcode !== '') {
                if (address !== '') { address += ', '; }
                address += props.postcode;
            }
            if ('municipality' in props && props.municipality !== '') {
                if (address !== '') { address += ' '; }
                address += props.municipality;
            }
            if (address !== '') {
                out.push("- " + address + "<br/>");
            }
        });
        const addressCoordinates = getAddressCoordinatesFromFeature(entries[0].feature);
        if (addressCoordinates !== null) {
            out.push('<a href="#" class="copy-address-coordinates" data-lat="' + addressCoordinates.lat + '" data-lon="' + addressCoordinates.lon + '">Adresskoordinaten kopieren</a><br/>');
        }
        out.push('</div>');
        return out.join('');
    }

    function removeCollapsedOverlapMarker(coordinateKey) {
        const collapsedMarker = collapsedOverlapMarkers.get(coordinateKey);
        if (collapsedMarker === undefined) {
            return;
        }
        map.removeLayer(collapsedMarker.marker);
        collapsedOverlapMarkers.delete(coordinateKey);
    }

    function updateCoincidentMarkerGroupDisplay(coordinateKey, entries) {
        const overlapCount = countOverlappingHouseNumbers(entries);
        const shouldCollapse = !showCoincidentMarkerBlossom() && overlapCount > 1;
        if (shouldCollapse) {
            entries.forEach(function(entry) {
                map.removeLayer(entry.marker);
            });
            const baseLatLng = entries[0].originalLatLng;
            let collapsedMarker = collapsedOverlapMarkers.get(coordinateKey);
            const overlapDigits = overlapCount.toString().length;
            const collapsedMarkerRadius = Math.max((coincidentMarkerDiameter / 2) + 2, 8 + (overlapDigits * 2));
            if (collapsedMarker === undefined) {
                const marker = L.circleMarker(baseLatLng, {
                    color: collapsedOverlapColor,
                    fillColor: collapsedOverlapColor,
                    radius: collapsedMarkerRadius,
                    fillOpacity: 0.9,
                    weight: 2
                });
                collapsedMarker = {marker: marker};
                collapsedOverlapMarkers.set(coordinateKey, collapsedMarker);
            }
            collapsedMarker.marker.setRadius(collapsedMarkerRadius);
            collapsedMarker.marker.setLatLng(baseLatLng);
            collapsedMarker.marker.bindPopup(getCollapsedOverlapPopup(entries, overlapCount));
            collapsedMarker.marker.unbindTooltip();
            const overlapLabel = document.createElement('span');
            overlapLabel.textContent = overlapCount;
            collapsedMarker.marker.bindTooltip(overlapLabel, {
                permanent: true,
                direction: 'center',
                className: 'overlap-count-label',
                interactive: false
            });
            collapsedMarker.marker.addTo(map);
            return;
        }

        removeCollapsedOverlapMarker(coordinateKey);
        entries.forEach(function(entry) {
            entry.marker.addTo(map);
        });
        positionCoincidentMarkers(entries);
    }

    function updateCoincidentMarkerPositions() {
        markerGroups.forEach(function(entries, coordinateKey) {
            updateCoincidentMarkerGroupDisplay(coordinateKey, entries);
        });
    }

    function showCoincidentMarkerBlossom() {
        const checkbox = document.getElementById('checkbox-coincident-markers-blossom');
        return checkbox === null || checkbox.checked;
    }

    function getAddressCoordinatesFromFeature(feature) {
        if ('properties' in feature
            && 'address_coordinates' in feature.properties
            && Array.isArray(feature.properties.address_coordinates)
            && feature.properties.address_coordinates.length === 2
        ) {
            return {
                lat: feature.properties.address_coordinates[0],
                lon: feature.properties.address_coordinates[1]
            };
        }
        if ('geometry' in feature
            && feature.geometry
            && Array.isArray(feature.geometry.coordinates)
            && feature.geometry.coordinates.length === 2
        ) {
            return {
                lat: feature.geometry.coordinates[1],
                lon: feature.geometry.coordinates[0]
            };
        }
        return null;
    }

    function copyAddressCoordinates(lat, lon) {
        const roundedLat = Math.round(lat * 1000000) / 1000000;
        const roundedLon = Math.round(lon * 1000000) / 1000000;
        const mapUrl = window.location.origin + window.location.pathname + '#' + map.getZoom() + '/' + roundedLat + '/' + roundedLon;
        const copyText = roundedLat + ', ' + roundedLon + '\n' + mapUrl;
        navigator.clipboard.writeText(copyText).then(function() {
            const help = document.getElementById('help');
            help.innerHTML = 'Adresskoordinaten und URL wurden in die Zwischenablage kopiert';
            help.style.display = 'block';
            helpDivTimeout();
        }, function(err) {
            console.error('Async: Could not copy address coordinates: ', err);
        });
    }

    function showHouseNumberLabels() {
        const checkbox = document.getElementById('checkbox-house-numbers');
        return (checkbox === null || checkbox.checked) && map.getZoom() >= 18;
    }

    function showAddressCoordinateLines() {
        const checkbox = document.getElementById('checkbox-address-coordinate-lines');
        return checkbox === null || checkbox.checked;
    }

    function updateAddressCoordinateLinesVisibility() {
        if (showAddressCoordinateLines()) {
            if (!map.hasLayer(layerAddressCoords)) {
                layerAddressCoords.addTo(map);
            }
            return;
        }
        if (map.hasLayer(layerAddressCoords)) {
            map.removeLayer(layerAddressCoords);
        }
    }

    function updateHouseNumberLabel(entry, bounds) {
        const marker = entry.marker;
        if (bounds && bounds.contains(marker.getLatLng()) && map.hasLayer(marker)) {
            if (!visibleHouseNumbers.has(entry)) {
                const houseNumber = document.createElement('span');
                houseNumber.textContent = entry.houseNumber;
                marker.bindTooltip(houseNumber, {
                    permanent: true,
                    direction: 'center',
                    className: 'house-number-label',
                    interactive: false
                });
                visibleHouseNumbers.add(entry);
            }
        } else if (visibleHouseNumbers.has(entry)) {
            marker.unbindTooltip();
            visibleHouseNumbers.delete(entry);
        }
    }

    function updateHouseNumberLabels() {
        if (!showHouseNumberLabels()) {
            visibleHouseNumbers.forEach(function(entry) {
                updateHouseNumberLabel(entry, null);
            });
            return;
        }
        const bounds = map.getBounds();
        houseNumberMarkers.forEach(function(entry) {
            updateHouseNumberLabel(entry, bounds);
        });
    }

    // https://mokole.com/palette.html
    const colors = {
        '01': '#ff0000', // Gebäude mit einer Wohnung
        '02': '#ffd700', // Gebäude mit zwei oder mehr Wohnungen
        '03': '#a020f0', // Wohngebäude für Gemeinschaften
        '04': '#ff1493', // Hotels und ähnliche Gebäude
        '05': '#1e90ff', // Bürogebäude
        '06': '#00ff00', // Groß- und Einzelhandelsgebäude
        '07': '#006400', // Gebäude des Verkehrs- und Nachrichtenwesens
        '08': '#00ffff', // Industrie- und Lagergebäude
        '09': '#bc8f8f'  // Gebäude für Kultur- und Freizeitzwecke sowie das Bildungs- und Gesundheitswesen
    };

    // https://leaflet-extras.github.io/leaflet-providers/preview/
    const addrData = 'Adressdaten: &copy; ' +
        '<a href="https://www.bev.gv.at/portal/page?_pageid=713,2601271&_dad=portal&_schema=PORTAL" ' +
        'target="_blank">Österreichisches Adressregister, Stichtagsdaten vom <?php print $bevDate; ?></a>';

    const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        minZoom: 0,
        maxZoom: 20,
        maxNativeZoom:19,
        attribution: addrData+', Map: &copy; <a href="https://openstreetmap.org/copyright" target="_blank">OpenStreetMap contributors</a>'
    });

    const basemap = L.tileLayer('https://maps{s}.wien.gv.at/basemap/geolandbasemap/{type}/google3857/{z}/{y}/{x}.{format}', {
        minZoom: 0,
        maxZoom: 20,
        maxNativeZoom:18,
        attribution: addrData+', Map: <a href="https://www.basemap.at">basemap.at</a>',
        subdomains: ["neu"],
        type: 'normal',
        format: 'png',
        bounds: [[46.35877, 8.782379], [49.037872, 17.189532]]
    });

    const basemapOrtho = L.tileLayer('https://maps{s}.wien.gv.at/basemap/{type}/normal/google3857/{z}/{y}/{x}.{format}', {
        minZoom: 0,
        maxZoom: 20,
        maxNativeZoom:18,
        attribution: addrData+', Map: <a href="https://www.basemap.at">basemap.at</a>',
        subdomains: ["neu"],
        type: 'bmaporthofoto30cm',
        format: 'jpeg',
        bounds: [[46.35877, 8.782379], [49.037872, 17.189532]]
    });

    const basemapOverlay = L.tileLayer('https://maps{s}.wien.gv.at/basemap/bmapoverlay/{type}/google3857/{z}/{y}/{x}.{format}', {
        minZoom: 0,
        maxZoom: 20,
        maxNativeZoom:18,
        attribution: addrData+', Map: <a href="https://www.basemap.at">basemap.at</a>',
        subdomains: ["neu"],
        type: 'normal',
        format: 'png',
        bounds: [[46.35877, 8.782379], [49.037872, 17.189532]]
    });

    const bevMap = L.tileLayer("https://maps.bev.gv.at/tiles/karte/{z}/{x}/{y}.png", {
        minZoom: 8,
        maxNativeZoom: 16,
        maxZoom: 20,
        type: 'normal',
        format: 'jpeg',
        attribution: 'Map data: &copy; <a href="https://maps.bev.gv.at/">Austrian Map BEV CC BY 4.0</a>'
    });

    const basemapOrthoOverlay = new L.LayerGroup([basemapOrtho, basemapOverlay]);

    const llMapLayers = {
        "Open Street Map": osm,
        "Basemap.at": basemap,
        "Basemap.at Orthofoto": basemapOrtho,
        "Basemap.at Orthofoto mit Overlay": basemapOrthoOverlay,
        "Austrian Map / ÖK": bevMap
    };

    var southWest = L.latLng(45.5, 8.5),
        northEast = L.latLng(50.0, 18.0),
        bounds = L.latLngBounds(southWest, northEast);

    var map = L.map('map', {
        maxBounds: bounds,
        maxZoom: 20,
        minZoom: 7,
        zoomControl: false,
        layers: [osm]
    });
    const searchContainer = document.querySelector('.search-container');
    if (searchContainer !== null) {
        L.DomEvent.disableClickPropagation(searchContainer);
        L.DomEvent.disableScrollPropagation(searchContainer);
    }

    const layerAddressCoords = L.featureGroup().addTo(map);
    L.control.layers(llMapLayers).addTo(map);



    function popUp(f,l){
        var out = [];
        if ('properties' in f) {
            let addr = '';
            let ambiguous = false;
            if ('ambiguous_address' in f.properties && f.properties['ambiguous_address'] === true) {
                ambiguous = true;
            }

            if ('street' in f.properties) {
                addr += f.properties['street'];
            }
            if ('house_number' in f.properties) {
                if (addr != '') {
                    addr += ' ';
                }
                addr += f.properties['house_number'];
            }
            if (addr != '') {
                addr += '<br/>';
            }
            if ('postcode' in f.properties) {
                addr += f.properties['postcode'];
            }
            if ('municipality' in f.properties && !ambiguous) {
                if (addr != '') {
                    addr += ' ';
                }
                addr += f.properties['municipality'];
            }
            if (
                'locality' in f.properties
                && ambiguous
            ) {
                if (addr != '') {
                    addr += ' ';
                }
                addr += f.properties['locality'];
            }

            if (addr != '') {
                out.push("<b>" + addr + "</b><br/><br/>");
            }
            let newLineNeeded = false;
            if (
                'municipality' in f.properties
                && f.properties['municipality'] !== ''
                && 'locality' in f.properties
                && f.properties['locality'] !== ''
                && f.properties['municipality'] !== f.properties['locality']
            ) {
                out.push("Katastralgemeinde: " + f.properties['locality'] + "<br/>");
                newLineNeeded = true;
            }
            if (
                ambiguous
                && 'municipality' in f.properties
                && f.properties['municipality'] !== ''
                && 'locality' in f.properties
                && f.properties['locality'] !== ''
                && f.properties['municipality'] !== f.properties['locality']
            ) {
                out.push("Gemeinde: " + f.properties['municipality'] + "<br/>");
                newLineNeeded = true;
            }

            if ('house_name' in f.properties && f.properties['house_name'] !== '') {
                out.push("Haus Name: " + f.properties['house_name'] + "<br/>");
                newLineNeeded = true;
            }

            if ('house_attribute_string' in f.properties && f.properties['house_attribute_string'] !== '') {
                out.push("Haustyp: " + f.properties['house_attribute_string'] + "<br/>");
                newLineNeeded = true;
            }

            if ('building_name' in f.properties && f.properties['building_name'] !== '') {
                out.push("Gebäudebezeichnung: " + f.properties['building_name'] + "<br/>");
                newLineNeeded = true;
            }

            if ('house_function_string' in f.properties && f.properties['house_function_string'] !== '') {
                let funcHtml = "Hausfunktion";
                if (Object.keys(f.properties['house_function_string']).length > 1) {
                    funcHtml += "en";
                }
                funcHtml += ":<ul style='margin: 0; padding-left: 20px;'>";
                for (const key in f.properties['house_function_string']) {
                    funcHtml += "<li>" + key + ": " + f.properties['house_function_string'][key] + "</li>";
                }
                funcHtml += "</ul>";
                out.push(funcHtml);
                newLineNeeded = true;
            }

            if (newLineNeeded) {
               out.push("<br/>");
            }

            if ('address_distance' in f.properties && f.properties['address_distance'] !== '') {
                out.push(
                    "Distanz zwischen Gebäude und Adresse: " +
                    Math.round(f.properties['address_distance'] * 100) / 100 + "m<br/>"
                );
            }
            out.push("<i>Ende der Linie zeigt Position der Adresse an.</i><br/>");
            const addressCoordinates = getAddressCoordinatesFromFeature(f);
            if (addressCoordinates !== null) {
                out.push(
                    '<a href="#" class="copy-address-coordinates" data-lat="' + addressCoordinates.lat +
                    '" data-lon="' + addressCoordinates.lon + '">Adresskoordinaten kopieren</a><br/>'
                );
            }

            if (window.location.search.substr(1).includes('debug')) {
                for (const prop in f.properties) {
                    out.push("   "+prop+": "+f.properties[prop]);
                }
            }

            // has to be joined by empty string, otherwise the popup will contain commas between the array elements
            l.bindPopup(out.join(""));
        }
    }

    function getBevData(latlng) {
        var url = "api/getBevData/";
        url += '?lat=' + latlng.lat;
        url += '&lon=' + latlng.lng;
        url += '&distance=250';
        url += '&limit=500';
        url += '&epsg=4326';

        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('adrcd')) {
            const adrcd = urlParams.get('adrcd')
            if (adrcd in adrcds) {
                return null;
            }
            adrcds[adrcd] = 1;

            url += '&adrcd=';
            url += adrcd;
            addClearButton();
        }
        if (urlParams.has('gkz') && urlParams.has('street')) {
            const gkz = urlParams.get('gkz');
            const street = urlParams.get('street');
            if (!(gkz in streets)) {
                streets[gkz] = {};
            }
            if (typeof streets[gkz] !== undefined && street in streets[gkz]) {
                return null;
            }
            streets[gkz][street] = 1;

            url += '&gkz=' + gkz;
            url += '&street=' + street;
            addClearButton();
        }

        var geojsonLayer = new L.GeoJSON.AJAX(url,
            {
                onEachFeature:popUp,
                pointToLayer: function(geoJsonPoint, latlng) {
                    const properties = geoJsonPoint.properties || {};
                    const addressId = properties.adrcd;
                    if (addressId && seenAddresses.has(addressId)) {
                        return null;
                    }
                    if (addressId) {
                        seenAddresses.add(addressId);
                    }

                    const coordinateKey = latlng.lat + ',' + latlng.lng;
                    let entries = markerGroups.get(coordinateKey);
                    if (!entries) {
                        entries = [];
                        markerGroups.set(coordinateKey, entries);
                    }

                    var markerColor = '#ffbfc2';
                    if ('properties' in geoJsonPoint 
                        && 'house_attribute' in geoJsonPoint.properties
                        && geoJsonPoint.properties['house_attribute'] in colors
                    ) {
                        markerColor = colors[geoJsonPoint.properties['house_attribute']];
                    }
                    if ('properties' in geoJsonPoint 
                        && 'address_coordinates' in geoJsonPoint.properties
                    ) {
                        L.polyline([latlng, geoJsonPoint.properties.address_coordinates], {color: 'red', weight: 2}).addTo(layerAddressCoords);
                    }

                    if (urlParams.has('adrcd')) {
                        map.fitBounds([latlng, geoJsonPoint.properties.address_coordinates]);
                    }
                    if (urlParams.has('gkz') && urlParams.has('street')) {
                        map.fitBounds(getBounds(latlng.lat, latlng.lng));
                    }

                    var marker = L.circleMarker(latlng, {
                        color: markerColor,
                        radius: coincidentMarkerDiameter / 2,
                        fillOpacity: 0.5
                    });
                    const hasHouseNumber = 'house_number' in properties
                        && properties.house_number !== null
                        && properties.house_number !== '';
                    const coincidentEntry = {
                        marker: marker,
                        originalLatLng: latlng,
                        hasHouseNumber: hasHouseNumber,
                        feature: geoJsonPoint
                    };
                    entries.push(coincidentEntry);

                    if (hasHouseNumber) {
                        const entry = {
                            marker: marker,
                            houseNumber: properties.house_number
                        };
                        houseNumberMarkers.push(entry);
                        marker.on('add', function() {
                            updateHouseNumberLabel(entry, showHouseNumberLabels() ? map.getBounds() : null);
                        });
                        marker.on('remove', function() {
                            updateHouseNumberLabel(entry, null);
                        });
                    }

                    updateCoincidentMarkerGroupDisplay(coordinateKey, entries);
                    return marker;
                }
            }
        ).addTo(map);
        geojsonLayer.on('data:loaded', updateHouseNumberLabels);
    }

    if (location.hash == '') {
        map.locate({setView: true, maxZoom: 16});
    }


    var hash = new L.Hash(map);


    // log locate status
    function onLocationFound(e) {
        console.log("Location found: ", e);
    }

    function onLocationError(e) {
        console.log("Location error: ", e);
    }

    map.on('locationfound', onLocationFound);
    map.on('locationerror', onLocationError);
    map.on('zoomend', function() {
        updateCoincidentMarkerPositions();
        updateHouseNumberLabels();
    });


    L.easyButton('<span class="locator">&#128269;</span>', function() {
        toggleAddressSearchCollapsed();
    }).addTo(map);
    L.control.zoom({position: 'topleft'}).addTo(map);
    L.easyButton( '<span class="locator">&target;</span>', function(){
        if (minX < Infinity && maxX > -Infinity && minY < Infinity && maxY > -Infinity) {
            map.fitBounds([[minX, minY], [maxX, maxY]]);
        } else {
            map.locate({setView: true, maxZoom: 16});
        }
    }).addTo(map);

    var layerFeatureGroup = L.featureGroup([])
        .bindPopup('Hello world!')
        .on('click', function() { alert('Clicked on a member of the group!'); })
        .addTo(map);

    map.getContainer().addEventListener('click', function(event) {
        if (!event.ctrlKey || event.button !== 0 || event.target.closest('.leaflet-control')) {
            return;
        }

        event.stopPropagation();
        const latlng = map.mouseEventToLatLng(event);
        const content = document.createElement('pre');
        content.className = 'reverse-geocode-popup';
        content.textContent = 'Loading...';
        const popup = L.popup({maxWidth: 550})
            .setLatLng(latlng)
            .setContent(content)
            .openOn(map);

        const params = new URLSearchParams({
            lat: latlng.lat,
            lon: latlng.lng,
            distance: 30,
            limit: 5,
            epsg: 4326
        });
        fetch('../reverse-geocode.php?' + params.toString())
            .then(function(response) {
                return response.json();
            })
            .then(function(data) {
                content.textContent = JSON.stringify(data, null, 2);
                popup.update();
            })
            .catch(function(error) {
                content.textContent = 'Reverse geocoding failed: ' + error.message;
                popup.update();
            });
    }, true);


    map.on('click', function(e) {
        var latlng = e.latlng;
        getBevData(latlng);
    });

    map.on("moveend", function () {
        getBevData(map.getCenter());
    });

    document.getElementById('address-search-submit').addEventListener('click', runAddressSearch);
    document.getElementById('address-search-query').addEventListener('keydown', function(event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            runAddressSearch();
        }
    });
    document.getElementById('address-search-mode-staged').addEventListener('click', function() {
        setAddressSearchMode('staged');
    });
    document.getElementById('address-search-mode-free').addEventListener('click', function() {
        setAddressSearchMode('free');
    });
    document.getElementById('address-search-reset').addEventListener('click', resetAddressSearch);
    setAddressSearchCollapsed(true);
    updateAddressSearchModeButtons();

    // Position Label
    let Position = L.Control.extend({
        _container: null,
        options: {
            position: 'bottomright'
        },

        onAdd: function (map) {
            const latlng = L.DomUtil.create('div', 'leaflet-control-layers leaflet-control-layers-expanded');
            this._latlng = latlng;
            return latlng;
        },

        updateHTML: function(lat, lng) {
            //this._latlng.innerHTML = "Latitude: " + lat + "   Longitiude: " + lng;
            this._latlng.innerHTML = "LatLng: " + lat + " " + lng;
        }
    });
    const position = new Position();
    let posStr = '';
    map.addControl(position);
    map.addEventListener('mousemove', (event) => {
        let lat = Math.round(event.latlng.lat * 100000) / 100000;
        let lng = Math.round(event.latlng.lng * 100000) / 100000;
        position.updateHTML(lat, lng);
        const arraybrackets = document.getElementById('checkbox-arraybrackets');
        if (arraybrackets.checked) {
            posStr = '[' + lat + ', ' + lng + ']';
        } else {
            posStr = '' + lat + ', ' + lng;
        }
        const zoomAdd = document.getElementById('checkbox-zoom');
        if (zoomAdd.checked) {
            if (arraybrackets.checked) {
                posStr = '[' + posStr + ', ' + map.getZoom() + ']';
            } else {
                posStr = '' + posStr + ', ' + map.getZoom();
            }
        }
    });


    L.control.legend({
        items: [
            {color: colors['01'], label: 'Gebäude mit einer Wohnung'},
            {color: colors['02'], label: 'Gebäude mit zwei oder mehr Wohnungen'},
            {color: colors['03'], label: 'Wohngebäude für Gemeinschaften'},
            {color: colors['04'], label: 'Hotels und ähnliche Gebäude'},
            {color: colors['05'], label: 'Bürogebäude'},
            {color: colors['06'], label: 'Groß- und Einzelhandelsgebäude'},
            {color: colors['07'], label: 'Gebäude des Verkehrs- und Nachrichtenwesens'},
            {color: colors['08'], label: 'Industrie- und Lagergebäude'},
            {color: colors['09'], label: 'Gebäude für Kultur- und Freizeitzwecke sowie<br>das Bildungs- und Gesundheitswesen'},
            {color: '#ffbfc2', label: 'Adresse ohne Gebäudetyp'},
            {color: collapsedOverlapColor, label: 'Überlappte Hausnummern (ohne Aufblühen)'},
        ],
        collapsed: true,
        // insert different label for the collapsed legend button.
        buttonHtml: 'Legende der Gebäudetypen'
    }).addTo(map);

    L.control.legend({
        items: [
            {checkboxname: "copy-mouse-coordinates", label: 'Mauskoordinaten mit Strg-C kopieren', checkboxchecked: false},
            {checkboxname: "zoom", label: 'Zoom-Level mitkopieren', checkboxchecked: false},
            {checkboxname: "arraybrackets", label: 'Eckige Klammern mitkopieren', checkboxchecked: true},
        ],
        collapsed: true,
        // insert different label for the collapsed legend button.
        buttonHtml: 'Zwischenablage'
    }).addTo(map);
    function setCheckboxEnabled(checkboxName, enabled) {
        const checkbox = document.getElementById('checkbox-' + checkboxName);
        if (checkbox === null) {
            return;
        }
        checkbox.disabled = !enabled;
        const container = checkbox.closest('label') || checkbox.parentElement;
        if (container !== null) {
            container.style.opacity = enabled ? '' : '0.5';
        }
    }

    function updateClipboardCheckboxesState() {
        const copyMouseCoordinatesCheckbox = document.getElementById('checkbox-copy-mouse-coordinates');
        const enabled = copyMouseCoordinatesCheckbox !== null && copyMouseCoordinatesCheckbox.checked === true;
        setCheckboxEnabled('zoom', enabled);
        setCheckboxEnabled('arraybrackets', enabled);
    }
    const copyMouseCoordinatesCheckbox = document.getElementById('checkbox-copy-mouse-coordinates');
    if (copyMouseCoordinatesCheckbox !== null) {
        copyMouseCoordinatesCheckbox.addEventListener('change', updateClipboardCheckboxesState);
    }
    updateClipboardCheckboxesState();

    L.control.legend({
        items: [
            {checkboxname: "address-coordinate-lines", label: 'Linie von Gebäude zu Adresse', checkboxchecked: true},
            {checkboxname: "coincident-markers-blossom", label: 'Überlappende Adressen aufblühen', checkboxchecked: true},
            {checkboxname: "house-numbers", label: 'Hausnummern anzeigen (ab Zoom 18)', checkboxchecked: true},
        ],
        collapsed: true,
        buttonHtml: 'Beschriftung'
    }).addTo(map);
    const addressCoordinateLinesCheckbox = document.getElementById('checkbox-address-coordinate-lines');
    if (addressCoordinateLinesCheckbox !== null) {
        addressCoordinateLinesCheckbox.addEventListener('change', updateAddressCoordinateLinesVisibility);
    }
    updateAddressCoordinateLinesVisibility();
    const coincidentMarkersBlossomCheckbox = document.getElementById('checkbox-coincident-markers-blossom');
    if (coincidentMarkersBlossomCheckbox !== null) {
        coincidentMarkersBlossomCheckbox.addEventListener('change', function() {
            updateCoincidentMarkerPositions();
            updateHouseNumberLabels();
        });
    }
    document.getElementById('checkbox-house-numbers').addEventListener('change', updateHouseNumberLabels);
    map.on('moveend', updateHouseNumberLabels);

    L.control.scale({
        imperial: false
    }).addTo(map);

    let ctrlActive = false;
    let cActive = false;
    let vActive = false

    document.body.addEventListener('keyup', event => {
        if (event.key === 'Control') ctrlActive = false;
        if (event.code === 'KeyC') cActive = false;
        if (event.code === 'KeyV') vActive = false;
    });

    document.body.addEventListener('keydown', event => {
        if (event.key === 'Control') ctrlActive = true;
        if (ctrlActive === true && event.code === 'KeyC') {
            const copyMouseCoordinatesCheckbox = document.getElementById('checkbox-copy-mouse-coordinates');
            if (copyMouseCoordinatesCheckbox === null || copyMouseCoordinatesCheckbox.checked !== true) {
                return;
            }
            const selection = window.getSelection ? window.getSelection().toString() : '';
            const activeElement = document.activeElement;
            const isEditable = activeElement !== null
                && (activeElement.tagName === 'INPUT'
                    || activeElement.tagName === 'TEXTAREA'
                    || activeElement.isContentEditable);
            if (selection.length > 0 || isEditable) {
                return;
            }

            // this disables the browsers default copy functionality
            event.preventDefault()

            // perform desired action(s) here...
            console.log('Copied LatLng: ' + posStr);
            navigator.clipboard.writeText(posStr).then(function() {
                console.log('Async: Copying to clipboard was successful!');
                const help = document.getElementById('help');
                help.innerHTML = '"' + posStr + '" wurde in die Zwischenablage kopiert';
                help.style.display = 'block';
                helpDivTimeout();
            }, function(err) {
                console.error('Async: Could not copy text: ', err);
            });
        }
    });

    document.body.addEventListener('click', event => {
        const copyLink = event.target.closest('.copy-address-coordinates');
        if (copyLink === null) {
            return;
        }
        event.preventDefault();
        const lat = Number(copyLink.dataset.lat);
        const lon = Number(copyLink.dataset.lon);
        if (Number.isNaN(lat) || Number.isNaN(lon)) {
            return;
        }
        copyAddressCoordinates(lat, lon);
    });

    const help = document.getElementById('help');
    help.innerHTML = "Im Menü \"Zwischenablage\" kann das Kopieren der Mauskoordinaten per Strg-C aktiviert werden.";
    help.style.display = 'block';
    helpDivTimeout();

</script>
</body>
</html>
