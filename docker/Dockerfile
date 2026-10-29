FROM php:8.5-apache-bookworm

# Instalar librerías nativas necesarias para compilar los controladores PDO
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev \
    libmariadb-dev \
    && rm -rf /var/lib/apt/lists/*

# Instalar y habilitar las extensiones PDO para PostgreSQL y MariaDB/MySQL
RUN docker-php-ext-install pdo_pgsql pdo_mysql

# Copiar la configuración del VirtualHost y activarla en Apache
COPY docker/apache/jukebox.conf /etc/apache2/sites-available/jukebox.conf
RUN a2dissite 000-default.conf && a2ensite jukebox.conf
