<?php

namespace Database\Seeders;

use App\Enums\FilmStatus;
use App\Models\Film;
use Illuminate\Database\Seeder;

class FilmSeeder extends Seeder
{
    /**
     * 8 film fiktif: 5 sedang tayang, 3 segera tayang.
     */
    public function run(): void
    {
        $nowPlaying = [
            ['Langit Jingga di Ujung Senja', 'Drama', 'SU', 118, 'Seorang guru muda kembali ke kampung halamannya dan menemukan surat-surat lama yang mengubah cara pandangnya tentang keluarga.'],
            ['Operasi Garuda Hitam', 'Aksi', '17+', 132, 'Tim pasukan khusus harus menggagalkan pencurian data negara dalam waktu 24 jam.'],
            ['Rumah Nomor 13', 'Horor', '17+', 98, 'Keluarga kecil pindah ke rumah tua dan mulai mendengar suara dari lantai atas yang terkunci.'],
            ['Mudik Kacau', 'Komedi', '13+', 105, 'Perjalanan mudik satu keluarga besar berubah menjadi petualangan penuh salah paham.'],
            ['Petualangan Si Kancil Antariksa', 'Animasi', 'SU', 92, 'Kancil yang cerdik menjelajah galaksi untuk menyelamatkan hutan kampung halamannya.'],
        ];

        $upcoming = [
            ['Arus Balik Samudra', 'Petualangan', '13+', 124, 'Tiga sahabat berlayar mencari pulau legenda yang hilang dari peta.', 21],
            ['Detektif Kopi Tubruk', 'Misteri', '13+', 110, 'Pemilik kedai kopi menyelidiki hilangnya pelanggan setia di gangnya.', 35],
            ['Gema di Lembah Sunyi', 'Thriller', '17+', 115, 'Rombongan pendaki terjebak badai dan menyadari salah satu dari mereka bukan siapa yang mereka kira.', 49],
        ];

        foreach ($nowPlaying as $i => [$title, $genre, $rating, $duration, $synopsis]) {
            Film::create([
                'title' => $title,
                'synopsis' => $synopsis,
                'poster' => null,
                'duration_min' => $duration,
                'genre' => $genre,
                'rating' => $rating,
                'release_date' => now()->subDays(7 + $i * 3)->toDateString(),
                'status' => FilmStatus::NowPlaying,
            ]);
        }

        foreach ($upcoming as [$title, $genre, $rating, $duration, $synopsis, $inDays]) {
            Film::create([
                'title' => $title,
                'synopsis' => $synopsis,
                'poster' => null,
                'duration_min' => $duration,
                'genre' => $genre,
                'rating' => $rating,
                'release_date' => now()->addDays($inDays)->toDateString(),
                'status' => FilmStatus::Upcoming,
            ]);
        }
    }
}
