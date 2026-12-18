<div x-data="barcodeCamera" @pagehide.window="close()" @keydown.escape="if (open) close()" {{ $attributes }}>
    <div class="flex items-stretch gap-2">
        <div class="min-w-0 flex-1">{{ $slot }}</div>
        <button type="button" class="btn btn-secondary shrink-0 px-3" :aria-expanded="open"
                @click="open ? close() : start()">
            <x-icon name="camera" class="size-4" />
            <span x-text="open ? 'Tutup Kamera' : 'Scan Kamera'">Scan Kamera</span>
        </button>
    </div>
    <div x-show="open" x-cloak class="relative mt-2 overflow-hidden rounded-lg bg-slate-950">
        <video x-ref="video" playsinline muted autoplay class="block aspect-video w-full object-cover"></video>
        <div x-show="!starting && !error" class="pointer-events-none absolute inset-0 grid place-items-center" aria-hidden="true">
            <div class="h-1/2 w-4/5 rounded-lg border-2 border-white shadow-[0_0_0_100vmax_rgb(2_6_23/0.45)]"></div>
        </div>
        <p x-show="!error" class="absolute inset-x-0 bottom-0 bg-slate-950/80 px-3 py-2 text-center text-xs text-white"
           x-text="starting ? 'Menyalakan kamera…' : 'Arahkan barcode ke dalam bingkai'"></p>
        <p x-show="error" role="alert" x-text="error" class="absolute inset-0 grid place-items-center bg-slate-950 p-4 text-center text-sm text-white"></p>
    </div>
</div>
