<?php

namespace alina\mvc\Controller;

use alina\AppExceptionValidation;
use alina\GlobalRequestStorage;
use alina\Message;
use alina\mvc\Model\_baseAlinaEloquentTransaction as Transaction;
use alina\mvc\Model\CurrentUser;
use alina\mvc\Model\file;
use alina\mvc\Model\like;
use alina\mvc\Model\notification;
use alina\mvc\Model\router_alias;
use alina\mvc\Model\tale as taleAlias;
use alina\mvc\Model\user;
use alina\mvc\View\html as htmlAlias;
use alina\Utils\Data;
use alina\Utils\Request;
use alina\Utils\Sys;
use Illuminate\Database\Capsule\Manager as Dal;
use InvalidArgumentException;

class Tale
{
    /**
     * @route /tale/upsert
     * @route /Generic/index/test/path/parameters
     * @param int $id
     * @throws AppExceptionValidation
     */
    public function actionUpsert($id = null)
    {
        $mTale = new taleAlias();
        $vd    = Data::mergeObjects(
            [
            'id'           => $id,
            'form_id'      => __FUNCTION__,
            'header'       => '***',
            'body'         => '',
            'publish_at'   => 0,
            'is_submitted' => 0,
        ],
            Request::obj()->POST
        );
        $dbResult     = (object)[];
        $isPostMethod = Request::obj()->isPostPutDelete($post);

        ##################################################
        $newComment = $isPostMethod && empty($vd->id) && $vd->form_id === 'actionCommentAdd';
        if ($newComment) {
            AlinaRejectIfNotLoggedIn();
            if (empty($vd->answer_to_tale_id)) {
                AlinaReject(null, 400, 'Missing comment parent');
            }
            $vd->owner_id     = CurrentUser::obj()->id();
            $vd->is_submitted = 0;
        }
        elseif (empty($vd->id) || ! is_numeric($vd->id)) {
            AlinaRejectIfNotLoggedIn();
            $vd->id           = null;
            $vd->is_submitted = 0;
            $vd->owner_id     = CurrentUser::obj()->id();
            $mTale->upsertByUniqueFields($vd, [['is_submitted', 'owner_id']]);
            $path = Sys::isAjax() ? AlinaFePath('taleUpsert') : '/tale/upsert';
            Sys::redirect("{$path}/{$mTale->id}", 307);
        }
        else {
            $dbResult = $mTale->getById($vd->id);
            if (empty($mTale->id)) {
                AlinaReject();
            }
        }

        ########################################
        ########################################
        ########################################
        # region POST
        if ($isPostMethod && ! $newComment) {
            AlinaRejectIfNotLoggedIn();
            $vd = Data::mergeObjects(
                $vd,
                $dbResult,
                $post
            );

            AlinaRejectIfNotAdminOrModeratorOrOwner($vd->owner_id);
        }

        if ($isPostMethod) {
            Transaction::begin(__FUNCTION__);
            #####
            #region CHECK iF UPDATE or INSERT
            $isNew     = $vd->is_submitted == 0 || empty($vd->is_submitted);
            $isComment = ! empty($vd->answer_to_tale_id);

            // A comment pin may only be changed through actionStickComment(),
            // where permissions are checked against the root tale owner.
            if ($isComment || ! empty($dbResult->answer_to_tale_id)) {
                $vd->is_sticked = (int)($dbResult->is_sticked ?? 0);
            }

            /**
             * NEW
             */
            if ($isNew) {
                /**
                 * new Comment
                 */
                if ($isComment) {
                    $vd->created_at = ALINA_TIME;
                    $vd->publish_at = ALINA_TIME;
                }
                /**
                 * new Tale
                 */ #
                else {
                    ##################################################
                    #region WATCH quantity
                    $wmp = $this->watchMaxPosts();

                    if ($wmp->isDenied) {
                        AlinaReject(null, 302, "In the  last 24 hours\nPosted: %s\nMax posts allowed: %s.", [(string)$wmp->done, (string) $wmp->max]);
                    }
                    #endregion WATCH quantity
                    ##################################################
                }
                // $vd->created_at = ALINA_TIME;
                // $vd->publish_at = ALINA_TIME;
            }
            /**
             * UPDATE
             */ #
            else {
                /**
                 * UPDATE Comment
                 */
                if ($isComment) {
                }
                /**
                 * UPDATE Tale
                 */ #
                else {
                }
            }
            #endregion CHECK iF UPDATE or INSERT
            #####
            $vd->is_submitted = 1;
            ##################################################
            $dbResult = $newComment ? $mTale->insert($vd) : $mTale->updateById($vd);
            if ($newComment && empty($dbResult->answer_to_tale_id)) {
                Transaction::rollback();
                AlinaReject(null, 400, 'Invalid comment parent');
            }
            ##################################################
            #region Custom route-alias processing
            //ToDo: ROLES!!!
            $mRouterAlias = new router_alias();

            if (! empty($dbResult->router_alias)) {
                $raId   = $dbResult->router_alias_id ?? null;
                $raData = (object)[
                    'id'       => $raId,
                    'alias'    => $dbResult->router_alias,
                    'url'      => "tale/upsert/{$dbResult->id}",
                    'table'    => 'tale',
                    'table_id' => $dbResult->id,
                ];
                $mRouterAlias->upsert($raData);
            }
            else {
                $mRouterAlias->delete(['table' => 'tale', 'table_id' => $dbResult->id]);
            }

            #emdregion Custom route-alias processing
            ##################################################
            #region Notification
            if ($isComment) {
                $allCommenters = (new taleAlias())
                    ->q('commenters')
                    ->where(['root_tale_id' => $dbResult->root_tale_id,])
                    ->orWhere(['answer_to_tale_id' => $dbResult->answer_to_tale_id,])
                    ->orWhere(['root_tale_id' => $dbResult->id,])
                    ->orWhere(['answer_to_tale_id' => $dbResult->id,])
                    ->orWhere(['id' => $dbResult->root_tale_id,])
                    ->distinct()
                    ->pluck('owner_id')
                ;
                $url  = "/tale/upsert/{$dbResult->root_tale_id}?highlight={$dbResult->id}&expand={$dbResult->answer_to_tale_id}";
                $text = "Comment! Tale ID# {$dbResult->root_tale_id}";
                $tag  = "<a href={$url} class='btn btn-primary mb-2'>{$text}</a>";
                $text = "You are commented!";

                foreach ($allCommenters as $humanId) {
                    if ($humanId == CurrentUser::obj()->id()) {
                        continue;
                    }
                    (new notification())->insert((object)[
                        'to_id'        => $humanId,
                        'from_id'      => CurrentUser::obj()->id(),
                        'txt'          => $text,
                        'link'         => $url,
                        'id_root'      => $dbResult->root_tale_id,
                        'id_answer'    => $dbResult->answer_to_tale_id,
                        'id_highlight' => $dbResult->id,
                        'tbl'          => 'tale',
                    ]);
                }
            }
            #endregion Notification
            ##################################################
            Transaction::commit(__FUNCTION__);
        }
        # endregion POST
        ########################################
        ########################################
        ########################################
        $dbResult = $mTale->getOneWithReferences([["{$mTale->alias}.{$mTale->pkName}", $dbResult->id]]);

        ########################################
        if ($dbResult->is_for_registered) {
            if (! CurrentUser::obj()->isLoggedIn()) {
                AlinaResponseSuccess(0);
                AlinaRejectIfNotLoggedIn();
            }
        }
        ########################################
        $vd = Data::mergeObjects($vd, $dbResult);
        GlobalRequestStorage::set('pageTitle', $dbResult->header);
        GlobalRequestStorage::set('pageDescription', mb_substr($dbResult->body_txt, 0, 100));
        GlobalRequestStorage::set('tagRelAlternateUrl', AlinaDefineTagRelAlternateUrl());
        GlobalRequestStorage::set('tagRelCanonicalUrl', AlinaDefineTagRelCanonicalUrl());
        AlinaEcho((new htmlAlias())->page($vd));
    }

