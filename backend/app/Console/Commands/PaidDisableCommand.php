<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use Illuminate\Console\Command;

class PaidDisableCommand extends Command
{
    protected $signature = 'paid:disable';

    protected $description = 'Disable paid mode — bypasses subscription enforcement and hides monetization UI';

    public function handle(): int
    {
        $this->updateEnvValue('PAID_MODE_ENABLED', 'false');

        AppSetting::updateOrCreate([], ['paid_mode' => false]);

        $this->call('config:clear');

        $this->components->info('Paid mode disabled. All users now have full access.');

        return Command::SUCCESS;
    }

    private function updateEnvValue(string $key, string $value): void
    {
        $envPath = app()->environmentFilePath();
        $contents = file_get_contents($envPath);

        if (str_contains($contents, "{$key}=")) {
            $contents = preg_replace(
                "/^{$key}=.*/m",
                "{$key}={$value}",
                $contents
            );
        } else {
            $contents .= "\n{$key}={$value}\n";
        }

        file_put_contents($envPath, $contents);
    }
}
