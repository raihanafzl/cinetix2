<?php

/*
 * Hanya aturan yang dipakai aplikasi saat ini. Aturan lain otomatis
 * memakai bahasa fallback (en). Tambahkan di sini bila memakai aturan baru.
 */
return [
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Kata sandi salah.',
    'email' => ':Attribute harus berupa alamat email yang valid.',
    'lowercase' => ':Attribute harus huruf kecil.',
    'max' => [
        'string' => ':Attribute maksimal :max karakter.',
        'numeric' => ':Attribute maksimal :max.',
    ],
    'min' => [
        'string' => ':Attribute minimal :min karakter.',
        'numeric' => ':Attribute minimal :min.',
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

    'attributes' => [
        'name' => 'nama',
        'email' => 'email',
        'phone' => 'nomor HP',
        'password' => 'kata sandi',
        'current_password' => 'kata sandi saat ini',
    ],
];
