<?php

namespace DearYou\Modules\Auth\Infra\Persistence\Models;


use DateTimeImmutable;

use Bootgly\ADI\Databases\SQL\Model\Column;
use Bootgly\ADI\Databases\SQL\Model\Key;
use Bootgly\ADI\Databases\SQL\Model\Table;


#[Table('users')]
class User
{
   // * Data
   #[Key]
   public null|int $id = null;

   #[Column]
   public string $name = '';

   #[Column]
   public string $email = '';

   // ! Argon2id hash — never serialized
   #[Column]
   public string $password = '';

   #[Column('email_verified_at', nullable: true)]
   public null|int $verified = null;

   #[Column('created_at', insert: false, update: false, generated: true, nullable: true)]
   public null|DateTimeImmutable $CreatedAt = null;
}
