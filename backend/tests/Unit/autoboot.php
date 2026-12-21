<?php

use Bootgly\ACI\Tests\Suite;


return new Suite(
   // * Config
   autoBoot: __DIR__,
   autoInstance: true,
   autoReport: true,
   autoSummarize: true,
   exitOnFailure: true,
   // * Data
   suiteName: 'Unit',
   tests: [
      '1.1-account-normalize',
      '1.2-grant-export',
      '1.3-problem-shape',
      '2.1-register-account',
      '2.2-authenticate-account',
      '2.3-refresh-session',
      '2.4-end-session-and-profile',
      '2.5-create-account',
      '2.6-check-status',
      '3.1-container-injection',
      '3.2-action-registration',
   ]
);
