<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Helper keamanan tingkat basis data dan validasi constraint PostgreSQL/Supabase.
 */
class DatabaseSecurity
{
    /**
     * Mengaktifkan Row Level Security (default-deny) serta mencabut hak akses langsung
     * peran API publik Supabase (anon & authenticated) pada tabel dan sequence miliknya.
     *
     * @param  list<string>  $tables
     */
    public static function protectPublicTables(array $tables): void
    {
        $connection = Schema::getConnection();
        if ($connection->getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($tables as $table) {
            self::applyTableRlsAndRevoke($table, requireExisting: false);
        }
    }

    /**
     * Melindungi tabel sistem (misalnya tabel migrations bawaan Laravel) jika sudah ada.
     */
    public static function protectPublicTableIfExists(string $table): void
    {
        $connection = Schema::getConnection();
        if ($connection->getDriverName() !== 'pgsql') {
            return;
        }

        self::applyTableRlsAndRevoke($table, requireExisting: true);
    }

    /**
     * Menambahkan CHECK constraint pada tabel PostgreSQL (aktif hanya pada driver pgsql).
     */
    public static function addCheckConstraint(string $table, string $constraintName, string $expression): void
    {
        $connection = Schema::getConnection();
        if ($connection->getDriverName() !== 'pgsql') {
            return;
        }

        $quotedTable = self::quoteIdentifier($table);
        $quotedConstraint = self::quoteIdentifier($constraintName);

        $connection->statement(
            "ALTER TABLE {$quotedTable} ADD CONSTRAINT {$quotedConstraint} CHECK ({$expression})"
        );
    }

    private static function applyTableRlsAndRevoke(string $table, bool $requireExisting): void
    {
        $connection = Schema::getConnection();
        $safeName = self::validateIdentifier($table);
        $quotedTable = '"'.$safeName.'"';

        if (! $requireExisting) {
            $connection->statement("ALTER TABLE {$quotedTable} ENABLE ROW LEVEL SECURITY");
        }

        $existsGuard = $requireExisting
            ? "IF to_regclass(format('%I.%I', current_schema(), '{$safeName}')) IS NULL THEN RETURN; END IF;\n    EXECUTE format('ALTER TABLE %I.%I ENABLE ROW LEVEL SECURITY', current_schema(), '{$safeName}');"
            : '';

        $connection->statement(<<<SQL
            DO \$\$
            DECLARE
                seq_record record;
            BEGIN
                {$existsGuard}
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'anon') THEN
                    EXECUTE format('REVOKE ALL ON TABLE %I.%I FROM anon', current_schema(), '{$safeName}');
                END IF;
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'authenticated') THEN
                    EXECUTE format('REVOKE ALL ON TABLE %I.%I FROM authenticated', current_schema(), '{$safeName}');
                END IF;
                FOR seq_record IN
                    SELECT n.nspname AS seq_schema, s.relname AS seq_name
                    FROM pg_class s
                    JOIN pg_depend d ON d.objid = s.oid AND d.deptype = 'a'
                    JOIN pg_class t ON t.oid = d.refobjid
                    JOIN pg_namespace tn ON tn.oid = t.relnamespace
                    JOIN pg_namespace n ON n.oid = s.relnamespace
                    WHERE s.relkind = 'S'
                      AND t.relname = '{$safeName}'
                      AND tn.nspname = current_schema()
                LOOP
                    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'anon') THEN
                        EXECUTE format('REVOKE ALL ON SEQUENCE %I.%I FROM anon', seq_record.seq_schema, seq_record.seq_name);
                    END IF;
                    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'authenticated') THEN
                        EXECUTE format('REVOKE ALL ON SEQUENCE %I.%I FROM authenticated', seq_record.seq_schema, seq_record.seq_name);
                    END IF;
                END LOOP;
            END
            \$\$;
            SQL);
    }

    private static function quoteIdentifier(string $identifier): string
    {
        return '"'.self::validateIdentifier($identifier).'"';
    }

    private static function validateIdentifier(string $identifier): string
    {
        if (! preg_match('/^[a-z_][a-z0-9_]*$/', $identifier)) {
            throw new InvalidArgumentException("Identifier basis data tidak valid: {$identifier}");
        }

        return $identifier;
    }
}
