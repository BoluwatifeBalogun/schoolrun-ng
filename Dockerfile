# SchoolRun NG on Render (or any Docker host): Apache + PHP 8.3
FROM php:8.3-apache

# MySQL and PostgreSQL drivers (SQLite is already built in), URL rewriting, and permission to use .htaccess
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev && rm -rf /var/lib/apt/lists/* \
 && docker-php-ext-install pdo_mysql pdo_pgsql \
 && a2enmod rewrite \
 && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
 && echo "ServerName localhost" >> /etc/apache2/apache2.conf

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/storage

# Render tells the container which port to listen on through $PORT
ENV PORT=10000
EXPOSE 10000
CMD ["sh", "-c", "sed -i \"s/^Listen .*/Listen ${PORT}/\" /etc/apache2/ports.conf && sed -i \"s/<VirtualHost \\*:[0-9]*>/<VirtualHost *:${PORT}>/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
