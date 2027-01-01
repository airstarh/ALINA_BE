<?php

namespace alina\mvc\Model;

use alina\AppCookie;
use alina\Message;
use alina\traits\Singleton;
use alina\Utils\Obj;
use alina\Utils\Request;

final class CurrentUser
{
    ##################################################
    #region SingleTon
    use Singleton;

    public const KEY_USER_ID    = 'uid';
    public const KEY_USER_TOKEN = 'token';
    protected user        $mUser;
    protected login       $mLogin;
    protected string      $device_ip;
    protected string      $device_browser_enc;
    ##################################################
    protected static bool $state_AUTHORIZATION_PASSED  = false;
    protected static bool $state_AUTHORIZATION_SUCCESS = false;
    ##################################################
    private $msg = [];

    protected function __construct()
    {
        $this->reset();
        $this->authorize();

        if (static::$state_AUTHORIZATION_SUCCESS) {
            $this->upsertLogin($this->mUser->id);
        }
    }
    #endregion SingleTon
    ##################################################
    #region LogIn

    /**
     * Is Logged In?
     * Grant or Deny access.
     */
    protected function authorize()
    {
        if (static::$state_AUTHORIZATION_PASSED) {
            return static::$state_AUTHORIZATION_SUCCESS;
        }
        $isAuthenticated = $this->discoverLogin();

        if ($isAuthenticated) {
            static::$state_AUTHORIZATION_SUCCESS = true;
        }
        static::$state_AUTHORIZATION_PASSED = true;

        return static::$state_AUTHORIZATION_SUCCESS;
    }

    public function LogInByPass($mail, $password)
    {
        if ($this->discoverLogin()) {
            $this->msg[] = 'You are already Logged-in';

            return false;
        }

        $password = $this->mUser::encrypt($password);

        $conditions = [
            'mail'     => $mail,
            'password' => $password,
        ];

        if ($this->loginProcess($conditions)) {
            return $this->authorize();
        }

        return false;
    }

    protected function loginProcess($conditions)
    {
        $this->reset();
        $this->mUser->getOneWithReferences($conditions);

        if ($this->mUser->id) {
            // Backfill must run AFTER upsertLogin: user updateById fires
            // hookRightAfterSave -> AlinaAccessIfAdmin -> authorize(); called
            // before the login row exists, it would finalize the authorization
            // state as failed and break the login.
            $this->upsertLogin($this->mUser->id);
            $this->backfillFirstnameFromMail();

            return true;
        }

        # validate
        if (empty($this->mUser->id)) {
            $this->msg[] = 'Incorrect credentials';
        }

        return false;
    }

    /**
     * Just check if Request contains Auth Data.
     * No database data is changed here.
     */
    protected function discoverLogin()
    {
        $userId   = $this->discoverUserId();
        $oldToken = $this->discoverToken();
        #####
        $this->mLogin->getOne([
            ['user_id', '=', $userId],
            ['token', '=', $oldToken],
            ['expires_at', '>', ALINA_TIME],
        ]);

        if ($this->mLogin->id) {
            $uId = $this->mUser->alias;
            $uPk = $this->mUser->pkName;
            $this->mUser->getOneWithReferences([
                "{$uId}.{$uPk}" => $userId,
            ]);

            if ($this->mUser->id) {
                return true;
            }
        }

        return false;
    }

    protected function discoverUserId()
    {
        $id = null;

        if (empty($id)) {
            $id = $this->mUser->id;
        }

        if (empty($id)) {
            $id = AppCookie::get(static::KEY_USER_ID);
        }

        if (empty($id)) {
            $id = Request::obj()->tryHeader(static::KEY_USER_ID);
        }

        if (! is_numeric($id)) {
            $id = null;
        }

        return $id;
    }

    protected function discoverToken()
    {
        $token = null;

        if (empty($token)) {
            $token = $this->mLogin->attributes->token;
        }

        if (empty($token)) {
            $token = AppCookie::get(static::KEY_USER_TOKEN);
        }

        if (empty($token)) {
            $token = Request::obj()->tryHeader(static::KEY_USER_TOKEN);
        }

        if (strlen((string) $token) < 10) {
            $token = null;
        }

        return $token;
    }

    protected function upsertLogin($uid)
    {
        $data = $this->buildLoginData($uid);
        $this->mLogin->upsertByUniqueFields($data, [['user_id', 'browser_enc']]);
        $this->setTokenOnClient($this->mUser->id, $this->mLogin->attributes->token);
    }

    protected function setTokenOnClient($uid, $token)
    {
        #####
        AppCookie::set(static::KEY_USER_TOKEN, $token);
        AppCookie::set(static::KEY_USER_ID, $uid);
        #####
        // session::set(static::KEY_USER_TOKEN, $token);
        // session::set(static::KEY_USER_ID, $uid);
        #####
        header(implode(': ', [
            static::KEY_USER_TOKEN,
            $token,
        ]));
        header(implode(': ', [
            static::KEY_USER_ID,
            $uid,
        ]));

        return true;
    }

    #endregion LogIn
    ##################################################
    #region LogOut
    public function LogOut()
    {
        if ($this->isLoggedIn()) {
            return $this->forgetAuthInfo();
        }

        return false;
    }

