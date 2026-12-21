<?php /** @var $data array|object */

use alina\mvc\View\html as htmlAlias;

?>
<div class="row align-items-center h-100">
    <div class="col mx-auto">
        <form enctype="multipart/form-data" action="" method="POST">
            <input type="hidden" name="MAX_FILE_SIZE" value="9999999999"/>
            <input type="hidden" name="form_id" value="actionCommon"/>
            <div class="input-group mb-3">
                <label class="input-group-text" for="inputGroupFile01">Upload</label>
                <input type="file" class="form-control" id="inputGroupFile01" multiple name="<?= ALINA_FILE_UPLOAD_KEY ?>[]">
            </div>


            <?= htmlAlias::elFormStandardButtons() ?>
        </form>
    </div>
</div>


