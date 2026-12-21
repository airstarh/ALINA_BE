<?php

/** @var $data stdClass */
$varName = $data->varName;
$config  = $data->config;
?>
// <script>
    <?= $varName ?> =
    <?= json_encode(
        $config,
        JSON_PRETTY_PRINT
        | JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_THROW_ON_ERROR
    ) ?>
    ;
    //
</script>
