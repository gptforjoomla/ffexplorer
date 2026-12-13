<?php

use Joomla\CMS\Factory;

defined('_JEXEC') or die('Restricted access');

require_once __DIR__ . '/../helpers/taskcontroller.php';

class FfexplorerControllerDb extends FfexplorerTaskController
{
    public function tableList()
    {
        $db = $this->database();
        $prefix = Factory::getConfig()->get('dbprefix');
        $quotedPrefix = $db->quote($prefix);
        $schema = $db->quote(Factory::getConfig()->get('db'));

        $query = "SELECT TABLE_NAME AS name, COALESCE(DATA_LENGTH + INDEX_LENGTH, 0) AS size
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = $schema AND BINARY LEFT(TABLE_NAME, CHAR_LENGTH($quotedPrefix)) = $quotedPrefix
            ORDER BY TABLE_NAME";
        $this->response('data', $db->setQuery($query)->loadObjectList());
    }

    public function initTable()
    {
        $db = $this->database();
        $table = $this->table($db, $this->input->getString('name', ''));
        $columnNames = array_map(function ($column) {
            return $this->columnName($column->name);
        }, $table['columns']);

        $query = $db->getQuery(true)->from($db->quoteName($table['name']));
        $this->filter($db, $query, $table['columns']);

        $countQuery = clone $query;
        $total = (int) $db->setQuery($countQuery->select('COUNT(*)'))->loadResult();
        $limit = 50;
        $lastPage = max(1, (int) ceil($total / $limit));
        $page = max(1, min($lastPage, $this->input->getInt('page', 1)));
        $query->select($columnNames);

        $keyAlias = '__ffexplorer_key';
        $columnsByLowerName = array_change_key_case($table['columns'], CASE_LOWER);
        while (isset($columnsByLowerName[$keyAlias])) {
            $keyAlias .= '_';
        }

        if ($table['key']) {
            $keyParts = array();
            foreach ($table['key'] as $name) {
                $column = $this->columnName($name);
                $keyParts[] = "HEX(CAST($column AS BINARY))";
                $query->order($column);
            }

            $query->select("CONCAT_WS(',', " . implode(', ', $keyParts) . ') AS ' . $db->quoteName($keyAlias));
        }

        $items = $db->setQuery($query, ($page - 1) * $limit, $limit)->loadObjectList();
        $recordKeys = array();
        foreach ($items as $item) {
            if ($table['key']) {
                $recordKeys[] = $item->$keyAlias;
                unset($item->$keyAlias);
            }
            foreach ($item as $column => $value) {
                if (is_int($value) && ($value > 9007199254740991 || $value < -9007199254740991)) {
                    $item->$column = (string) $value;
                }
            }
        }

        $this->response('data', array(
            'columns' => array_values($table['columns']),
            'total' => $total,
            'items' => $items,
            'page' => $page,
            'recordKeys' => $recordKeys,
            'canInsert' => $table['isBaseTable'],
            'canEditRows' => $table['isBaseTable'] && (bool) $table['key'],
        ));
    }

    public function deleteRecord()
    {
        $db = $this->database(true);
        $table = $this->table($db, $this->input->getString('table', ''));
        $query = $db->getQuery(true)->delete($db->quoteName($table['name']));
        $this->whereRecord($db, $query, $table);

        $db->setQuery($query)->execute();
        if ((int) $db->getAffectedRows() !== 1) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_RECORD_NOT_FOUND', 409);
        }

