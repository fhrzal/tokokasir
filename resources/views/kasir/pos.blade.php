@extends('layouts.app')
@section('title', 'Transaksi')
@section('main-class', 'p-0')

@php
    $qrisPath = config('tokokasir.qris_image');
    $qrisExists = $qrisPath && file_exists(public_path($qrisPath));
@endphp

@section('content')
<div x-data="pos(@js([
        'products' => $products,
        'shiftId' => $shift->getKey(),
        'storeUrl' => route('kasir.pos.store'),
        'productsUrl' => route('kasir.pos.products'),
        'shiftUrl' => route('kasir.shift.create'),
        'csrf' => csrf_token(),
    ]))"
     class="grid grid-cols-1 md:h-[calc(100vh-3.5rem)] md:grid-cols-[minmax(0,1fr)_340px] lg:grid-cols-[minmax(0,1fr)_400px] xl:grid-cols-[minmax(0,1fr)_440px]">

    {{-- ============ Daftar produk ============ --}}
    <section class="flex min-h-0 min-w-0 flex-col">
        <div class="space-y-3 border-b border-slate-200 bg-white p-4">
            <div class="flex gap-2">
                <div class="relative min-w-0 flex-1">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-slate-400" />
                    <input x-ref="search" x-model="query" @keydown.enter.prevent="searchEnter()" type="search" autocomplete="off"
                           class="input py-3 pr-14 pl-11 text-base" placeholder="Cari produk atau scan barcode…">
                    <span class="pointer-events-none absolute top-1/2 right-3 hidden -translate-y-1/2 items-center gap-1 text-xs text-slate-400 sm:flex">
                        <x-icon name="barcode" class="size-4" /> F2
                    </span>
                </div>
                <button type="button" @click="toggleCamera()" class="btn shrink-0 px-3.5"
                        :class="camera.open ? 'bg-slate-900 text-white hover:bg-slate-800' : 'btn-secondary'"
                        :aria-pressed="camera.open" title="Scan barcode dengan kamera">
                    <x-icon name="camera" class="size-5" /><span class="hidden lg:inline" x-text="camera.open ? 'Tutup Kamera' : 'Scan Kamera'"></span>
                </button>
            </div>

            {{-- ============ Scan barcode lewat kamera ============ --}}
            <div x-show="camera.open" x-cloak class="relative overflow-hidden rounded-xl bg-slate-950 ring-4 transition-shadow duration-150"
                 :class="camera.feedback ? (camera.feedback.ok ? 'ring-emerald-400' : 'ring-red-500') : 'ring-transparent'">
                <video x-ref="video" playsinline muted autoplay class="block h-48 w-full object-cover sm:h-56 xl:h-64"></video>

                {{-- Bingkai bidik: hanya area ini yang dipindai (lebar 80%, tinggi 50%). --}}
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center" x-show="!camera.error">
                    <div class="relative h-1/2 w-4/5 rounded-lg shadow-[0_0_0_100vmax_rgb(2_6_23/0.45)]">
                        <span class="absolute -top-0.5 -left-0.5 size-6 rounded-tl-lg border-t-4 border-l-4 border-white"></span>
                        <span class="absolute -top-0.5 -right-0.5 size-6 rounded-tr-lg border-t-4 border-r-4 border-white"></span>
                        <span class="absolute -bottom-0.5 -left-0.5 size-6 rounded-bl-lg border-b-4 border-l-4 border-white"></span>
                        <span class="absolute -right-0.5 -bottom-0.5 size-6 rounded-br-lg border-r-4 border-b-4 border-white"></span>
                        <span class="absolute inset-x-3 top-1/2 h-0.5 -translate-y-1/2 animate-pulse rounded-full bg-red-500 shadow-[0_0_8px_rgb(239_68_68)]"></span>
                    </div>
                </div>

                <div x-show="camera.starting && !camera.error" class="absolute inset-0 grid place-items-center bg-slate-950/70 text-sm text-slate-200">
                    <span class="flex items-center gap-2">
                        <svg class="size-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M4 12a8 8 0 018-8" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                        Menyalakan kamera…
                    </span>
                </div>

                <div x-show="camera.error" class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-slate-900 p-6 text-center text-sm text-slate-200">
                    <x-icon name="camera" class="size-8 text-slate-500" />
                    <p class="max-w-md text-pretty" x-text="camera.error"></p>
                    <button type="button" @click="startCamera()" class="btn btn-sm bg-white/10 text-white hover:bg-white/20" x-show="!camera.error.includes('HTTPS')">Coba lagi</button>
                </div>

                {{-- Kontrol kamera --}}
                <div class="absolute top-2 right-2 flex gap-1.5" x-show="!camera.error && !camera.starting">
                    <button type="button" x-show="camera.torchSupported" @click="toggleTorch()" title="Senter"
                            class="grid size-9 place-items-center rounded-full backdrop-blur transition"
                            :class="camera.torch ? 'bg-amber-400 text-amber-950' : 'bg-slate-900/60 text-white hover:bg-slate-900/80'"
                            :aria-pressed="camera.torch" aria-label="Senter"><x-icon name="bolt" class="size-5" /></button>
                    <button type="button" x-show="camera.canSwitch" @click="switchCamera()" title="Ganti kamera" aria-label="Ganti kamera"
                            class="grid size-9 place-items-center rounded-full bg-slate-900/60 text-white backdrop-blur transition hover:bg-slate-900/80"><x-icon name="arrow-path" class="size-5" /></button>
                </div>
                <button type="button" @click="closeCamera()" title="Tutup kamera" aria-label="Tutup kamera"
                        class="absolute top-2 left-2 grid size-9 place-items-center rounded-full bg-slate-900/60 text-white backdrop-blur transition hover:bg-slate-900/80"><x-icon name="x" class="size-5" /></button>

                {{-- Hasil scan terakhir --}}
                <div class="pointer-events-none absolute inset-x-2 bottom-2 flex justify-center">
                    <p x-show="camera.feedback" x-transition.opacity
                       class="flex max-w-full items-center gap-1.5 truncate rounded-full px-3 py-1.5 text-sm font-semibold shadow-lg"
                       :class="camera.feedback?.ok ? 'bg-emerald-500 text-white' : 'bg-red-600 text-white'">
                        <x-icon name="check-circle" class="size-4 shrink-0" x-show="camera.feedback?.ok" />
                        <x-icon name="x-circle" class="size-4 shrink-0" x-show="!camera.feedback?.ok" />
                        <span class="truncate" x-text="camera.feedback?.text"></span>
                    </p>
                    <p x-show="!camera.feedback && !camera.starting && !camera.error" class="rounded-full bg-slate-900/60 px-3 py-1 text-xs text-slate-200 backdrop-blur">
                        Arahkan barcode ke dalam bingkai
                    </p>
                </div>
            </div>
            <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
                <button type="button" @click="categoryId = null" class="btn btn-sm shrink-0 rounded-full"
                        :class="categoryId === null ? 'bg-slate-900 text-white' : 'btn-secondary'">Semua</button>
                @foreach ($categories as $category)
                    <button type="button" @click="categoryId = {{ $category->category_id }}" class="btn btn-sm shrink-0 rounded-full"
                            :class="categoryId === {{ $category->category_id }} ? 'bg-slate-900 text-white' : 'btn-secondary'">{{ $category->nama_kategori }}</button>
                @endforeach
            </div>
        </div>

        <div class="h-[50vh] overflow-auto bg-white md:h-auto md:flex-1">
            <table class="w-full text-sm" aria-label="Daftar produk" x-show="filteredProducts.length" x-cloak>
                <thead class="sticky top-0 z-10 bg-slate-50 text-left text-xs font-semibold text-slate-600 shadow-[0_1px_0_var(--color-slate-200)]">
                    <tr>
                        <th scope="col" class="px-3 py-2.5 sm:px-4">Produk</th>
                        <th scope="col" class="px-2 py-2.5 text-right sm:px-3">Harga</th>
                        <th scope="col" class="px-2 py-2.5 text-right sm:px-3">Stok</th>
                        <th scope="col" class="px-2 py-2.5 text-right sm:pr-4"><span class="sr-only">Tambah ke keranjang</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="p in filteredProducts" :key="p.id">
                        <tr :class="lastAddedId === p.id ? 'bg-brand-50' : 'hover:bg-slate-50'">
                            <th scope="row" class="px-3 py-2 text-left align-middle sm:px-4">
                                <span class="block font-semibold break-words text-slate-800" x-text="p.nama"></span>
                                <span class="mt-0.5 block font-mono text-xs font-normal break-all text-slate-500" x-text="p.kode"></span>
                            </th>
                            <td class="px-2 py-2 text-right font-semibold whitespace-nowrap text-slate-900 tabular-nums sm:px-3" x-text="rupiah(p.harga)"></td>
                            <td class="px-2 py-2 text-right tabular-nums sm:px-3">
                                <span class="badge" :class="stockLeft(p) <= 0 ? 'badge-red' : (stockLeft(p) <= 5 ? 'badge-yellow' : 'badge-gray')"
                                      x-text="stockLeft(p) <= 0 ? 'Habis' : stockLeft(p)"></span>
                            </td>
                            <td class="px-2 py-2 text-right sm:pr-4">
                                <button type="button" @click="add(p); focusSearch()" :disabled="stockLeft(p) <= 0"
                                        class="btn btn-secondary btn-sm min-h-9 min-w-9 whitespace-nowrap"
                                        :aria-label="'Tambah ' + p.nama + ' ke keranjang'">
                                    <x-icon name="plus" class="size-4" /><span class="hidden xl:inline">Tambah</span>
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
            <template x-if="!filteredProducts.length">
                <x-empty icon="search" message="Produk tidak ditemukan." />
            </template>
        </div>
    </section>

    {{-- ============ Keranjang ============ --}}
    <aside class="flex min-h-[60vh] min-w-0 flex-col border-t border-slate-200 bg-white md:min-h-0 md:border-t-0 md:border-l">
        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
            <div class="flex items-center gap-2">
                <x-icon name="cart" class="size-5 text-slate-500" />
                <h2 class="font-semibold text-slate-900">Keranjang</h2>
                <span class="badge badge-blue" x-show="itemCount" x-text="itemCount + ' item'"></span>
            </div>
            <button type="button" class="btn btn-ghost btn-sm text-red-600" x-show="cart.length" @click="clearCart()">
                <x-icon name="trash" class="size-4" />Kosongkan
            </button>
        </div>

        <div class="flex-1 overflow-y-auto">
            <template x-if="!cart.length">
                <x-empty icon="cart" message="Keranjang kosong. Scan barcode atau pilih produk." class="h-full" />
            </template>
            <ul class="divide-y divide-slate-100">
                <template x-for="item in cart" :key="item.id">
                    <li class="px-4 py-3" :class="lastAddedId === item.id && 'bg-brand-50'">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800" x-text="item.nama"></p>
                                <p class="text-xs text-slate-500" x-text="rupiah(item.harga)"></p>
                            </div>
                            <button type="button" @click="remove(item)" class="text-slate-400 hover:text-red-600" aria-label="Hapus"><x-icon name="x" class="size-4" /></button>
                        </div>
                        <div class="mt-2 flex items-center justify-between">
                            <div class="flex items-center rounded-lg ring-1 ring-slate-300">
                                <button type="button" @click="decrement(item)" class="grid size-8 place-items-center text-slate-600 hover:bg-slate-100" aria-label="Kurangi"><x-icon name="minus" class="size-4" /></button>
                                <input type="text" inputmode="numeric" :value="item.qty" @change="setQty(item, $event.target.value); $event.target.value = item.qty"
                                       @keydown.enter.prevent="$event.target.blur()" class="h-8 w-12 border-x border-slate-300 text-center text-sm font-semibold tabular-nums outline-none" aria-label="Jumlah">
                                <button type="button" @click="increment(item)" class="grid size-8 place-items-center text-slate-600 hover:bg-slate-100" aria-label="Tambah"><x-icon name="plus" class="size-4" /></button>
                            </div>
                            <span class="text-sm font-bold text-slate-900 tabular-nums" x-text="rupiah(item.harga * item.qty)"></span>
                        </div>
                    </li>
                </template>
            </ul>
        </div>

        <div class="space-y-3 border-t border-slate-200 bg-slate-50 p-4">
            <div class="flex justify-between text-sm text-slate-600">
                <span>Subtotal</span><span class="font-medium tabular-nums" x-text="rupiah(subtotal)"></span>
            </div>
            <div class="flex items-center justify-between gap-3 text-sm text-slate-600">
                <span>Diskon</span>
                <div class="flex items-center gap-2">
                    <div class="flex rounded-lg bg-white p-0.5 ring-1 ring-slate-300">
                        <button type="button" @click="diskonMode = 'nominal'; diskonInput = ''" class="rounded-md px-2 py-1 text-xs font-semibold" :class="diskonMode === 'nominal' ? 'bg-slate-900 text-white' : 'text-slate-500'">Rp</button>
                        <button type="button" @click="diskonMode = 'persen'; diskonInput = ''" class="rounded-md px-2 py-1 text-xs font-semibold" :class="diskonMode === 'persen' ? 'bg-slate-900 text-white' : 'text-slate-500'">%</button>
                    </div>
                    <input type="text" inputmode="numeric" x-model="diskonInput" :disabled="!cart.length"
                           @input="if (diskonMode === 'nominal') diskonInput = formatNominal($event.target.value)"
                           class="input w-28 py-1.5 text-right tabular-nums" placeholder="0" aria-label="Diskon">
                </div>
            </div>
            <div class="flex justify-between text-sm text-slate-600" x-show="diskon > 0">
                <span>Potongan</span><span class="font-medium text-red-600 tabular-nums" x-text="'-' + rupiah(diskon)"></span>
            </div>
            <div class="flex items-end justify-between border-t border-dashed border-slate-300 pt-3">
                <span class="text-sm font-semibold text-slate-700">Total</span>
                <span class="text-3xl font-bold tracking-tight text-slate-900" x-text="rupiah(total)"></span>
            </div>
            <button type="button" @click="openPayment()" :disabled="!cart.length" class="btn btn-primary btn-lg w-full py-3.5 text-lg">
                <x-icon name="banknotes" class="size-6" />Bayar <span class="rounded bg-white/20 px-1.5 py-0.5 text-xs font-medium">F9</span>
            </button>
        </div>
    </aside>

    {{-- ============ Modal pembayaran (UC-03) ============ --}}
    <div x-show="showPayment" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 sm:items-center sm:p-4"
         x-transition.opacity @click.self="if (!processing) closePayment()">
        <div class="max-h-[95vh] w-full overflow-y-auto rounded-t-2xl bg-white shadow-xl sm:max-w-lg sm:rounded-2xl" x-transition
             role="dialog" aria-modal="true" aria-labelledby="payment-title">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                <h2 id="payment-title" class="text-lg font-bold text-slate-900">Pembayaran</h2>
                <button type="button" @click="closePayment()" :disabled="processing" class="text-slate-400 hover:text-slate-600" aria-label="Tutup"><x-icon name="x" /></button>
            </div>

            <form @submit.prevent="submit()" class="space-y-5 p-6">
                <div class="rounded-xl bg-slate-900 p-5 text-center text-white">
                    <p class="text-sm text-slate-300">Total yang harus dibayar</p>
                    <p class="mt-1 text-4xl font-bold tracking-tight" x-text="rupiah(total)"></p>
                    <p class="mt-1 text-xs text-slate-400" x-text="itemCount + ' item' + (diskon > 0 ? ' · diskon ' + rupiah(diskon) : '')"></p>
                </div>

                <div>
                    <p class="label">Metode pembayaran</p>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (['tunai' => ['Tunai', 'banknotes'], 'transfer' => ['Transfer', 'bank'], 'qris' => ['QRIS', 'qr']] as $key => [$label, $icon])
                            <button type="button" @click="selectMetode('{{ $key }}')"
                                    class="flex flex-col items-center gap-1.5 rounded-xl p-3 text-sm font-semibold ring-1 transition"
                                    :class="metode === '{{ $key }}' ? 'bg-brand-50 text-brand-700 ring-2 ring-brand-500' : 'text-slate-600 ring-slate-300 hover:bg-slate-50'">
                                <x-icon :name="$icon" class="size-6" />{{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Tunai --}}
                <div x-show="metode === 'tunai'" class="space-y-3">
                    <div>
                        <label for="uang" class="label">Uang diterima</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-lg font-semibold text-slate-400">Rp</span>
                            <input id="uang" x-ref="cash" type="text" inputmode="numeric" autocomplete="off" x-model="uangInput"
                                   @input="uangInput = formatNominal($event.target.value)"
                                   class="input py-3 pl-12 text-2xl font-bold tabular-nums" placeholder="0">
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="(nominal, i) in quickCash" :key="nominal">
                            <button type="button" @click="uangInput = formatNominal(nominal)" class="btn btn-secondary btn-sm"
                                    x-text="i === 0 ? 'Uang pas' : rupiah(nominal)"></button>
                        </template>
                    </div>
                    <div class="flex items-center justify-between rounded-xl p-4 ring-1"
                         :class="uangDiterima >= total ? 'bg-emerald-50 ring-emerald-200' : 'bg-slate-50 ring-slate-200'">
                        <span class="text-sm font-semibold text-slate-700" x-text="uangDiterima >= total ? 'Kembalian' : 'Kurang'"></span>
                        <span class="text-2xl font-bold tabular-nums" :class="uangDiterima >= total ? 'text-emerald-700' : 'text-slate-500'"
                              x-text="rupiah(uangDiterima >= total ? kembalian : total - uangDiterima)"></span>
                    </div>
                </div>

                {{-- Transfer --}}
                <div x-show="metode === 'transfer'" x-cloak class="space-y-3">
                    <div class="rounded-xl bg-slate-50 p-4 text-sm ring-1 ring-slate-200">
                        <p class="text-slate-500">Transfer ke rekening toko</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ config('tokokasir.rekening') ?: 'Atur TOKO_REKENING di file .env' }}</p>
                    </div>
                    <div>
                        <label for="ref-transfer" class="label">No. referensi / nama pengirim <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input id="ref-transfer" x-ref="refTransfer" x-model="referensi" type="text" maxlength="100" class="input">
                    </div>
                </div>

                {{-- QRIS --}}
                <div x-show="metode === 'qris'" x-cloak class="space-y-3">
                    <div class="flex flex-col items-center rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
                        @if ($qrisExists)
                            <img src="{{ asset($qrisPath) }}" alt="QRIS {{ config('tokokasir.nama') }}" class="h-auto w-full max-w-80 rounded-lg bg-white">
                            <a href="{{ asset($qrisPath) }}" target="_blank" rel="noopener" class="mt-2 text-sm font-medium text-brand-700 hover:underline">Buka ukuran asli</a>
                        @else
                            <div class="grid size-40 place-items-center rounded-lg border-2 border-dashed border-slate-300 bg-white text-slate-400">
                                <x-icon name="qr" class="size-16" />
                            </div>
                            <p class="mt-2 text-center text-xs text-slate-500">Letakkan gambar QRIS statis toko di <code>public/{{ $qrisPath }}</code></p>
                        @endif
                        <p class="mt-2 text-sm font-semibold text-slate-700">Minta pelanggan memindai QRIS toko</p>
                    </div>
                    <div>
                        <label for="ref-qris" class="label">No. referensi QRIS <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input x-ref="refQris" id="ref-qris" x-model="referensi" type="text" maxlength="100" class="input">
                    </div>
                </div>

                <p x-show="metode !== 'tunai'" x-cloak class="flex gap-2 rounded-lg bg-amber-50 p-3 text-xs text-amber-900 ring-1 ring-amber-200">
                    <x-icon name="info" class="size-4 shrink-0" />Pembayaran non-tunai dicatat manual. Pastikan dana sudah diterima sebelum konfirmasi.
                </p>

                <div x-show="error" x-cloak class="flex gap-2 rounded-lg bg-red-50 p-3 text-sm text-red-800 ring-1 ring-red-200" role="alert">
                    <x-icon name="x-circle" class="size-5 shrink-0" /><span x-text="error"></span>
                </div>

                <div class="flex gap-3">
                    <button type="button" @click="closePayment()" :disabled="processing" class="btn btn-secondary btn-lg flex-1">Batal</button>
                    <button type="submit" :disabled="!canSubmit" class="btn btn-success btn-lg flex-[2]">
                        <svg x-show="processing" class="size-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M4 12a8 8 0 018-8" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                        <x-icon name="check" class="size-5" x-show="!processing" />
                        <span x-text="processing ? 'Menyimpan…' : 'Konfirmasi Pembayaran'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Notifikasi singkat --}}
    <div x-show="toast.show" x-cloak x-transition
         class="fixed bottom-6 left-1/2 z-[60] flex -translate-x-1/2 items-center gap-2 rounded-lg px-4 py-3 text-sm font-medium text-white shadow-lg"
         :class="toast.type === 'error' ? 'bg-red-600' : 'bg-slate-900'" role="status">
        <x-icon name="alert" class="size-5" /><span x-text="toast.message"></span>
    </div>
</div>
@endsection
