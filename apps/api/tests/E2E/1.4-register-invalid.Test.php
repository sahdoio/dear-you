<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'POST /v1/auth/register validates name, e-mail and password with 422 + per-field errors',
   request: fn () => State::send('POST', '/v1/auth/register', [
      'name' => str_repeat('a', 121),
      'email' => 'not-an-email',
      'password' => '1234567',
   ]),
   response: require __DIR__ . '/fixtures/app.php',
   test: function ($response) {
      $check = State::expect($response, 422, 'validation_failed');
      if ($check !== true) {
         return $check;
      }
      $errors = State::decode($response)['errors'] ?? [];
      foreach (['name', 'email', 'password'] as $field) {
         if (isset($errors[$field]) === false) {
            return "missing validation error for '{$field}'";
         }
      }

      return true;
   }
);
