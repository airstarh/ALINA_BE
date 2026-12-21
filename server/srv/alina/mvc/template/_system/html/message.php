<?php

use alina\Message;
use alina\MessageAdmin;

/** @var Message | MessageAdmin $data */
/** @var Message | MessageAdmin $class */

$class = get_class($data);
?>
<div class="<?= $class::$statusClasses[$data->status] ?>" id="message-id-<?= $data->id ?>">
    <?php
    $htmlString = $data->messageRawText();
    if (! $data->translate) {
        $htmlString = htmlspecialchars($htmlString, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    $htmlString = str_replace([PHP_EOL, "\n\r", "\r\n", "\n", "\r"], "</br>", $htmlString);
?>
    <?= $htmlString ?>
</div>
