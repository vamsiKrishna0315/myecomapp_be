<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CookieConsentLog;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

final class CookieConsentLogPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CookieConsentLog');
    }

    public function view(AuthUser $authUser, CookieConsentLog $cookieConsentLog): bool
    {
        return $authUser->can('View:CookieConsentLog');
    }

    public function create(AuthUser $authUser): bool
    {
        return false;
    }

    public function update(AuthUser $authUser, CookieConsentLog $cookieConsentLog): bool
    {
        return false;
    }

    public function delete(AuthUser $authUser, CookieConsentLog $cookieConsentLog): bool
    {
        return $authUser->can('Delete:CookieConsentLog');
    }
}

