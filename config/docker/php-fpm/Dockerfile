FROM composer:2.11 AS composer
FROM node:24-slim AS node
FROM phpmyadmin:5.2.3-fpm AS phpmyadmin
FROM php:8.5-fpm

ARG HOST_UID

# Set timezone
RUN rm /etc/localtime && ln -s /usr/share/zoneinfo/Europe/Rome /etc/localtime

# Add system packages and install deps
RUN --mount=from=ghcr.io/php/pie:bin,source=/pie,target=/usr/local/bin/pie \
    set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
      git unzip openssh-client vim-tiny mariadb-client bash-completion libicu76; \
    savedAptMark="$(apt-mark showmanual)"; \
    apt-get install -y --no-install-recommends libicu-dev; \
    docker-php-ext-install mysqli intl pdo pdo_mysql; \
    pie install xdebug/xdebug; \
    docker-php-ext-enable xdebug; \
    apt-mark auto '.*' > /dev/null; \
    apt-mark manual $savedAptMark > /dev/null; \
    apt-get purge -y --auto-remove -o APT::AutoRemove::RecommendsImportant=false; \
    ln -s /usr/bin/vim.tiny /usr/bin/vim; \
    printf '[client]\nssl-verify-server-cert = off\n' > /etc/mysql/conf.d/docker.cnf; \
    rm -f /usr/bin/mariadb-binlog /usr/bin/mariadb-import /usr/bin/mariadb-slap \
          /usr/bin/mariadb-show /usr/bin/mariadb-admin /usr/bin/mariadb-conv \
          /usr/bin/mariadb-plugin /usr/bin/mariadb-waitpid /usr/bin/mariadb-tzinfo-to-sql \
          /usr/bin/perror /usr/bin/replace /usr/bin/resolve_stack_dump; \
    find /usr/bin -xtype l -delete; \
    rm -rf /var/lib/apt/lists/*

# Configure xdebug
RUN { \
      echo 'error_reporting = E_ALL'; \
      echo 'display_startup_errors = On'; \
      echo 'display_errors = On'; \
      echo 'xdebug.mode=debug'; \
      echo 'xdebug.client_host=host.docker.internal'; \
      echo 'xdebug.file_link_format=xdebug://%f@%l'; \
    } >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini

# Force php timezone
RUN echo "date.timezone = Europe/Rome" >> /usr/local/etc/php/conf.d/docker-php-datetime.ini

# Install Composer
COPY --from=composer /usr/bin/composer /usr/local/bin/composer

# Install Node
COPY --from=node /usr/local/bin /usr/local/bin
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules

# Install phpmyadmin
RUN --mount=from=phpmyadmin,source=/var/www/html,target=/mnt/phpmyadmin \
    set -ex; \
    mkdir -p /usr/src; \
    cp -a /mnt/phpmyadmin /usr/src/phpmyadmin; \
    rm -rf /usr/src/phpmyadmin/doc /usr/src/phpmyadmin/composer.json /usr/src/phpmyadmin/composer.lock /usr/src/phpmyadmin/package.json /usr/src/phpmyadmin/yarn.lock; \
    find /usr/src/phpmyadmin/locale -mindepth 1 -maxdepth 1 -type d ! -name en ! -name it -exec rm -rf {} +; \
    find /usr/src/phpmyadmin/js -name '*.map' -delete; \
    cp /usr/src/phpmyadmin/config.sample.inc.php /usr/src/phpmyadmin/config.inc.php; \
    sed -i "s@'configFile' => .*@'configFile' => '/usr/src/phpmyadmin/config.inc.php',@" /usr/src/phpmyadmin/libraries/vendor_config.php; \
    sed -i "s/'localhost'/'database'/" /usr/src/phpmyadmin/config.inc.php; \
    sed -i "s/'cookie'/'config'/" /usr/src/phpmyadmin/config.inc.php; \
    echo "\$cfg['Servers'][\$i]['password'] = 'root';\n\$cfg['TempDir'] = '/tmp';\n\$cfg['RelationalDisplay'] = 'D';" >> /usr/src/phpmyadmin/config.inc.php

# Configure completion
COPY sf_completion /etc/bash_completion.d/symfony

# Configure user
RUN mkdir /user && useradd -u $HOST_UID -d /user -s /bin/bash user && chown user /user
USER user
RUN git config --global core.excludesfile ~/.gitignore

COPY php-fpm.conf /etc/php-fpm.conf

WORKDIR /user/customize
