FROM php:8.4-apache
RUN docker-php-ext-install mysqli pdo_mysql
WORKDIR /var/www/html
COPY . .
COPY deploy/apache.conf /etc/apache2/conf-enabled/fixzy.conf
RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/VirtualHost \*:80/VirtualHost *:10000/' /etc/apache2/sites-enabled/000-default.conf
EXPOSE 10000
CMD ["/bin/sh", "/var/www/html/deploy/start.sh"]
