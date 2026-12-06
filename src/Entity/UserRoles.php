<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Entity;

enum UserRoles
{
    case ROLE_USER;
    case ROLE_ADMIN;
    case ROLE_SUPER_ADMIN;
}
