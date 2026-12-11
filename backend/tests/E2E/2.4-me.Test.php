<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'GET /v1/auth/me with a valid access token answers the profile',
   request: fn () => State::send('GET', '/v1/auth/me', null, [State::bear()]),
   response: require __DIR__ . '/fixtures/app.php',
   test: function ($response) {
      $user = State::decode($response)['user'] ?? [];
      if (State::code($response) !== 200) {
         return 'expected 200, got ' . State::code($response) . ': ' . State::extract($response);
      }
      if (($user['id'] ?? null) !== State::$user || ($user['email'] ?? null) !== State::$email || ($user['name'] ?? null) !== 'Ana Souza') {
         return 'profile does not match the account: ' . State::extract($response);
      }

      return array_key_exists('password', $user) ? 'password leaked in /me' : true;
   }
);
