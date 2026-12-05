SISTEM REKOMENDASI MAKANAN - KELOMPOK 6

FITUR:
- Dashboard dan ringkasan dataset.
- Katalog, pencarian, dan filter kategori.
- Detail karakteristik makanan.
- Form preferensi makanan.
- Rekomendasi Content-Based Filtering dengan Cosine Similarity.
- Penjelasan atribut yang cocok dan skor kemiripan.
- Filter halal, vegetarian, batas harga, dan tingkat pedas.

CATATAN IMPLEMENTASI:
- Sistem menggunakan view v_makanan dari database yang disediakan.
- Atribut pembentuk vektor: kategori (bobot 3), bahan utama (3), rasa (2), bahan (1.5), metode memasak (1).
- Filter halal, vegetarian, harga, dan tingkat pedas bukan bagian dari perhitungan cosine; filter tersebut menyaring kandidat.
- Bobot dapat disesuaikan dan perlu dijelaskan saat presentasi sebagai rancangan implementasi kelompok.
