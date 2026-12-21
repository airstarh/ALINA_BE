<?php

use alina\mvc\Model\CurrentUser;

$cu = CurrentUser::obj();
$ua = $cu->attributes();
?>

    <nav data-bs-theme="dark" class="navbar navbar-expand-lg px-3 bg-dark">
        <a class="navbar-brand" href="/"><?= AlinaCfg('frontend/ALINA_FE_TITLE'); ?></a>
    </nav>