    protected function forgetAuthInfo()
    {
        #####
        $this->mLogin->deleteById($this->mLogin->id);
        #####
        AppCookie::delete(static::KEY_USER_TOKEN);
        AppCookie::delete(static::KEY_USER_ID);
        #####
        header_remove(static::KEY_USER_ID);
        header_remove(static::KEY_USER_TOKEN);
        #####
        $this->resetDiscoveredData();
        $this->resetStates();

        #####
        return true;
    }

    #endregion LogOut
    ##################################################
    #region Register
    public function Register($vd)
    {
        _baseAlinaEloquentTransaction::begin();
        $this->resetMsg();
        $u               = $this->mUser;
        $vd->created_at  = ALINA_TIME;
        $vd->is_verified = 0;
        $vd->is_deleted  = 0;

        if (empty($vd->firstname ?? null)) {
            $vd->firstname = $this->firstnameFromMail(mb_strtolower(trim($vd->mail)));
        }

        $u->insert($vd);

        if (isset($u->id)) {
            $id        = (new rbac_role())->getOne([['name','=', 'registered']])->id;
            $mUserRole = new rbac_user_role();
            $mUserRole->insert([
                'user_id' => $u->id,
                'role_id' => $id,
            ]);

            if (isset($mUserRole->id)) {
                $this->msg[] = 'Registration has passed successfully!';
            }
        }
        _baseAlinaEloquentTransaction::commit();

        return $this;
    }

    #endregion Register
    ##################################################
    #region RESET
    protected function reset()
    {
        $this->device_ip          = Request::obj()->IP;
        $this->device_browser_enc = Request::obj()->BROWSER_enc;
        $this->resetDiscoveredData();
        $this->resetStates();
        $this->resetMsg();

        return $this;
    }

    public function resetDiscoveredData()
    {
        $this->mUser  = new user();
        $this->mLogin = new login();

        return $this;
    }

    protected function resetStates()
    {
        static::$state_AUTHORIZATION_PASSED  = false;
        static::$state_AUTHORIZATION_SUCCESS = false;

        return $this;
    }

    protected function resetMsg()
    {
        $this->msg = [];

        return $this;
    }

    #endregion RESET
    ##################################################
    #region States
    public static function id()
    {
        return static::obj()->mUser->id;
    }

    public function language()
    {
        return $this->attributes()->language ?? null;
    }

    public function attributes()
    {
        $res        = Obj::deepClone($this->mUser->attributes);
        $res->token = $this->mLogin->attributes->token;
        unset($res->password);

        return $res;
    }

    public function name()
    {
        $res = $this->mUser->attributes->mail ?? '';

        if (empty($res)) {
            $res = ___('Sign In');
        }

        return $res;
    }

    public function hasRole($role)
    {
        if ($this->isLoggedIn()) {
            return $this->mUser->hasRole($role);
        }

        return false;
    }

    public function hasPerm($perm)
    {
        if ($this->isLoggedIn()) {
            return $this->mUser->hasPerm($perm);
        }

        return false;
    }

    public function isLoggedIn()
    {
        $res = $this->authorize();

        return $res;
    }

    public function isAdmin()
    {
        if ($this->isLoggedIn()) {
            return $this->hasRole('ADMIN');
        }

        return false;
    }

    public function isModerator()
    {
        if ($this->isLoggedIn()) {
            return $this->hasRole('MODERATOR');
        }

        return false;
    }

    public function isPriveleged()
    {
        if ($this->isLoggedIn()) {
            return $this->hasRole('PRIVILEGED');
        }

        return false;
    }

    public function isAdminOrModerator()
    {
        return $this->isAdmin() || $this->isModerator();
    }

    #endregion States
    ##################################################
    #region Utils

    protected function buildToken()
    {
        //return $this->LOGIN->attributes->token;
        if (
            //Request::obj()->AJAX
            //&&
            ! empty($this->mLogin->attributes->token)
        ) {
            return $this->mLogin->attributes->token;
        }
        $u           = $this->mUser;
        $ua          = $u->attributes;
        $tokenSource = [
            $ua->id,
            $ua->mail,
            $ua->password,
            ALINA_TIME,
        ];

        $token = md5(implode('', $tokenSource));

        return $token;
    }

    protected function buildLoginData($uid)
    {
        $newToken = $this->buildToken();
        $data     = [
            'user_id'     => $uid,
            'token'       => $newToken,
            'ip'          => $this->device_ip,
            'browser_enc' => $this->device_browser_enc,
            'expires_at'  => ALINA_AUTH_EXPIRES,
            'lastentered' => ALINA_TIME,
        ];

        return $data;
    }

    protected function firstnameFromMail($mail)
    {
        return trim((string) explode('@', trim((string) $mail))[0]);
    }

    protected function backfillFirstnameFromMail()
    {
        if (
            ! empty($this->mUser->attributes->firstname ?? null)
            || ! empty($this->mUser->attributes->lastname ?? null)
        ) {
            return;
        }

        $firstname = $this->firstnameFromMail($this->mUser->attributes->mail ?? '');

        if ($firstname === '') {
            return;
        }

        $this->mUser->updateById([
            'id'        => $this->mUser->id,
            'firstname' => $firstname,
        ]);
    }

    public function messages()
    {
        foreach ($this->msg as $i => $v) {
            Message::setInfo($v);
        }
    }
    #endregion Utils
    ##################################################
}
