@props(['name' => 'receipt'])
<div x-data="{
    previewUrl: null,
    compressing: false,
    handleFile(e) {
        const file = e.target.files[0];
        if (!file) return;
        this.compressing = true;
        const reader = new FileReader();
        reader.onload = (ev) => {
            const img = new Image();
            img.onload = () => {
                const maxSide = 1280;
                let w = img.width, h = img.height;
                if (w > maxSide || h > maxSide) {
                    if (w > h) { h = Math.round(h * maxSide / w); w = maxSide; }
                    else { w = Math.round(w * maxSide / h); h = maxSide; }
                }
                const canvas = document.createElement('canvas');
                canvas.width = w; canvas.height = h;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, w, h);
                canvas.toBlob((blob) => {
                    const dt = new DataTransfer();
                    dt.items.add(new File([blob], 'receipt.jpg', { type: 'image/jpeg' }));
                    this.$refs.fileInput.files = dt.files;
                    this.previewUrl = URL.createObjectURL(blob);
                    this.compressing = false;
                }, 'image/jpeg', 0.80);
            };
            img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    },
    clearFile() {
        this.$refs.fileInput.value = '';
        this.previewUrl = null;
    }
}" class="space-y-2">
    <input type="file" name="{{ $name }}" x-ref="fileInput" accept="image/*" capture="environment" class="hidden" @change="handleFile($event)">
    <input type="file" x-ref="galleryInput" accept="image/*" class="hidden" @change="handleFile($event)">

    <div x-show="!previewUrl" class="flex items-center gap-2">
        <button type="button" @click="$refs.fileInput.click()" class="flex-1 min-h-[44px] px-3 py-2 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-900 text-xs font-medium text-zinc-700 dark:text-zinc-300 flex items-center justify-center gap-2 active:scale-[0.98]">
            <x-icon name="camera" class="w-4 h-4" />
            <span x-text="compressing ? 'Menyiapkan foto...' : 'Foto Struk (Opsional)'"></span>
        </button>
        <button type="button" @click="$refs.galleryInput.click()" class="min-h-[44px] px-3 py-2 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-900 text-xs font-medium text-zinc-700 dark:text-zinc-300 flex items-center justify-center active:scale-[0.98]" title="Pilih dari Galeri">
            <x-icon name="image" class="w-4 h-4" />
        </button>
    </div>

    <div x-show="previewUrl" x-cloak class="flex items-center gap-3 p-2 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-900">
        <img :src="previewUrl" alt="Preview Struk" class="w-12 h-12 rounded-lg object-cover border border-zinc-200 dark:border-zinc-700">
        <div class="flex-1 min-w-0">
            <p class="text-xs font-medium text-zinc-900 dark:text-zinc-100 truncate">Foto struk siap disimpan</p>
            <p class="text-[11px] text-zinc-600 dark:text-zinc-400">Ukuran diperkecil agar lebih ringan</p>
        </div>
        <button type="button" @click="clearFile()" class="min-h-[44px] min-w-[44px] flex items-center justify-center text-rose-600 dark:text-rose-400">
            <x-icon name="trash-2" class="w-4 h-4" />
        </button>
    </div>
</div>
