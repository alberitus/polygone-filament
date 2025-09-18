<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Leaflet PM + Grid + Label Shape</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.pm/dist/leaflet.pm.css" />
    <style>
        #map {
            width: 100%;
            height: 500px;
            background: white;
        }

        .map-label {
            font-weight: bold;
            color: black;
            background: transparent;
            border: none;
            box-shadow: none;
            font-size: 14px;
        }
    </style>
</head>

<body>
    <h3></h3>
    <div id="map"></div>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet.pm/dist/leaflet.pm.min.js"></script>
    <script>
        const map = L.map('map', {
            crs: L.CRS.Simple,
            minZoom: -2,
            maxZoom: 2
        });

        const w = 1000, h = 800;
        const bounds = [[0, 0], [h, w]];
        map.setView([h / 2, w / 2], 0);
        map.setMaxBounds(bounds);

        function drawGrid(size) {
            for (let x = 0; x <= w; x += size) {
                L.polyline([[0, x], [h, x]], { color: "#eee", weight: 1, interactive: false }).addTo(map);
            }
            for (let y = 0; y <= h; y += size) {
                L.polyline([[y, 0], [y, w]], { color: "#eee", weight: 1, interactive: false }).addTo(map);
            }
        }
        drawGrid(50);

        map.pm.addControls({
            position: 'topleft',
            drawCircle: false,
        });

        map.on('pm:create', e => {
            let layer = e.layer;

            if (layer instanceof L.Polyline && !(layer instanceof L.Polygon)) {
                let latlngs = layer.getLatLngs();
                if (latlngs.length > 2) {

                    latlngs.push(latlngs[0]);

                    map.removeLayer(layer);
                    layer = L.polygon(latlngs, { color: 'blue' }).addTo(map);
                }
            }

            const name = prompt("Masukkan nama ruangan:");
            if (name) {
                let center;
                if (layer.getBounds) {
                    center = layer.getBounds().getCenter();
                } else if (layer.getLatLngs) {
                    center = L.polygon(layer.getLatLngs()).getBounds().getCenter();
                }

                if (center) {
                    L.marker(center, { opacity: 0 })
                        .addTo(map)
                        .bindTooltip(name, {
                            permanent: true,
                            direction: "center",
                            className: "map-label"
                        })
                        .openTooltip();
                }
            }
        });
    </script>
</body>

</html>
