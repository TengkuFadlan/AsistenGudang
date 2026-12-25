<?php

use App\Models\Item;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Gate;

test('owner is granted view, update, and delete permissions on their warehouse item', function (string $ability) {
    $owner = User::factory()->create();
    $warehouse = Warehouse::factory()->for($owner)->create();
    $item = Item::factory()->for($warehouse)->create();

    $response = Gate::forUser($owner)->inspect($ability, $item);

    expect($response->allowed())->toBeTrue();
})->with([
    'view ability' => ['view'],
    'update ability' => ['update'],
    'delete ability' => ['delete'],
]);

test('another user is denied with 404 status on items outside their warehouse', function (string $ability) {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownerWarehouse = Warehouse::factory()->for($owner)->create();
    Warehouse::factory()->for($otherUser)->create();
    $item = Item::factory()->for($ownerWarehouse)->create();

    $response = Gate::forUser($otherUser)->inspect($ability, $item);

    expect($response->denied())->toBeTrue();
    expect($response->status())->toBe(404);
})->with([
    'view ability' => ['view'],
    'update ability' => ['update'],
    'delete ability' => ['delete'],
]);
