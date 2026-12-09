<?php

use App\Models\Exercise;
use App\Models\User;
use Livewire\Component;

new class extends Component
{
    public int $exerciseId;

    public bool $liked = false;

    public int $likeCount = 0;

    /**
     * Toggle the authenticated user's like for the exercise.
     */
    public function toggle(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $exercise = Exercise::query()->findOrFail($this->exerciseId);
        $changes = $user->likedExercises()->toggle($exercise->id);

        $this->liked = $changes['attached'] !== [];
        $this->likeCount = $exercise->likers()->count();

        $this->dispatch(
            'exercise-like-toggled',
            exerciseId: $exercise->id,
            liked: $this->liked,
            likeCount: $this->likeCount,
        );
    }
};
?>

<button
    type="button"
    wire:click="toggle"
    wire:loading.attr="disabled"
    aria-pressed="{{ $liked ? 'true' : 'false' }}"
    aria-label="{{ $liked ? 'Unlike' : 'Like' }} exercise"
    class="inline-flex h-7 shrink-0 items-center gap-1.5 rounded-lg border border-line bg-white px-2 text-xs font-medium text-muted transition-colors hover:border-pine/40 hover:text-pine focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 disabled:opacity-60 dark:border-[#2a312b] dark:bg-[#171b18] dark:text-[#a3a69d] dark:hover:border-[#8fb7a3]/40 dark:hover:text-[#9bc5b0]"
>
    <span aria-hidden="true">{{ $liked ? '♥' : '♡' }}</span>
    <span>{{ $liked ? 'Liked' : 'Like' }}</span>
    <span class="text-[11px] text-muted dark:text-[#a3a69d]">{{ $likeCount }}</span>
</button>
