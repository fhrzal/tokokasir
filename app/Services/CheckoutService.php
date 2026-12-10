<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private StockService $stock) {}

    /**
     * Menyimpan transaksi penjualan secara atomik: membuat transaksi dan
     * item, mengurangi stok, dan mencatat pergerakan stok. Harga selalu
     * diambil dari database, bukan dari browser.
     *
     * @param  array{items: array<int, array{product_id:int, qty:int}>, diskon?: float, metode_bayar: string, uang_diterima?: float|null, referensi_bayar?: string|null, client_ref?: string|null}  $data
     */
    public function checkout(User $kasir, Shift $shift, array $data): Transaction
    {
        $clientRef = $data['client_ref'] ?? null;

        $qtyPerProduct = collect($data['items'])
            ->groupBy('product_id')
            ->map(fn ($rows) => (int) $rows->sum('qty'))
            ->sortKeys()
            ->all();

        try {
            return DB::transaction(function () use ($kasir, $shift, $data, $clientRef, $qtyPerProduct) {
                $shift = Shift::whereKey($shift->getKey())
                    ->where('user_id', $kasir->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($clientRef && $existing = Transaction::where('client_ref', $clientRef)->first()) {
                    return $this->resolveRetry($existing, $shift, $data, $qtyPerProduct);
                }

                if (! $shift->isOpen()) {
                    throw ValidationException::withMessages(['shift' => 'Shift sudah ditutup. Buka shift untuk bertransaksi.']);
                }

                if ($shift->schedule?->isOverdue()) {
                    throw ValidationException::withMessages(['shift' => 'Waktu transaksi telah berakhir. Tutup shift terlebih dahulu.']);
                }

                return $this->store($kasir, $shift, $data, $clientRef, $qtyPerProduct);
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($clientRef && $existing = Transaction::where('client_ref', $clientRef)->first()) {
                return $this->resolveRetry($existing, $shift, $data, $qtyPerProduct);
            }

            throw $e;
        }
    }

    private function resolveRetry(Transaction $existing, Shift $shift, array $data, array $qtyPerProduct): Transaction
    {
        if ($existing->shift_id === $shift->shift_id
            && $existing->user_id === $shift->user_id
            && $existing->metode_bayar === $data['metode_bayar']
            && $existing->referensi_bayar === ($data['referensi_bayar'] ?? null)
            && (float) $existing->diskon === $this->discount($data, (float) $existing->subtotal)
            && ($data['metode_bayar'] !== 'tunai' || (float) $existing->uang_diterima === round((float) ($data['uang_diterima'] ?? 0), 2))
            && $existing->items()->orderBy('product_id')->pluck('jumlah', 'product_id')->all() === $qtyPerProduct) {
            return $existing;
        }

        throw ValidationException::withMessages([
            'client_ref' => 'Kode transaksi sudah digunakan. Periksa Riwayat sebelum memulai transaksi baru.',
        ]);
    }

    private function discount(array $data, float $subtotal): float
    {
        return min(max(0, round((float) ($data['diskon'] ?? 0), 2)), $subtotal);
    }

    private function store(User $kasir, Shift $shift, array $data, ?string $clientRef, array $qtyPerProduct): Transaction
    {
        $products = Product::whereIn('product_id', array_keys($qtyPerProduct))
            ->orderBy('product_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('product_id');

        $errors = [];
        $subtotal = 0;

        foreach ($qtyPerProduct as $productId => $qty) {
            $product = $products->get($productId);

            if (! $product || ! $product->status_aktif) {
                $errors[] = 'Produk tidak ditemukan atau sudah tidak aktif.';

                continue;
            }

            if ($product->stok < $qty) {
                $errors[] = "Stok {$product->nama_produk} tidak cukup (tersisa {$product->stok}).";

                continue;
            }

            $subtotal += $qty * (float) $product->harga_jual;
        }

        if ($errors) {
            throw ValidationException::withMessages(['items' => $errors]);
        }

        $diskon = $this->discount($data, $subtotal);
        $total = round($subtotal - $diskon, 2);
        $metode = $data['metode_bayar'];

        if ($metode === 'tunai') {
            $uangDiterima = round((float) ($data['uang_diterima'] ?? 0), 2);

            if ($uangDiterima < $total) {
                throw ValidationException::withMessages([
                    'uang_diterima' => 'Uang diterima kurang dari total belanja.',
                ]);
            }
        } else {
            // Transfer / QRIS dicatat sesuai total (diverifikasi manual oleh kasir).
            $uangDiterima = $total;
        }

        $transaction = Transaction::create([
            'kode_transaksi' => (string) Str::uuid(),
            'client_ref' => $clientRef,
            'shift_id' => $shift->shift_id,
            'user_id' => $kasir->user_id,
            'subtotal' => $subtotal,
            'diskon' => $diskon,
            'total' => $total,
            'metode_bayar' => $metode,
            'status_bayar' => 'lunas',
            'uang_diterima' => $uangDiterima,
            'kembalian' => round($uangDiterima - $total, 2),
            'referensi_bayar' => $data['referensi_bayar'] ?? null,
            'waktu' => now(),
        ]);

        // Nomor struk berurutan berdasarkan ID agar aman dari tabrakan antar kasir.
        $transaction->kode_transaksi = 'TRX'.$transaction->waktu->format('ymd').'-'
            .str_pad((string) $transaction->transaction_id, 5, '0', STR_PAD_LEFT);
        $transaction->save();

        foreach ($qtyPerProduct as $productId => $qty) {
            $product = $products->get($productId);

            $transaction->items()->create([
                'product_id' => $product->product_id,
                'nama_produk' => $product->nama_produk,
                'jumlah' => $qty,
                'harga' => $product->harga_jual,
                'harga_beli' => $product->harga_beli,
                'subtotal' => $qty * (float) $product->harga_jual,
            ]);

            $this->stock->move($product, -$qty, 'penjualan', $kasir, $transaction->kode_transaksi);
        }

        return $transaction;
    }
}
