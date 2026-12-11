<?php

use Bootgly\ADI\Databases\SQL\Builder\Expression;
use Bootgly\ADI\Databases\SQL\Schema\Auxiliaries\Keys;
use Bootgly\ADI\Databases\SQL\Schema\Auxiliaries\Types;
use Bootgly\ADI\Databases\SQL\Schema\Blueprint;
use Bootgly\ADI\Databases\SQL\Schema\Migrating;
use Bootgly\ADI\Databases\SQL\Schema\Migration;


/**
 * Accounts — the credential columns follow the `Bootgly\API\Security\Users`
 * store contract (id, email, password, email_verified_at).
 */
return new Migration(
   Up: function (Migrating $Schema) {
      return $Schema->create('users', function (Blueprint $Table): void {
         $Table->add('id', Types::BigInteger)
            ->generate()
            ->constrain(Keys::Primary);
         $Table->add('name', Types::String)
            ->limit(120)
            ->default = '';
         // ! Stored normalized (trimmed + lowercase) — the unique index is case-insensitive in practice
         $Table->add('email', Types::String)
            ->limit(254)
            ->constrain(Keys::Unique);
         // ! Argon2id hash — never the raw password
         $Table->add('password', Types::String)
            ->limit(255);
         // ! Epoch seconds — stamped by Users->confirm()
         $Verified = $Table->add('email_verified_at', Types::BigInteger);
         $Verified->nullable = true;
         $Table->add('created_at', Types::Timestamp)->default = new Expression('CURRENT_TIMESTAMP');
      });
   },
   Down: function (Migrating $Schema) {
      return $Schema->drop('users');
   }
);
