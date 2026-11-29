<?php

namespace App\Models\User;

use App\Traits\LogsDomainActivity;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    use LogsDomainActivity;
}
