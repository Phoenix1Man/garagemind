<?php

use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Pest-style tests (test('...', fn)) in the Feature directory run on the
| application's TestCase, so Laravel is booted. Class-based tests are unaffected.
|
*/

pest()->extend(TestCase::class)->in('Feature');
