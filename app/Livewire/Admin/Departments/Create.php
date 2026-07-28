<?php

namespace App\Livewire\Admin\Departments;

use App\Models\Department;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Add Department')]
class Create extends Component
{
    public string $name = '';

    public function save(): mixed
    {
        $this->name = trim($this->name);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:191', 'unique:departments,name'],
        ]);

        Department::query()->create($validated);
        session()->flash('success', 'Department created successfully.');

        return redirect()->route('admin.departments.index');
    }

    public function render()
    {
        return view('livewire.admin.departments.create');
    }
}
