<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Cinema;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\Feature\Booking\BookingTestCase;

/**
 * Waktu dibekukan Jumat 4 Des 2026 10:00 → periode default 5 Nov – 4 Des 2026.
 *
 * Data uji (lihat seedTransactions):
 *   Bioskop Satu: A lunas (2 kursi, 100rb, hari ini), B lunas (1 kursi, 50rb, 1 Des),
 *                 C pending aktif (hari ini), D pending lewat batas (hari ini),
 *                 E dibatalkan (2 Des), F kedaluwarsa (3 Des), G lunas di luar periode (1 Okt)
 *   Bioskop Dua:  H lunas (1 kursi, 40rb, 3 Des)
 */
class TransactionReportTest extends BookingTestCase
{
    private User $admin;

    private Showtime $showtime2;

    /** @var array<string, Booking> */
    private array $tx = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->studio->cinema->update(['name' => 'Bioskop Satu']);

        $studio2 = Studio::factory()
            ->for(Cinema::factory()->create(['name' => 'Bioskop Dua']))
            ->create(['rows' => 3, 'seats_per_row' => 4]);
        $this->showtime2 = Showtime::factory()->for($studio2)->for($this->showtime->film)->create([
            'show_date' => '2026-12-05',
            'start_time' => '19:00:00',
        ]);
    }

    private function seedTransactions(): void
    {
        $budi = User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@example.com']);
        $siti = User::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@contoh.id']);

        $this->tx['A'] = $this->tx(BookingStatus::Paid, ['A1', 'A2'], 100000, '2026-12-04 09:00:00', user: $budi);
        $this->tx['B'] = $this->tx(BookingStatus::Paid, ['A3'], 50000, '2026-12-01 15:00:00');
        $this->tx['C'] = $this->tx(BookingStatus::Pending, ['A4'], 50000, '2026-12-04 09:58:00', expiresAt: '2026-12-04 10:05:00');
        $this->tx['D'] = $this->tx(BookingStatus::Pending, ['B1'], 50000, '2026-12-04 09:40:00', expiresAt: '2026-12-04 09:50:00');
        $this->tx['E'] = $this->tx(BookingStatus::Cancelled, [], 50000, '2026-12-02 12:00:00');
        $this->tx['F'] = $this->tx(BookingStatus::Expired, [], 50000, '2026-12-03 12:00:00');
        $this->tx['G'] = $this->tx(BookingStatus::Paid, ['B2'], 50000, '2026-10-01 12:00:00');
        $this->tx['H'] = $this->tx(BookingStatus::Paid, ['A1'], 40000, '2026-12-03 18:00:00', $this->showtime2, $siti);
    }

    private function tx(
        BookingStatus $status,
        array $seats,
        int $total,
        string $createdAt,
        ?Showtime $showtime = null,
        ?User $user = null,
        ?string $expiresAt = null,
    ): Booking {
        $showtime ??= $this->showtime;

        $booking = Booking::factory()
            ->for($user ?? User::factory()->create())
            ->for($showtime)
            ->create([
                'status' => $status,
                'total_price' => $total,
                'created_at' => $createdAt,
                'expires_at' => $expiresAt ?? Carbon::parse($createdAt)->addMinutes(10),
                'paid_at' => $status === BookingStatus::Paid ? Carbon::parse($createdAt)->addMinutes(2) : null,
            ]);

        foreach ($seats as $code) {
            BookingSeat::factory()->forBookingSeat($booking, $this->seat($code, $showtime->studio))->create();
        }

        return $booking;
    }

    private function report(array $query = [])
    {
        return $this->actingAs($this->admin)->get(route('admin.transactions.index', $query));
    }

    private function assertStat(string $html, string $key, string $expected): void
    {
        $this->assertMatchesRegularExpression(
            '/data-stat="'.$key.'">\s*'.preg_quote($expected, '/').'\s*</',
            $html,
            "Nilai {$key}",
        );
    }

    /** @return list<string> kode booking yang tampil di tabel, berurutan */
    private function listedCodes(string $html): array
    {
        preg_match_all('/data-booking="([^"]+)"/', $html, $m);

        return $m[1];
    }

    private function codes(string ...$keys): array
    {
        return array_map(fn ($k) => $this->tx[$k]->booking_code, $keys);
    }

    public function test_ringkasan_default_30_hari_terakhir(): void
    {
        $this->seedTransactions();

        $html = $this->report()->assertOk()
            ->assertSee('Rekap Transaksi')
            ->assertSee('Periode 5 November 2026 – 4 Desember 2026')
            ->getContent();

        $this->assertStat($html, 'pendapatan', 'Rp190.000'); // A + B + H; G di luar periode
        $this->assertStat($html, 'lunas', '3');
        $this->assertStat($html, 'tiket', '4');
        $this->assertStat($html, 'menunggu', '1');           // C
        $this->assertStat($html, 'batal', '3');              // D (lewat batas), E, F

        // Terbaru dulu; G tidak tampil.
        $this->assertSame($this->codes('C', 'D', 'A', 'H', 'F', 'E', 'B'), $this->listedCodes($html));
    }

    public function test_rekap_per_bioskop(): void
    {
        $this->seedTransactions();

        $html = $this->report()->getContent();

        $this->assertMatchesRegularExpression(
            '/Bioskop Satu<\/td>\s*<td[^>]*>2<\/td>\s*<td[^>]*>3<\/td>\s*<td[^>]*>Rp150\.000<\/td>/',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/Bioskop Dua<\/td>\s*<td[^>]*>1<\/td>\s*<td[^>]*>1<\/td>\s*<td[^>]*>Rp40\.000<\/td>/',
            $html,
        );
        // Pendapatan terbesar di atas.
        $this->assertLessThan(strpos($html, 'Bioskop Dua</td>'), strpos($html, 'Bioskop Satu</td>'));
    }

    public function test_filter_rentang_tanggal(): void
    {
        $this->seedTransactions();

        $html = $this->report(['dari' => '2026-12-03', 'sampai' => '2026-12-04'])->getContent();

        $this->assertSame($this->codes('C', 'D', 'A', 'H', 'F'), $this->listedCodes($html));
        $this->assertStat($html, 'pendapatan', 'Rp140.000');
        $this->assertStat($html, 'lunas', '2');

        // Rentang lama juga bisa dipilih.
        $this->assertSame($this->codes('G'), $this->listedCodes(
            $this->report(['dari' => '2026-10-01', 'sampai' => '2026-10-01'])->getContent(),
        ));
    }

    public function test_filter_bioskop(): void
    {
        $this->seedTransactions();

        $html = $this->report(['bioskop' => $this->showtime2->studio->cinema_id])->getContent();

        $this->assertSame($this->codes('H'), $this->listedCodes($html));
        $this->assertStat($html, 'pendapatan', 'Rp40.000');
        $this->assertStringNotContainsString('Bioskop Satu</td>', $html);
    }

    public function test_filter_status_memakai_status_efektif(): void
    {
        $this->seedTransactions();

        $cases = [
            'paid' => ['B', 'A', 'H'],
            'pending' => ['C'],
            'expired' => ['D', 'F'],
            'cancelled' => ['E'],
        ];

        foreach ($cases as $status => $keys) {
            $codes = $this->listedCodes($this->report(['status' => $status])->getContent());
            sort($codes);
            $expected = $this->codes(...$keys);
            sort($expected);

            $this->assertSame($expected, $codes, "Filter status {$status}");
        }
    }

    public function test_pending_lewat_batas_tampil_kedaluwarsa(): void
    {
        $this->seedTransactions();

        $html = $this->report()->getContent();

        $this->assertMatchesRegularExpression(
            '/data-booking="'.$this->tx['D']->booking_code.'".*?data-status="expired">Kedaluwarsa</s',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/data-booking="'.$this->tx['C']->booking_code.'".*?data-status="pending">Menunggu Pembayaran</s',
            $html,
        );
    }

    public function test_pencarian_kode_nama_dan_email(): void
    {
        $this->seedTransactions();

        $this->assertSame($this->codes('A'), $this->listedCodes(
            $this->report(['cari' => strtolower($this->tx['A']->booking_code)])->getContent(),
        ));
        $this->assertSame($this->codes('H'), $this->listedCodes($this->report(['cari' => 'siti'])->getContent()));
        $this->assertSame($this->codes('A'), $this->listedCodes($this->report(['cari' => 'budi@example'])->getContent()));
        // Karakter wildcard dicari apa adanya.
        $this->assertSame([], $this->listedCodes($this->report(['cari' => '%'])->getContent()));
    }

    public function test_kode_lunas_menaut_ke_validasi_tiket(): void
    {
        $this->seedTransactions();

        $this->report()
            ->assertSee(route('admin.tickets.index', ['kode' => $this->tx['A']->booking_code]), false)
            ->assertDontSee(route('admin.tickets.index', ['kode' => $this->tx['C']->booking_code]), false);
    }

    public function test_validasi_filter(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.transactions.index'))
            ->get(route('admin.transactions.index', ['dari' => '2026-12-04', 'sampai' => '2026-12-01']))
            ->assertSessionHasErrors(['sampai' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);

        $this->actingAs($this->admin)
            ->from(route('admin.transactions.index'))
            ->get(route('admin.transactions.index', ['status' => 'lunas', 'bioskop' => 999, 'dari' => '04-12-2026']))
            ->assertSessionHasErrors([
                'status' => 'Status tidak dikenal.',
                'bioskop' => 'Bioskop tidak ditemukan.',
                'dari',
            ]);
    }

    public function test_daftar_transaksi_dipaginasi(): void
    {
        foreach (range(1, 16) as $i) {
            $this->tx(BookingStatus::Cancelled, [], 50000, sprintf('2026-12-04 08:%02d:00', $i));
        }

        $this->assertCount(15, $this->listedCodes($this->report()->getContent()));
        $this->assertCount(1, $this->listedCodes($this->report(['page' => 2])->getContent()));
    }

    public function test_tanpa_transaksi_menampilkan_pesan_kosong(): void
    {
        $html = $this->report()->assertOk()
            ->assertSee('Tidak ada transaksi yang cocok dengan filter.')
            ->assertSee('Belum ada transaksi lunas pada periode ini.')
            ->getContent();

        $this->assertStat($html, 'pendapatan', 'Rp0');
    }

    public function test_dashboard_menampilkan_penjualan_hari_ini(): void
    {
        $this->seedTransactions();

        $html = $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Penjualan Hari Ini')
            ->assertSee(route('admin.transactions.index', ['dari' => '2026-12-04', 'sampai' => '2026-12-04']))
            ->getContent();

        $this->assertStat($html, 'pendapatan-hari-ini', 'Rp100.000'); // hanya A
        $this->assertStat($html, 'lunas-hari-ini', '1');
    }

    public function test_menu_admin_berisi_transaksi(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertSee(route('admin.transactions.index'), false)
            ->assertSee('Transaksi');
    }

    public function test_user_biasa_dan_tamu_tidak_bisa_mengakses(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.transactions.index'))
            ->assertForbidden();

        auth()->logout();

        $this->get(route('admin.transactions.index'))->assertRedirect(route('login'));
    }
}
