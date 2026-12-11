<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'POST /v1/auth/login with valid credentials (any case) answers 200 + token pair',
   request: fn () => State::send('POST', '/v1/auth/login', ['email' => strtoupper(State::$email), 'password' => State::$password]),
   response: require __DIR__ . '/fixtures/app.php',
   test: function ($response) {
      if (State::code($response) !== 200) {
         return 'expected 200, got ' . State::code($response) . ': ' . State::extract($response);
      }
      $data = State::decode($response);
      $problems = State::inspect($data['tokens'] ?? []);
      if (($data['user']['id'] ?? null) !== State::$user) {
         $problems[] = 'login returned another account';
      }
      State::$access = (string) ($data['tokens']['access_token'] ?? '');

      return State::report($problems);
   }
);
