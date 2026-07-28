<?php

namespace App\Livewire\Admin\Users;

use App\Models\Department;
use App\Models\User;
use App\Support\UserRoles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Edit User')]
class Edit extends Component
{
    public User $user;

    public string $name = '';

    public string $email = '';

    public string $department_id = '';

    public string $role = UserRoles::REQUESTER;

    public string $password = '';

    public string $password_confirmation = '';

    public bool $is_active = true;

    public function mount(User $user): void
    {
        $this->user = $user;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->department_id = $user->department_id ? (string) $user->department_id : '';
        $this->role = $user->role;
        $this->is_active = $user->is_active;
    }

    public function save(): mixed
    {
        $this->normalizeInput();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => [
                'required',
                'string',
                'email',
                'max:191',
                Rule::unique('users', 'email')->ignore($this->user),
            ],
            'department_id' => [
                Rule::requiredIf($this->role !== UserRoles::ADMINISTRATOR),
                'nullable',
                'integer',
                'exists:departments,id',
            ],
            'role' => ['required', Rule::in(UserRoles::values())],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'is_active' => ['boolean'],
        ]);

        DB::transaction(function () use ($validated): void {
            $user = User::query()->lockForUpdate()->findOrFail($this->user->id);
            $activeAdministratorIds = User::query()
                ->where('role', UserRoles::ADMINISTRATOR)
                ->where('is_active', true)
                ->lockForUpdate()
                ->pluck('id');

            if ($user->is(auth()->user()) && ! $validated['is_active']) {
                throw ValidationException::withMessages([
                    'is_active' => 'You cannot deactivate your own account.',
                ]);
            }

            if ($user->is(auth()->user()) && $validated['role'] !== UserRoles::ADMINISTRATOR) {
                throw ValidationException::withMessages([
                    'role' => 'You cannot remove your own administrator role.',
                ]);
            }

            $removesActiveAdministrator = $user->role === UserRoles::ADMINISTRATOR
                && $user->is_active
                && ($validated['role'] !== UserRoles::ADMINISTRATOR || ! $validated['is_active']);

            if ($removesActiveAdministrator && $activeAdministratorIds->count() === 1) {
                $field = ! $validated['is_active'] ? 'is_active' : 'role';

                throw ValidationException::withMessages([
                    $field => 'The final active administrator cannot be deactivated or assigned another role.',
                ]);
            }

            $user->fill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'department_id' => $validated['department_id'] ?: null,
                'role' => $validated['role'],
                'is_active' => $validated['is_active'],
            ]);

            if ($validated['password'] ?? null) {
                $user->password = Hash::make($validated['password']);
            }

            $user->save();
        });

        $this->reset('password', 'password_confirmation');
        session()->flash('success', 'User updated successfully.');

        return redirect()->route('admin.users.index');
    }

    private function normalizeInput(): void
    {
        $this->name = trim($this->name);
        $this->email = Str::lower(trim($this->email));
    }

    public function render()
    {
        return view('livewire.admin.users.edit', [
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'roles' => UserRoles::LABELS,
        ]);
    }
}
