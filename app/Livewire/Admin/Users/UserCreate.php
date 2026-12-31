<?php

namespace App\Livewire\Admin\Users;

use App\Application\Employee\UseCases\SearchEmployees;
use App\Application\User\DTOs\UserData;
use App\Application\User\UseCases\CreateUser;
use App\Livewire\Admin\Users\Concerns\HasRoleCatalog;
use App\Presentation\Http\Requests\UserRequest;
use Livewire\Component;

class UserCreate extends Component
{
    use HasRoleCatalog;

    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public bool $active = true;

    /** @var string[] */
    public array $selectedRoles = [];
    
    public ?int $employeeId = null;
    public string $employeeSearch = '';
    public array $employeeOptions = [];
    public ?string $selectedEmployeeLabel = null;

    protected function rules(): array
    {
        return UserRequest::storeRules();
    }

    protected function messages(): array
    {
        return UserRequest::messagesArray();
    }

    public function updatedEmployeeSearch(SearchEmployees $searchEmployees): void
    {
        $term = trim($this->employeeSearch);
        if ($term === '') {
            $this->employeeOptions = [];
            return;
        }

        $summaries = $searchEmployees->execute($term);
        $this->employeeOptions = array_map(function ($summary) {
            return [
                'id' => $summary->id,
                'nik' => $summary->nik,
                'name' => $summary->name,
                'branch' => $summary->branch,
                'dept_code' => $summary->deptCode,
            ];
        }, $summaries);
    }

    public function selectEmployee(int $employeeId): void
    {
        $option = collect($this->employeeOptions)->firstWhere('id', $employeeId);
        if (! $option) return;

        $this->employeeId = $option['id'];
        $this->selectedEmployeeLabel = sprintf('%s - %s (%s)', $option['nik'], $option['name'], $option['branch'] ?? '-');
        $this->employeeSearch = $option['nik'] . ' - ' . $option['name'];
        $this->employeeOptions = [];
    }

    public function clearEmployee(): void
    {
        $this->employeeId = null;
        $this->selectedEmployeeLabel = null;
        $this->employeeSearch = '';
        $this->employeeOptions = [];
    }

    public function save(CreateUser $createUser): void
    {
        $this->authorize('user.create');
        $this->validate();

        $dto = new UserData(
            name: $this->name, 
            email: $this->email, 
            password: $this->password, 
            roles: $this->selectedRoles, 
            active: $this->active, 
            employeeId: $this->employeeId
        );

        try {
            $createUser->execute($dto);
        } catch (\DomainException $e) {
            $this->addError('email', $e->getMessage());
            return;
        }

        if (! empty($this->selectedRoles)) {
            $createdUser = \App\Infrastructure\Persistence\Eloquent\Models\User::where('email', $this->email)->first();
            if ($createdUser) {
                activity('security')
                    ->event('roles_assigned')
                    ->causedBy(auth()->user())
                    ->performedOn($createdUser)
                    ->withProperties(['roles' => array_values($this->selectedRoles)])
                    ->log("Assigned initial roles to {$createdUser->email}");
            }
        }

        session()->flash('success', 'User created successfully.');
        $this->redirectRoute('admin.users.index');
    }

    public function render()
    {
        return view('livewire.admin.users.user-create');
    }
}
