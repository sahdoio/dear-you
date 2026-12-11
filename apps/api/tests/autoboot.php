<?php

use function dirname;

use Bootgly\ACI\Tests\Suites;
use Bootgly\API\Projects;

// DearYou test registry.
//
// Run inside the stack (Bootgly servers need Linux):
//   docker compose run --rm api-test          # every suite
//   docker compose run --rm api-test test 2   # one suite (1-based)

// @ Per-project Composer autoload (PSR-4 for modules/) — `bootgly test` does not
//   mount the project, so the test registry loads it the way `project start` does
Projects::load(dirname(__DIR__) . '/');

// :
return new Suites(
   directories: [
      'tests/Unit/',
      'tests/E2E/',
   ]
);
