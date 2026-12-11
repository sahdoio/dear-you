<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'GET /v1/auth/me with a tampered payload answers 401',
   request: function () {
      [$header, , $signature] = explode('.', State::$access);
      $payload = rtrim(strtr(base64_encode(json_encode(['iss' => 'dear-you', 'sub' => '999', 'exp' => time() + 900])), '+/', '-_'), '=');

      return State::send('GET', '/v1/auth/me', null, [State::bear("{$header}.{$payload}.{$signature}")]);
   },
   response: require __DIR__ . '/fixtures/app.php',
   test: fn ($response) => State::expect($response, 401, 'unauthenticated')
);
