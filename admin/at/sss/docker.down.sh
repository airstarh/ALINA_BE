#! /bin/bash

docker compose \
    -f dc.core.part_000.yml \
    -f dc.core.part_001.yml \
    -f dc.mcs.videochatrooms.yml \
    -f dc.env.prod.yml \
    down