    ########################################
    public function actionDelete($id = null)
    {
        $vd = (object)[
            'form_id' => __FUNCTION__,
        ];
        $isPost = Request::obj()->isPostPutDelete($post);

        ##################################################
        if ($isPost && $id && (AlinaAccessIfAdminOrModeratorOrOwner($post->owner_id))) {
            Transaction::begin();
            $vd->notifications = (new notification())
                ->q(-1)
                ->where('tbl', '=', 'tale')
                ->where(static function ($q) use ($id) {
                    /** @var $q BuilderAlias object */
                    $q
                        ->where('id_root', '=', $id)
                        ->orWhere('id_answer', '=', $id)
                        ->orWhere('id_highlight', '=', $id)
                    ;
                })
                ->delete()
            ;
            ###
            $all = (new taleAlias())
                ->q('commenters')
                ->where(['root_tale_id' => $id,])
                ->where(['answer_to_tale_id' => $id,])
                ->orWhere(['id' => $id,])
                ->distinct()
                ->pluck('id')
            ;
            $vd->likes = (new like())
                ->q(-1)
                ->where('ref_table', '=', 'tale')
                ->whereIn('ref_id', $all)
                ->delete()
            ;
            ###
            $vd->files = (new file())->deleteByEntityBulk('tale', $all->toArray());
            ###
            $vd->comments1 = (new taleAlias())->delete(['root_tale_id' => $id,]);
            $vd->comments3 = (new taleAlias())->delete(['answer_to_tale_id' => $id,]);
            $vd->rows      = (new taleAlias())->deleteById($id);
            Transaction::commit();
            Message::setSuccess('Deleted');
        }
        else {
            AlinaResponseSuccess(0);
            Message::setDanger('Failed');
        }
        ########################################
        AlinaEcho((new htmlAlias())->page($vd));

        return $this;
    }

