<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('it_has_requested_by_client_column', function () {
    expect(Schema::hasColumn('refunds', 'requested_by_client'))->toBeTrue();
});
