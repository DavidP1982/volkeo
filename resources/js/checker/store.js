// Almacenamiento local de la app del checador (CAP-02), en IndexedDB.
//
// - "kv": el dispositivo vinculado (su llave como CryptoKey no exportable),
//   la configuración del sitio y la diferencia con el reloj del servidor.
// - "hauls": cola de acarreos con su foto. Nada se borra hasta que el
//   servidor confirmó el acarreo y su foto.

const DB_NAME = 'volkeo-checador';
const DB_VERSION = 1;

let dbPromise;

function open() {
    dbPromise ??= new Promise((resolve, reject) => {
        const request = indexedDB.open(DB_NAME, DB_VERSION);

        request.onupgradeneeded = () => {
            const db = request.result;
            db.createObjectStore('kv');
            const hauls = db.createObjectStore('hauls', { keyPath: 'client_uuid' });
            hauls.createIndex('createdAt', 'createdAt');
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });

    return dbPromise;
}

async function run(storeName, mode, operation) {
    const db = await open();

    return new Promise((resolve, reject) => {
        const tx = db.transaction(storeName, mode);
        const result = operation(tx.objectStore(storeName));
        tx.oncomplete = () => resolve(result?.result);
        tx.onerror = () => reject(tx.error);
        tx.onabort = () => reject(tx.error);
    });
}

export const kv = {
    get: (key) => run('kv', 'readonly', (store) => store.get(key)),
    set: (key, value) => run('kv', 'readwrite', (store) => store.put(value, key)),
    delete: (key) => run('kv', 'readwrite', (store) => store.delete(key)),
};

export const hauls = {
    put: (haul) => run('hauls', 'readwrite', (store) => store.put(haul)),
    delete: (clientUuid) => run('hauls', 'readwrite', (store) => store.delete(clientUuid)),
    all: () => run('hauls', 'readonly', (store) => store.index('createdAt').getAll()),
};

/**
 * Pide al navegador que no borre estos datos si falta espacio.
 */
export async function persist() {
    if (navigator.storage?.persist) {
        await navigator.storage.persist();
    }
}
