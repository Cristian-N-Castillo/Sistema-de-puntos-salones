<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class PostgreSqlSchema
{
    public function inspect(): array
    {
        $connection = DB::connection('pgsql');

        return $connection->transaction(function () use ($connection): array {
            $connection->statement('SET TRANSACTION READ ONLY');
            $connection->statement("SET LOCAL statement_timeout = '5s'");

            $database = $connection->selectOne('SELECT current_database() AS name')->name;
            if ($database !== 'bdsalon') {
                throw new RuntimeException('La conexión debe apuntar a bdsalon.');
            }

            return [
                'database' => $database,
                'relations' => $connection->select(<<<'SQL'
                    SELECT schemaname AS schema, tablename AS name, 'table' AS kind
                    FROM pg_tables WHERE schemaname !~ '^pg_' AND schemaname <> 'information_schema'
                    UNION ALL
                    SELECT schemaname, viewname, 'view'
                    FROM pg_views WHERE schemaname !~ '^pg_' AND schemaname <> 'information_schema'
                    UNION ALL
                    SELECT schemaname, matviewname, 'materialized_view'
                    FROM pg_matviews WHERE schemaname !~ '^pg_' AND schemaname <> 'information_schema'
                    ORDER BY 1, 2
                    SQL),
                'columns' => $connection->select(<<<'SQL'
                    SELECT table_schema AS schema, table_name AS relation, column_name AS name,
                           data_type, is_nullable, column_default
                    FROM information_schema.columns
                    WHERE table_schema !~ '^pg_' AND table_schema <> 'information_schema'
                    ORDER BY table_schema, table_name, ordinal_position
                    SQL),
                'constraints' => $connection->select(<<<'SQL'
                    SELECT n.nspname AS schema, r.relname AS relation, c.conname AS name,
                           c.contype AS kind, pg_get_constraintdef(c.oid) AS definition
                    FROM pg_constraint c
                    JOIN pg_class r ON r.oid = c.conrelid
                    JOIN pg_namespace n ON n.oid = r.relnamespace
                    WHERE n.nspname !~ '^pg_' AND n.nspname <> 'information_schema'
                    ORDER BY n.nspname, r.relname, c.conname
                    SQL),
                'indexes' => $connection->select(<<<'SQL'
                    SELECT schemaname AS schema, tablename AS relation, indexname AS name, indexdef AS definition
                    FROM pg_indexes
                    WHERE schemaname !~ '^pg_' AND schemaname <> 'information_schema'
                    ORDER BY 1, 2, 3
                    SQL),
                'functions' => $connection->select(<<<'SQL'
                    SELECT n.nspname AS schema, p.proname AS name,
                           pg_get_function_arguments(p.oid) AS arguments,
                           pg_get_function_result(p.oid) AS result
                    FROM pg_proc p
                    JOIN pg_namespace n ON n.oid = p.pronamespace
                    WHERE n.nspname !~ '^pg_' AND n.nspname <> 'information_schema'
                      AND NOT EXISTS (SELECT 1 FROM pg_depend d WHERE d.objid = p.oid AND d.deptype = 'e')
                    ORDER BY 1, 2
                    SQL),
                'triggers' => $connection->select(<<<'SQL'
                    SELECT event_object_schema AS schema, event_object_table AS relation,
                           trigger_name AS name, event_manipulation AS event,
                           action_timing, action_statement
                    FROM information_schema.triggers
                    WHERE event_object_schema !~ '^pg_' AND event_object_schema <> 'information_schema'
                    ORDER BY 1, 2, 3, 4
                    SQL),
                'policies' => $connection->select(<<<'SQL'
                    SELECT schemaname AS schema, tablename AS relation, policyname AS name,
                           roles, cmd, qual AS using_expression, with_check
                    FROM pg_policies
                    WHERE schemaname !~ '^pg_' AND schemaname <> 'information_schema'
                    ORDER BY 1, 2, 3
                    SQL),
            ];
        });
    }
}
