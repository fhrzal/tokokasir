<?php

namespace Tests\Feature;

use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ShiftTest extends TestCase
{
    use RefreshDatabase;

    public function test_closing_shift_records_expected_cash_and_difference(): void
    {
        $kasir = $this->user();
        // Jadwal hampir selesai sehingga shift sudah boleh ditutup.
        $shift = $this->openShift($kasir, 100000, $this->schedule($kasir, -480, 5));
        $product = $this->product(['harga_jual' => 10000, 'stok' => 50]);

        $this->actingAs($kasir);
        // Tunai 30.000 masuk laci, QRIS 20.000 tidak memengaruhi kas.
        $this->postJson(route('kasir.pos.store'), ['items' => [['product_id' => $product->product_id, 'qty' => 3]], 'metode_bayar' => 'tunai', 'uang_diterima' => 50000]);
        $this->postJson(route('kasir.pos.store'), ['items' => [['product_id' => $product->product_id, 'qty' => 2]], 'metode_bayar' => 'qris']);

        $this->post(route('kasir.shift.close'), ['kas_akhir' => 128000, 'catatan' => 'Kurang 2 ribu'])
            ->assertRedirect(route('kasir.shift.show', $shift));

        $shift->refresh();
        $this->assertEquals(130000, $shift->kas_seharusnya);
        $this->assertEquals(128000, $shift->kas_akhir);
        $this->assertEquals(-2000, $shift->selisih);
        $this->assertNotNull($shift->waktu_tutup);

        // Ringkasan masih dapat dilihat, tetapi transaksi tidak lagi bisa dilakukan.
        // Jadwal sudah dipakai sehingga kasir dikeluarkan dari sesi.
        $this->get(route('kasir.shift.show', $shift))->assertOk();
        $this->postJson(route('kasir.pos.store'), ['items' => [['product_id' => $product->product_id, 'qty' => 1]], 'metode_bayar' => 'qris'])
            ->assertStatus(409);
        $this->assertGuest();
    }

    public function test_checkout_rechecks_shift_state_before_writing_a_sale(): void
    {
        $kasir = $this->user();
        $openShift = $this->openShift($kasir);
        $product = $this->product();
        $this->actingAs($kasir)->post(route('kasir.shift.close'), ['kas_akhir' => 100000])
            ->assertRedirect(route('kasir.shift.show', $openShift));

        // Permintaan checkout sudah membawa model shift dari sebelum penutupan.
        try {
            app(CheckoutService::class)->checkout($kasir, $openShift, [
                'items' => [['product_id' => $product->product_id, 'qty' => 1]],
                'metode_bayar' => 'qris',
            ]);
            $this->fail('Checkout menerima shift yang sudah ditutup.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('shift', $e->errors());
        }

        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(10, $product->fresh()->stok);
    }
}
