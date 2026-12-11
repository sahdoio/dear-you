<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'A logged-out refresh token no longer renews',
   request: fn () => State::send('POST', '/v1/auth/refresh', ['refresh_token' => State::$refresh]),
   response: require __DIR__ . '/fixtures/app.php',
   test: fn ($response) => State::expect($response, 401, 'invalid_refresh_token')
);
