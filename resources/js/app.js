// El mapa de geocercas (CAT-02) solo se carga en las pantallas que lo usan.
const geofenceMaps = document.querySelectorAll('[data-geofence-map]');

if (geofenceMaps.length > 0) {
    import('./geofence-map.js').then(({ mountGeofenceMap }) => {
        geofenceMaps.forEach((element) => mountGeofenceMap(element));
    });
}
