<?php

use Bootgly\API\Security\JWT;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';


return new Test(
   description: 'GET /v1/auth/me with an expired (or wrong-issuer) token answers 401',
   request: function () {
      $token = new JWT((string) getenv('AUTH_JWT_SECRET'))->sign(['iss' => 'dear-you', 'sub' => State::$user, 'iat' => time() - 7200, 'exp' => time() - 3600]);

      return State::send('GET', '/v1/auth/me', null, [State::bear($token)]);
   },
   response: require __DIR__ . '/fixtures/app.php',
   test: fn ($response) => State::expect($response, 401, 'unauthenticated')
);
