<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'POST /v1/auth/refresh with a malformed token answers 401 (and 422 when missing)',
   request: fn () => State::send('POST', '/v1/auth/refresh', ['refresh_token' => 'nope']),
   response: require __DIR__ . '/fixtures/app.php',
   test: fn ($response) => State::expect($response, 401, 'invalid_refresh_token')
);
