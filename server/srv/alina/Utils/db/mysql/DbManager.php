<?php

namespace alina\Utils\db\mysql;

use Exception;
use PDO;
use stdClass;

/**
 * @property PDO pdo
 */
class DbManager
{
    #region Connector
    protected $pdo;
    protected $arrTransaction       = [];
    protected $isInTransaction      = false;
    protected $flagForceTransaction = false;
    #region CREDENTIALS
    protected $host = '127.0.0.1';
    protected $user = 'root';
    protected $pass = '';
    protected $db   = 'alina';
    protected $port = '3306';
    #endregion CREDENTIALS

    /**
     * Mostly unnecessary.
     */
    public function setCredentials(?stdClass $creds = null)
    {
        $creds      = (object)$creds;
        $this->host = @$creds->alina_form_db_host ?: AlinaCfg('db/host');
        $this->user = @$creds->alina_form_db_user ?: AlinaCfg('db/username');
        $this->pass = @$creds->alina_form_db_pass ?: AlinaCfg('db/password');
        $this->db   = @$creds->alina_form_db_db ?: AlinaCfg('db/database');
        $this->port = @$creds->alina_form_db_port ?: AlinaCfg('db/port');

        return $this;
    }

    protected function connect($forceNew = false)
    {
        if ($this->isInTransaction) {
            return $this;
        }

        if ($forceNew
            || ! isset($this->pdo)
            || empty($this->pdo)
            || ! ($this->pdo instanceof PDO)
        ) {
            $this->pdo = new PDO("srv_alina_mysql:dbname={$this->db};host={$this->host};port={$this->port}", $this->user, $this->pass, [PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8']);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }

        return $this;
    }
    #endregion Connector

    #region Transaction
    protected function TransactionStart($strTransactionHumanName = 1)
    {
        $this->connect();
        $this->arrTransaction[] = $strTransactionHumanName;

        if ($this->isInTransaction) {
            return $this;
        }
        $this->pdo->beginTransaction();
        $this->isInTransaction = true;

        return $this;
    }

    protected function TransactionCommit()
    {
        try {
            array_pop($this->arrTransaction);

            if (count($this->arrTransaction) > 0) {
                return $this;
            }

            $this->pdo->commit();
            $this->isInTransaction = false;
        }
        catch (Exception $e) {
            $this->TransactionRollBack($e);
        }

        return $this;
    }

    protected function TransactionRollBack($e)
    {
        $this->pdo->rollBack();

        throw $e;
    }

    #endregion Transaction

    #region Queries
    #region Generic Execution
    protected function qExecGetStatement($sql, $arrParams = null, $arrTypes = null)
    {
        $this->connect();
        $pdo  = $this->pdo;
        $stmt = $pdo->prepare($sql);

        if (isset($arrParams)) {
            foreach ($arrParams as $key => $value) {
                if ($arrTypes && is_array($arrTypes) && array_key_exists($key, $arrTypes)) {
                    $stmt->bindValue($key, $value, $arrTypes[$key]);
                }
                else {
                    $stmt->bindValue($key, $value);
                }
            }
        }
        $stmt->execute();

        return $stmt;
    }

    public function qExecGetAffectedRows($sql, $arrParams = null, $arrTypes = null)
    {
        if ($this->flagForceTransaction) {
            $this->TransactionStart();
        }
        $stmt = $this->qExecGetStatement($sql, $arrParams, $arrTypes);
        $rows = $stmt->rowCount();

        if ($this->flagForceTransaction) {
            $this->TransactionCommit();
        }

        return $rows;
    }

    public function qExecFetchAll($sql, $arrParams = null, $arrTypes = null)
    {
        if ($this->flagForceTransaction) {
            $this->TransactionStart();
        }
        $stmt = $this->qExecGetStatement($sql, $arrParams, $arrTypes);
        $data = $stmt->fetchAll(PDO::FETCH_OBJ);

        if ($this->flagForceTransaction) {
            $this->TransactionCommit();
        }

        return $data;
    }

    public function qExecFetchColumn($column, $sql, $arrParams = null, $arrTypes = null)
    {
        if ($this->flagForceTransaction) {
            $this->TransactionStart();
        }
        $stmt = $this->qExecGetStatement($sql, $arrParams, $arrTypes);
        $data = $stmt->fetchColumn($column);

        if ($this->flagForceTransaction) {
            $this->TransactionCommit();
        }

        return $data;
    }

    public function qExecPluck($sql, $arrParams = null, $arrTypes = null)
    {
        if ($this->flagForceTransaction) {
            $this->TransactionStart();
        }
        $stmt = $this->qExecGetStatement($sql, $arrParams, $arrTypes);
        $data = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if ($this->flagForceTransaction) {
            $this->TransactionCommit();
        }

        return $data;
    }

    #endregion Generic Execution
    #region Special Queries
    public function qsGetDbTables()
    {
        $sql = 'show tables';
        $d   = $this->qExecPluck($sql);

        return $d;
    }

    public function qsGetTableFields($table)
    {
        $o = (object)[
            'tableName' => $table,
            'db'        => $this->db,
        ];
        $sqlTpl = ALINA_PATH_TO_FRAMEWORK . '/Utils/db/mysql/queryTemplates/AllTableFields.php';
        $sql    = \alina\Utils\Sys::template($sqlTpl, $o);
        $d      = $this->qExecPluck($sql);

        return $d;
    }

    public function qsGetColumnInformation($db = null, $tableName = null, $col = null)
    {
        $db = $db ?: $this->db;
        $o  = (object)[
            'col'       => $col,
            'tableName' => $tableName,
            'db'        => $db,
        ];
        $sqlTpl = ALINA_PATH_TO_FRAMEWORK . '/Utils/db/mysql/queryTemplates/ColumnInformation.php';
        $sql    = \alina\Utils\Sys::template($sqlTpl, $o);
        //$sql    = "SHOW COLUMNS FROM `{$table}`";
        $d = $this->qExecFetchAll($sql);

        return $d;
    }
    #endregion Special Queries
    #endregion Queries

    #reion Utils
    public function change($p, $v)
    {
        $this->{$p} = $v;

        return $this;
    }
    #endreion Utils
}
