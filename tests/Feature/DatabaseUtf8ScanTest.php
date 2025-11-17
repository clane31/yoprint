<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;

class DatabaseUtf8ScanTest extends TestCase
{
    /** @test */
    public function scan_sqlite_database_for_invalid_utf8()
    {
        $tables = DB::select("SELECT name FROM sqlite_master WHERE type='table'");

        foreach ($tables as $tableObj) {
            $table = $tableObj->name;

            // Skip SQLite internal tables
            if (strpos($table, 'sqlite_') === 0) {
                continue;
            }

            $rows = DB::table($table)->get();

            foreach ($rows as $rowIndex => $row) {
                foreach ((array) $row as $column => $value) {
                    if (!is_string($value)) {
                        continue;
                    }

                    if (!mb_check_encoding($value, 'UTF-8')) {

                        $hex = bin2hex($value);

                        $this->fail(
                            "Invalid UTF-8 found in table `$table`, row #$rowIndex, column `$column`.\n" .
                            "Hex dump: $hex\n" .
                            "Value: $value"
                        );
                    }
                }
            }
        }

        $this->assertTrue(true); // If nothing failed
    }
}
