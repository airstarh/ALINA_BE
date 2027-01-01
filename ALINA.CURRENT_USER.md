# ALINA Current User

ALINA_BE:
    server/srv/alina/mvc/Model/CurrentUser.php
ALINA_FE:
    src/services/CurrentUser.js

## Schemas

    user (DB columns, from information_schema):
        id                                          pk
        mail                                        unique, trim + mb_strtolower, FILTER_VALIDATE_EMAIL
        password                                    md5(user::encrypt), min 8 chars
        firstname, lastname
        emblem                                      upload path
        birth                                       unix ts
        language                                    default 'ru_RU'
        timezone                                    ref -> timezone (one)
        is_verified, banned_till, created_at, is_deleted
        fingerprint
        about_myself                                html textarea
        reset_code, reset_required
        refs: rbac_user_role -> rbac_role (manyThrough);
              _rbac_permission via rbac_user_role -> rbac_role_permission -> rbac_permission

    login (unique key [user_id, browser_enc] - one row per user per device):
        id, user_id, token, ip, browser_enc, lastentered, expires_at

    rbac_user_role: id, user_id, role_id
    rbac_role:      id, name, description, active

## Not-logged-in user's fields and logic

    FE  src/services/CurrentUser.js - reactive singleton, persisted in localStorage "CurrentUser"
        attributes mirror user table + token; FE-only placeholders (not DB columns):
            id: 0 (0 = guest), guestId, count_notifications: 0,
            last_time, last_browser_enc, last_ip, fingerprint
        guestId: localStorage "alina.chat.guestId", crypto.randomUUID()
                 (manual uuid-v4 fallback), GuestIdentity.js
        guest name: never stored - derived on demand, deterministic:
            "Guest <first 8 hex of uuid>"
            (FE: chatProtocol.js displayName; BE: ChatServer from participantId guest:<uuid>)
            custom nickname (max 25 chars) in localStorage "alina.chat.guestNickname"
            -> displayed as "Nickname (Guest xxxxxxxx)"
        guest scope: chat/FE concept only; BE HTTP CurrentUser has no guest notion
            (no DB row, no cookie; uuid travels only inside chat WS payloads);
            logged in -> applyAttributes deletes guestId;
            localStorage blocked/cleared -> in-memory or fresh id -> name changes
        isLoggedIn()    -> non-empty attributes.id
        hasRole/hasPerm/isAdmin/isModerator/isPrivileged/owns(...) -> false for guest
        name()          -> "Sign-in" (chain: "first last" | first | last | mail-prefix | "User ID: N")

    BE  CurrentUser::obj() constructed on every request (App.php), singleton per process
        discoverLogin() fails -> empty mUser (user) / mLogin (login)
        name() -> 'Sign In'

## Registration flow

    FE  views/auth/register.vue
        POST /auth/register {form_id: 'actionRegister', mail, password, confirm_password}
    BE  Auth::actionRegister (rejects non-AJAX; passwords must match)
        CurrentUser::Register($vd), transaction:
            user.insert    : created_at = ALINA_TIME, is_verified = 0, is_deleted = 0
            rbac_user_role : role 'registered'
        -> 303 /auth/login

## Log-in flow [Browser/Server machinery]

    FE  views/auth/login.vue
        POST /auth/login {form_id: 'login', mail, password}
        on success -> router.replace /auth/profile

    BE  Auth::actionLogin (AlinaRejectIfNotAjax)
        LogInByPass: password = md5(password)
            user.getOneWithReferences({mail, password})
        upsertLogin (runs on every authorized request, token re-issued each time):
            login.upsertByUniqueFields([user_id, browser_enc]):
                token       = md5(id + mail + password + ALINA_TIME)
                ip, browser_enc (from Request)
                lastentered = ALINA_TIME
                expires_at  = ALINA_AUTH_EXPIRES (now + 48h)
        setTokenOnClient:
            cookies  uid = <user.id>, token = <token>
            headers  "uid: <user.id>", "token: <token>"
        every standardRestApiResponse (View/json.php) embeds:
            CurrentUser = user.attributes (password unset) + token
        on fail: watch_login.upsertByUniqueFields({mail, ip, browser_enc})
                 + Watcher::mVisitAddBanPoints(2)

    FE  AjaxAlina.js, on every response:
        CU.applyAttributes(respBody.CurrentUser) -> localStorage
        headers uid/token cached in ConfigApi.AjaxAlina.options.headers
        and sent with every next request
    BE  discoverUserId / discoverToken: cookie -> header, then
        login.getOne({user_id, token, expires_at > ALINA_TIME}) + user.getOneWithReferences

## Log-out flow

    FE  views/auth/logout.vue
        POST /auth/logout (auto on created) -> router.replace feed
    BE  CurrentUser::LogOut -> forgetAuthInfo:
        login.deleteById (row of this device)
        cookies uid/token deleted; response headers uid/token removed
        fresh empty user/login, authorization states reset
        next JSON carries guest CurrentUser (id = 0) -> FE overwrites localStorage

## Reset Password request & Reset password with code flow

    request
        FE  views/auth/resetPasswordRequest.vue
            POST /auth/reset_password_request {form_id: 'actionResetPasswordRequest', mail}
        BE  user by mail found:
                reset_code     = ALINA_TIME (unix ts acts as the code)
                reset_required = 1
                Mailer::sendVerificationCode(mail, code)
            -> 303 /auth/reset_password_with_code?mail=...

    with code
        FE  views/auth/resetPasswordWithCode.vue
            POST /auth/reset_password_with_code
                 {mail, reset_code, password, confirm_password}
        BE  requires reset_required = 1, reset_code match, passwords match:
                password = md5, reset_code = NULL, reset_required = 0
            -> 307 /auth/login

    adjacent, logged-in change:
        POST /auth/changePassword {password, confirm_password}
        -> user.updateById(CurrentUser::id) -> 303 /auth/profile
