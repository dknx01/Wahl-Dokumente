FROM php:8.5-fpm AS base

ARG XDEBUG_VERSION=3.5.0
ARG USER_ID=1000
ARG GROUP_ID=1000

ENV TZ=Europe/Berlin
RUN apt-get update && apt-get install -y tzdata \
    && ln -fs /usr/share/zoneinfo/$TZ /etc/localtime \
    && echo $TZ > /etc/timezone

RUN groupadd -g ${GROUP_ID} appuser && \
    useradd -u ${USER_ID} -g appuser -m -s /bin/bash appuser

# Systempakete + Build-Abhängigkeiten für die PHP-Extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libicu-dev \
        libzip-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libxml2-dev \
        libonig-dev \
        default-mysql-client \
    && rm -rf /var/lib/apt/lists/*

# PHP-Extensions, die Symfony typischerweise braucht
RUN docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install -j"$(nproc)" \
        pdo \
        pdo_mysql \
        intl \
        zip \
        gd \
        xml \
        mbstring

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

USER appuser
WORKDIR /var/www/html

EXPOSE 9000

CMD ["php-fpm"]

FROM base AS dev
# Xdebug (Dev-Mode)
USER root
RUN pecl install xdebug-${XDEBUG_VERSION} \
    && docker-php-ext-enable xdebug
RUN pecl install pcov \
    && docker-php-ext-enable pcov
RUN { \
    echo "pcov.enabled=1"; \
    echo "pcov.directory=/var/www/html"; \
  } > /usr/local/etc/php/conf.d/zz-pcov.ini
USER appuser
