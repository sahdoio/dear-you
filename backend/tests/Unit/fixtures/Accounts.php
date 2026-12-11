<?php

namespace DearYou\tests\Unit\fixtures;


use function count;
use SensitiveParameter;

use DearYou\Modules\Auth\Domain\Account;
use DearYou\Modules\Auth\Domain\Ports\Accounts as AccountsPort;


/**
 * In-memory fake of the Accounts port.
 */
final class Accounts implements AccountsPort
{
   // * Data
   /** @var array<string,array{Account,string}> */
   public array $rows = [];
   /** @var array<int,array{string,string}> */
   public array $enrolled = [];


   public function enroll (string $name, string $email, #[SensitiveParameter] string $password): null|Account
   {
      $this->enrolled[] = [$name, $email];
      // ?
      foreach ($this->rows as [$Account]) {
         if ($Account->email === $email) {
            return null;
         }
      }

      $Account = new Account(id: (string) (count($this->rows) + 1), name: $name, email: $email);
      $this->rows[$Account->id] = [$Account, $password];

      // :
      return $Account;
   }

   public function verify (string $email, #[SensitiveParameter] string $password): null|Account
   {
      foreach ($this->rows as [$Account, $secret]) {
         // ?
         if ($Account->email === $email && $secret === $password) {
            return $Account;
         }
      }

      // :
      return null;
   }

   public function find (string $id): null|Account
   {
      // :
      return $this->rows[$id][0] ?? null;
   }
}
