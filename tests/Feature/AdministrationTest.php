<?php

namespace Tests\Feature;

use App\Livewire\Admin\Departments\Create as CreateDepartment;
use App\Livewire\Admin\Departments\Edit as EditDepartment;
use App\Livewire\Admin\Departments\Index as DepartmentIndex;
use App\Livewire\Admin\Users\Create as CreateUser;
use App\Livewire\Admin\Users\Edit as EditUser;
use App\Livewire\Auth\Login;
use App\Models\Department;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Support\UserRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_department_or_user_management(): void
    {
        $this->get('/admin/departments')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_an_active_administrator_can_access_department_and_user_management(): void
    {
        $administrator = $this->administrator();

        $this->actingAs($administrator)->get('/admin/departments')->assertOk();
        $this->actingAs($administrator)->get('/admin/users')->assertOk();
    }

    public function test_a_non_administrator_receives_forbidden_for_administration_routes(): void
    {
        $user = User::factory()->create(['role' => UserRoles::REQUESTER]);

        $this->actingAs($user)->get('/admin/departments')->assertForbidden();
        $this->actingAs($user)->get('/admin/users')->assertForbidden();
    }

    public function test_an_inactive_administrator_is_logged_out_of_protected_pages(): void
    {
        $administrator = $this->administrator(['is_active' => false]);

        $this->actingAs($administrator)
            ->get('/admin/users')
            ->assertRedirect('/login')
            ->assertSessionHas('error', 'Your account is inactive. Please contact an administrator.');

        $this->assertGuest();
    }

    public function test_an_administrator_can_create_a_department_with_trimmed_name(): void
    {
        $this->actingAs($this->administrator());

        Livewire::test(CreateDepartment::class)
            ->set('name', '  Information Technology  ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect('/admin/departments');

        $this->assertDatabaseHas('departments', ['name' => 'Information Technology']);
    }

    public function test_department_name_is_required_and_must_be_unique(): void
    {
        $this->actingAs($this->administrator());
        $department = Department::factory()->create(['name' => 'Finance']);

        Livewire::test(CreateDepartment::class)
            ->set('name', '   ')
            ->call('save')
            ->assertHasErrors(['name' => 'required']);

        Livewire::test(CreateDepartment::class)
            ->set('name', $department->name)
            ->call('save')
            ->assertHasErrors(['name' => 'unique']);
    }

    public function test_an_administrator_can_edit_a_department(): void
    {
        $this->actingAs($this->administrator());
        $department = Department::factory()->create(['name' => 'Old Name']);

        Livewire::test(EditDepartment::class, ['department' => $department])
            ->set('name', 'New Name')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect('/admin/departments');

        $this->assertDatabaseHas('departments', ['id' => $department->id, 'name' => 'New Name']);
    }

    public function test_an_unused_department_can_be_deleted(): void
    {
        $this->actingAs($this->administrator());
        $department = Department::factory()->create();

        Livewire::test(DepartmentIndex::class)
            ->call('delete', $department->id)
            ->assertRedirect('/admin/departments')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('departments', ['id' => $department->id]);
    }

    public function test_a_department_referenced_by_a_user_cannot_be_deleted(): void
    {
        $this->actingAs($this->administrator());
        $department = Department::factory()->create();
        User::factory()->create(['department_id' => $department->id]);

        Livewire::test(DepartmentIndex::class)
            ->call('delete', $department->id)
            ->assertRedirect('/admin/departments')
            ->assertSessionHas('error', 'This department cannot be deleted because it is already in use.');

        $this->assertDatabaseHas('departments', ['id' => $department->id]);
    }

    public function test_a_department_referenced_by_a_purchase_request_cannot_be_deleted(): void
    {
        $this->actingAs($this->administrator());
        $department = Department::factory()->create();
        PurchaseRequest::factory()->create(['department_id' => $department->id]);

        Livewire::test(DepartmentIndex::class)
            ->call('delete', $department->id)
            ->assertRedirect('/admin/departments')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('departments', ['id' => $department->id]);
    }

    public function test_an_administrator_can_create_a_user_with_a_hashed_password(): void
    {
        $this->actingAs($this->administrator());
        $department = Department::factory()->create();

        Livewire::test(CreateUser::class)
            ->set('name', 'New User')
            ->set('email', '  NEW.USER@EXAMPLE.TEST ')
            ->set('department_id', (string) $department->id)
            ->set('role', UserRoles::REQUESTER)
            ->set('password', 'Secure-password-123')
            ->set('password_confirmation', 'Secure-password-123')
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect('/admin/users');

        $user = User::query()->where('email', 'new.user@example.test')->firstOrFail();

        $this->assertTrue(Hash::check('Secure-password-123', $user->password));
        $this->assertNotSame('Secure-password-123', $user->password);
        $this->assertTrue($user->is_active);
    }

    public function test_duplicate_emails_and_invalid_roles_are_rejected(): void
    {
        $this->actingAs($this->administrator());
        $department = Department::factory()->create();
        $existing = User::factory()->create();

        Livewire::test(CreateUser::class)
            ->set('name', 'Duplicate Email')
            ->set('email', $existing->email)
            ->set('department_id', (string) $department->id)
            ->set('role', UserRoles::REQUESTER)
            ->set('password', 'Secure-password-123')
            ->set('password_confirmation', 'Secure-password-123')
            ->call('save')
            ->assertHasErrors(['email' => 'unique']);

        Livewire::test(CreateUser::class)
            ->set('name', 'Invalid Role')
            ->set('email', 'invalid.role@example.test')
            ->set('department_id', (string) $department->id)
            ->set('role', 'super_administrator')
            ->set('password', 'Secure-password-123')
            ->set('password_confirmation', 'Secure-password-123')
            ->call('save')
            ->assertHasErrors(['role' => 'in']);
    }

    public function test_a_department_assignment_must_reference_an_existing_department(): void
    {
        $this->actingAs($this->administrator());

        Livewire::test(CreateUser::class)
            ->set('name', 'Invalid Department')
            ->set('email', 'invalid.department@example.test')
            ->set('department_id', '999999')
            ->set('role', UserRoles::REQUESTER)
            ->set('password', 'Secure-password-123')
            ->set('password_confirmation', 'Secure-password-123')
            ->call('save')
            ->assertHasErrors(['department_id' => 'exists']);
    }

    public function test_department_is_required_for_non_administrators_but_optional_for_administrators(): void
    {
        $this->actingAs($this->administrator());

        Livewire::test(CreateUser::class)
            ->set('name', 'No Department Requester')
            ->set('email', 'requester@example.test')
            ->set('department_id', '')
            ->set('role', UserRoles::REQUESTER)
            ->set('password', 'Secure-password-123')
            ->set('password_confirmation', 'Secure-password-123')
            ->call('save')
            ->assertHasErrors(['department_id' => 'required']);

        Livewire::test(CreateUser::class)
            ->set('name', 'No Department Administrator')
            ->set('email', 'another.admin@example.test')
            ->set('department_id', '')
            ->set('role', UserRoles::ADMINISTRATOR)
            ->set('password', 'Secure-password-123')
            ->set('password_confirmation', 'Secure-password-123')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'another.admin@example.test',
            'department_id' => null,
            'role' => UserRoles::ADMINISTRATOR,
        ]);
    }

    public function test_an_administrator_can_edit_user_profile_department_and_role_without_changing_password(): void
    {
        $administrator = $this->administrator();
        $this->actingAs($administrator);
        $oldDepartment = Department::factory()->create();
        $newDepartment = Department::factory()->create();
        $user = User::factory()->create([
            'department_id' => $oldDepartment->id,
            'password' => 'existing-password',
        ]);
        $oldPassword = $user->password;

        Livewire::test(EditUser::class, ['user' => $user])
            ->set('name', 'Updated Name')
            ->set('email', 'UPDATED.USER@EXAMPLE.TEST')
            ->set('department_id', (string) $newDepartment->id)
            ->set('role', UserRoles::PURCHASING)
            ->set('password', '')
            ->set('password_confirmation', '')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect('/admin/users');

        $user->refresh();
        $this->assertSame('Updated Name', $user->name);
        $this->assertSame('updated.user@example.test', $user->email);
        $this->assertSame($newDepartment->id, $user->department_id);
        $this->assertSame(UserRoles::PURCHASING, $user->role);
        $this->assertSame($oldPassword, $user->password);
    }

    public function test_entering_a_new_password_updates_it_securely(): void
    {
        $this->actingAs($this->administrator());
        $user = User::factory()->create(['password' => 'existing-password']);

        Livewire::test(EditUser::class, ['user' => $user])
            ->set('password', 'New-secure-password-456')
            ->set('password_confirmation', 'New-secure-password-456')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('New-secure-password-456', $user->refresh()->password));
        $this->assertFalse(Hash::check('existing-password', $user->password));
    }

    public function test_an_inactive_user_cannot_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@example.test',
            'password' => 'valid-password',
            'is_active' => false,
        ]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'valid-password')
            ->call('login')
            ->assertHasErrors(['email' => 'Your account is inactive. Please contact an administrator.']);

        $this->assertGuest();
    }

    public function test_a_logged_in_user_is_logged_out_after_deactivation(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get('/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHas('error', 'Your account is inactive. Please contact an administrator.');

        $this->assertGuest();
    }

    public function test_an_administrator_cannot_deactivate_their_own_account(): void
    {
        $administrator = $this->administrator();
        $this->actingAs($administrator);

        Livewire::test(EditUser::class, ['user' => $administrator])
            ->set('is_active', false)
            ->call('save')
            ->assertHasErrors(['is_active']);

        $this->assertTrue($administrator->fresh()->is_active);
    }

    public function test_an_administrator_cannot_remove_their_own_administrator_role(): void
    {
        $administrator = $this->administrator();
        $this->actingAs($administrator);

        Livewire::test(EditUser::class, ['user' => $administrator])
            ->set('role', UserRoles::REQUESTER)
            ->set('department_id', (string) Department::factory()->create()->id)
            ->call('save')
            ->assertHasErrors(['role']);

        $this->assertSame(UserRoles::ADMINISTRATOR, $administrator->fresh()->role);
    }

    public function test_the_final_active_administrator_remains_active_and_an_administrator(): void
    {
        $administrator = $this->administrator();
        $this->actingAs($administrator);

        Livewire::test(EditUser::class, ['user' => $administrator])
            ->set('is_active', false)
            ->call('save')
            ->assertHasErrors();

        Livewire::test(EditUser::class, ['user' => $administrator])
            ->set('role', UserRoles::PURCHASING)
            ->set('department_id', (string) Department::factory()->create()->id)
            ->call('save')
            ->assertHasErrors();

        $administrator->refresh();
        $this->assertTrue($administrator->is_active);
        $this->assertSame(UserRoles::ADMINISTRATOR, $administrator->role);
    }

    public function test_an_active_administrator_can_reactivate_an_inactive_user(): void
    {
        $this->actingAs($this->administrator());
        $user = User::factory()->create(['is_active' => false]);

        Livewire::test(EditUser::class, ['user' => $user])
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_navigation_only_shows_administration_links_to_administrators(): void
    {
        $administrator = $this->administrator();
        $user = User::factory()->create(['role' => UserRoles::REQUESTER]);

        $this->actingAs($administrator)
            ->get('/dashboard')
            ->assertSee('Users')
            ->assertSee('Departments');

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertDontSee('/admin/users', false)
            ->assertDontSee('/admin/departments', false);
    }

    /** @param array<string, mixed> $attributes */
    private function administrator(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'department_id' => null,
            'role' => UserRoles::ADMINISTRATOR,
            'is_active' => true,
        ], $attributes));
    }
}
