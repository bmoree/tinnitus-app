<?php

namespace App\Jobs;

use App\Models\Generation;

/**
 * Concrete example job for testing the AI generation pipeline.
 * Products replace this class with their own AI API call logic.
 */
class ExampleGenerationJob extends GenerationJob
{
    /**
     * Simulate an AI API call by sleeping briefly and returning a JSON result.
     */
    protected function execute(Generation $generation): string
    {
        sleep(2);

        return json_encode([
            'result' => 'Example generation completed',
            'generated_at' => now()->toISOString(),
        ]);
    }

    protected function resultMimeType(): string
    {
        return 'application/json';
    }

    protected function resultExtension(): string
    {
        return 'json';
    }
}
