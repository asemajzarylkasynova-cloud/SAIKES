FROM debian:trixie-slim AS speech
RUN apt-get update && apt-get install -y --no-install-recommends ca-certificates curl cmake g++ make git && rm -rf /var/lib/apt/lists/*
WORKDIR /speech
RUN curl -fLSs --retry 2 https://codeload.github.com/ggml-org/whisper.cpp/tar.gz/refs/tags/v1.7.6 -o code.tgz \
 && echo '166140e9a6d8a36f787a2bd77f8f44dd64874f12dd8359ff7c1f4f9acb86202e  code.tgz' | sha256sum -c \
 && tar xzf code.tgz \
 && cmake -S whisper.cpp-1.7.6 -B build -DCMAKE_BUILD_TYPE=Release -DGGML_NATIVE=OFF -DBUILD_SHARED_LIBS=OFF -DWHISPER_BUILD_TESTS=OFF -DWHISPER_BUILD_EXAMPLES=ON -DWHISPER_BUILD_SERVER=OFF \
 && cmake --build build --target whisper-cli -j2
RUN curl -fLSs --retry 2 https://huggingface.co/ggerganov/whisper.cpp/resolve/main/ggml-tiny-q5_1.bin -o tiny.bin \
 && echo '818710568da3ca15689e31a743197b520007872ff9576237bda97bd1b469c3d7  tiny.bin' | sha256sum -c

FROM python:3.13-slim-trixie AS kazakh
RUN apt-get update && apt-get install -y --no-install-recommends ca-certificates curl unzip && rm -rf /var/lib/apt/lists/*
RUN curl -fLSs --retry 2 https://alphacephei.com/vosk/models/vosk-model-small-kz-0.42.zip -o /tmp/kz.zip \
 && echo 'b6d6bfe6195c866805bd18b1f56723e4d2ba4866e81df1481006d0c5704fda4f  /tmp/kz.zip' | sha256sum -c \
 && unzip -q /tmp/kz.zip -d /tmp && mv /tmp/vosk-model-small-kz-0.42 /kazakh
RUN python -m pip install --disable-pip-version-check --no-cache-dir --target /vosk vosk==0.3.45

FROM php:8.4-apache-trixie
COPY --from=kazakh /kazakh /opt/saikes-voice/kazakh
COPY --from=kazakh /vosk /opt/saikes-voice/vosk
ENV SAIKES_KZ_PYTHON=/usr/bin/python3
ENV PYTHONPATH=/opt/saikes-voice/vosk
COPY --from=speech /speech/build/bin/whisper-cli /usr/local/bin/saikes-whisper
COPY --from=speech /speech/tiny.bin /opt/saikes-voice/tiny.bin
RUN apt-get update && apt-get install -y --no-install-recommends unzip libonig-dev libzip-dev libgomp1 python3 libpng-dev libjpeg62-turbo-dev && docker-php-ext-configure gd --with-jpeg && docker-php-ext-install pdo_mysql mbstring zip gd && rm -rf /var/lib/apt/lists/*
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf
COPY public/ /var/www/html/public/
COPY src/ /var/www/html/src/

COPY bin/ /var/www/html/bin/
COPY schema.sql profile-settings-schema.sql map-schema.sql resume-schema.sql support-schema.sql support-whatsapp-schema.sql interview-schema.sql seed.sql /var/www/html/
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock /var/www/html/
RUN set -eu; if ! php -m | grep -qx curl; then apt-get update && apt-get install -y --no-install-recommends libcurl4-openssl-dev && docker-php-ext-install curl && rm -rf /var/lib/apt/lists/*; fi; COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader

CMD ["sh","/var/www/html/bin/start-hosted.sh"]
