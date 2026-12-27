<?php

namespace alina\mvc\Model;

class file extends _BaseAlinaModel
{
    public $table        = 'file';
    public $sortDefault  = [['created_at', 'DESC'], ['id', 'DESC']];
    public $addAuditInfo = true;

    public function fields()
    {
        return [
            'id'           => [],
            'entity_id'    => [],
            'entity_table' => [],
            'name_fs'      => [],
            'name_human'   => [],
            'size'         => [],
            'url_path'     => [],
            'dir'          => [],
            'container'    => [
                'default' => 'FILE',
            ],
            'root_id' => [
                'default' => null,
            ],
            'parent_id' => [
                'default' => null,
            ],
            'level' => [
                'default' => 1,
            ],
            'owner_id' => [
                'default' => CurrentUser::obj()->id(),
            ],
            'created_at' => [],
            'order'      => [
                'default' => 0,
            ],
        ];
    }

    #####
    public function uniqueKeys()
    {
        return [
            ['name_fs', 'owner_id', 'entity_id', 'entity_table'],
        ];
    }

    public function upsertIfNotAttached($rawObj)
    {
        // One row per (content, entity), regardless of uploader: the initializer's
        // ownership and physical copy are authoritative.
        if ($existing = $this->getModelByUniqueKeys($rawObj, [['name_fs', 'entity_table', 'entity_id']])) {
            // The uploader's redundant copy is removed from disk only when no other
            // attachment of the uploader still references that content.
            if (
                ! empty($rawObj->dir)
                && $rawObj->dir !== $existing->dir
                && ! empty($rawObj->owner_id)
                && ! $this->hasOwnedLinks($rawObj->name_fs, $rawObj->owner_id)
                && file_exists($rawObj->dir)
                && is_file($rawObj->dir)
            ) {
                unlink($rawObj->dir);
            }

            return $this->attributes;
        }

        $this->upsertByUniqueFields($rawObj);

        return $this->attributes;
    }

    protected function hasOwnedLinks($nameFs, $ownerId): bool
    {
        $links = (new static())->getAll(
            [
                ['name_fs', '=', $nameFs],
                ['owner_id', '=', $ownerId],
            ],
            null,
            1
        );

        return count($links) > 0;
    }

    public function hookRightBeforeSave(&$dataArray)
    {
        $size = array_key_exists('size', $dataArray)
            ? $dataArray['size']
            : ($this->attributes->size ?? null);

        if ($size !== null && $size !== '') {
            return;
        }

        $path = $dataArray['dir'] ?? ($this->attributes->dir ?? null);

        if (! is_string($path) || ! is_file($path) || ! is_readable($path)) {
            return;
        }

        clearstatcache(true, $path);
        $size = filesize($path);

        if ($size !== false) {
            $dataArray['size'] = $size;
        }
    }

    #####
    public function delete(array $conditions)
    {
        $this->mode = self::MODE_DELETE;

        $list = $this
            ->q()
            ->where($conditions)
            ->get()
        ;

        foreach ($list as $f) {
            $path = $f->dir;

            if (file_exists($path)) {
                if (is_file($path)) {
                    unlink($path);
                }
            }

            (new static())->q()->where([['id', '=', $f->id]])->delete();
            $this->state_AFFECTED_ROWS++;
        }

        $this->resetFlags();

        return $this->state_AFFECTED_ROWS;
    }

    public function deleteOneAndUnlinkIfNoOtherLinks($id)
    {
        $this->getById($id);

        if (! AlinaAccessIfAdminOrModeratorOrOwner($this->attributes->owner_id)) {
            return 0;
        }

        $list = (new static())->getAll(
            [
                ['name_fs', '=', $this->attributes->name_fs],
                ['owner_id', '=', $this->attributes->owner_id],
            ],
            null,
            2
        );

        $countLinksToThisFile = count($list);

        $path = $this->attributes->dir;

        if ($countLinksToThisFile === 1) {
            if (file_exists($path)) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }

        (new static())->q()->where([['id','=', $id]])->delete();
        $this->state_AFFECTED_ROWS++;

        return true;
    }
}
