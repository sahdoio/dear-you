<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'Credentials at rest: Argon2id password hash and digest-only refresh tokens',
   request: fn () => State::send('GET', '/'),
   response: require __DIR__ . '/fixtures/app.php',
   test: function ($response) {
      $users = State::query('SELECT password FROM users WHERE email = $1', [State::$email]);
      $hash = (string) ($users[0]['password'] ?? '');
      if (str_starts_with($hash, '$argon2id$') === false) {
         return 'password is not stored as an Argon2id hash';
      }

      [$selector, $validator] = explode('.', State::$refresh);
      $trusts = State::query('SELECT verifier FROM trusts WHERE selector = $1', [$selector]);
      $verifier = (string) ($trusts[0]['verifier'] ?? '');
      if ($verifier === '' || $verifier === $validator || $verifier !== hash('sha256', $validator)) {
         return 'refresh token is not stored as a sha256 digest';
      }

      return true;
   }
);
