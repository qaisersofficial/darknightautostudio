<?php

namespace App\Support;

use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Support\Facades\DB;

/**
 * Turns on row security for every table after migrations run. Supabase can
 * publish the "public" schema through a web API; with no policies, that API gets
 * nothing. The app connects as the tables' owner, which row security lets through.
 */
class LockTables
{
    public function handle(MigrationsEnded $event): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $tables = DB::table('pg_tables')
            ->where('schemaname', 'public')
            ->where('rowsecurity', false)
            ->whereRaw('tableowner = current_user')
            ->pluck('tablename');

        foreach ($tables as $table) {
            DB::statement(sprintf('ALTER TABLE public."%s" ENABLE ROW LEVEL SECURITY', str_replace('"', '""', $table)));
        }
    }
}
