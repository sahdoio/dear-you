<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'GET /v1/status reads the database clock through the injected use case',
   request: fn () => State::send('GET', '/v1/status'),
   response: require __DIR__ . '/fixtures/app.php',
   test: function ($response) {
      $data = State::decode($response);
      if (State::code($response) !== 200 || ($data['status'] ?? null) !== 'ok') {
         return 'GET /v1/status did not answer ok: ' . State::extract($response);
      }
      $time = strtotime((string) ($data['database']['time'] ?? ''));
      if ($time === false || abs(time() - $time) > 60) {
         return 'database time missing or stale: ' . State::extract($response);
      }

      return true;
   }
);
