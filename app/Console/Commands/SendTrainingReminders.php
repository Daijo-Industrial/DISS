<?php

namespace App\Console\Commands;

use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Models\EmployeeTraining;
use App\Notifications\TrainingReminderNotification;
use Illuminate\Console\Command;

class SendTrainingReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'send:training-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send reminders for unevaluated trainings due for 3-month evaluation';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $trainings = EmployeeTraining::query()
            ->dueForEvaluation()
            ->with('employee.department')
            ->get();

        if ($trainings->isEmpty()) {
            $this->info('No due unevaluated employee trainings found.');

            return self::SUCCESS;
        }

        $usersToBeNotified = User::permission('training.manage')->get();

        if ($usersToBeNotified->isEmpty()) {
            $this->warn('No users with training.manage permission found.');

            return self::SUCCESS;
        }

        $sentCount = 0;

        foreach ($trainings as $training) {
            if (! $training->employee) {
                continue;
            }

            foreach ($usersToBeNotified as $user) {
                $user->notify(new TrainingReminderNotification($training));
                $sentCount++;
            }
        }

        $this->info("Sent {$sentCount} training reminder notification(s) for {$trainings->count()} due training(s).");

        return self::SUCCESS;
    }
}
