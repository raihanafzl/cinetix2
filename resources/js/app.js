import Alpine from 'alpinejs';
import html2canvas from 'html2canvas';

window.Alpine = Alpine;

/**
 * Tombol "Simpan sebagai gambar": merender elemen x-ref="card" menjadi PNG lalu mengunduhnya.
 * Elemen bertanda data-html2canvas-ignore (mis. tombol ini) tidak ikut tergambar.
 */
Alpine.data('saveAsImage', (filename) => ({
    saving: false,
    error: null,

    async save() {
        this.saving = true;
        this.error = null;

        try {
            const canvas = await html2canvas(this.$refs.card, {
                scale: 2,
                useCORS: true,
                backgroundColor: null,
            });

            const link = document.createElement('a');
            link.download = filename;
            link.href = canvas.toDataURL('image/png');
            link.click();
        } catch (e) {
            console.error(e);
            this.error = 'Gagal menyimpan gambar. Coba lagi.';
        } finally {
            this.saving = false;
        }
    },
}));

Alpine.start();
