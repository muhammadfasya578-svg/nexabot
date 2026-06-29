<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Notification;
use App\Mail\TokenWarningMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendTokenWarning extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notify:token-warning {user_id=50}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a token usage warning notification and email to a specific user';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $userId = $this->argument('user_id');
        $user = User::find($userId);

        if (!$user) {
            $this->error("User with ID {$userId} not found.");
            return self::FAILURE;
        }

        $this->info("Sending warning to: {$user->name} ({$user->email})");

        // 1. Create database notification
        Notification::create([
            'user_id' => $user->id,
            'type' => 'token_warning',
            'title' => 'Peringatan Penggunaan Token',
            'message' => 'Sistem mendeteksi penggunaan token analisis gambar yang berlebihan selama 3 hari ke belakang yang menyebabkan pengurasan token.',
            'data' => [
                'activity' => 'image_analysis',
                'timeframe' => '3_days'
            ]
        ]);
        $this->info('Database notification created successfully.');

        // 2. Send email
        Mail::to($user->email)->send(new TokenWarningMail($user));
        $this->info('Warning email sent successfully.');

        return self::SUCCESS;
    }
}
