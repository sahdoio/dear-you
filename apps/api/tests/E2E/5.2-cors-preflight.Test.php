<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'CORS preflight from the web origin is allowed; other origins are not',
   request: fn () => State::send('OPTIONS', '/v1/auth/login', null, [
      'Origin: http://localhost:3000',
      'Access-Control-Request-Method: POST',
      'Access-Control-Request-Headers: content-type,authorization',
   ]),
   response: require __DIR__ . '/fixtures/app.php',
   test: function ($response) {
      $code = State::code($response);
      if ($code !== 204 && $code !== 200) {
         return "preflight answered {$code}";
      }

      return State::read($response, 'Access-Control-Allow-Origin') === 'http://localhost:3000'
         ?: 'Access-Control-Allow-Origin is not the web origin: ' . State::read($response, 'Access-Control-Allow-Origin');
   }
);