    ########################################
    public static function pinnedCommentRootId(object $comment): int
    {
        $rootTaleId = (int)($comment->root_tale_id ?? 0);

        if (
            ($comment->type ?? null)       !== 'COMMENT'
            || (int)($comment->level ?? 0) !== 1
            || $rootTaleId < 1
            || (int)($comment->answer_to_tale_id ?? 0) !== $rootTaleId
        ) {
            throw new InvalidArgumentException('Only a first-level comment can be pinned.');
        }

        return $rootTaleId;
    }

    /**
     * @route /tale/StickComment/1
     */
    public function actionStickComment($id = null)
    {
        AlinaRejectIfNotLoggedIn();

        if (! Request::obj()->isPostPutDelete($post) || ! is_numeric($id)) {
            AlinaReject(null, 405, 'POST request required.');
        }

        $comment = (new taleAlias())->getById((int)$id);

        try {
            $rootTaleId = static::pinnedCommentRootId($comment);
        }
        catch (InvalidArgumentException $e) {
            AlinaReject(null, 400, $e->getMessage(), translate: false);
        }

        $rootTale = (new taleAlias())->getById($rootTaleId);

        if (empty($rootTale->id) || ($rootTale->type ?? null) !== 'POST') {
            AlinaReject(null, 400, 'Root tale not found.');
        }

        AlinaRejectIfNotAdminOrModeratorOrOwner($rootTale->owner_id);

        $isSticked = empty($post->is_sticked) ? 0 : 1;

        Transaction::begin(__FUNCTION__);

        $pinScope = (new taleAlias())
            ->q(-1)
            ->where('root_tale_id', '=', $rootTaleId)
            ->where('answer_to_tale_id', '=', $rootTaleId)
            ->where('level', '=', 1)
            ->where('type', '=', 'COMMENT');

        if ($isSticked) {
            $commentId = (int)$comment->id;
            $pinScope->update([
                'is_sticked' => Dal::raw("CASE WHEN id = {$commentId} THEN 1 ELSE 0 END"),
            ]);
        }
        else {
            $pinScope
                ->where('id', '=', (int)$comment->id)
                ->update(['is_sticked' => 0]);
        }

        Transaction::commit(__FUNCTION__);

        $result = (new taleAlias())->getOneWithReferencesById((int)$comment->id);
        AlinaEcho((new htmlAlias())->page($result));
    }

