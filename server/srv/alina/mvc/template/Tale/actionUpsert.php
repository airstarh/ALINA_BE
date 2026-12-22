<?php

use alina\Utils\DateTime;

/** @var stdClass $data */
$taleUrl    = AlinaFePath('taleUpsert') . '/' . $data->id;
$profileUrl = AlinaFePath('profile') . '/' . $data->owner_id;
?>
<div class="container p-0 mt-5 alina-tale-wrapper">
    <div class="row g-0 alina-tale-id-<?= $data->id ?> divine-shadow">
        <div class="col-12">
            <?php if ($data->is_header_hidden != 1) { ?>
                <div class="position-relative">
                    <h1
                        class="notranslate m-0 p-2 text-start rounded-bottom alina-tale-header<?= ! empty($data->is_adult_denied) ? ' bg-danger' : '' ?>"
                        lang="<?= htmlspecialchars($data->lang ?? '') ?>"
                    >
                        <span class="aInput notranslate d-block">
                            <a href="<?= $taleUrl ?>"><?= htmlspecialchars($data->header ?: '¯_(ツ)_/¯') ?></a>
                        </span>
                    </h1>
                    <?php if ($data->is_date_hidden != 1) { ?>
                        <div class="notranslate alina-tale-date">
                            <a
                                href="<?= $taleUrl ?>"
                                class="btn-sm text-start mb-1 corporate-bg-gradient no-decoration alina-tale-date-link"
                            ><?= DateTime::toHumanDateTime($data->publish_at) ?></a>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>

            <div class="row g-0 align-items-center justify-content-between my-3">
                <div class="col">
                    <?php if ($data->is_avatar_hidden != 1) {
                        $firstName = $data->owner_firstname ?: 'ツ';
                        $lastName  = $data->owner_lastname ?: ($data->owner_firstname ? '' : (string) $data->owner_id);
                        ?>
                        <div class="UserAvatar">
                            <div class="row g-0 align-items-center">
                                <div class="col">
                                    <span class="text-start text-nowrap p-2 alina-user-avatar-wrapper">
                                        <span>&nbsp;</span><a href="<?= $profileUrl ?>">
                                            <img
                                                src="<?= htmlspecialchars($data->owner_emblem ?: '/noimage.png') ?>"
                                                class="a-circle"
                                                style="width: 7vmax"
                                                alt=""
                                            >
                                        </a><span>&nbsp;</span><a href="<?= $profileUrl ?>" class="text-light alina-user-avatar">
                                            <?= htmlspecialchars($firstName) ?>&nbsp;<?= htmlspecialchars($lastName) ?>
                                        </a>
                                    </span>
                                </div>
                                <div class="col"></div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
                <?php if (AlinaAccessIfAdminOrModeratorOrOwner($data->owner_id)) { ?>
                    <div class="col-2">
                        <div class="row g-0 BtnEditSaveCancelDelete">
                            <a class="col btn btn-a" href="<?= $taleUrl ?>?edit=1"><?= ___('i_edit') ?></a>
                        </div>
                    </div>
                <?php } ?>
            </div>

            <div class="BorgEditor notranslate ps-1 pe-1">
                <div class="ck ck-content">
                    <div><?= $data->body ?></div>
                </div>
            </div>

            <div class="mb-3">&nbsp;</div>
            <?php if (! empty($data->body_free)) { ?>
                <div><?= $data->body_free ?></div>
            <?php } ?>

            <iframe
                class="d-block AlinaIframe AlinaIframe-tale AlinaIframe-tale-<?= $data->id ?>"
                data-tale-body-rendered="<?= $data->id ?>"
                src="<?= $taleUrl ?>"
                width="100%"
                allowfullscreen
                frameborder="0"
                scrolling="no"
            ></iframe>
        </div>
    </div>
</div>
