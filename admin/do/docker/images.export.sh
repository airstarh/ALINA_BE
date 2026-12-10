#!/bin/bash

set -euo pipefail

# shellcheck source=admin/do/docker/images.common.sh
source "${ALINA_ADMIN}/do/docker/images.common.sh"

mkdir -p "${ALINA_DOCKER_STORAGE}/bkp"
staging_dir="$(mktemp -d "${ALINA_DOCKER_STORAGE}/.export.XXXXXX")"
trap 'rm -rf "${staging_dir}"' EXIT

printf 'IMAGE|IMAGE_ID|PLATFORM|ARCHIVE\n' > "${staging_dir}/manifest.txt"

for image in "${ALINA_DOCKER_IMAGES[@]}"; do
    alina_docker_require_image "${image}"

    archive_name="$(alina_docker_archive_name "${image}")"
    image_metadata="$(docker image inspect \
        --format '{{.Id}}|{{.Os}}/{{.Architecture}}' \
        "${image}")"

    printf 'Exporting %s to %s\n' "${image}" "${archive_name}"
    docker image save "${image}" \
        | gzip -n \
        > "${staging_dir}/${archive_name}"
    gzip --test "${staging_dir}/${archive_name}"

    printf '%s|%s|%s\n' \
        "${image}" \
        "${image_metadata}" \
        "${archive_name}" \
        >> "${staging_dir}/manifest.txt"
done

(
    cd "${staging_dir}"
    sha256sum -- *.tar.gz > SHA256SUMS
)

mapfile -t backup_files < <(
    find "${ALINA_DOCKER_STORAGE}" \
        -maxdepth 1 \
        -type f \
        \( -name 'img_alina_*.tar.gz' -o -name SHA256SUMS -o -name manifest.txt \) \
        -printf '%f\n' \
        | sort
)

if [[ "${#backup_files[@]}" -gt 0 ]]; then
    backup_name="$(date '+%Y.%m.%d.%H.%M.%S')"
    backup_dir="${ALINA_DOCKER_STORAGE}/bkp/${backup_name}"
    suffix=1
    while [[ -e "${backup_dir}" ]]; do
        backup_dir="${ALINA_DOCKER_STORAGE}/bkp/${backup_name}.${suffix}"
        ((suffix += 1))
    done
    mkdir -p "${backup_dir}"

    for backup_file in "${backup_files[@]}"; do
        mv -- \
            "${ALINA_DOCKER_STORAGE}/${backup_file}" \
            "${backup_dir}/${backup_file}"
    done
fi

for image in "${ALINA_DOCKER_IMAGES[@]}"; do
    archive_name="$(alina_docker_archive_name "${image}")"
    mv -- \
        "${staging_dir}/${archive_name}" \
        "${ALINA_DOCKER_STORAGE}/${archive_name}"
done
mv -- "${staging_dir}/SHA256SUMS" "${ALINA_DOCKER_STORAGE}/SHA256SUMS"
mv -- "${staging_dir}/manifest.txt" "${ALINA_DOCKER_STORAGE}/manifest.txt"

mapfile -t expired_backups < <(
    find "${ALINA_DOCKER_STORAGE}/bkp" \
        -mindepth 1 \
        -maxdepth 1 \
        -type d \
        -printf '%f\n' \
        | sort -r \
        | tail -n "+$((ALINA_DOCKER_BACKUP_KEEP + 1))"
)

for expired_backup in "${expired_backups[@]}"; do
    if [[ ! "${expired_backup}" =~ ^[0-9]{4}\.[0-9]{2}\.[0-9]{2}\.[0-9]{2}\.[0-9]{2}\.[0-9]{2}(\.[0-9]+)?$ ]]; then
        printf 'Refusing to remove unexpected backup directory: %s\n' \
            "${expired_backup}" >&2
        exit 1
    fi
    printf 'Removing expired backup set: %s\n' "${expired_backup}"
    rm -rf -- "${ALINA_DOCKER_STORAGE}/bkp/${expired_backup}"
done

printf 'Exported %s Docker images to %s\n' \
    "${#ALINA_DOCKER_IMAGES[@]}" \
    "${ALINA_DOCKER_STORAGE}"
