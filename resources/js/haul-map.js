/**
 * Mapa de solo lectura del detalle de un acarreo (ACA-02): el punto donde
 * se registró y, si existe, la geocerca del sitio.
 */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

export function mountHaulMap(element) {
    const point = [Number(element.dataset.lat), Number(element.dataset.lng)];
    const geofence = JSON.parse(element.dataset.geofence || 'null');

    const map = L.map(element, { scrollWheelZoom: false }).setView(point, 16);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    L.circleMarker(point, { radius: 9, color: '#22252a', weight: 3, fillColor: '#f2a900', fillOpacity: 1 }).addTo(map);

    if (Array.isArray(geofence) && geofence.length >= 3) {
        const polygon = L.polygon(geofence, { color: '#8a6100', weight: 2, fillOpacity: 0.08 }).addTo(map);
        map.fitBounds(polygon.getBounds().extend(point), { padding: [24, 24] });
    }
}
