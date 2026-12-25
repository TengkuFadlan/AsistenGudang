<?php

use App\Enums\ItemCondition;

test('each item condition maps to its Indonesian label and exception state', function (
    ItemCondition $condition,
    string $expectedLabel,
    bool $expectedException,
) {
    expect($condition->label())->toBe($expectedLabel);
    expect($condition->isException())->toBe($expectedException);
})->with([
    'good' => [ItemCondition::Good, 'Baik', false],
    'minor damage' => [ItemCondition::MinorDamage, 'Rusak Ringan', true],
    'major damage' => [ItemCondition::MajorDamage, 'Rusak Berat', true],
    'total damage' => [ItemCondition::TotalDamage, 'Rusak Total', true],
]);
