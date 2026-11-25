<?php

use Illuminate\Support\Facades\DB;

it('responds on /up', fn () => $this->get('/up')->assertOk());

it('uses postgres in tests', fn () => expect(DB::connection()->getDriverName())->toBe('pgsql'));

it('exposes a public json health endpoint', function () {
    $this->getJson('/api/health')->assertOk()->assertExactJson(['ok' => true]);
});
