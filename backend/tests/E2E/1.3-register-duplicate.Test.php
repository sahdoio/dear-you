<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'POST /v1/auth/register rejects an e-mail already taken (case-insensitive) with 409',
   request: fn () => State::send('POST', '/v1/auth/register', [
      'name' => 'Outra Ana',
      'email' => strtoupper(State::$email),
      'password' => 'outra-senha-123',
   ]),
   response: require __DIR__ . '/fixtures/app.php',
   test: function ($response) {
      $check = State::expect($response, 409, 'email_taken');
      if ($check !== true) {
         return $check;
      }
      $rows = State::query('SELECT count(*) AS total FROM users WHERE email = $1', [State::$email]);

      return ((int) ($rows[0]['total'] ?? 0)) === 1 ?: 'a duplicate account row was created';
   }
);
