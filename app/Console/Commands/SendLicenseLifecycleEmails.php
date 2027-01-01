<?php

namespace App\Console\Commands;

use App\Models\License;
use App\Models\LicenseNotification;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendLicenseLifecycleEmails extends Command
{
    protected $signature = 'licenses:lifecycle-emails';

    protected $description = 'Send license expiry reminders, expired notices and failed payment emails';

    public function handle(NotificationService $notifications): int
    {
        $sent = 0;

        License::with(['plan', 'order'])
            ->where('status', '!=', 'revoked')
            ->whereNotNull('expires_at')
            ->orderBy('id')
            ->chunkById(100, function ($licenses) use ($notifications, &$sent) {
                foreach ($licenses as $license) {
                    $expires = $license->expires_at;

                    if ($expires === null) {
                        continue;
                    }

                    if ($expires->isFuture()) {
                        $days = (int) ceil(now()->diffInSeconds($expires, false) / 86400);
                        $days = max(1, $days);

                        $threshold = null;

                        foreach ([1, 3, 7] as $limit) {
                            if ($days <= $limit) {
                                $threshold = $limit;
                                break;
                            }
                        }

                        if ($threshold === null) {
                            continue;
                        }

                        if (LicenseNotification::claim($license, 'expiry_'.$threshold, $expires->toDateString())) {
                            $notifications->licenseExpiring($license, $threshold);
                            $sent++;
                        }

                        continue;
                    }

                    if ($license->status === 'active') {
                        $license->update(['status' => 'expired']);
                    }

                    if (LicenseNotification::claim($license, 'expired', $expires->toDateString())) {
                        $notifications->licenseExpired($license);
                        $sent++;
                    }
                }
            });

        $this->info('Sent '.$sent.' license '.($sent === 1 ? 'email' : 'emails').'.');

        return self::SUCCESS;
    }
}
