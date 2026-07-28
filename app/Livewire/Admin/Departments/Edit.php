<?php

namespace App\Livewire\Admin\Departments;

use App\Models\Department;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Edit Department')]
class Edit extends Component
{
    public Department $department;

    public string $name = '';

    public function mount(Department $department): void
    {
        $this->department = $department;
        $this->name = $department->name;
    }

    public function save(): mixed
    {
        $this->name = trim($this->name);

        $validated = $this->validate([
            'name' => [
                'required',
                'string',
                'max:191',
                Rule::unique('departments', 'name')->ignore($this->department),
            ],
        ]);

        $this->department->update($validated);
        session()->flash('success', 'Department updated successfully.');

        return redirect()->route('admin.departments.index');
    }

    public function render()
    {
        return view('livewire.admin.departments.edit');
    }
}
