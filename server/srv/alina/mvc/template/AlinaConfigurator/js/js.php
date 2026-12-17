<?php

/** @var $data stdClass */
$vd = $data;
?>
// <script>
    window.ALINA_CONFIGURATOR =
        <?= json_encode(
            $vd,
            JSON_PRETTY_PRINT
            | JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_THROW_ON_ERROR
        ) ?>
    ;
// </script>
