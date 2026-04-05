<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use Illuminate\Console\Command;

class PaidEnableCommand extends Command
{
    protected $signature = 'paid:enable';

    protected $description = 'Enable paid mode — activates subscription enforcement and monetization UI';

    public function handle(): int
    {
        $this->updateEnvValue('PAID_MODE_ENABLED', 'true');

        AppSetting::updateOrCreate([], ['paid_mode' => true]);

        $this->call('config:clear');

        $this->components->info('Paid mode enabled. Subscription enforcement is now active.');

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
