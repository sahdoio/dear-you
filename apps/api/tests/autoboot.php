<?php

use Bootgly\ACI\Tests\Suites;

// DearYou test registry.
//
// Run inside the stack (Bootgly servers need Linux):
//   docker compose run --rm api-test          # every suite
//   docker compose run --rm api-test test 2   # one suite (1-based)
return new Suites(
   directories: [
      'tests/Unit/',
      'tests/E2E/',
   ]
);
