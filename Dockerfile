# ENXU · API PHP (Apache + mod_php)
# Build:  docker build -t enxu-back .
# Run:    ver variables de entorno y volúmenes en README / al final de este archivo

FROM php:8.2-apache

# Extensiones: PDO MySQL (curl, mbstring, json y openssl ya vienen en la imagen base)
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && docker-php-ext-install pdo_mysql opcache \
    && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# php.ini de producción. variables_order con "E" para que $_ENV reciba
# las variables de entorno del contenedor (phpdotenv lee $_ENV).
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && { \
        echo 'variables_order = "EGPCS"'; \
        echo 'expose_php = Off'; \
        echo 'upload_max_filesize = 10M'; \
        echo 'post_max_size = 12M'; \
        # OPcache: guarda el código PHP ya compilado en memoria para no
        # recompilarlo en cada pedido. El código no cambia dentro del
        # contenedor (cada despliegue lo reconstruye), por eso no se revisa.
        echo 'opcache.enable = 1'; \
        echo 'opcache.memory_consumption = 128'; \
        echo 'opcache.interned_strings_buffer = 16'; \
        echo 'opcache.max_accelerated_files = 20000'; \
        echo 'opcache.validate_timestamps = 0'; \
        echo 'realpath_cache_size = 4096K'; \
        echo 'realpath_cache_ttl = 600'; \
    } > "$PHP_INI_DIR/conf.d/zz-enxu.ini"

# Apache: document root en public/, .htaccess activos y mod_rewrite
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN a2enmod rewrite headers \
    && sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && { \
        echo 'ServerTokens Prod'; \
        echo 'ServerSignature Off'; \
        echo '<Directory ${APACHE_DOCUMENT_ROOT}>'; \
        echo '    Options -Indexes +FollowSymLinks'; \
        echo '    AllowOverride All'; \
        echo '    Require all granted'; \
        echo '</Directory>'; \
        echo '# Protección de uploads en la config de Apache (el volumen montado'; \
        echo '# puede ocultar public/uploads/.htaccess)'; \
        echo '<Directory ${APACHE_DOCUMENT_ROOT}/uploads>'; \
        echo '    Options -Indexes -ExecCGI'; \
        echo '    php_admin_flag engine off'; \
        echo '    <FilesMatch "\.(php|phtml|php\d|phar|pl|py|cgi|sh|html?|svg|js)$">'; \
        echo '        Require all denied'; \
        echo '    </FilesMatch>'; \
        echo '</Directory>'; \
        echo '# Misma protección para uploads servidos por la ruta /enxu_back/public/'; \
        echo '<Directory ${APACHE_DOCUMENT_ROOT}/enxu_back/public/uploads>'; \
        echo '    Options -Indexes -ExecCGI'; \
        echo '    php_admin_flag engine off'; \
        echo '    <FilesMatch "\.(php|phtml|php\d|phar|pl|py|cgi|sh|html?|svg|js)$">'; \
        echo '        Require all denied'; \
        echo '    </FilesMatch>'; \
        echo '</Directory>'; \
    } > /etc/apache2/conf-available/enxu.conf \
    && a2enconf enxu

WORKDIR /var/www/html

# Dependencias primero (cache de capas)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist \
        --no-scripts --no-autoloader

# Código de la aplicación (.env y credenciales excluidos por .dockerignore)
COPY . .

RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    # public/index.php usa Dotenv->load(), que falla si no existe .env.
    # Se crea vacío: la configuración real llega por variables de entorno.
    && touch .env \
    && mkdir -p public/uploads/chat public/uploads/perfil public/uploads/portafolio public/uploads/proyectos storage \
    && chown -R www-data:www-data public/uploads storage \
    && chmod -R 775 public/uploads \
    # La app y los correos usan URLs con /enxu_back/public/ (como en el hosting
    # de cPanel). Este enlace sirve esa misma ruta para fotos y páginas
    # (recuperar, privacidad, términos); la API ya funcionaba por index.php.
    && mkdir -p public/enxu_back \
    && ln -sfn /var/www/html/public public/enxu_back/public

VOLUME ["/var/www/html/public/uploads", "/var/www/html/storage"]

EXPOSE 80
