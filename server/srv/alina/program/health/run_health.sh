#! /bin/bash

# --workdir /srv/alina \
docker exec \
    --workdir /srv/alina/program/health \
    cnt_alina_php \
    php ./001.php
