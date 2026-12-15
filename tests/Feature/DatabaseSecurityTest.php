<?php

use Illuminate\Support\Facades\DB;

// Supabase can publish the tables in the "public" schema through a web API. With
// row security on and no policies, only the app, as the owner, can read them.
test('every table has row security turned on', function () {
    $open = DB::table('pg_tables')->where('schemaname', 'public')->where('rowsecurity', false)->pluck('tablename');

    expect($open->all())->toBe([]);
});
