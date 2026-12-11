<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'A new login after the reuse incident opens a fresh device session',
   request: fn () => State::send('POST', '/v1/auth/login', ['email' => State::$email, 'password' => State::$password]),
   response: require __DIR__ . '/fixtures/app.php',
   test: function ($response) {
      if (State::code($response) !== 200) {
         return 'expected 200, got ' . State::code($response) . ': ' . State::extract($response);
      }
      State::$refresh = (string) (State::decode($response)['tokens']['refresh_token'] ?? '');

      return true;
   }
);
