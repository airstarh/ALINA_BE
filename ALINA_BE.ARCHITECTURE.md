# ALINA architecture

[Disclaimer: on the moment of creation this document.]

Project consists of several folders.

## ALIN_BE (back-end core)
    - Docker (Conductor of all things described below)
        - Core
            - dc.core.part_000.yml
            - dc.core.part_001.yml
        - Video Chat (optional)
            - dc.mcs.videochatrooms.yml
        - IP Cameras service (optional, used in homelab)
            - dc.mcs.ipcameras.yml
        - Environment correction. Required only 1 of. Depends on prod/dev/...
            - dc.env.dev.yml
            - dc.env.prod.yml


## ALIN_FE (frontend core)

Vue 3 frontend core.

Stored in separate repository.

It is built into
```
ALINA_BE/server/ver/www/A_PROJECT_NAME/apps/vue
```

## ALINA_V (video-chat webRTC based chat)

### ALINA_V/010.d

Vue 3 UI/UX frontend of video chat

It is built into
```
ALINA_BE/server/ver/www/A_PROJECT_NAME/apps/vue3video
```

### ALINA_V/020.d

Node.js signalling web-socket/long-poll server for video chat.
