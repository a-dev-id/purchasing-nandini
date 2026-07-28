<?php

namespace App\Livewire\Admin\Users;

use App\Models\Department;
use App\Models\User;
use App\Support\UserRoles;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Add User')]
class Create extends Component
{
    public string $name = '';

    public string $email = '';

    public string $department_id = '';

    public string $role = UserRoles::REQUESTER;

    public string $password = '';

    public string $password_confirmation = '';

    public bool $is_active = true;

    public function save(): mixed
    {
        $this->normalizeInput();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'string', 'email', 'max:191', 'unique:users,email'],
            'department_id' => [
                Rule::requiredIf($this->role !== UserRoles::ADMINISTRATOR),
                'nullable',
                'integer',
                'exists:departments,id',
            ],
            'role' => ['required', Rule::in(UserRoles::values())],
            'password' => ['required', 'confirmed', Password::defaults()],
            'is_active' => ['boolean'],
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'department_id' => $validated['department_id'] ?: null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'is_active' => $validated['is_active'],
        ]);

        session()->flash('success', 'User created successfully.');

        return redirect()->route('admin.users.index');
    }

    private function normalizeInput(): void
    {
        $this->name = trim($this->name);
        $this->email = Str::lower(trim($this->email));
    }

    public function render()
    {
        return view('livewire.admin.users.create', [
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'roles' => UserRoles::LABELS,
        ]);
    }
}
