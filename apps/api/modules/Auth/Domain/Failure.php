<?php

namespace DearYou\Modules\Auth\Domain;


/**
 * Expected business outcomes of the auth use cases that are not a success.
 *
 * Returned (never thrown) so that side effects — e.g. revoking every session
 * on refresh token reuse — commit before the caller reports the failure.
 * The backing value is the stable machine `code` exposed by the API.
 */
enum Failure: string
{
   case EmailTaken = 'email_taken';
   case InvalidCredentials = 'invalid_credentials';
   case InvalidRefreshToken = 'invalid_refresh_token';
   case RefreshTokenReused = 'refresh_token_reused';
   case Unauthenticated = 'unauthenticated';
}
