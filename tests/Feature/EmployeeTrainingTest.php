<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Eloquent\Models\Department;
use App\Infrastructure\Persistence\Eloquent\Models\Employee;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Livewire\EmployeeTrainings\Index as EmployeeTrainingsIndex;
use App\Models\EmployeeTraining;
use App\Notifications\TrainingReminderNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EmployeeTrainingTest extends TestCase
{
    use RefreshDatabase;

    private User $viewer;

    private User $manager;

    private User $unauthorized;

    private Department $deptHr;

    private Department $deptProd;

    private Employee $employeeA;

    private Employee $employeeB;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('training.view', 'web');
        Permission::findOrCreate('training.manage', 'web');

        $this->deptHr = Department::factory()->create([
            'dept_no' => 'HR01',
            'name' => 'PERSONALIA',
            'code' => 'HR',
            'is_active' => true,
        ]);

        $this->deptProd = Department::factory()->create([
            'dept_no' => 'PR01',
            'name' => 'PRODUCTION',
            'code' => 'PR',
            'is_active' => true,
        ]);

        $this->employeeA = Employee::factory()->create([
            'id' => 1001,
            'nik' => 'EMP001',
            'name' => 'Budi Santoso',
            'dept_code' => $this->deptHr->dept_no,
        ]);

        $this->employeeB = Employee::factory()->create([
            'id' => 1002,
            'nik' => 'EMP002',
            'name' => 'Siti Aminah',
            'dept_code' => $this->deptProd->dept_no,
        ]);

        $this->unauthorized = User::factory()->create();

        $this->viewer = User::factory()->create();
        $this->viewer->givePermissionTo('training.view');

        $this->manager = User::factory()->create();
        $this->manager->givePermissionTo(['training.view', 'training.manage']);
    }

    public function test_permissions_are_enforced_on_routes(): void
    {
        $training = EmployeeTraining::create([
            'employee_id' => $this->employeeA->id,
            'description' => 'Safety Induction',
            'last_training_at' => Carbon::today()->subDays(10),
            'evaluated' => false,
        ]);

        // Unauthorized user
        $this->actingAs($this->unauthorized)->get(route('employee_trainings.index'))->assertForbidden();
        $this->actingAs($this->unauthorized)->get(route('employee_trainings.show', $training))->assertForbidden();

        // Viewer can view index & show, cannot mutate
        $this->actingAs($this->viewer)->get(route('employee_trainings.index'))->assertOk();
        $this->actingAs($this->viewer)->get(route('employee_trainings.show', $training))->assertOk();
        $this->actingAs($this->viewer)->get(route('employee_trainings.create'))->assertForbidden();
        $this->actingAs($this->viewer)->post(route('employee_trainings.store'), [])->assertForbidden();
        $this->actingAs($this->viewer)->get(route('employee_trainings.edit', $training))->assertForbidden();
        $this->actingAs($this->viewer)->put(route('employee_trainings.update', $training), [])->assertForbidden();
        $this->actingAs($this->viewer)->patch(route('employee_trainings.evaluate', $training))->assertForbidden();
        $this->actingAs($this->viewer)->delete(route('employee_trainings.destroy', $training))->assertForbidden();

        // Manager can access create & edit
        $this->actingAs($this->manager)->get(route('employee_trainings.create'))->assertOk();
        $this->actingAs($this->manager)->get(route('employee_trainings.edit', $training))->assertOk();
    }

    public function test_manager_can_create_update_evaluate_and_delete_training_and_activity_is_logged(): void
    {
        $this->actingAs($this->manager)
            ->post(route('employee_trainings.store'), [
                'employee_id' => $this->employeeA->id,
                'description' => 'ISO 9001 Awareness',
                'last_training_at' => Carbon::today()->subDays(30)->format('Y-m-d'),
                'evaluated' => '0',
            ])
            ->assertRedirect(route('employee_trainings.index'));

        $training = EmployeeTraining::firstOrFail();
        $this->assertSame($this->employeeA->id, $training->employee->id);
        $this->assertFalse($training->evaluated);

        $this->actingAs($this->manager)
            ->put(route('employee_trainings.update', $training), [
                'employee_id' => $this->employeeA->id,
                'description' => 'ISO 9001 Refresher',
                'last_training_at' => Carbon::today()->subDays(30)->format('Y-m-d'),
                'evaluated' => '0',
            ])
            ->assertRedirect(route('employee_trainings.index'));

        $training->refresh();
        $this->assertSame('ISO 9001 Refresher', $training->description);

        $this->actingAs($this->manager)
            ->patch(route('employee_trainings.evaluate', $training))
            ->assertRedirect(route('employee_trainings.index'));

        $training->refresh();
        $this->assertTrue($training->evaluated);

        // Show page renders Activity History
        $this->actingAs($this->viewer)
            ->get(route('employee_trainings.show', $training))
            ->assertOk()
            ->assertSee('Activity History')
            ->assertSee('ISO 9001 Refresher');

        $this->actingAs($this->manager)
            ->delete(route('employee_trainings.destroy', $training))
            ->assertRedirect(route('employee_trainings.index'));

        $this->assertDatabaseMissing('employee_trainings', ['id' => $training->id]);
    }

    public function test_livewire_index_filters_searches_sorts_and_blocks_unauthorized_mutations(): void
    {
        $dueTraining = EmployeeTraining::create([
            'employee_id' => $this->employeeA->id,
            'description' => 'K3 Dasar',
            'last_training_at' => Carbon::today()->subDays(80),
            'evaluated' => false,
        ]);

        $evaluatedTraining = EmployeeTraining::create([
            'employee_id' => $this->employeeB->id,
            'description' => '5S Workshop',
            'last_training_at' => Carbon::today()->subDays(20),
            'evaluated' => true,
        ]);

        $this->actingAs($this->viewer);

        Livewire::test(EmployeeTrainingsIndex::class)
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Aminah')
            ->assertDontSee('Add Training')
            ->set('search', 'EMP002')
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso')
            ->set('search', '')
            ->set('department', $this->deptHr->dept_no)
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Aminah')
            ->set('department', '')
            ->set('status', 'due')
            ->assertSee('K3 Dasar')
            ->assertDontSee('5S Workshop')
            ->call('evaluate', $dueTraining->id)
            ->assertForbidden();

        $this->actingAs($this->manager);

        Livewire::test(EmployeeTrainingsIndex::class)
            ->assertSee('Add Training')
            ->call('evaluate', $dueTraining->id)
            ->assertOk();

        $this->assertTrue($dueTraining->fresh()->evaluated);

        Livewire::test(EmployeeTrainingsIndex::class)
            ->call('delete', $evaluatedTraining->id)
            ->assertOk();

        $this->assertDatabaseMissing('employee_trainings', ['id' => $evaluatedTraining->id]);
    }

    public function test_send_training_reminders_notifies_only_training_managers_for_due_unevaluated_trainings(): void
    {
        Notification::fake();

        $due = EmployeeTraining::create([
            'employee_id' => $this->employeeA->id,
            'description' => 'Machine Safety',
            'last_training_at' => Carbon::today()->subDays(75),
            'evaluated' => false,
        ]);

        // Not due yet
        EmployeeTraining::create([
            'employee_id' => $this->employeeB->id,
            'description' => 'Onboarding',
            'last_training_at' => Carbon::today()->subDays(30),
            'evaluated' => false,
        ]);

        // Already evaluated
        EmployeeTraining::create([
            'employee_id' => $this->employeeB->id,
            'description' => 'Fire Drill',
            'last_training_at' => Carbon::today()->subDays(100),
            'evaluated' => true,
        ]);

        $this->artisan('send:training-reminders')
            ->assertSuccessful();

        Notification::assertSentTo($this->manager, TrainingReminderNotification::class, function ($notification) use ($due) {
            $payload = $notification->toArray($this->manager);

            return $notification->training->id === $due->id
                && $payload['category'] === 'warning'
                && $payload['title'] === 'Pengingat Evaluasi Training'
                && str_contains($payload['url'], '/employee_trainings/' . $due->id);
        });

        Notification::assertNotSentTo($this->viewer, TrainingReminderNotification::class);
        Notification::assertNotSentTo($this->unauthorized, TrainingReminderNotification::class);
        Notification::assertCount(1);
    }
}
