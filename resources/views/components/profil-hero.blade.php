@props([
    'user' => null,
    'warga' => null,
    'roleLabel' => 'Masyarakat Desa',
    'wilayahLabel' => null,
    'avatarRoute',
    'editHref' => '#form-data-pribadi',
    'editClick' => null,
    'navigateEdit' => false,
])

@php
    use Illuminate\Support\Facades\Storage;
    use Spatie\Activitylog\Models\Activity;

    $profilUser = $user ?? auth()->user();
    $profilUser?->loadMissing(['warga.rt', 'wilayah']);
    $profilWarga = $warga ?? $profilUser?->warga;

    $nameParts = preg_split('/\s+/', trim((string) ($profilUser?->name ?? 'U')), -1, PREG_SPLIT_NO_EMPTY);
    $initials = collect($nameParts)->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    if ($initials === '') {
        $initials = 'U';
    }

    $avatarUrl = null;
    if (filled($profilUser?->avatar)) {
        $rawAvatar = (string) $profilUser->avatar;
        if (str_starts_with($rawAvatar, 'http://') || str_starts_with($rawAvatar, 'https://')) {
            $avatarUrl = $rawAvatar;
        } elseif (Storage::disk('public')->exists($rawAvatar)) {
            $avatarUrl = Storage::disk('public')->url($rawAvatar);
        }
    }

    $resolvedWilayahLabel = $wilayahLabel ?? ($profilWarga?->rt?->nama ?? ($profilUser?->wilayah?->nama ?? $roleLabel));

    $activityQuery = $profilUser
        ? Activity::query()->where('causer_id', $profilUser->id)->where('causer_type', $profilUser->getMorphClass())
        : null;
    $activityCount = $activityQuery ? (clone $activityQuery)->count() : 0;
    $lastActivity = $activityQuery ? (clone $activityQuery)->latest()->first() : null;
    $uploadInputId = 'sigap-avatar-upload-' . ($profilUser?->id ?? 'self');
@endphp

<section
    x-data="{ toastMsg: '', showToast: false, triggerToast(msg) { this.toastMsg = msg; this.showToast = true; setTimeout(() => this.showToast = false, 2400); } }"
    class="relative mt-2 overflow-hidden rounded-[22px] bg-gradient-to-br from-primary-light via-primary-softer to-white shadow-soft ring-1 ring-primary/10"
