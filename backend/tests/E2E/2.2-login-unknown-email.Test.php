<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'POST /v1/auth/login with an unknown e-mail is indistinguishable from a wrong password',
   request: fn () => State::send('POST', '/v1/auth/login', ['email' => 'ninguem@dearyou.test', 'password' => 'senha-errada-000']),
   response: require __DIR__ . '/fixtures/app.php',
   test: function ($response) {
      $check = State::expect($response, 401, 'invalid_credentials');
      if ($check !== true) {
         return $check;
      }

      return State::extract($response) === State::$failure ?: 'unknown-e-mail body differs from wrong-password body (account enumeration)';
   }
);
