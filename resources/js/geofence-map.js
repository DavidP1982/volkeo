/**
 * Mapa para dibujar la geocerca de un sitio (CAT-02).
 *
 * Usa Leaflet con mapas de OpenStreetMap y Geoman para dibujar y editar
 * un solo polígono. El polígono se guarda en un campo oculto como JSON:
 * [[lat, lng], [lat, lng], ...].
 */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import '@geoman-io/leaflet-geoman-free';
import '@geoman-io/leaflet-geoman-free/dist/leaflet-geoman.css';

const MEXICO = [23.6, -102.5];

export function mountGeofenceMap(element) {
    const input = document.getElementById(element.dataset.input);
    const readonly = element.dataset.readonly === '1';

    const map = L.map(element, { scrollWheelZoom: false }).setView(MEXICO, 5);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    let polygon = null;

    const save = () => {
        if (!polygon) {
            input.value = '';
            return;
        }
        const ring = polygon.getLatLngs()[0];
        input.value = JSON.stringify(ring.map((p) => [round(p.lat), round(p.lng)]));
    };

    const adopt = (layer) => {
        if (polygon && polygon !== layer) {
            map.removeLayer(polygon);
        }
        polygon = layer;
        polygon.setStyle({ color: '#22252a', fillColor: '#f2a900', fillOpacity: 0.3, weight: 2 });
        polygon.on('pm:edit', save);
        save();
    };

    const initial = parse(input.value);
    if (initial) {
        adopt(L.polygon(initial).addTo(map));
        map.fitBounds(polygon.getBounds(), { padding: [24, 24] });
    }

    if (readonly) {
        return;
    }

    map.pm.setLang('es');
    map.pm.addControls({
        position: 'topleft',
        drawPolygon: true,
        editMode: true,
        removalMode: true,
        drawMarker: false,
        drawCircleMarker: false,
        drawPolyline: false,
        drawRectangle: false,
        drawCircle: false,
        drawText: false,
        dragMode: false,
        cutPolygon: false,
        rotateMode: false,
    });

    map.on('pm:create', (event) => adopt(event.layer));
    map.on('pm:remove', () => {
        polygon = null;
        save();
    });

    const locate = element.parentElement.querySelector('[data-geofence-locate]');
    locate?.addEventListener('click', () => {
        map.locate({ setView: true, maxZoom: 17 });
    });
}

function parse(value) {
    try {
        const points = JSON.parse(value || 'null');
        return Array.isArray(points) && points.length >= 3 ? points : null;
    } catch {
        return null;
    }
}

function round(n) {
    return Math.round(n * 1e6) / 1e6;
}
