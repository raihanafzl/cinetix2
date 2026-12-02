# ERD CineTix

Sembilan tabel inti. Skema hanya berubah lewat migration baru.

## users
id, name, email (unique), phone, password, role (user/admin), timestamps

## films
id, title, synopsis, poster, duration_min, genre, rating, release_date,
status (now_playing/upcoming), timestamps

## cinemas
id, name, city, address, timestamps

## studios
id, cinema_id (FK), name, type (regular/premiere/imax), rows, seats_per_row, timestamps

## showtimes
id, film_id (FK), studio_id (FK), show_date, start_time,
price_weekday, price_weekend, timestamps

## seats
id, studio_id (FK), row_label, number, timestamps
Dibuat otomatis dari rows x seats_per_row saat studio dibuat.

## bookings
id, user_id (FK), showtime_id (FK), booking_code (unique), total_price,
status (pending/paid/cancelled/expired), expires_at, paid_at, timestamps

## booking_seats
id, booking_id (FK), showtime_id (FK), seat_id (FK), price, timestamps
UNIQUE (showtime_id, seat_id) untuk mencegah double booking.

## payments
id, booking_id (FK), method, midtrans_order_id, snap_token,
status, raw_response (json), timestamps

## Relasi
- cinema 1-N studio; studio 1-N seat; studio 1-N showtime
- film 1-N showtime
- user 1-N booking; booking 1-N booking_seat; booking 1-1 payment

## Aturan
- Kursi dianggap terisi jika ada booking_seats dengan booking pending
  (belum kedaluwarsa) atau paid.
- Booking expired/cancelled: baris booking_seats dihapus agar kursi bebas,
  baris booking tetap sebagai riwayat.
- Collectible Stub tidak butuh tabel baru; ditentukan dari status paid
  dan waktu tayang yang sudah lewat.# ERD CineTix

Sembilan tabel inti. Skema hanya berubah lewat migration baru.

## users
id, name, email (unique), phone, password, role (user/admin), timestamps

## films
id, title, synopsis, poster, duration_min, genre, rating, release_date,
status (now_playing/upcoming), timestamps

## cinemas
id, name, city, address, timestamps

## studios
id, cinema_id (FK), name, type (regular/premiere/imax), rows, seats_per_row, timestamps

## showtimes
id, film_id (FK), studio_id (FK), show_date, start_time,
price_weekday, price_weekend, timestamps

## seats
id, studio_id (FK), row_label, number, timestamps
Dibuat otomatis dari rows x seats_per_row saat studio dibuat.

## bookings
id, user_id (FK), showtime_id (FK), booking_code (unique), total_price,
status (pending/paid/cancelled/expired), expires_at, paid_at, timestamps

## booking_seats
id, booking_id (FK), showtime_id (FK), seat_id (FK), price, timestamps
UNIQUE (showtime_id, seat_id) untuk mencegah double booking.

## payments
id, booking_id (FK), method, midtrans_order_id, snap_token,
status, raw_response (json), timestamps

## Relasi
- cinema 1-N studio; studio 1-N seat; studio 1-N showtime
- film 1-N showtime
- user 1-N booking; booking 1-N booking_seat; booking 1-1 payment

## Aturan
- Kursi dianggap terisi jika ada booking_seats dengan booking pending
  (belum kedaluwarsa) atau paid.
- Booking expired/cancelled: baris booking_seats dihapus agar kursi bebas,
  baris booking tetap sebagai riwayat.
- Collectible Stub tidak butuh tabel baru; ditentukan dari status paid
  dan waktu tayang yang sudah lewat.