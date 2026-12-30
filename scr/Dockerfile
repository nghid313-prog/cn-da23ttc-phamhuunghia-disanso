FROM phpmyadmin:latest
USER root
RUN apt-get update && apt-get install -y --no-install-recommends ffmpeg \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql && a2enmod rewrite headers \
    && find /var/www/html -mindepth 1 -maxdepth 1 -exec rm -rf {} +
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
# Load after phpmyadmin-misc.ini, whose UPLOAD_LIMIT otherwise overrides uploads.
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-heritage.ini
COPY . /var/www/html/du_an_van_hoa/
RUN mkdir -p /var/www/html/du_an_van_hoa/uploads/avatars/approved /var/cache/heritage/tts /var/private/heritage/avatars \
    && chown -R www-data:www-data /var/www/html/du_an_van_hoa/uploads /var/cache/heritage /var/private/heritage \
    && rm -rf /var/www/html/du_an_van_hoa/docker
EXPOSE 80
ENTRYPOINT ["docker-php-entrypoint"]
CMD ["apache2-foreground"]
