#!/bin/bash

# ==============================================================================
# AUTO INSTALLER SERVER - SMART KANTIN
# OS Support: Ubuntu 20.04 / 22.04 / 24.04 / Debian
# ==============================================================================

echo -e "\e[32m[+] Memulai Setup Server VPS untuk Smart Kantin...\e[0m"

# 1. Update & Install Basic Tools
echo -e "\e[34m[>] Update Repository OS...\e[0m"
sudo apt update && sudo apt upgrade -y
sudo apt install -y software-properties-common curl wget git unzip nano acl

# 2. Install PHP 8.4 (Pake Repo Ondrej)
echo -e "\e[34m[>] Menginstall PHP 8.4 & Ekstensi Laravel...\e[0m"
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip php8.4-bcmath php8.4-intl

# 3. Install Web Server (Nginx) & Database (MariaDB)
echo -e "\e[34m[>] Menginstall Nginx & MariaDB...\e[0m"
sudo apt install -y nginx mariadb-server

# 4. Install Composer
echo -e "\e[34m[>] Menginstall Composer...\e[0m"
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# 5. Install Node.js & NPM (Versi 20 LTS)
echo -e "\e[34m[>] Menginstall Node.js...\e[0m"
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs

# 6. Setup Hak Akses & Folder Permissions
echo -e "\e[34m[>] Mengatur Hak Akses Folder Laravel...\e[0m"
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

# 7. Install Dependencies Aplikasi
echo -e "\e[34m[>] Mengunduh Package Vendor & NPM...\e[0m"
composer install --no-interaction --optimize-autoloader
npm install
npm run build

echo -e "\e[32m[+] YEEAAAY! SERVER UDAH GAK PERAWAN LAGI! SIAP DIPAKAI!\e[0m"
echo -e "\e[33mSilakan buka browser dan akses IP Server untuk melanjutkan ke Web Installer.\e[0m"