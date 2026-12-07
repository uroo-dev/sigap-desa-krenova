@props([
    'user',
    'updateRoute',
    'description' => 'Gambar langsung tanda tangan Anda di layar menggunakan mouse, stylus, atau sentuhan jari. Hasilnya tersimpan sebagai PNG transparan.',
    'subtitle' => 'Spesimen Tanda Tangan Digital resmi akun',
])

@php
    use Illuminate\Support\Facades\Storage;

    $hasTtd = filled($user->ttd_path) && Storage::disk('public')->exists($user->ttd_path);
    $ttdUrl = $hasTtd ? Storage::disk('public')->url($user->ttd_path) : null;
@endphp

<div class="fade-in space-y-4">
    <div class="flex gap-3 rounded-2xl bg-info/10 p-4 ring-1 ring-info/20">
        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-info/15 text-info">
            <i data-lucide="info" class="h-4 w-4"></i>
        </div>
        <div class="text-[12.5px]">
            <p class="font-semibold text-ink">Spesimen Tanda Tangan Digital</p>
            <p class="mt-0.5 text-ink-soft">{{ $description }}</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl bg-white shadow-soft ring-1 ring-primary/[0.06]">
        <div class="flex items-center gap-3 border-b border-primary/[0.06] bg-gradient-to-b from-primary-light/40 to-white px-5 py-4">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-[0_4px_12px_-2px_rgba(27,94,59,0.5)]">
                <i data-lucide="pen-tool" class="h-4 w-4"></i>
            </div>
            <div>
                <h3 class="font-heading text-[15px] font-bold text-ink">Spesimen Tanda Tangan Digital</h3>
                <p class="text-[11px] text-ink-soft">{{ $subtitle }}</p>
            </div>
            @if ($hasTtd)
                <span class="ml-auto inline-flex items-center gap-1 rounded-full bg-success/10 px-2.5 py-1 text-[10.5px] font-bold text-success ring-1 ring-success/15">
                    <i data-lucide="check" class="h-3 w-3"></i>
                    Tersimpan
                </span>
            @endif
        </div>

        <div class="p-5">
            <div class="grid gap-5 lg:grid-cols-[1fr_240px]">
                {{-- Kanvas Menggambar --}}
                <div class="space-y-3">
                    <form method="POST" action="{{ $updateRoute }}" class="space-y-3">
                        @csrf
                        @method('PUT')

                        <input type="hidden" name="name" value="{{ $user->name }}">
                        <input type="hidden" name="email" value="{{ $user->email }}">
                        <input type="hidden" name="no_hp" value="{{ $user->no_hp }}">

                        <x-signature-pad
                            name="ttd_data"
                            label="Kanvas Tanda Tangan"
                            hint="Goreskan tanda tangan Anda langsung di area kanvas."
                            heightClass="h-52 sm:h-56"
                        />
                        @error('ttd_data')
                            <p class="text-xs text-danger font-medium">{{ $message }}</p>
                        @enderror
                        @error('ttd')
                            <p class="text-xs text-danger font-medium">{{ $message }}</p>
                        @enderror

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <button
                                type="submit"
                                class="inline-flex h-9 items-center gap-1.5 rounded-full bg-gradient-to-b from-primary-mid to-primary-dark px-4 text-[12px] font-semibold text-white shadow-button transition hover:brightness-110 cursor-pointer"
                            >
                                <i data-lucide="save" class="h-3.5 w-3.5"></i> Simpan Tanda Tangan
                            </button>
                        </div>
                    </form>

                    @if ($hasTtd)
                        <form method="POST" action="{{ $updateRoute }}" onsubmit="return confirm('Hapus spesimen tanda tangan ini?')">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="name" value="{{ $user->name }}">
                            <input type="hidden" name="email" value="{{ $user->email }}">
                            <input type="hidden" name="no_hp" value="{{ $user->no_hp }}">
                            <input type="hidden" name="hapus_ttd" value="1">
                            <button
                                type="submit"
                                class="inline-flex h-9 items-center gap-1.5 rounded-full bg-danger/10 px-3.5 text-[12px] font-semibold text-danger ring-1 ring-danger/20 transition hover:bg-danger/15 cursor-pointer"
                            >
                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i> Hapus Spesimen
                            </button>
                        </form>
                    @endif
                </div>

                {{-- Preview Aktif --}}
                <div>
                    <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-ink-soft">Preview Aktif</p>
                    <div class="checker-bg flex items-center justify-center rounded-xl border border-primary/10 bg-white p-4" style="aspect-ratio: 1">
                        @if ($ttdUrl)
                            <img src="{{ $ttdUrl }}" alt="Spesimen tanda tangan {{ $user->name }}" class="max-h-full max-w-full object-contain" />
                        @else
                            <div class="text-center text-ink-muted">
                                <i data-lucide="pen-tool" class="mx-auto h-7 w-7 opacity-40"></i>
                                <p class="mt-2 text-[11px]">Belum ada TTD tersimpan</p>
                            </div>
                        @endif
                    </div>
                    @if ($user->ttd_updated_at)
                        <p class="mt-2 text-center text-[10.5px] text-ink-muted tabular-nums">
                            Diperbarui {{ $user->ttd_updated_at->diffForHumans() }}
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