>
    {{-- Decorative blobs --}}
    <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-primary-soft/[0.20] blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-20 right-1/3 h-48 w-48 rounded-full bg-secondary/[0.22] blur-3xl"></div>

    {{-- Hero cover pattern --}}
    <div class="absolute inset-x-0 top-0 h-[100px] bg-gradient-to-r from-primary via-primary-mid to-primary-dark opacity-95">
        <div
            class="absolute inset-0 opacity-20"
            style="background-image: radial-gradient(circle at 20% 40%, white 1px, transparent 1px), radial-gradient(circle at 60% 70%, white 1px, transparent 1px); background-size: 32px 32px;"
        ></div>
    </div>

    <div class="relative px-5 pb-5 pt-[52px] sm:px-6 sm:pt-[60px] lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
            {{-- Avatar + Form Upload Foto --}}
            <form
                method="POST"
                action="{{ $avatarRoute }}"
                enctype="multipart/form-data"
                class="relative -mt-[52px] shrink-0 self-center sm:mt-0 sm:self-auto"
            >
                @csrf
                <div class="avatar-ring relative flex h-[100px] w-[100px] items-center justify-center rounded-full bg-white p-1 shadow-lift ring-1 ring-primary/10">
                    @if ($avatarUrl)
                        <img
                            src="{{ $avatarUrl }}"
                            alt="Foto profil {{ $profilUser?->name }}"
                            class="h-full w-full rounded-full object-cover"
                        />
                    @else
                        <div class="flex h-full w-full items-center justify-center rounded-full bg-gradient-to-br from-primary-mid via-primary to-primary-dark">
                            <span class="font-heading text-[32px] font-extrabold text-white tracking-tightest">
                                {{ $initials }}
                            </span>
                        </div>
                    @endif
                </div>
                <button
                    type="button"
                    onclick="document.getElementById('{{ $uploadInputId }}')?.click()"
                    class="absolute -bottom-1 -right-1 flex h-8 w-8 items-center justify-center rounded-full bg-white text-primary shadow-md ring-1 ring-primary/15 transition hover:bg-primary hover:text-white cursor-pointer"
                    aria-label="Ganti foto profil"
                    title="Ganti foto profil"
                >
                    <i data-lucide="camera" class="h-4 w-4"></i>
                </button>
                <input
                    id="{{ $uploadInputId }}"
                    type="file"
                    name="avatar"
                    accept="image/png,image/jpeg"
                    class="hidden"
                    onchange="if (this.files.length) this.form.submit()"
                />
            </form>

            {{-- Info --}}
            <div class="min-w-0 flex-1 pb-1 text-center sm:text-left">
                <div class="flex flex-wrap items-center justify-center gap-2 sm:justify-start">
                    <h2 class="font-heading text-[22px] font-extrabold leading-tight tracking-tightest text-ink sm:text-[26px] lg:text-[28px] truncate">
                        {{ $profilUser?->name }}
                    </h2>
                    <span class="inline-flex items-center gap-1 rounded-full bg-primary/10 px-2.5 py-1 text-[11px] font-bold text-primary ring-1 ring-primary/15">
                        <i data-lucide="shield-check" class="h-3 w-3"></i>
                        {{ $roleLabel }}
                    </span>
                </div>

                <p class="mt-1 text-[13px] text-ink-soft">
                    <i data-lucide="mail" class="mr-1 inline h-3.5 w-3.5 text-ink-muted"></i>
                    <span>{{ $profilUser?->email }}</span>
                    @if ($profilUser?->no_hp)
                        <span class="mx-2 hidden text-primary/20 sm:inline">&bull;</span>
                        <span class="mt-1 inline-block sm:mt-0 tabular-nums">
                            <i data-lucide="phone" class="mr-1 inline h-3.5 w-3.5 text-ink-muted"></i>
                            {{ $profilUser->no_hp }}
                        </span>
                    @endif
                </p>

                <p class="mt-1.5 flex flex-wrap items-center justify-center gap-1 text-[11px] text-ink-muted sm:justify-start">
                    <i data-lucide="calendar-days" class="h-3 w-3"></i>
                    <span>Bergabung sejak {{ $profilUser?->created_at?->translatedFormat('d F Y') ?? '-' }}</span>
                    <span class="mx-1 text-primary/20">&bull;</span>
                    <span class="flex items-center gap-1">
                        <span class="relative flex h-1.5 w-1.5">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-success opacity-60"></span>
                            <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-success"></span>
                        </span>
                        Aktif sekarang
                    </span>
                </p>
            </div>

            {{-- Action buttons --}}
            <div class="flex items-center gap-2 self-center sm:self-auto shrink-0">
                <button
                    type="button"
                    @click="navigator.clipboard?.writeText(window.location.href); triggerToast('Tautan profil disalin');"
                    class="inline-flex h-10 items-center gap-2 rounded-full bg-white/90 px-4 text-[13px] font-semibold text-primary ring-1 ring-primary/15 transition hover:bg-white hover:ring-primary/30 cursor-pointer"
                >
                    <i data-lucide="share-2" class="h-4 w-4"></i>
                    <span class="hidden sm:inline">Bagikan</span>
                </button>
                @if ($editClick)
                    <button
                        type="button"
                        @click="{{ $editClick }}"
                        class="inline-flex h-10 items-center gap-2 rounded-full bg-gradient-to-b from-primary-mid to-primary-dark px-4 text-[13px] font-semibold text-white shadow-button transition hover:brightness-110 active:translate-y-px cursor-pointer"
                    >
                        <i data-lucide="pencil" class="h-4 w-4"></i>
                        <span>Edit Profil</span>
                    </button>
                @else
                    <a
                        href="{{ $editHref }}"
                        @if ($navigateEdit) wire:navigate @endif
                        class="inline-flex h-10 items-center gap-2 rounded-full bg-gradient-to-b from-primary-mid to-primary-dark px-4 text-[13px] font-semibold text-white shadow-button transition hover:brightness-110 active:translate-y-px"
                    >
                        <i data-lucide="pencil" class="h-4 w-4"></i>
                        <span>Edit Profil</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Stats Row --}}
        <div class="mt-5 grid grid-cols-2 gap-2 border-t border-primary/[0.08] pt-4 sm:grid-cols-4 sm:gap-3">
            <div class="text-center sm:text-left">
                <p class="text-[10.5px] font-bold uppercase tracking-wider text-ink-muted">Aktivitas Terakhir</p>
                <p class="mt-0.5 text-[12.5px] font-semibold text-ink tabular-nums">
                    {{ $lastActivity?->created_at?->diffForHumans() ?? 'Baru bergabung' }}
                </p>
            </div>
            <div class="text-center sm:text-left">
                <p class="text-[10.5px] font-bold uppercase tracking-wider text-ink-muted">Bergabung</p>
                <p class="mt-0.5 text-[12.5px] font-semibold text-ink tabular-nums">
                    {{ $profilUser?->created_at?->translatedFormat('M Y') ?? '-' }}
                </p>
            </div>
            <div class="text-center sm:text-left">
                <p class="text-[10.5px] font-bold uppercase tracking-wider text-ink-muted">Wilayah / Role</p>
                <p class="mt-0.5 text-[12.5px] font-semibold text-primary truncate">
                    {{ $resolvedWilayahLabel }}
                </p>
            </div>
            <div class="text-center sm:text-left">
                <p class="text-[10.5px] font-bold uppercase tracking-wider text-ink-muted">Aktivitas</p>
                <p class="mt-0.5 text-[12.5px] font-semibold text-ink tabular-nums">
                    {{ $activityCount }} aksi
                </p>
            </div>
        </div>
    </div>

    {{-- Toast Feedback --}}
    <div
        x-show="showToast"
        x-cloak
        x-transition
        class="pointer-events-none fixed bottom-20 left-1/2 z-[1100] -translate-x-1/2 rounded-full bg-ink px-5 py-2.5 text-[13px] font-semibold text-white shadow-lift"
    >
        <span x-text="toastMsg"></span>
    </div>
</section>
