<?php

use App\Models\Routine;
use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url(as: 'search', except: '')]
    public string $search = '';

    /**
     * Filter and paginate the authenticated user's custom routines.
     */
    #[Computed]
    public function routines()
    {
        return Routine::query()
            ->ownedBy($this->owner())
            ->when($this->search, function ($query): void {
                $query->where('name', 'like', '%'.Str::lower($this->search).'%');
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * Delete an owned custom routine after authorization and confirmation.
     */
    public function delete(int $id): void
    {
        $routine = Routine::query()
            ->ownedBy($this->owner())
            ->findOrFail($id);

        $this->authorize('delete', $routine);

        $routine->delete();

        $this->dispatch('custom-routine-deleted');
    }

    /**
     * Reset pagination when the search changes.
     */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Resolve the authenticated owner.
     */
    private function owner(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 401);

        return $user;
    }
};
?>

<div>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">My Routines</h1>
            <p class="mt-2 max-w-lg text-sm leading-6 text-muted dark:text-[#a3a69d]">
                Build and manage routines that are private to your account.
            </p>
        </div>

        <a
            href="{{ route('custom-routines.create') }}"
            class="inline-flex h-11 items-center justify-center rounded-lg bg-pine px-5 text-sm font-semibold text-white transition-colors hover:bg-pine-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:focus-visible:ring-[#8fb7a3] dark:focus-visible:ring-offset-[#0f1210]"
        >
            New routine
        </a>
    </div>

    <div class="mt-8">
        <input
            wire:model.live.debounce.300ms="search"
            type="search"
            placeholder="Search your routines..."
            aria-label="Search your routines"
            class="h-11 w-full rounded-lg border border-field bg-white px-3.5 text-[15px] text-ink shadow-[0_1px_1px_rgba(23,25,21,0.03)] outline-none transition-colors placeholder:text-faint focus:border-pine focus:ring-2 focus:ring-pine/15 dark:border-[#606b61] dark:bg-[#101411] dark:text-[#f0f1ec] dark:placeholder:text-[#7f867c] dark:focus:border-[#8fb7a3] dark:focus:ring-[#8fb7a3]/15 sm:max-w-sm"
        >
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-line bg-white dark:border-[#2a312b] dark:bg-[#171b18]">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-[#f8f9f6] text-xs font-semibold uppercase text-muted dark:border-[#2a312b] dark:bg-[#1f251f] dark:text-[#a3a69d]">
                    <tr>
                        <th class="px-5 py-3 font-medium">Name</th>
                        <th class="px-5 py-3 font-medium">Description</th>
                        <th class="px-5 py-3 text-right font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line dark:divide-[#2a312b]">
                    @forelse ($this->routines as $routine)
                        <tr wire:key="custom-routine-{{ $routine->id }}">
                            <td class="px-5 py-3.5 font-medium">{{ $routine->name }}</td>
                            <td class="px-5 py-3.5 text-muted dark:text-[#a3a69d]">
                                {{ $routine->description ?: 'No description provided.' }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a
                                        href="{{ route('custom-routines.show', $routine) }}"
                                        class="inline-flex h-8 items-center rounded-lg px-2.5 text-xs font-medium text-muted transition-colors hover:bg-[#f1f3ef] hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 dark:text-[#a3a69d] dark:hover:bg-[#232a24] dark:hover:text-[#f0f1ec]"
                                    >
                                        View
                                    </a>

                                    <a
                                        href="{{ route('custom-routines.edit', $routine) }}"
                                        class="inline-flex h-8 items-center rounded-lg px-2.5 text-xs font-medium text-muted transition-colors hover:bg-[#f1f3ef] hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 dark:text-[#a3a69d] dark:hover:bg-[#232a24] dark:hover:text-[#f0f1ec]"
                                    >
                                        Edit
                                    </a>

                                    <button
                                        type="button"
                                        wire:click="delete({{ $routine->id }})"
                                        wire:confirm="Are you sure you want to delete this routine?"
                                        class="inline-flex h-8 items-center rounded-lg px-2.5 text-xs font-medium text-red-700 transition-colors hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600/40 dark:text-red-300 dark:hover:bg-red-950/40"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-sm text-muted dark:text-[#a3a69d]">
                                No custom routines found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->routines->hasPages())
            <div class="border-t border-line px-5 py-4 dark:border-[#2a312b]">
                {{ $this->routines->links() }}
            </div>
        @endif
    </div>
</div>
