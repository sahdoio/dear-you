<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'Unknown routes answer 404 problem+json',
   request: fn () => State::send('GET', '/v1/nope'),
   response: require __DIR__ . '/fixtures/app.php',
   test: fn ($response) => State::expect($response, 404, 'not_found')
);
