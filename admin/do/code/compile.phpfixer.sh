#! /bin/bash

docker compose \
    -f dc.core.part_000.yml \
    -f dc.env.dev.yml \
    run --rm \
    -v "$PWD/server/srv/alina/composer.json:/apps/composer.json:ro" \
    srv_alina_php_cs_fixer \
        fix \
        server/srv/alina_consumers \
        server/srv/alina \
        server/var/www \
        --config=.php-cs-fixer.alina.php \
        --cache-file=/tmp/.php-cs-fixer.cache \
        --allow-risky=yes
