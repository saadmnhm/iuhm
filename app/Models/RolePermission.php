<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RolePermission extends Model
{
    use SoftDeletes;

    protected $fillable = ['role_name', 'module_key', 'category', 'action', 'scope_type', 'scope_value'];

    /**
     * Legacy wildcard row: no category/action means "all actions on the module".
     */
    public function isLegacyWildcard(): bool
    {
        return empty($this->action) && empty($this->category);
    }
}
