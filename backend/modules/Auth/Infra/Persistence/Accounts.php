<?php

namespace DearYou\Modules\Auth\Infra\Persistence;


use DateTimeInterface;
use SensitiveParameter;

use Bootgly\ADI\Databases\SQL\Builder\Auxiliaries\Operators;
use Bootgly\ADI\Databases\SQL\Builder\Identifier;
use Bootgly\ADI\Databases\SQL\Transaction;
use Bootgly\API\Security\Password;
use Bootgly\API\Security\Users;
use DearYou\Modules\Auth\Domain\Account;
use DearYou\Modules\Auth\Domain\Ports\Accounts as AccountsPort;
use DearYou\Modules\Auth\Infra\Persistence\Models\User;
use DearYou\Modules\Shared\Infra\Database;


/**
 * PostgreSQL account repository.
 *
 * Credentials go through the native `Bootgly\API\Security\Users` store
 * (Argon2id, uniform timing, rehash-on-verify); profile columns through the ORM.
 */
final class Accounts implements AccountsPort
{
   // * Config
   private Database $Database;
   private Password $Password;

   // * Metadata
   private Transaction $Transaction {
      get => $this->Database->Transaction;
   }
   private Users $Users {
      get => new Users($this->Transaction, $this->Password);
   }


   public function __construct (Database $Database, Password $Password = new Password)
   {
      // * Config
      $this->Database = $Database;
      $this->Password = $Password;
   }

   public function enroll (string $name, string $email, #[SensitiveParameter] string $password): null|Account
   {
      // @ Credentials — the unique e-mail index is the only duplicate gate
      $id = $this->Users->enroll($email, $password);
      // ?
      if ($id === null) {
         return null;
      }

      // @ Profile columns
      $this->Transaction->await($this->Transaction->query(
         $this->Transaction
            ->table(new Identifier('users'))
            ->update()
            ->set(new Identifier('name'), $name)
            ->filter(new Identifier('id'), Operators::Equal, $id)
      ));

      // :
      return $this->find($id);
   }

   public function verify (string $email, #[SensitiveParameter] string $password): null|Account
   {
      $Identity = $this->Users->verify($email, $password);
      // ?
      if ($Identity === null) {
         return null;
      }

      // :
      return $this->find($Identity->id);
   }

   public function find (string $id): null|Account
   {
      $Repository = $this->Transaction->map(User::class);
      $Mapped = $Repository->hydrate(
         $this->Transaction->await($Repository->find((int) $id))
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