    ########################################
    ########################################
    ########################################
    /**
     * @param int $pageSze
     * @param int $page
     * @param array $answer_to_tale_ids
     * @route /tale/feed
     * @route /tale/feed/5/1/125
     */
    public function actionFeed($pageSze = 5, $page = 1, $answer_to_tale_ids = [])
    {
        $vd = (object)[
            'tale' => [],
        ];
        ########################################
        $conditions[] = ["tale.is_submitted", '=', 1];
        $conditions[] = ["tale.publish_at", '<=', ALINA_TIME];

        if (! CurrentUser::obj()->isLoggedIn()) {
            $conditions[] = ["tale.is_for_registered", '=', 0];
        }

        ####################
        if (empty($answer_to_tale_ids)) {
            ####################
            #region POSTS
            $conditions[] = ["tale.type", '=', 'POST'];
            $sort[]       = ["tale.publish_at", 'DESC'];
            #endregion POSTS
            ####################
        }
        else {
            ####################
            #region COMMENTS
            // Thread style (GET thread=1, replies of one comment): chronological ASC.
            // Level-1 comment lists: feed style, newest first.
            Request::obj()->has('thread', $thread);
            $sort[] = ["tale.id", empty($thread) ? 'DESC' : 'ASC'];
            #endregion COMMENTS
            ####################
        }

        $pinnedComment = null;

        if (! empty($answer_to_tale_ids)) {
            $answerIds = is_array($answer_to_tale_ids) ? $answer_to_tale_ids : [$answer_to_tale_ids];
            $answerIds = array_values(array_unique(array_filter(array_map('intval', $answerIds))));

            if (count($answerIds) === 1) {
                $rootTaleId    = $answerIds[0];
                $pinnedComment = (new taleAlias())->getOneWithReferences(array_merge($conditions, [
                    ['tale.root_tale_id', '=', $rootTaleId],
                    ['tale.answer_to_tale_id', '=', $rootTaleId],
                    ['tale.level', '=', 1],
                    ['tale.type', '=', 'COMMENT'],
                    ['tale.is_sticked', '=', 1],
                ]));

                if (empty($pinnedComment->id)) {
                    $pinnedComment = null;
                }
            }
        }

        $collection = $this->processResponse($conditions, $sort, $pageSze, $page, $answer_to_tale_ids);
        ########################################
        $vd->tale = $collection->toArray();

        ########################################
        if (! empty($answer_to_tale_ids)) {
            GlobalRequestStorage::set('pinned_comment', $pinnedComment);
        }
        GlobalRequestStorage::set('tagRelAlternateUrl', AlinaDefineTagRelAlternateUrl());
        ########################################
        AlinaEcho((new htmlAlias())->page($vd));
    }

