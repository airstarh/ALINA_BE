#! /bin/bash

alina_sudo "${ALINA_ADMIN}/at/local/perms.sh"

docker compose \
    -f dc.core.part_000.yml \
    -f dc.core.part_001.yml \
    -f dc.mcs.videochatrooms.yml \
    -f dc.env.prod.yml \
    build --no-cache srv_alina_php

alina_sudo "${ALINA_ADMIN}/at/sss/perms.sh"
