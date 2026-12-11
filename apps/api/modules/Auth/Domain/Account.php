<?php

namespace DearYou\Modules\Auth\Domain;


use function mb_strtolower;
use function trim;


/**
 * An authenticated (or freshly enrolled) Dear You account — never carries the
 * password hash.
 */
final class Account
{
   // * Data
   public private(set) string $id;
   public private(set) string $name;
   public private(set) string $email;
   public private(set) bool $verified;
   public private(set) null|string $created;


   public function __construct (
      string $id,
      string $name,
      string $email,
      bool $verified = false,
      null|string $created = null
   )
   {
      // * Data
      $this->id = $id;
      $this->name = $name;
      $this->email = $email;
      $this->verified = $verified;
      $this->created = $created;
   }

   /**
    * Normalize an e-mail for storage and lookup (trim + lowercase).
    */
   public static function normalize (string $email): string
   {
      // :
      return mb_strtolower(trim($email));
   }
}
