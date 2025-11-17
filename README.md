Environments:

Ubuntu 24.04.3 LTS
Php 8.2
Laravel 12
node.js 18 (for soketi)

Packages:
zip
unzip
composer
gd
intl
readline
soketi
sqlite3
redis
horizon
league/csv

Configuration:
1. env file is in .env.example, can directly cp but need to change the database file path.
2. Configure php.ini -> maximum_execution_time = 300, upload_max_filesize = 64M and post_max_size = 64M

Must run these commands:
php artisan migrate:fresh
php artisan serve
nvm use 18
soketi start
php artisan horizon

Alternatives:
php artisan test (to scan if there is any non-UTF-8 characters inside the sqlite file)


