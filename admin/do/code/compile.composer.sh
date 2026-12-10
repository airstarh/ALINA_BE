#! /bin/bash

docker exec \
    --workdir /srv/alina \
    cnt_alina_php \
    composer install
