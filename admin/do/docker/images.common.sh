#!/bin/bash

# These declarations are consumed by the actions that source this file.
# shellcheck disable=SC2034
ALINA_DOCKER_STORAGE="${ALINA_DOCKER_STORAGE:-${A_L_STORAGE}/DOCKER}"
ALINA_DOCKER_BACKUP_KEEP="${ALINA_DOCKER_BACKUP_KEEP:-3}"

ALINA_DOCKER_SOURCE_IMAGES=(
    nginx:1.30.6
    mysql:8.4.13
    alexxit/go2rtc:1.9.14
    ghcr.io/php-cs-fixer/php-cs-fixer:3-php8.5
    certbot/certbot:v5.10.0
    node:20-alpine
)

ALINA_DOCKER_MANAGED_IMAGES=(
    img_alina_nginx:1.30.6
    img_alina_mysql:8.4.13
    img_alina_go2rtc:1.9.14
    img_alina_php_cs_fixer:3-php8.5
    img_alina_certbot:5.10.0
    img_alina_node_signal:20-alpine
)

ALINA_DOCKER_CUSTOM_IMAGES=(
    img_alina_php:8.5.12
    img_alina_php_dev:8.5.12
)

ALINA_DOCKER_IMAGES=(
    "${ALINA_DOCKER_CUSTOM_IMAGES[@]}"
    "${ALINA_DOCKER_MANAGED_IMAGES[@]}"
)

alina_docker_archive_name() {
    local image="$1"

    printf '%s.tar.gz\n' "${image//:/-}"
}

alina_docker_require_image() {
    local image="$1"

    if ! docker image inspect "${image}" >/dev/null 2>&1; then
        printf 'Required Docker image is missing: %s\n' "${image}" >&2
        return 1
    fi
}
