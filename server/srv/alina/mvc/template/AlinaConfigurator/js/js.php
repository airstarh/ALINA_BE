<?php

/** @var $data stdClass */
$vd = $data;
?>
// <script>
window.ALINA_CONFIGURATOR = {
<?php foreach ($vd as $key => $value): ?>
    <?= $key?>: <?= $value?>,
<?php endforeach; ?>
};
// </script>
