<?php

namespace MaksimM\CompositePrimaryKeys\Tests;

use DB;
use MaksimM\CompositePrimaryKeys\Eloquent\Relationships\CompositeBelongsToMany;
use MaksimM\CompositePrimaryKeys\Tests\Stubs\TestBinaryRole;
use MaksimM\CompositePrimaryKeys\Tests\Stubs\TestPermission;

class BinaryBelongsToManyTest extends CompositeKeyBaseUnit
{
    private function role()
    {
        return TestBinaryRole::find(md5(1, true));
    }

    private function permission($name)
    {
        return TestPermission::create(['name' => $name]);
    }

    /** @test */
    public function validateRelationInstantiation()
    {
        $this->assertInstanceOf(CompositeBelongsToMany::class, $this->role()->permissions());
    }

    /** @test */
    public function validateAttach()
    {
        $role = $this->role();
        $permission = $this->permission('edit');

        $role->permissions()->attach($permission->permission_id);

        $rows = DB::table('binary_role_permissions')->get();
        $this->assertCount(1, $rows);
        $this->assertEquals(md5(1, true), $rows->first()->role_id);
        $this->assertEquals($permission->permission_id, $rows->first()->permission_id);
        $this->assertCount(1, $role->permissions()->get());
    }

    /** @test */
    public function validateDetach()
    {
        $role = $this->role();
        $permission = $this->permission('edit');
        $role->permissions()->attach($permission->permission_id);

        $role->permissions()->detach($permission->permission_id);

        $this->assertCount(0, DB::table('binary_role_permissions')->get());
    }

    /**
     * The pivot query has to apply wherePivotNull constraints, otherwise a
     * constrained detach silently widens to every row of the relation.
     *
     * @test
     */
    public function validateDetachHonoursWherePivotNull()
    {
        $role = $this->role();
        $active = $this->permission('edit');
        $revoked = $this->permission('delete');

        $role->permissions()->attach($active->permission_id);
        $role->permissions()->attach($revoked->permission_id, ['revoked_at' => '2026-01-01 00:00:00']);

        $role->permissions()->wherePivotNull('revoked_at')->detach();

        $rows = DB::table('binary_role_permissions')->get();
        $this->assertCount(1, $rows);
        $this->assertEquals($revoked->permission_id, $rows->first()->permission_id);
    }

    /**
     * The parent key has to be qualified, otherwise the pivot query breaks down
     * as soon as the column name exists in more than one joined table.
     *
     * @test
     */
    public function validateQualifiedForeignPivotKey()
    {
        $this->assertStringContainsString(
            'binary_role_permissions"."role_id',
            $this->role()->permissions()->newPivotQuery()->toSql()
        );
    }
}
