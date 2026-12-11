FROM php:8.2-apache

RUN docker-php-ext-install mysqli pdo pdo_mysql \
 && a2enmod rewrite

# Copy the whole repo to a temp folder, then pick the real app folder
COPY . /tmp/src/
RUN set -e; \
    if [ -d /tmp/src/rice_grain_dryer ]; then SRC=/tmp/src/rice_grain_dryer; else SRC=/tmp/src; fi; \
    echo ">>> App source: $SRC"; \
    cp -a "$SRC"/. /var/www/html/; \
    rm -rf /tmp/src /var/www/html/.git /var/www/html/Dockerfile; \
    if [ ! -f /var/www/html/index.php ] && [ ! -f /var/www/html/index.html ] && [ -f /var/www/html/login.php ]; then \
      echo '<?php header("Location: login.php"); exit;' > /var/www/html/index.php; \
    fi; \
    echo ">>> Web root files:"; ls -la /var/www/html

# Apache settings
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf \
 && echo "DirectoryIndex index.php login.php index.html" > /etc/apache2/conf-available/dirindex.conf \
 && a2enconf dirindex

# Let PHP see environment variables (DB_HOST, DB_USER, ...)
RUN echo 'variables_order = "EGPCS"' > /usr/local/etc/php/conf.d/env.ini

RUN chown -R www-data:www-data /var/www/html

# Listen on port 3000
RUN sed -i 's/Listen 80/Listen 3000/' /etc/apache2/ports.conf \
 && sed -i 's/:80>/:3000>/' /etc/apache2/sites-available/000-default.conf

EXPOSE 3000
CMD ["apache2-foreground"]
