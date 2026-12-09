# ALINA architecture

[Disclaimer: on the moment of creation this document.]

Current version is presented as Monolith since is managed by only one developer, but on demand could be split in Microservices, which is reflected below.

## ALIN_BE (back-end core)

    - Docker compose files (Conductor of all things described below)
        - Core
            - dc.core.part_000.yml
            - dc.core.part_001.yml

        - Video Chat microservice (optional)
            - dc.mcs.videochatrooms.yml

        - IP Cameras microservice (optional, used in homelab)
            - dc.mcs.ipcameras.yml

        - Environment correction. Required only 1 of. Depends on prod/dev/...
            - dc.env.dev.yml
            - dc.env.prod.yml

        - Folders
            - server - prod execution core. All thhings are built here.
            - admin - bash scripts for system administration: builds, code-fixers, deployments, etc.
            - database - MySQL files.
            - server_specific - a layer for ./server for extensions and overides.
            - Dockerfile.d - Docerfiles storage.
            - _GITOUT - place that stores secrets, documentations, tests. It is left beyond the main repository for security and design reasons.

## ALIN_FE (Core Frontend)
    - built into: *ALINA_BE/server/ver/www/[A_PROJECT_NAME]/apps/vue*.
    - based on Vue.js 3.
    - Stored in separate repository [XXX LINK XXX].

## ALINA_V (Video Chat Font and Back ends)
    - Video Stream is based on WebRTC
    - Vue.js 3 Frontend.
    - Node.js back-end.
    - Nowhere publicsed. Contact to me in order to descuss service. vsevolod.azovsky@gmail.com
    - [XXX DEMO XXX]

    - **ALINA_V/010.d**
        - built into: ALINA_BE/server/ver/www/[A_PROJECT_NAME]/apps/vue3video
        - Vue 3 UI/UX frontend of video chat

    - *ALINA_V/020.d*
        - Node.js signalling web-socket/long-poll server for video chat.
