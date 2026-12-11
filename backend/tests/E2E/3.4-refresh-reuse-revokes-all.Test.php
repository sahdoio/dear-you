<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Tests\Suite\Test;
use DearYou\tests\E2E\fixtures\State;

require_once __DIR__ . '/fixtures/State.php';

return new Test(
   description: 'Reusing an old refresh token (two rotations back) is theft: 401 refresh_token_reused + all sessions revoked',
   request: fn () => State::send('POST', '/v1/auth/refresh', ['refresh_token' => State::$original]),
   response: require __DIR__ . '/fixtures/app.php',
   test: function ($response) {
      $check = State::expect($response, 401, 'refresh_token_reused');
      if ($check !== true) {
         return $check;
      }
      $rows = State::query('SELECT count(*) AS total FROM trusts WHERE user_id = $1', [(int) State::$user]);

      return ((int) ($rows[0]['total'] ?? -1)) === 0 ?: 'sessions of the account were not revoked';
   }
);
