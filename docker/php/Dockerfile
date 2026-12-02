FROM wordpress:7-php8.3-fpm

# Redis extension for the object cache + msmtp so WooCommerce emails land in Mailpit.
RUN pecl install redis \
 && docker-php-ext-enable redis \
 && apt-get update \
 && apt-get install -y --no-install-recommends msmtp \
 && rm -rf /var/lib/apt/lists/* \
 && printf 'account default\nhost mailpit\nport 1025\nfrom store@harbor.local\n' > /etc/msmtprc
