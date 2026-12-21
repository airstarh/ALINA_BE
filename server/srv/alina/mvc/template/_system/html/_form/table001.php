<?php /** @var $data stdClass */ ?>
<?php
$arr     = $data->arr;
$counter = 1;
/*
 * Example:
 * $arr = [
    'rowHeader' => [
        'colHeader' => 'Their Value',
    ],
];*/
?>
<div class="table-responsive">
    <table class="table table-striped table-hover table-dark">
        <tbody>
        <?php foreach ($arr as $rowHeader => $colInfo) { ?>
            <tr>
                <td><?= $counter ?></td>
                <?php foreach ($colInfo as $colHeader => $v) { ?>
                    <td>
                        <?= $v ?>
                    </td>
                <?php } ?>
            </tr>
            <?php $counter++ ?>
        <?php } ?>
        </tbody>
    </table>

</div>
