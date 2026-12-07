# ALINA architecture

[Disclaimer: on the moment of creation this document.]

Project consists of several folders.

## ALIN_BE (back-end core)
    - Docker (Conductor of all things described below)
        - Core
            - Nginx
            - MySQL
            - PHP (fpm for web API)
            - PHP (web-socket for text chat)
            - PHP (web-socket FFMPEG video files upload and compression)
        - optional Video Chat WebRTC
            - signal (Node.js web-socket/long-poll server)
        - optional IP Cameras:
            - PHP (web-socket)
            - go2rtc (stream)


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
