// Lector de QR con la cámara trasera.
//
// Usa BarcodeDetector del navegador cuando existe (Chrome en Android) y, si
// no, jsQR (Safari en iPhone). jsQR se descarga solo cuando hace falta.

let stream = null;
let running = false;

async function detectorFor() {
    if ('BarcodeDetector' in window) {
        const formats = await window.BarcodeDetector.getSupportedFormats();

        if (formats.includes('qr_code')) {
            const detector = new window.BarcodeDetector({ formats: ['qr_code'] });

            return async (video) => (await detector.detect(video))[0]?.rawValue ?? null;
        }
    }

    const { default: jsQR } = await import('jsqr');
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });

    return async (video) => {
        const width = video.videoWidth;
        const height = video.videoHeight;

        if (!width || !height) {
            return null;
        }

        // Reducir la imagen acelera la lectura en celulares modestos.
        const scale = Math.min(1, 640 / Math.max(width, height));
        canvas.width = Math.round(width * scale);
        canvas.height = Math.round(height * scale);
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        const image = context.getImageData(0, 0, canvas.width, canvas.height);

        return jsQR(image.data, image.width, image.height, { inversionAttempts: 'dontInvert' })?.data ?? null;
    };
}

/**
 * Enciende la cámara y llama a onResult con el texto del primer QR leído.
 */
export async function startScanner(video, onResult) {
    stopScanner();
    stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 } },
        audio: false,
    });
    video.srcObject = stream;
    await video.play();

    const detect = await detectorFor();
    running = true;

    const tick = async () => {
        if (!running) {
            return;
        }

        try {
            const value = await detect(video);

            if (value) {
                stopScanner();
                navigator.vibrate?.(80);
                onResult(value);

                return;
            }
        } catch {
            // Un cuadro ilegible no detiene la lectura.
        }

        setTimeout(tick, 120);
    };

    tick();
}

export function stopScanner() {
    running = false;
    stream?.getTracks().forEach((track) => track.stop());
    stream = null;
}
