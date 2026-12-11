<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'POST /v1/auth/login with a wrong password answers 401 invalid_credentials',
   request: fn () => State::send('POST', '/v1/auth/login', ['email' => State::$email, 'password' => 'senha-errada-000']),
   response: require __DIR__ . '/fixtures/app.php',
   test: function ($response) {
      State::$failure = State::extract($response);

      return State::expect($response, 401, 'invalid_credentials');
   }
);
