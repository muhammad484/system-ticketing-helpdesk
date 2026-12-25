<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\Role;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\InteractsWithHelpdesk;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use InteractsWithHelpdesk, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedMaster();
        $this->admin = $this->admin();
        $this->actingAs($this->admin);
    }

    // ---- Users ----

    public function test_admin_creates_a_user_with_hashed_password(): void
    {
        $this->post('/master/users', [
            'name' => 'Karyawan Baru', 'email' => 'baru@example.test', 'password' => 'rahasia123',
            'role_id' => Role::where('role', Role::USER)->value('id_role'),
            'department_id' => Department::query()->value('id_department'),
        ])->assertRedirect(route('master.users.index'))->assertSessionHas('success');

        $user = User::where('email', 'baru@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_user_validation(): void
    {
        $this->post('/master/users', ['name' => '', 'email' => 'bukan-email', 'password' => '123'])
            ->assertSessionHasErrors(['name', 'email', 'password', 'role_id', 'department_id']);

        $this->post('/master/users', [
            'name' => 'Dobel', 'email' => $this->admin->email, 'password' => 'rahasia123',
            'role_id' => $this->admin->role_id, 'department_id' => $this->admin->department_id,
        ])->assertSessionHasErrors('email');
    }

    public function test_update_without_password_keeps_the_old_password(): void
    {
        $user = $this->employee(['password' => 'password-lama']);

        $this->put("/master/users/{$user->getKey()}", [
            'name' => 'Nama Diganti', 'email' => $user->email,
            'role_id' => $user->role_id, 'department_id' => $user->department_id, 'password' => '',
        ])->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Nama Diganti', $user->name);
        $this->assertTrue(Hash::check('password-lama', $user->password));
    }

    public function test_admin_cannot_change_own_role_or_delete_self(): void
    {
        $this->put("/master/users/{$this->admin->getKey()}", [
            'name' => $this->admin->name, 'email' => $this->admin->email,
            'role_id' => Role::where('role', Role::USER)->value('id_role'),
            'department_id' => $this->admin->department_id,
        ])->assertSessionHas('error');

        $this->assertTrue($this->admin->refresh()->isAdmin());

        $this->delete("/master/users/{$this->admin->getKey()}")->assertSessionHas('error');
        $this->assertModelExists($this->admin);
    }

    public function test_user_with_ticket_history_cannot_be_deleted(): void
    {
        $owner = $this->employee();
        $this->makeTicket($owner);
        $free = $this->employee();

        $this->delete("/master/users/{$owner->getKey()}")->assertSessionHas('error');
        $this->assertModelExists($owner);

        $this->delete("/master/users/{$free->getKey()}")->assertSessionHas('success');
        $this->assertModelMissing($free);
    }

    // ---- Roles ----

    public function test_core_roles_are_protected_but_custom_roles_are_editable(): void
    {
        $core = Role::where('role', Role::ADMIN)->firstOrFail();

        $this->put("/master/roles/{$core->getKey()}", ['name' => 'Superadmin'])->assertSessionHas('error');
        $this->delete("/master/roles/{$core->getKey()}")->assertSessionHas('error');
        $this->assertSame(Role::ADMIN, $core->refresh()->role);

        $this->post('/master/roles', ['name' => 'Auditor'])->assertSessionHas('success');
        $custom = Role::where('role', 'Auditor')->firstOrFail();

        $this->put("/master/roles/{$custom->getKey()}", ['name' => 'Auditor Internal'])->assertSessionHas('success');
        $this->assertSame('Auditor Internal', $custom->refresh()->role);

        $this->delete("/master/roles/{$custom->getKey()}")->assertSessionHas('success');
        $this->assertModelMissing($custom);
    }

    public function test_role_names_must_be_unique(): void
    {
        $this->post('/master/roles', ['name' => Role::ADMIN])->assertSessionHasErrors('name');
    }

    // ---- Statuses ----

    public function test_core_statuses_are_protected(): void
    {
        $open = Status::where('status', Status::OPEN)->firstOrFail();

        $this->put("/master/statuses/{$open->getKey()}", ['name' => 'Baru'])->assertSessionHas('error');
        $this->delete("/master/statuses/{$open->getKey()}")->assertSessionHas('error');
        $this->assertSame(Status::OPEN, $open->refresh()->status);

        $this->post('/master/statuses', ['name' => 'Escalated'])->assertSessionHas('success');
        $this->assertDatabaseHas('status', ['status' => 'Escalated']);
    }

    // ---- Departments ----

    public function test_department_crud_and_in_use_guard(): void
    {
        $this->post('/master/departments', ['name' => 'Legal'])->assertSessionHas('success');
        $legal = Department::where('department', 'Legal')->firstOrFail();

        $this->put("/master/departments/{$legal->getKey()}", ['name' => 'Legal & Compliance'])->assertSessionHas('success');
        $this->assertSame('Legal & Compliance', $legal->refresh()->department);

        $this->employee(['department_id' => $legal->getKey()]);
        $this->delete("/master/departments/{$legal->getKey()}")->assertSessionHas('error');
        $this->assertModelExists($legal);

        $empty = Department::create(['department' => 'Kosong']);
        $this->delete("/master/departments/{$empty->getKey()}")->assertSessionHas('success');
    }

    // ---- Categories ----

    public function test_category_crud_with_description_and_in_use_guard(): void
    {
        $this->post('/master/categories', ['name' => 'Keamanan', 'description' => 'Insiden keamanan'])->assertSessionHas('success');
        $category = Category::where('categories', 'Keamanan')->firstOrFail();
        $this->assertSame('Insiden keamanan', $category->description);

        $this->put("/master/categories/{$category->getKey()}", ['name' => 'Keamanan Siber', 'description' => null])->assertSessionHas('success');
        $this->assertSame('Keamanan Siber', $category->refresh()->categories);

        $this->makeTicket($this->employee(), attributes: ['category_id' => $category->getKey()]);
        $this->delete("/master/categories/{$category->getKey()}")->assertSessionHas('error');
        $this->assertModelExists($category);
    }

    public function test_master_pages_render_with_records(): void
    {
        foreach (['users', 'roles', 'departments', 'categories', 'statuses'] as $page) {
            $this->get("/master/{$page}")->assertOk()->assertViewHas('records');
        }
    }
}
