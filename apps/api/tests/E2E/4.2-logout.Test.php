<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'POST /v1/auth/logout closes the device session with 204',
   request: fn () => State::send('POST', '/v1/auth/logout', ['refresh_token' => State::$refresh]),
   response: require __DIR__ . '/fixtures/app.php',
   test: function ($response) {
      if (State::code($response) !== 204) {
         return 'expected 204, got ' . State::code($response) . ': ' . State::extract($response);
      }
      [$selector] = explode('.', State::$refresh);
      $rows = State::query('SELECT count(*) AS total FROM trusts WHERE selector = $1', [$selector]);

      return ((int) ($rows[0]['total'] ?? -1)) === 0 ?: 'the device series still exists after logout';
   }
);
