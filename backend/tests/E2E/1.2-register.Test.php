<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

State::$email = 'ana+' . bin2hex(random_bytes(4)) . '@dearyou.test';

return new Test(
   description: 'POST /v1/auth/register creates the account and returns a token pair',
   request: fn () => State::send('POST', '/v1/auth/register', [
      'name' => '  Ana Souza  ',
      'email' => '  ' . strtoupper(State::$email) . ' ',
      'password' => State::$password,
   ]),
   response: require __DIR__ . '/fixtures/app.php',
   test: function ($response) {
      $data = State::decode($response);
      $user = $data['user'] ?? [];
      $problems = State::inspect($data['tokens'] ?? []);

      if (State::code($response) !== 201) {
         return 'expected 201, got ' . State::code($response) . ': ' . State::extract($response);
      }
      if (($user['name'] ?? null) !== 'Ana Souza') {
         $problems[] = 'name was not trimmed';
      }
      if (($user['email'] ?? null) !== State::$email) {
         $problems[] = 'email was not normalized (trim + lowercase)';
      }
      if (($user['email_verified'] ?? null) !== false) {
         $problems[] = 'email_verified must start false';
      }
      if (array_key_exists('password', $user)) {
         $problems[] = 'password leaked in the response';
      }
      if (is_string($user['id'] ?? null) === false || is_string($user['created_at'] ?? null) === false) {
         $problems[] = 'id/created_at missing';
      }

      State::$user = (string) ($user['id'] ?? '');
      State::$access = (string) ($data['tokens']['access_token'] ?? '');
      State::$refresh = (string) ($data['tokens']['refresh_token'] ?? '');

      return State::report($problems);
   }
);
