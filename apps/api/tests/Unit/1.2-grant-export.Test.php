<?php

use Bootgly\ACI\Tests\Suite\Test;
use DearYou\Modules\Auth\Domain\Grant;


return new Test(
   description: 'Grant exports the OAuth-style token pair and keeps secrets out of dumps',
   test: function () {
      $Grant = new Grant(access: 'a.b.c', refresh: 'sel.val', expires: 900, user: '7');

      yield assert(
         assertion: $Grant->export() === [
            'access_token' => 'a.b.c',
            'token_type' => 'Bearer',
            'expires_in' => 900,
            'refresh_token' => 'sel.val',
         ],
         description: 'wire shape'
      );
      yield assert(
         assertion: str_contains(print_r($Grant, true), 'sel.val') === false,
         description: 'refresh token redacted from dumps'
      );
   }
);
