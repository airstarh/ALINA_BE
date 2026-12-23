# ALINA architecture

> This document describes the current repository layout and deployment model.

ALINA is currently deployed as a modular monolith. This keeps development and
operations manageable for a single developer while allowing optional services
to be enabled independently and extracted into separate deployments if needed.

## ALINA_BE: backend and deployment core

`ALINA_BE`  
    contains the PHP backend, runtime configuration, persistent data
    layout, and Docker Compose definitions that assemble the application.

### Docker Compose layout

The deployment is composed from multiple files:

- `dc.core.part_000.yml` defines the shared network, Nginx, and MySQL services.
- `dc.core.part_001.yml` defines the PHP-FPM application service and the PHP
  chat and upload workers.
- `dc.mcs.videochatrooms.yml` optionally adds the Node.js video signalling
  service from the adjacent `ALINA_V/020.d` repository directory.
- `dc.mcs.ipcameras.yml` optionally adds the homelab IP-camera services,
  including the PHP camera service and go2rtc.
- Exactly one environment overlay completes the configuration:
  - `dc.env.dev.yml` exposes development ports, enables Xdebug, mounts backend
    tests, and adds PHP CS Fixer.
  - `dc.env.prod.yml` configures production mode, public HTTP/HTTPS ports, and
    Certbot.

The scripts under `admin/` select and combine these files for each environment.

### Repository layout

- `server/`  
    contains the runtime tree: application source, consumer-specific
    code, web roots, service configuration, logs, and temporary data.
- `admin/`  
    contains profile-aware Bash tooling for development, validation,
    deployment, maintenance, and system administration.
- `database/`  
    contains persistent MySQL data and temporary database storage.
- `server_specific/`  
    contains configuration layered onto service images, such
    as PHP and PHP-FPM configuration.
- `Dockerfile.d/`  
    contains Docker build contexts and Dockerfiles.
- `_GITOUT/`  
    contains local environment data and development-only material that
    must not enter the production or remote repository. This includes secrets in
  `_GITOUT/env/`  
    and documentation and tests in `_GITOUT/_DEVONLY/`.

## ALINA_FE: core frontend

`ALINA_FE` is a separate repository containing the Vue 3 single-page
application. Its build output is placed in:

```text
ALINA_BE/server/var/www/<project>/apps/vue/
```

Repository: <https://github.com/airstarh/ALINA_FE>

## ALINA_V: video chat frontend and backend

`ALINA_V` is a separate, non-public codebase for ALINA's WebRTC video-chat
functionality. It has two main parts:

- `ALINA_V/010.d` is the Vue 3 video-chat frontend. Its build output is placed
  in `ALINA_BE/server/var/www/<project>/apps/vue3video/`.
- `ALINA_V/020.d` is the Node.js signalling server used by
  `dc.mcs.videochatrooms.yml`. It supports WebSocket and long-poll signalling.

For access to the video-chat code or a demonstration, contact
<vsevolod.azovsky@gmail.com>.

## ALINA_STORAGE - backups and data related to install, build and maintain needs

//ToDO: ...

## ALINA code contracts:

    ./ALINA.CODE_CONTRACT.md

## ALINA DevOps. Build, Deploy, Administration

    ./ALINA.DevOps.md
