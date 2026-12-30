<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TrainingReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $training;

    /**
     * Create a new notification instance.
     */
    public function __construct($training)
    {
        $this->training = $training;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pengingat Evaluasi Training 3 Bulan')
            ->greeting('Pengingat Evaluasi Training 3 Bulan')
            ->markdown('emails.training_reminder', [
                'training' => $this->training,
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $employeeName = $this->training->employee?->name ?? 'Karyawan';
        $employeeNik = $this->training->employee?->nik ?? '-';
        $deptCode = $this->training->employee?->dept_code ?? '-';
        $trainingDate = optional($this->training->last_training_at)->format('d-m-Y') ?? '-';

        return [
            'title' => 'Pengingat Evaluasi Training',
            'body' => "Training \"{$this->training->description}\" untuk {$employeeName} ({$employeeNik}) belum dievaluasi sejak {$trainingDate}.",
            'url' => route('employee_trainings.show', $this->training->id),
            'category' => 'warning',
            'icon' => 'bx bx-error',
            'employee_name' => $employeeName,
            'employee_nik' => $employeeNik,
            'dept_code' => $deptCode,
            'last_training_at' => $trainingDate,
        ];
    }
}
