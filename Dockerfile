FROM php:8.2-apache

RUN docker-php-ext-install mysqli pdo pdo_mysql \
    && a2enmod rewrite env \
    && printf "PassEnv DB_HOST DB_PORT DB_NAME DB_USER DB_PASS DB_SSL DB_SSL_CA\n" > /etc/apache2/conf-enabled/passenv.conf

COPY . /var/www/html/

RUN printf '#!/bin/sh\nset -e\nfor var in DB_HOST DB_PORT DB_NAME DB_USER DB_PASS DB_SSL DB_SSL_CA; do\n  val=$(printenv "$var" || true)\n  if [ -n "$val" ]; then\n    export "$var=$val"\n  fi\ndone\nexec apache2-foreground\n' > /usr/local/bin/start-app.sh \
    && chmod +x /usr/local/bin/start-app.sh \
    && mkdir -p /var/www/html/uploads/profiles \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 775 /var/www/html/uploads

EXPOSE 80
CMD ["/usr/local/bin/start-app.sh"]
