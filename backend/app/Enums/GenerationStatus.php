<?php

namespace App\Enums;

enum GenerationStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';

    /**
     * Returns a human-readable label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            GenerationStatus::Pending => 'Pending',
            GenerationStatus::Processing => 'Processing',
            GenerationStatus::Completed => 'Completed',
            GenerationStatus::Failed => 'Failed',
        };
    }
}
