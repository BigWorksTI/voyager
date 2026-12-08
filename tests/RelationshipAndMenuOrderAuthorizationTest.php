<?php

namespace TCG\Voyager\Tests;

use Illuminate\Support\Facades\Auth;
use TCG\Voyager\Models\DataRow;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;

/**
 * addRelationship, deleteRelationship e order_item respondiam a qualquer
 * usuário do painel: bastava o browse_admin do middleware.
 */
class RelationshipAndMenuOrderAuthorizationTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        Auth::loginUsingId(1);
    }

    public function testAddRelationshipRequiresBrowseBread()
    {
        $this->revoke('browse_bread');
        $rows = DataRow::count();

        $this->post(route('voyager.bread.relationship'), [
            'data_type_id'            => 1,
            'relationship_type'       => 'belongsTo',
            'relationship_model'      => Role::class,
            'relationship_table'      => 'roles',
            'relationship_column'     => 'role_id',
            'relationship_key'        => 'id',
            'relationship_label'      => 'name',
            'relationship_pivot'      => '',
            'relationship_taggable'   => '',
        ])->assertResponseStatus(403);

        $this->assertSame($rows, DataRow::count());
    }

    public function testDeleteRelationshipRequiresBrowseBread()
    {
        $this->revoke('browse_bread');
        $row = DataRow::first();

        $this->get(route('voyager.bread.delete_relationship', $row->id))
            ->assertResponseStatus(403);

        $this->assertNotNull(DataRow::find($row->id));
    }

    public function testOrderMenuRequiresEditMenus()
    {
        $this->revoke('edit_menus');
        $before = MenuItem::where('menu_id', 1)->orderBy('order')->pluck('id')->all();

        $this->post(route('voyager.menus.order_item', ['menu' => 1]), [
            'order' => json_encode(array_map(fn ($id) => ['id' => $id], array_reverse($before))),
        ])->assertResponseStatus(403);

        $this->assertSame($before, MenuItem::where('menu_id', 1)->orderBy('order')->pluck('id')->all());
    }

    public function testOrderOfMissingMenuIsNotFound()
    {
        $this->post(route('voyager.menus.order_item', ['menu' => 999999]), ['order' => '[]'])
            ->assertResponseStatus(404);
    }

    /** Tira a permissão do papel do usuário logado e recarrega o usuário. */
    private function revoke(string $key): void
    {
        Role::find(1)->permissions()->detach(Permission::where('key', $key)->firstOrFail()->id);

        Auth::setUser(Auth::user()->fresh());
    }
}
