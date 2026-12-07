# ALINA architecture

[Disclaimer: on the moment of creation this document.]

Project consists of several folders.

## ALIN_BE (back-end core)
    - Docker (Conductor of all things described below)
        -- Nginx
        -- PHP (for web API)
        -- PHP (for web socket of text chat)
        -- MySQL
        -- optional:
        --- PHP (IP Cameras web-socket)
        --- go2rtc (IP Cameras online translation Go-based component)


## ALIN_FE (frontend core)

It is stored in another repository and entirely covers main UI/UX things.

## ALINA_V (video-chat webRTC based chat)

### ALINA_V/010.d (Vue 3 UI/UX frontend of video chat)
### ALINA_V/020.d (node.js signallin web-socket/long-poll server for video chat)
