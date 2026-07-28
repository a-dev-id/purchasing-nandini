<?php

namespace App\Livewire\Admin\Departments;

use App\Models\Department;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Departments')]
class Index extends Component
{
    use WithPagination;

    public function delete(int $departmentId): mixed
    {
        $department = Department::query()
            ->withCount(['users', 'purchaseRequests'])
            ->findOrFail($departmentId);

        if ($department->users_count > 0 || $department->purchase_requests_count > 0) {
            session()->flash('error', 'This department cannot be deleted because it is already in use.');

            return redirect()->route('admin.departments.index');
        }

        try {
            $department->delete();
            session()->flash('success', 'Department deleted successfully.');
        } catch (QueryException) {
            session()->flash('error', 'This department cannot be deleted because it is already in use.');
        }

        return redirect()->route('admin.departments.index');
    }

    public function render()
    {
        return view('livewire.admin.departments.index', [
            'departments' => Department::query()
                ->withCount(['users', 'purchaseRequests'])
                ->orderBy('name')
                ->paginate(15),
        ]);
    }
}
