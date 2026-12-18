import BarcodeScanner, { beep, cameraErrorMessage, cameraSupported } from './barcode-scanner';

/** Satu scan per bukaan kamera agar satu produk tidak masuk dua kali. */
export default () => {
    let scanner = null;

    return {
        open: false,
        starting: false,
        error: '',

        async start() {
            this.open = true;
            this.error = '';

            if (!cameraSupported()) {
                this.error = 'Kamera memerlukan HTTPS atau localhost. Gunakan scanner USB atau ketik kode secara manual.';
                return;
            }

            this.starting = true;
            const capture = new BarcodeScanner(this.$refs.video, {
                onDetect: (code) => {
                    if (!code) return;

                    this.close();
                    beep();
                    this.$dispatch('barcode-scanned', { code });
                },
            });
            scanner = capture;

            try {
                await this.$nextTick();
                if (scanner === capture) await capture.start();
            } catch (error) {
                if (scanner === capture) {
                    capture.stop();
                    this.error = cameraErrorMessage(error);
                }
            } finally {
                if (scanner === capture) this.starting = false;
            }
        },

        close() {
            scanner?.stop();
            scanner = null;
            this.open = false;
            this.starting = false;
        },

        destroy() {
            this.close();
        },
    };
};
