<?php

/*
 * Hanya aturan yang dipakai aplikasi saat ini. Aturan lain otomatis
 * memakai bahasa fallback (en). Tambahkan di sini bila memakai aturan baru.
 */
return [
    'after_or_equal' => ':Attribute harus tanggal setelah atau sama dengan :date.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Kata sandi salah.',
    'date' => ':Attribute harus berupa tanggal yang valid.',
    'date_format' => 'Format :attribute harus :format.',
    'email' => ':Attribute harus berupa alamat email yang valid.',
    'enum' => ':Attribute yang dipilih tidak valid.',
    'exists' => ':Attribute yang dipilih tidak ditemukan.',
    'image' => ':Attribute harus berupa gambar.',
    'integer' => ':Attribute harus berupa bilangan bulat.',
    'lowercase' => ':Attribute harus huruf kecil.',
    'max' => [
        'file' => ':Attribute maksimal :max kilobyte.',
        'numeric' => ':Attribute maksimal :max.',
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'mimes' => ':Attribute harus berupa file bertipe: :values.',
    'min' => [
        'file' => ':Attribute minimal :min kilobyte.',
        'numeric' => ':Attribute minimal :min.',
        'string' => ':Attribute minimal :min karakter.',
    ],
    'password' => [
        'letters' => ':Attribute harus mengandung minimal satu huruf.',
        'mixed' => ':Attribute harus mengandung minimal satu huruf besar dan satu huruf kecil.',
        'numbers' => ':Attribute harus mengandung minimal satu angka.',
        'symbols' => ':Attribute harus mengandung minimal satu simbol.',
        'uncompromised' => ':Attribute ini pernah bocor di internet. Silakan pilih :attribute lain.',
    ],
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah terdaftar.',
    'uploaded' => ':Attribute gagal diunggah.',

    'attributes' => [
        'address' => 'alamat',
        'cinema_id' => 'bioskop',
        'city' => 'kota',
        'current_password' => 'kata sandi saat ini',
        'duration_min' => 'durasi',
        'email' => 'email',
        'film_id' => 'film',
        'genre' => 'genre',
        'name' => 'nama',
        'password' => 'kata sandi',
        'phone' => 'nomor HP',
        'poster' => 'poster',
        'price_weekday' => 'harga weekday',
        'price_weekend' => 'harga weekend',
        'rating' => 'rating usia',
        'release_date' => 'tanggal rilis',
        'rows' => 'jumlah baris',
        'seats_per_row' => 'kursi per baris',
        'show_date' => 'tanggal tayang',
        'start_time' => 'jam mulai',
        'status' => 'status',
        'studio_id' => 'studio',
        'synopsis' => 'sinopsis',
        'title' => 'judul',
        'type' => 'tipe',
    ],
];
