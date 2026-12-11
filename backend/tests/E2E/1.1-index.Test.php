<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'GET / answers the API identity as JSON',
   request: fn () => State::send('GET', '/'),
   response: require __DIR__ . '/fixtures/app.php',
   test: function ($response) {
      $data = State::decode($response);
      if (State::code($response) !== 200 || ($data['name'] ?? null) !== 'Dear You API') {
         return 'GET / did not answer the API identity: ' . State::extract($response);
      }
      if (State::read($response, 'X-Request-Id') === '') {
         return 'X-Request-Id header missing';
      }

      return true;
   }
);
