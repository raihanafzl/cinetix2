<?php

namespace App\Services;

use App\Enums\FilmStatus;
use App\Enums\StudioType;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Filter katalog dari query string. Nilai tidak valid diabaikan (jadi null)
 * karena ini halaman publik: tidak perlu error, cukup tidak memfilter.
 */
final class CatalogFilters
{
    public const DAYS_AHEAD = 7;

    public function __construct(
        public readonly FilmStatus $tab = FilmStatus::NowPlaying,
        public readonly ?string $search = null,
        public readonly ?int $cinemaId = null,
        public readonly ?CarbonImmutable $date = null,
        public readonly ?StudioType $type = null,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        return new self(
            tab: FilmStatus::tryFrom((string) $request->query('tab')) ?? FilmStatus::NowPlaying,
            search: self::cleanSearch($request->query('q')),
            cinemaId: self::cleanId($request->query('cabang')),
            date: self::cleanDate($request->query('tanggal')),
            type: StudioType::tryFrom((string) $request->query('tipe')),
        );
    }

    /** Ada filter jadwal (cabang/tanggal/tipe) yang aktif? */
    public function hasScheduleFilters(): bool
    {
        return $this->cinemaId !== null || $this->date !== null || $this->type !== null;
    }

    /** Tanggal yang bisa dipilih: hari ini s.d. DAYS_AHEAD - 1 hari ke depan. */
    public static function selectableDates(): array
    {
        $today = CarbonImmutable::today();

        return array_map(fn ($i) => $today->addDays($i), range(0, self::DAYS_AHEAD - 1));
    }

    /** Parameter query untuk link (nilai null dibuang). */
    public function query(array $overrides = []): array
    {
        return array_filter(array_merge([
            'tab' => $this->tab === FilmStatus::NowPlaying ? null : $this->tab->value,
            'q' => $this->search,
            'cabang' => $this->cinemaId,
            'tanggal' => $this->date?->toDateString(),
            'tipe' => $this->type?->value,
        ], $overrides), fn ($v) => $v !== null && $v !== '');
    }

    private static function cleanSearch(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = mb_substr(trim($value), 0, 100);

        return $value === '' ? null : $value;
    }

    private static function cleanId(mixed $value): ?int
    {
        return is_string($value) && ctype_digit($value) && (int) $value > 0 ? (int) $value : null;
    }

    private static function cleanDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        if (! $date || $date->toDateString() !== $value) {
            return null;
        }

        $today = CarbonImmutable::today();

        // Hanya rentang yang bisa dipesan.
        if ($date->lt($today) || $date->gt($today->addDays(self::DAYS_AHEAD - 1))) {
            return null;
        }

        return $date;
    }
}
