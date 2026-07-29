<?php

namespace MaksimM\CompositePrimaryKeys\Tests\Stubs;

use Illuminate\Database\Eloquent\Model;

class TestPermission extends Model
{
    protected $table = 'permissions';

    public $timestamps = false;

    protected $primaryKey = 'permission_id';

    protected $fillable = [
        'name',
    ];
}
