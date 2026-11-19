<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Entity;

enum UserRoles
{
    case ROLE_USER;
    case ROLE_ADMIN;
    case ROLE_SUPER_ADMIN;
}
