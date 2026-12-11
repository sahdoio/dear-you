<?php

namespace DearYou\tests\Unit\fixtures;


use SensitiveParameter;

use DearYou\Modules\Auth\Domain\Account;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Domain\Grant;
use DearYou\Modules\Auth\Domain\Ports\Tokens as TokensPort;
use DearYou\Modules\Auth\Domain\Rotation;


/**
 * In-memory fake of the Tokens port; `rotate()` answers with `$Next`.
 */
final class Tokens implements TokensPort
{
   // * Config
   public Rotation|Failure $Next = Failure::InvalidRefreshToken;

   // * Data
   /** @var array<int,string> */
   public array $forgotten = [];
   /** @var array<int,string> */
   public array $revoked = [];


   public function issue (Account $Account): Grant
   {
      // :
      return $this->grant($Account, "refresh-{$Account->id}");
   }

   public function rotate (#[SensitiveParameter] string $token): Rotation|Failure
   {
      // :
      return $this->Next;
   }

   public function grant (Account $Account, #[SensitiveParameter] string $refresh): Grant
   {
      // :
      return new Grant(access: "access-{$Account->id}", refresh: $refresh, expires: 900, user: $Account->id);
   }

   public function forget (#[SensitiveParameter] string $token): void
   {
      $this->forgotten[] = $token;
   }

   public function revoke (string $user): void
   {
      $this->revoked[] = $user;
   }
}
