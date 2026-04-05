<?php

namespace App\Jobs;

use App\Models\File;
use App\Models\Generation;
use App\Services\FileService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

abstract class GenerationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    public $backoff = [10, 30, 60];

    public $timeout = 120;

    public function __construct(public readonly string $generationId)
    {
        $this->onQueue('generations');
    }

    /**
     * Perform the AI API call and return the result content as a string.
     * Subclasses implement their specific AI logic here.
     */
    abstract protected function execute(Generation $generation): string;

    /**
     * Return the MIME type for the result file (e.g. 'application/json', 'audio/mpeg').
     */
    abstract protected function resultMimeType(): string;

    /**
     * Return the file extension for the result file (e.g. 'json', 'mp3').
     */
    abstract protected function resultExtension(): string;

    /**
     * Handle the job — runs the full generation lifecycle.
     *
     * Lifecycle: load generation → markAsProcessing → execute → store to DO Spaces
     *            → create File record → markAsCompleted with signed URL
     *            On failure: markAsFailed after max retries
     */
    public function handle(FileService $fileService): void
    {
        $generation = Generation::find($this->generationId);

        if (! $generation || (! $generation->isPending() && ! $generation->isProcessing())) {
            return;
        }

        $generation->markAsProcessing();

        try {
            $result = $this->execute($generation);

            $disk = config('storage.disk');
            $path = $generation->user_id.'/generations/'.$generation->id.'.'.$this->resultExtension();

            Storage::disk($disk)->put($path, $result);

            $file = File::create([
                'user_id' => $generation->user_id,
                'disk' => $disk,
                'path' => $path,
                'filename' => $generation->type.'.'.$this->resultExtension(),
                'mime_type' => $this->resultMimeType(),
                'size' => strlen($result),
            ]);

            $signedUrl = $fileService->signedUrl($file);

            $generation->markAsCompleted($signedUrl, $file);
        } catch (\Throwable $e) {
            if ($this->attempts() >= $this->tries) {
                $generation->markAsFailed($e->getMessage());
            }

            throw $e;
        }
    }

    /**
     * Handle job failure after all retries are exhausted.
     * Marks the generation as failed if it hasn't been marked already.
     */
    public function failed(?\Throwable $exception): void
    {
        $generation = Generation::find($this->generationId);

        if ($generation && ! $generation->isFailed()) {
            $generation->markAsFailed($exception?->getMessage() ?? 'Job failed');
        }

        Log::error('GenerationJob failed', [
            'generation_id' => $this->generationId,
            'job' => static::class,
            'error' => $exception?->getMessage(),
        ]);
    }
}
