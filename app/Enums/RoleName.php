<?php

namespace App\Enums;

enum RoleName: string
{
    case Superuser = 'superuser';
    case Admin = 'admin';
    case Moderator = 'moderator';
    case User = 'user';
}
