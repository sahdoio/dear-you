<?php

use Bootgly\ACI\Tests\Suite\Test;
use DearYou\Modules\Auth\App\UseCases\RefreshSession;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Domain\Grant;
use DearYou\Modules\Auth\Domain\Rotation;
use DearYou\tests\Unit\fixtures\Accounts;
use DearYou\tests\Unit\fixtures\Tokens;


return new Test(
   description: 'RefreshSession grants a new pair, forwards token failures and revokes orphaned sessions',
   test: function () {
      $Accounts = new Accounts;
      $Accounts->enroll('Ana', 'ana@dearyou.test', 'secret-pass-1');
      $Tokens = new Tokens;
      $UseCase = new RefreshSession($Accounts, $Tokens);

      $Tokens->Next = new Rotation(user: '1', refresh: 'rotated');
      $Result = $UseCase->execute('old');
      yield assert(
         assertion: $Result instanceof Grant && $Result->refresh === 'rotated' && $Result->access === 'access-1',
         description: 'rotation ⇒ grant with the rotated refresh token'
      );

      $Tokens->Next = Failure::RefreshTokenReused;
      yield assert(assertion: $UseCase->execute('old') === Failure::RefreshTokenReused, description: 'reuse is forwarded');

      $Tokens->Next = Failure::InvalidRefreshToken;
      yield assert(assertion: $UseCase->execute('old') === Failure::InvalidRefreshToken, description: 'invalid is forwarded');

      $Tokens->Next = new Rotation(user: '99', refresh: 'rotated');
      yield assert(
         assertion: $UseCase->execute('old') === Failure::InvalidRefreshToken && $Tokens->revoked === ['99'],
         description: 'vanished account ⇒ every session revoked + InvalidRefreshToken'
      );
   }
);
