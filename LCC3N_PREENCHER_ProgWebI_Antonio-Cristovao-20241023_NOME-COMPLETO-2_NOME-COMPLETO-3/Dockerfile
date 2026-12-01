# =============================================================
# Portal DTEC / IMETRO — imagem da aplicação (Apache + PHP 8.3)
# =============================================================
FROM php:8.3-apache

# Extensões PHP necessárias: pdo_mysql (o núcleo PDO e fileinfo já vêm compilados na imagem oficial).
RUN docker-php-ext-install pdo_mysql \
    && a2enmod headers

# Configuração PHP (sessões seguras, limites de upload) e Apache (cabeçalhos, pastas protegidas)
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-portal.ini
COPY docker/apache-portal.conf /etc/apache2/conf-available/portal.conf
RUN a2enconf portal

# Código da aplicação
COPY app/ /var/www/html/

# Pasta de uploads: pertence ao utilizador do Apache e é montada como volume no docker-compose
RUN mkdir -p /var/www/html/imagens/uploads \
    && chown -R www-data:www-data /var/www/html/imagens/uploads \
    && chmod 755 /var/www/html/imagens/uploads

EXPOSE 80
