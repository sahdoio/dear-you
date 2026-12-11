<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'POST /v1/auth/refresh rotates the refresh token and issues a new pair',
   request: fn () => State::send('POST', '/v1/auth/refresh', ['refresh_token' => State::$refresh]),
   response: require __DIR__ . '/fixtures/app.php',
   test: function ($response) {
      if (State::code($response) !== 200) {
         return 'expected 200, got ' . State::code($response) . ': ' . State::extract($response);
      }
      $tokens = State::decode($response)['tokens'] ?? [];
      $problems = State::inspect($tokens);
      $fresh = (string) ($tokens['refresh_token'] ?? '');
      if ($fresh === State::$refresh) {
         $problems[] = 'refresh token was not rotated';
      }
      if (explode('.', $fresh)[0] !== explode('.', State::$refresh)[0]) {
         $problems[] = 'selector (device series) changed on rotation';
      }

      State::$original = State::$refresh;
      State::$second = $fresh;
      State::$access = (string) ($tokens['access_token'] ?? '');

      return State::report($problems);
   }
);
