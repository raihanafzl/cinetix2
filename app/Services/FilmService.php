<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Film;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FilmService
{
    public const POSTER_DISK = 'public';

    public const POSTER_DIR = 'posters';

    public function create(array $data, ?UploadedFile $poster = null): Film
    {
        if ($poster) {
            $data['poster'] = $poster->store(self::POSTER_DIR, self::POSTER_DISK);
        }

        return Film::create($data);
    }

    public function update(Film $film, array $data, ?UploadedFile $poster = null): Film
    {
        $oldPoster = $film->poster;

        if ($poster) {
            $data['poster'] = $poster->store(self::POSTER_DIR, self::POSTER_DISK);
        } else {
            unset($data['poster']);
        }

        $film->update($data);

        if ($poster && $oldPoster) {
            Storage::disk(self::POSTER_DISK)->delete($oldPoster);
        }

        return $film;
    }

    public function delete(Film $film): void
    {
        if ($film->showtimes()->exists()) {
            throw new BusinessRuleException("Film \"{$film->title}\" masih memiliki jadwal tayang. Hapus jadwalnya terlebih dahulu.");
        }

        $poster = $film->poster;

        DB::transaction(fn () => $film->delete());

        if ($poster) {
            Storage::disk(self::POSTER_DISK)->delete($poster);
        }
    }
}