    ########################################
    protected function processResponse($conditions = [], $sort = [], $pageSize = 5, $pageCurrentNumber = 1, $answer_to_tale_ids = [], $paginationVersa = false)
    {
        $mTale = new taleAlias();
        $q     = $mTale->getAllWithReferencesPart1($conditions);

        if (! empty($answer_to_tale_ids)) {
            ####################
            #region COMMENTS
            if (! is_array($answer_to_tale_ids)) {
                $answer_to_tale_ids = [$answer_to_tale_ids];
            }
            $q->whereIn('tale.answer_to_tale_id', $answer_to_tale_ids);
            $q->where(static function ($q) {
                $q->where('tale.is_sticked', '=', 0)
                  ->orWhereNull('tale.is_sticked');
            });
            // Thread style keeps 'last'-page default with the remainder-first
            // distribution; feed style uses standard page-1 pagination.
            Request::obj()->has('thread', $thread);
            $paginationVersa = ! empty($thread);

            #####
            if (Request::obj()->has('expand', $expand)) {
                $expand = trim($expand);

                if (! empty($expand) && is_numeric($expand)) {
                    $q->where(static function ($q) use ($expand) {
                        /** @var $q BuilderAlias object */
                        $q->where("tale.id", '=', $expand);
                    });
                }
            }
            #####
            #endregion COMMENTS
            ####################
        }
        else {
            ####################
            #region POSTS
            if (Request::obj()->has('txt', $txt)) {
                $txt = trim($txt);

                if (! empty($txt)) {
                    $q->where(static function ($q) use ($txt) {
                        /** @var $q BuilderAlias object */
                        $q->where("tale.body_txt", 'LIKE', "%{$txt}%")
                          ->orWhere("tale.header", 'LIKE', "%{$txt}%")
                          ->orWhere("owner.firstname", 'LIKE', "%{$txt}%")
                          ->orWhere("owner.lastname", 'LIKE', "%{$txt}%")
                        ;
                    });
                }
            }
            #####
            # TODO: May be for comments too.
            array_unshift($sort, ["tale.is_sticked", 'DESC']);

            #####
            if (Request::obj()->has('owner', $owner)) {
                $owner = trim($owner);

                if (! empty($owner) && is_numeric($owner)) {
                    $q->where(static function ($q) use ($owner) {
                        /** @var $q BuilderAlias object */
                        $q->where("tale.owner_id", '=', $owner);
                    });
                }
            }
            else {
                //$q->where("tale.is_draft", '=', 0);
                $q->where(static function ($q) {
                    /** @var $q BuilderAlias object */
                    $q->orWhere("tale.is_draft", '=', 0)
                      ->orWhere("tale.is_draft", '=', '')
                      ->orWhereNull("tale.is_draft")
                    ;
                });
            }
            #endregion POSTS
            ####################
            ####################
        }
        ####################
        $collection = $mTale->getAllWithReferencesPart2($sort, $pageSize, $pageCurrentNumber, $paginationVersa);

        return $collection;
    }

    ########################################
    public function watchMaxPosts()
    {
        $done      = $this->countTalesPosted();
        $max       = $this->getMaxTale();
        $left      = $max - $done;
        $isDenied  = $max !== -1 && $done >= $max;
        $isAllowed = $max === -1 || $done < $max;

        return (object)[
            'max'       => $max,
            'done'      => $done,
            'left'      => $left,
            'isDenied'  => $isDenied,
            'isAllowed' => $isAllowed,
        ];
    }

    public function getMaxTale($uid = null)
    {
        if (empty($uid)) {
            $CU = CurrentUser::obj();
        }
        else {
            $CU        = new user();
            $CU->id    = $uid;
            $CU->alias = "user_{$uid}";
        }
        $cfg = AlinaCfg('watcher/newTale/max');
        /*[
            'registered' => 3,
            'admin'      => -1,
            'moderator'  => -1,
            'privileged' => 10,
        ];*/
        $max = 0;

        if ($CU->hasRole('admin')) {
            $max = $cfg['admin'];
        }
        elseif ($CU->hasRole('moderator')) {
            $max = $cfg['moderator'];
        }
        elseif ($CU->hasRole('privileged')) {
            $max = $cfg['privileged'];
        }
        elseif ($CU->hasRole('registered')) {
            $max = $cfg['registered'];
        }

        return $max;
    }

    public function countTalesPosted($uid = null)
    {
        #####
        if (empty($uid)) {
            $uid = CurrentUser::obj()->id();
        }
        #####
        $mAmount = new taleAlias();
        $qAmount = $mAmount
            ->q(-1)
            ->where([
                'owner_id'     => $uid,
                'is_submitted' => 1,
                'type'         => 'POST',
                ['created_at', '>=', ALINA_TIME - 60 * 60 * 24],
            ])
            ->count()
        ;

        return $qAmount;
    }

    ########################################
    ########################################
    ########################################
}
