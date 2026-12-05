<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Pest
|--------------------------------------------------------------------------
| Pest runs the old PHPUnit class tests as they are and the new closure-style tests (`test()` / `it()`).
| Closure-style tests under Feature and Unit get the app's TestCase (crc.per_page = 20, workAt(),
| agentsWorkAtEveryNewContact()) and RefreshDatabase on the crc_test database (see phpunit.xml).
| Class-based tests keep choosing their own base class and traits.
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');

/*
| Custom expectations
*/

// expect($model)->toBeActiveRecord(): the HasActiveFlag state, read fresh from the database.
expect()->extend('toBeActiveRecord', function () {
    expect($this->value->fresh()->isActive())->toBeTrue();

    return $this;
});
