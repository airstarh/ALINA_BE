#!/bin/bash

set -euo pipefail

# shellcheck source=admin/do/docker/images.common.sh
source "${ALINA_ADMIN}/do/docker/images.common.sh"

if [[ "${#ALINA_DOCKER_SOURCE_IMAGES[@]}" -ne "${#ALINA_DOCKER_MANAGED_IMAGES[@]}" ]]; then
    echo "Docker source and managed image lists have different lengths" >&2
    exit 1
fi

for index in "${!ALINA_DOCKER_SOURCE_IMAGES[@]}"; do
    source_image="${ALINA_DOCKER_SOURCE_IMAGES[$index]}"
    managed_image="${ALINA_DOCKER_MANAGED_IMAGES[$index]}"

    printf 'Pulling %s\n' "${source_image}"
    docker pull "${source_image}"

    printf 'Tagging %s as %s\n' "${source_image}" "${managed_image}"
    docker tag "${source_image}" "${managed_image}"
done

for image in "${ALINA_DOCKER_IMAGES[@]}"; do
    alina_docker_require_image "${image}"
done

printf 'Prepared %s Docker images\n' "${#ALINA_DOCKER_IMAGES[@]}"
