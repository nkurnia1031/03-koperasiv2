<?php

namespace app\Database;

use ClanCats\Hydrahon\BaseQuery;
use ClanCats\Hydrahon\Query\Sql\Truncate;
use ClanCats\Hydrahon\Translator\Mysql;
use RuntimeException;

/**
 * Hydrahon 1.1 declares a SQLite grammar but does not ship its translator.
 * Its MySQL translator's ordinary SELECT/INSERT/UPDATE/DELETE output is valid
 * for the SQLite subset used by the application. TRUNCATE is explicitly
 * rejected because SQLite has no equivalent statement.
 */
final class SqliteCompatibleTranslator extends Mysql
{
    public function translate(BaseQuery $query)
    {
        if ($query instanceof Truncate) {
            throw new RuntimeException('TRUNCATE is not supported by the SQLite test dialect.');
        }

        return parent::translate($query);
    }
}
