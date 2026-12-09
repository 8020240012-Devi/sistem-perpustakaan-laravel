# \## Cara Menjalankan Project

# 

# \### Prasyarat

# \- PHP >= 8.2 \& Composer

# \- MySQL / MariaDB (disarankan menggunakan Laragon atau XAMPP)

# \- Git

# 

# \### Langkah Instalasi

# 

# 1\. \*\*Clone Repository \& Masuk ke Folder Project\*\*

# &#x20;  ```bash

# &#x20;  git clone \[https://github.com/8020240012-Devi/sistem-perpustakaan-laravel.git](https://github.com/8020240012-Devi/sistem-perpustakaan-laravel.git)

# &#x20;  cd sistem-perpustakaan-laravel

# &#x20;  ```

# 

# 2\. \*\*Install Dependensi Laravel (Vendor)\*\*

# &#x20;  ```bash

# &#x20;  composer install

# &#x20;  ```

# 

# 3\. \*\*Salin File Environment \& Generate App Key\*\*

# &#x20;  - Melalui terminal Cmder / Git Bash:

# &#x20;    ```bash

# &#x20;    cp .env.example .env

# &#x20;    php artisan key:generate

# &#x20;    ```

# &#x20;  - \*(Jika memakai CMD standar Windows, ganti `cp` menjadi `copy .env.example .env`)\*

# 

# 4\. \*\*Konfigurasi Database \& Session pada File `.env`\*\*

# &#x20;  Buat database baru bernama \*\*`db\_perpustakaan`\*\* melalui phpMyAdmin / HeidiSQL / terminal MySQL, lalu buka file `.env` dan sesuaikan pengaturan berikut:

# &#x20;  ```env

# &#x20;  DB\_CONNECTION=mysql

# &#x20;  DB\_HOST=127.0.0.1

# &#x20;  DB\_PORT=3306

# &#x20;  DB\_DATABASE=db\_perpustakaan

# &#x20;  DB\_USERNAME=root

# &#x20;  DB\_PASSWORD=

# 

# &#x20;  SESSION\_DRIVER=file

# &#x20;  ```

# 

# 5\. \*\*Jalankan Migrasi Tabel \& Data Awal (Seeder)\*\*

# &#x20;  ```bash

# &#x20;  php artisan migrate:fresh --seed

# &#x20;  ```

# 

# 6\. \*\*Jalankan Server Lokal\*\*

# &#x20;  ```bash

# &#x20;  php artisan serve

# &#x20;  ```

# &#x20;  Buka browser dan akses alamat \*\*`http://127.0.0.1:8000`\*\*.

