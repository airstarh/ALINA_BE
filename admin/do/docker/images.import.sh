#!/bin/bash

set -euo pipefail

# shellcheck source=admin/do/docker/images.common.sh
source "${ALINA_ADMIN}/do/docker/images.common.sh"

[[ -f "${ALINA_DOCKER_STORAGE}/SHA256SUMS" ]] || {
    printf 'Missing checksum file: %s/SHA256SUMS\n' "${ALINA_DOCKER_STORAGE}" >&2
    exit 1
}
[[ -f "${ALINA_DOCKER_STORAGE}/manifest.txt" ]] || {
    printf 'Missing manifest: %s/manifest.txt\n' "${ALINA_DOCKER_STORAGE}" >&2
    exit 1
}

(
    cd "${ALINA_DOCKER_STORAGE}"
    sha256sum --check SHA256SUMS
)

host_platform="$(docker info --format '{{.OSType}}/{{.Architecture}}')"
case "${host_platform}" in
    linux/x86_64) host_platform="linux/amd64" ;;
    linux/aarch64) host_platform="linux/arm64" ;;
esac

for image in "${ALINA_DOCKER_IMAGES[@]}"; do
    archive_name="$(alina_docker_archive_name "${image}")"
    archive_path="${ALINA_DOCKER_STORAGE}/${archive_name}"
    manifest_line="$(awk -F '|' -v image="${image}" '$1 == image { print; exit }' \
        "${ALINA_DOCKER_STORAGE}/manifest.txt")"

    [[ -n "${manifest_line}" ]] || {
        printf 'Image is missing from manifest: %s\n' "${image}" >&2
        exit 1
    }
    [[ -f "${archive_path}" ]] || {
        printf 'Image archive is missing: %s\n' "${archive_path}" >&2
        exit 1
    }

    manifest_platform="$(cut -d '|' -f 3 <<<"${manifest_line}")"
    manifest_archive="$(cut -d '|' -f 4 <<<"${manifest_line}")"
    [[ "${manifest_archive}" == "${archive_name}" ]] || {
        printf 'Unexpected archive for %s: %s\n' "${image}" "${manifest_archive}" >&2
        exit 1
    }
    [[ "${manifest_platform}" == "${host_platform}" ]] || {
        printf 'Platform mismatch for %s: archive=%s host=%s\n' \
            "${image}" "${manifest_platform}" "${host_platform}" >&2
        exit 1
    }

    printf 'Importing %s\n' "${image}"
    gzip -dc "${archive_path}" | docker image load
    alina_docker_require_image "${image}"

    loaded_metadata="$(docker image inspect \
        --format '{{.Id}}|{{.Os}}/{{.Architecture}}' \
        "${image}")"
    loaded_image_id="$(cut -d '|' -f 1 <<<"${loaded_metadata}")"
    loaded_platform="$(cut -d '|' -f 2 <<<"${loaded_metadata}")"
    source_image_id="$(cut -d '|' -f 2 <<<"${manifest_line}")"

    [[ "${loaded_platform}" == "${manifest_platform}" ]] || {
        printf 'Loaded image has unexpected platform: %s loaded=%s expected=%s\n' \
            "${image}" "${loaded_platform}" "${manifest_platform}" >&2
        exit 1
    }

    if [[ "${loaded_image_id}" != "${source_image_id}" ]]; then
        printf 'Note: %s has source OCI ID %s and local Docker ID %s\n' \
            "${image}" "${source_image_id}" "${loaded_image_id}"
    fi
done

printf 'Imported and verified %s Docker images\n' "${#ALINA_DOCKER_IMAGES[@]}"