        FfexplorerLogs::action('COM_FFEXPLORER_LOG_RECORD_DELETED', ['table' => $table['name']]);
        $this->response('success', true);
    }

    public function saveNode()
    {
        $db = $this->database(true);
        $table = $this->table($db, $this->input->getString('table', ''));
        $column = $this->input->getString('column', '');
        $value = $this->input->get('value', '', 'raw');

        if (!isset($table['columns'][$column]) || !is_string($value)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_INVALID_COLUMN_VALUE');
        }

        $query = $db->getQuery(true)
            ->update($db->quoteName($table['name']))
            ->set($this->columnName($column) . ' = ' . $db->quote($value));
        $this->whereRecord($db, $query, $table);

        $db->setQuery($query)->execute();
        if ((int) $db->getAffectedRows() !== 1) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_RECORD_NOT_CHANGED', 409);
        }

        FfexplorerLogs::action('COM_FFEXPLORER_LOG_RECORD_UPDATED', ['table' => $table['name']]);
        $this->response('success', true);
    }

    public function insertRecord()
    {
        $db = $this->database(true);
        $table = $this->table($db, $this->input->getString('table', ''));
        $input = $this->input->get('data', '', 'raw');
        $data = is_string($input) ? json_decode($input) : null;

        if (!$table['isBaseTable'] || !is_array($data) || !$data) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_WRITABLE_TABLE_REQUIRED');
        }

        $values = array();
        foreach ($data as $field) {
            $name = $field->name ?? null;
            $value = $field->value ?? null;

            if (!is_string($name) || !isset($table['columns'][$name]) || isset($values[$name]) || !is_string($value)) {
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_INVALID_RECORD_FIELD');
            }

            $values[$name] = $db->quote($value);
        }

        $query = $db->getQuery(true)
            ->insert($db->quoteName($table['name']))
            ->columns(array_map(array($this, 'columnName'), array_keys($values)))
            ->values(implode(', ', $values));
        $db->setQuery($query)->execute();

        FfexplorerLogs::action('COM_FFEXPLORER_LOG_RECORD_INSERTED', ['table' => $table['name']]);
        $this->response('success', true);
    }

    private function database($write = false)
    {
        $this->authorize('database', $write);
        $db = Factory::getDbo();

        if ($db->getServerType() !== 'mysql') {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_DATABASE_DRIVER');
        }

        return $db;
    }

    private function table($db, $name)
    {
        $config = Factory::getConfig();
        $prefix = $config->get('dbprefix');

        if ($name === '' || strpos($name, $prefix) !== 0) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_TABLE_PREFIX', 403);
        }

        $schema = $db->quote($config->get('db'));
        $quotedName = $db->quote($name);
        $tableType = $db->setQuery("SELECT TABLE_TYPE FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = $schema AND BINARY TABLE_NAME = $quotedName")->loadResult();

        if (!$tableType) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_TABLE_NOT_FOUND', 404);
        }

        $columns = $db->setQuery("SELECT COLUMN_NAME AS name, COLUMN_KEY AS " . $db->quoteName('key') . ",
                COLUMN_DEFAULT AS " . $db->quoteName('default') . ", COLUMN_TYPE AS type, EXTRA AS extra,
                DATA_TYPE AS data_type, CHARACTER_SET_NAME AS charset, COLLATION_NAME AS collation_name
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = $schema AND BINARY TABLE_NAME = $quotedName
            ORDER BY ORDINAL_POSITION")->loadObjectList('name');

        $keyColumns = array();
        $isBaseTable = $tableType === 'BASE TABLE';
        if ($isBaseTable) {
            foreach ($db->getTableKeys($name) as $key) {
                if ($key->Key_name === 'PRIMARY') {
                    $keyColumns[(int) $key->Seq_in_index] = $key->Column_name;
                }
            }
            ksort($keyColumns, SORT_NUMERIC);
        }

        return array('name' => $name, 'columns' => $columns, 'key' => array_values($keyColumns), 'isBaseTable' => $isBaseTable);
    }

    private function whereRecord($db, $query, array $table)
    {
        $raw = $this->input->get('recordKey', null, 'raw');
        $values = is_string($raw) ? explode(',', $raw) : array();

        if (!$table['key'] || count($values) !== count($table['key'])) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_PRIMARY_KEY_REQUIRED');
        }

        foreach ($table['key'] as $index => $name) {
            if (!preg_match('/^(?:[0-9A-F]{2})*$/D', $values[$index])) {
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_INVALID_RECORD_KEY');
            }

            $column = $this->columnName($name);
            $metadata = $table['columns'][$name];
            $bytes = 'UNHEX(' . $db->quote($values[$index]) . ')';
            $query->where("CAST($column AS BINARY) = $bytes");

            // Retain an indexed predicate for common key types. The byte comparison preserves exact identity.
            if (in_array($metadata->data_type, array('tinyint', 'smallint', 'mediumint', 'int', 'bigint'), true)) {
                $numberType = strpos($metadata->type, 'unsigned') === false ? 'SIGNED' : 'UNSIGNED';
                $query->where("$column = CAST($bytes AS $numberType)");
            } elseif (in_array($metadata->data_type, array('char', 'varchar'), true)
                && preg_match('/^[a-z0-9_]+$/D', $metadata->charset ?? '')
                && preg_match('/^[a-z0-9_]+$/D', $metadata->collation_name ?? '')) {
                $query->where("$column = (CONVERT($bytes USING {$metadata->charset}) COLLATE {$metadata->collation_name})");
            } elseif (in_array($metadata->data_type, array('binary', 'varbinary'), true)) {
                $query->where("$column = $bytes");
            }
        }
    }

    private function filter($db, $query, array $columns)
    {
        $name = $this->input->getString('filterCol', '');
        if ($name === '') {
            return;
        }

        $value = $this->input->get('filterValue', '', 'raw');
        $method = $this->input->getString('filterMethod', 'equal');
        if (!isset($columns[$name]) || !is_string($value)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_INVALID_FILTER');
        }

        $column = $this->columnName($name);
        switch ($method) {
            case 'equal':
                $query->where("$column = " . $db->quote($value));
                break;
            case 'like_both':
                $query->where("$column LIKE " . $db->quote('%' . $value . '%'));
                break;
            case 'like_start':
                $query->where("$column LIKE " . $db->quote($value . '%'));
                break;
            case 'like_end':
                $query->where("$column LIKE " . $db->quote('%' . $value));
                break;
            default:
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_INVALID_FILTER_METHOD');
        }
    }

    private function columnName($name)
    {
        // Column names come from table metadata and may contain a literal dot.
        return '`' . str_replace('`', '``', $name) . '`';
    }
}
