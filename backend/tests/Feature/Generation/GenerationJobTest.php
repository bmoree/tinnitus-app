<?php

namespace Tests\Feature\Generation;

use App\Enums\GenerationStatus;
use App\Events\GenerationCompleted;
use App\Events\GenerationFailed;
use App\Fakes\StorageFake;
use App\Jobs\ExampleGenerationJob;
use App\Models\Generation;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class GenerationJobTest extends TestCase
{
    public function test_generation_factory_creates_pending_record(): void
    {
        $user = User::factory()->create();

        $generation = Generation::factory()->create([
            'user_id' => $user->id,
            'status' => GenerationStatus::Pending,
        ]);

        $this->assertEquals(GenerationStatus::Pending, $generation->status);
        $this->assertDatabaseHas('generations', [
            'id' => $generation->id,
            'status' => GenerationStatus::Pending->value,
        ]);
    }

    public function test_completed_job_sets_status_and_result_url(): void
    {
        StorageFake::setUp();
        $user = User::factory()->create();

        $generation = Generation::factory()->create([
            'user_id' => $user->id,
            'type' => 'test_generation',
        ]);

        $job = new ExampleGenerationJob($generation->id);
        app()->call([$job, 'handle'], [
            'fileService' => app(\App\Services\FileService::class),
        ]);

        $generation->refresh();
        $this->assertEquals(GenerationStatus::Completed, $generation->status);
        $this->assertNotNull($generation->result_url);
        $this->assertNotNull($generation->completed_at);
    }

    public function test_failed_job_sets_status_and_error(): void
    {
        $user = User::factory()->create();

        $generation = Generation::factory()->create([
            'user_id' => $user->id,
        ]);

        $generation->markAsFailed('Test error message');

        $generation->refresh();
        $this->assertEquals(GenerationStatus::Failed, $generation->status);
        $this->assertEquals('Test error message', $generation->error);
        $this->assertNotNull($generation->failed_at);
    }

    public function test_generation_completed_event_is_fired(): void
    {
        StorageFake::setUp();
        Event::fake([GenerationCompleted::class]);
        $user = User::factory()->create();

        $generation = Generation::factory()->create([
            'user_id' => $user->id,
            'type' => 'test_generation',
        ]);

        $job = new ExampleGenerationJob($generation->id);
        app()->call([$job, 'handle'], [
            'fileService' => app(\App\Services\FileService::class),
        ]);

        Event::assertDispatched(GenerationCompleted::class, function ($event) use ($generation) {
            return $event->generation->id === $generation->id;
        });
    }

    public function test_generation_failed_event_is_fired_after_max_retries(): void
    {
        Event::fake([GenerationFailed::class]);
        $user = User::factory()->create();

        $generation = Generation::factory()->create([
            'user_id' => $user->id,
        ]);

        $generation->markAsFailed('Max retries exceeded');

        Event::assertDispatched(GenerationFailed::class, function ($event) use ($generation) {
            return $event->generation->id === $generation->id;
        });
    }
}
