<?php

namespace DearYou\Modules\Auth\App\Http\Resources;


use DearYou\Modules\Auth\Domain\Account;
use Web\API\Resource;


/**
 * Public API shape of an account — never exposes credentials.
 */
class Users extends Resource
{
   /**
    * @param Account|array<array-key,mixed> $Entity
    * @return array{id:string, name:string, email:string, email_verified:bool, created_at:null|string}
    */
   public function transform (object|array $Entity): array
   {
      /** @var Account $Entity */
      // :
      return [
         'id' => $Entity->id,
         'name' => $Entity->name,
         'email' => $Entity->email,
         'email_verified' => $Entity->verified,
         'created_at' => $Entity->created,
      ];
   }
}
