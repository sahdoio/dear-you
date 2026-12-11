<?php

namespace DearYou\Auth;


use function mb_strtolower;
use function trim;
use DateTimeInterface;
use SensitiveParameter;

use Bootgly\ADI\Databases\SQL;
use Bootgly\ADI\Databases\SQL\Builder\Auxiliaries\Operators;
use Bootgly\ADI\Databases\SQL\Builder\Identifier;
use Bootgly\ADI\Databases\SQL\Transaction;
use Bootgly\API\Security\Password;
use Bootgly\API\Security\Users;
use DearYou\Models\User;


/**
 * Account registry — enrollment, credential verification and profile lookup.
 *
 * Wraps the native `Bootgly\API\Security\Users` credential store (Argon2id,
 * uniform timing, rehash-on-verify) and adds the Dear You profile columns.
 * Transport-agnostic: never receives Request/Response.
 */
class Accounts
{
   // * Config
   public private(set) SQL|Transaction $Database;

   // * Data
   protected Users $Users;


   public function __construct (SQL|Transaction $Database, Password $Password = new Password)
   {
      // * Config
      $this->Database = $Database;

      // * Data
      $this->Users = new Users($Database, $Password);
   }

   /**
    * Normalize an e-mail for storage and lookup (trim + lowercase).
    */
   public static function normalize (string $email): string
   {
      // :
      return mb_strtolower(trim($email));
   }

   /**
    * Enroll a new account.
    *
    * @return null|Account `null` when the e-mail is already registered.
    */
   public function register (string $name, string $email, #[SensitiveParameter] string $password): null|Account
   {
      $email = self::normalize($email);
      $name = trim($name);

      // @ Credentials — the unique e-mail index is the only duplicate gate
      $id = $this->Users->enroll($email, $password);
      // ?
      if ($id === null) {
         return null;
      }

      // @ Profile columns
      $this->Database->await($this->Database->query(
         $this->Database
            ->table(new Identifier('users'))
            ->update()
            ->set(new Identifier('name'), $name)
            ->filter(new Identifier('id'), Operators::Equal, $id)
      ));

      // :
      return $this->find($id);
   }

   /**
    * Verify credentials (uniform answer for unknown e-mail and wrong password).
    */
   public function authenticate (string $email, #[SensitiveParameter] string $password): null|Account
   {
      $Identity = $this->Users->verify(self::normalize($email), $password);
      // ?
      if ($Identity === null) {
         return null;
      }

      // :
      return $this->find($Identity->id);
   }

   /**
    * Look up an account by id.
    */
   public function find (string $id): null|Account
   {
      $Repository = $this->Database->map(User::class);
      $Mapped = $Repository->hydrate(
         $this->Database->await($Repository->find((int) $id))
      );
      $User = $Mapped->entities[0] ?? null;
      // ?
      if ($User instanceof User === false) {
         return null;
      }

      // :
      return new Account(
         id: (string) $User->id,
         name: $User->name,
         email: $User->email,
         verified: $User->verified !== null,
         created: $User->CreatedAt?->format(DateTimeInterface::ATOM)
      );
   }
}
