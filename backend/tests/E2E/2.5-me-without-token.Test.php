<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'GET /v1/auth/me without a token answers 401 problem+json',
   request: fn () => State::send('GET', '/v1/auth/me'),
   response: require __DIR__ . '/fixtures/app.php',
   test: fn ($response) => State::expect($response, 401, 'unauthenticated')
);
