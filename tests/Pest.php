<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

require_once __DIR__.'/Feature/SprintFour/Support.php';

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature/SprintThree', 'Feature/SprintFour', 'Feature/SprintSix');
