<?php

namespace DearYou\Auth;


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
}
