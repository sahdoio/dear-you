<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'Logout is idempotent: closing an already closed session answers 204',
   request: fn () => State::send('POST', '/v1/auth/logout', ['refresh_token' => State::$refresh]),
   response: require __DIR__ . '/fixtures/app.php',
   test: fn ($response) => State::code($response) === 204 ?: 'expected 204, got ' . State::code($response)
);
