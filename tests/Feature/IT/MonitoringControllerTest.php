<?php

use App\Enums\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('reports healthy services, then a failing queue', function () {
    $this->actingAs(userWithRole(Role::It));
    $this->get(route('it.monitoring.index'))->assertOk()->assertSee('none failed')->assertDontSee('Failing');

    DB::table('failed_jobs')->insert(['uuid' => (string) Str::uuid(), 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'x']);
    $this->get(route('it.monitoring.index'))->assertSee('1 failed jobs')->assertSee('Failing');
});
