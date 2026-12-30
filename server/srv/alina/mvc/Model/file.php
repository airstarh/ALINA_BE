<?php

namespace alina\mvc\Model;

use alina\Utils\FS;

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
            // name_human follows the newest upload: AAA -> BBB, but only when the
            // new name is safe to keep as a raw file system name.
            if (
                ! empty($rawObj->name_human)
                && FS::isFileNameSafe($rawObj->name_human)
                && $rawObj->name_human !== ($existing->name_human ?? null)
            ) {
                $existing->name_human  = $rawObj->name_human;
                $this->attributes->name_human = $rawObj->name_human;
                $this->updateNameHuman($existing->{$this->pkName}, $rawObj->name_human);
            }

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

    protected function updateNameHuman($id, $nameHuman): void
    {
        (new static())
            ->q()
            ->where([$this->pkName => $id])
            ->update(['name_human' => $nameHuman]);
    }

    /**
     * The uploader's own physical copy of this content, if one is already stored.
     * Re-uploading the same content must not create a second physical file:
     * new attachments link the existing copy.
     */
    public function findOwnedPhysical($nameFs, $ownerId)
    {
        $rows = $this->getAll(
            [
                ['name_fs', '=', $nameFs],
                ['owner_id', '=', $ownerId],
            ],
            [['id', 'ASC']],
            5
        );

        foreach ($rows as $row) {
            if (! empty($row->dir) && is_file($row->dir)) {
                return $row;
            }
        }

        return null;
    }

    /**
     * The file system name of a stored file: hash of the file content plus the
     * extension. Same content always produces the same name.
     */
    public function generateNameFs($filePath, $extension = null)
    {
        if ($extension === null) {
            $extension = FS::fileEXT($filePath);
        }

        $nameFs = md5_file($filePath);

        return $extension === '' ? $nameFs : "{$nameFs}.{$extension}";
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

        if (empty($this->attributes->id)) {
            return 0;
        }

        $row = $this->attributes;

        #####
        # [PHYSICAL DELETION] Owner of the file (or admin / moderator):
        # the row is removed and the physical file is unlinked when no other
        # row of this owner references the same content.
        if ($this->currentUserIsFileOwnerOrHigher($row->owner_id)) {
            if (
                $this->countOwnedLinks($row->name_fs, $row->owner_id) === 1
                && ! empty($row->dir)
                && is_file($row->dir)
            ) {
                unlink($row->dir);
            }

            $this->deleteRowById($id);

            return true;
        }

        #####
        # [VIRTUAL DELETION] Owner of the Entity (or admin / moderator):
        # only the DB row is removed; the physical file and its owner stay untouched.
        if (! empty($row->entity_table) && ! empty($row->entity_id)) {
            $entityOwner = $this->findEntityOwner($row->entity_table, $row->entity_id);

            if ($entityOwner !== null && $this->currentUserIsEntityOwnerOrHigher($entityOwner)) {
                $this->deleteRowById($id);

                return true;
            }
        }

        return 0;
    }

    /**
     * Removes attachments of the given Entity rows together with their physical
     * files when no other row references the same content anymore.
     */
    public function deleteByEntityBulk($entityTable, array $entityIds): int
    {
        $deleted = 0;

        foreach ($entityIds as $entityId) {
            $rows = $this->getAll(
                [
                    ['entity_table', '=', $entityTable],
                    ['entity_id', '=', $entityId],
                ]
            );

            foreach ($rows as $row) {
                if (
                    $this->countOwnedLinks($row->name_fs, $row->owner_id) === 1
                    && ! empty($row->dir)
                    && is_file($row->dir)
                ) {
                    unlink($row->dir);
                }

                $this->deleteRowById($row->id);
                $deleted++;
            }
        }

        return $deleted;
    }

    protected function countOwnedLinks($nameFs, $ownerId): int
    {
        return count((new static())->getAll(
            [
                ['name_fs', '=', $nameFs],
                ['owner_id', '=', $ownerId],
            ],
            null,
            2
        ));
    }

    protected function deleteRowById($id): void
    {
        (new static())->q()->where([$this->pkName => $id])->delete();
        $this->state_AFFECTED_ROWS++;
    }

    protected function currentUserIsFileOwnerOrHigher($ownerId): bool
    {
        $CU = CurrentUser::obj();

        return $CU->isAdminOrModerator() || (int)$CU->id() === (int)$ownerId;
    }

    protected function currentUserIsEntityOwnerOrHigher($entityOwner): bool
    {
        return AlinaAccessIfAdminOrModeratorOrOwner($entityOwner);
    }

    protected function findEntityOwner($entityTable, $entityId)
    {
        switch ($entityTable) {
            case 'tale':
                $row = (new tale())->q()->select(['owner_id'])->where([['id', $entityId]])->first();

                return $row->owner_id ?? null;
            case 'user':
                return (int)$entityId > 0 ? (int)$entityId : null;
        }

        return null;
    }
}
