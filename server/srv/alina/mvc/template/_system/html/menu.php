<?php

use alina\mvc\Model\CurrentUser;
use alina\Utils\Html;

$cu = CurrentUser::obj();
$ua = $cu->attributes();
?>
<nav data-bs-theme="dark" class="navbar navbar-expand-lg px-3 bg-black">
    <a class="navbar-brand" href="/"><?= AlinaCfg('frontend/ALINA_FE_TITLE'); ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <ul class="navbar-nav w-100">
            <li class="nav-item dropdown ms-auto">
                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown"
                   aria-haspopup="true" aria-expanded="false">
                    <?= $cu->name() ?>
                </a>
                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                    <?php if (! $cu->isLoggedIn()): ?><a class="dropdown-item" href="<?= Html::aRef(AlinaFePath('register')) ?>"><?= ___("Register") ?></a> <?php endif; ?>
                    <?php if (! $cu->isLoggedIn()): ?><a class="dropdown-item" href="<?= Html::aRef(AlinaFePath('login')) ?>"><?= ___("LogIn") ?></a><?php endif; ?>
                    <?php if ($cu->isLoggedIn()): ?><a class="dropdown-item" href="<?= Html::aRef(AlinaFePath('profile')) ?>"><?= ___("Profile") ?></a><?php endif; ?>
                    <?php if ($cu->isLoggedIn()): ?><a class="dropdown-item" href="<?= Html::aRef(AlinaFePath('changePassword')) ?>"><?= ___("Change Password") ?></a><?php endif; ?>
                    <?php if (! $cu->isLoggedIn()): ?><a class="dropdown-item" href="<?= Html::aRef(AlinaFePath('resetPasswordRequest')) ?>"><?= ___("Reset Password Request") ?></a><?php endif; ?>
                    <div class="dropdown-divider"></div>
                    <?php if ($cu->isLoggedIn()): ?><a class="dropdown-item" href="<?= Html::aRef(AlinaFePath('logout')) ?>"><?= ___("Exit") ?></a><?php endif; ?>
                </div>
            </li>
        </ul>
    </div>
</nav>
