#! /bin/bash

docker compose \
    -f dc.core.part_000.yml \
    -f dc.core.part_001.yml \
    build --no-cache srv_alina_php

docker compose \
    -f dc.core.part_000.yml \
    -f dc.core.part_001.yml \
    -f dc.mcs.videochatrooms.yml \
    -f dc.mcs.ipcameras.yml \
    -f dc.env.dev.yml \
    build --no-cache srv_alina_php
