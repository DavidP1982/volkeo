// El mapa de geocercas (CAT-02) solo se carga en las pantallas que lo usan.
const geofenceMaps = document.querySelectorAll('[data-geofence-map]');

if (geofenceMaps.length > 0) {
    import('./geofence-map.js').then(({ mountGeofenceMap }) => {
        geofenceMaps.forEach((element) => mountGeofenceMap(element));
    });
}

// Mapa del detalle de un acarreo (ACA-02).
const haulMaps = document.querySelectorAll('[data-haul-map]');

if (haulMaps.length > 0) {
    import('./haul-map.js').then(({ mountHaulMap }) => {
        haulMaps.forEach((element) => mountHaulMap(element));
    });
}

// Formularios con data-confirm piden confirmación antes de enviarse
// (por ejemplo, revocar un dispositivo). Sin manejadores en línea en el HTML.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form instanceof HTMLFormElement && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});
