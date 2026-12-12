<?php

return [
    /*
     | CSP ketat: skrip, gambar, font, dan sambungan hanya dari alamat aplikasi sendiri, sehingga skrip iklan atau
     | judi online yang tersisip tidak dapat memuat apa pun dari situs luar. Aplikasi memuat semua aset sendiri
     | (font, ikon, skrip). Bila suatu saat perlu layanan luar, tambahkan alamatnya di sini atau matikan sementara
     | dengan CSP_KETAT=false di .env lalu `php artisan config:clear`.
     */
    'csp_ketat' => (bool) env('CSP_KETAT', true),
];
