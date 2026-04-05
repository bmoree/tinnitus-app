<?php

namespace App\Models;

use App\Enums\GenerationStatus;
use App\Events\GenerationCompleted;
use App\Events\GenerationFailed;
use App\Events\GenerationStarted;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Generation extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'type',
        'status',
        'input',
        'result_url',
        'result_file_id',
        'error',
        'started_at',
        'completed_at',
        'failed_at',
        'attempts',
    ];

    protected function casts(): array
    {
        return [
            'status' => GenerationStatus::class,
            'input' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'failed_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resultFile(): BelongsTo
    {
        return $this->belongsTo(File::class, 'result_file_id');
    }

    /**
     * Whether this generation is in the pending state.
     */
    public function isPending(): bool
    {
        return $this->status === GenerationStatus::Pending;
    }

    /**
     * Whether this generation is currently processing.
     */
    public function isProcessing(): bool
    {
        return $this->status === GenerationStatus::Processing;
    }

    /**
     * Whether this generation has completed successfully.
     */
    public function isCompleted(): bool
    {
        return $this->status === GenerationStatus::Completed;
    }

    /**
     * Whether this generation has failed.
     */
    public function isFailed(): bool
    {
        return $this->status === GenerationStatus::Failed;
    }

    /**
     * Transition the generation to processing state, increment attempts, and dispatch GenerationStarted event.
     */
    public function markAsProcessing(): void
    {
        $this->status = GenerationStatus::Processing;
        $this->started_at = now();
        $this->attempts = $this->attempts + 1;
        $this->save();

        GenerationStarted::dispatch($this);
    }

    /**
     * Transition the generation to completed state and dispatch GenerationCompleted event.
     */
    public function markAsCompleted(string $resultUrl, ?File $resultFile = null): void
    {
        $this->status = GenerationStatus::Completed;
        $this->result_url = $resultUrl;
        $this->result_file_id = $resultFile?->id;
        $this->completed_at = now();
        $this->save();

        GenerationCompleted::dispatch($this);
    }

    /**
     * Transition the generation to failed state and dispatch GenerationFailed event.
     */
    public function markAsFailed(string $error): void
    {
        $this->status = GenerationStatus::Failed;
        $this->error = $error;
        $this->failed_at = now();
        $this->save();

        GenerationFailed::dispatch($this);
    }
}
