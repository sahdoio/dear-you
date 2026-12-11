<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'POST /v1/auth/register with a malformed JSON body answers 422 (never 500)',
   request: fn () => State::send('POST', '/v1/auth/register', '{"name": "Ana", '),
   response: require __DIR__ . '/fixtures/app.php',
   test: fn ($response) => State::expect($response, 422, 'validation_failed')
);
