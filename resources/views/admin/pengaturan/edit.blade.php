@extends('layouts.admin')

@section('title', 'Pengaturan Desa — Admin SIGAP')
@section('page-title', 'Pengaturan & Kop Surat Resmi Desa')
@section('page-subtitle', 'Identitas resmi pemerintah desa, peta default, logo instansi, dan editor teks WYSIWYG kop surat')

@section('content')
    @php
        $logoPath = $pengaturan['logo'] ?? null;
        $hasLogo = $logoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($logoPath);
        $kopHtmlValue = old('kop_surat_html', $pengaturan['kop_surat_html'] ?? '');
    @endphp

    <div class="max-w-5xl space-y-5" data-gsap="fade-up">
        <form method="POST" action="{{ route('admin.pengaturan.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <x-card title="Identitas &amp; Kontak Pemerintah Desa" subtitle="Disimpan ke database dan digunakan pada portal publik, KTP/KK, dan header persuratan resmi.">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-input label="Nama Desa" name="nama_desa" :value="$pengaturan['nama_desa'] ?? ''" required />
                    <x-input label="Kode Desa (Penomoran Surat)" name="kode_desa" :value="$pengaturan['kode_desa'] ?? ''" placeholder="Contoh: DS-CONTOH" />
                    <x-input label="Kecamatan" name="kecamatan" :value="$pengaturan['kecamatan'] ?? ''" />
                    <x-input label="Kabupaten / Kota" name="kabupaten" :value="$pengaturan['kabupaten'] ?? ''" />
                    <x-input label="Provinsi" name="provinsi" :value="$pengaturan['provinsi'] ?? ''" />
                    <x-input label="Kode Pos" name="kode_pos" :value="$pengaturan['kode_pos'] ?? ''" />
                    <x-input label="Email Resmi Desa" name="email_desa" type="email" :value="$pengaturan['email_desa'] ?? ''" />
                    <x-input label="Telepon Kantor Desa" name="telepon_desa" :value="$pengaturan['telepon_desa'] ?? ''" />
                </div>

                <div class="mt-5">
                    <x-textarea label="Alamat Lengkap Kantor Desa" name="alamat_kantor" rows="2" :value="$pengaturan['alamat_kantor'] ?? ''" />
                </div>
            </x-card>

            {{-- Editor Kop Surat Resmi Pemerintah Desa Indonesia (Ketik WYSIWYG, Bukan Upload Gambar) --}}
            <x-card title="Editor Kop Surat Resmi Pemerintah Desa (WYSIWYG)" subtitle="Ketik langsung dan atur format teks kop surat sesuai Tata Naskah Dinas Pemerintah Desa Indonesia.">
                <x-slot:actions>
                    <button
                        type="button"
                        onclick="
                            const kab = (document.querySelector('[name=kabupaten]')?.value || 'KABUPATEN CONTOH').toUpperCase();
                            const kec = (document.querySelector('[name=kecamatan]')?.value || 'KECAMATAN CONTOH').toUpperCase();
                            const desa = (document.querySelector('[name=nama_desa]')?.value || 'DESA CONTOH').toUpperCase();
                            const alamat = document.querySelector('[name=alamat_kantor]')?.value || 'Jl. Balai Desa No. 1';
                            const pos = document.querySelector('[name=kode_pos]')?.value || '';
                            const telp = document.querySelector('[name=telepon_desa]')?.value || '';
                            const email = document.querySelector('[name=email_desa]')?.value || '';
                            const kontak = [alamat, pos ? 'Kode Pos ' + pos : '', telp ? 'Telp. ' + telp : '', email ? 'Email: ' + email : ''].filter(Boolean).join(' · ');
                            const templateHtml = `<div style='text-align: center;'><p style='margin:0;'><strong>PEMERINTAH ${kab}</strong></p><p style='margin:0;'><strong>${kec}</strong></p><p style='margin:2px 0; font-size:14pt;'><strong>KANTOR KEPALA ${desa}</strong></p><p style='margin:0; font-size:9pt;'>${kontak}</p></div>`;
                            window.dispatchEvent(new CustomEvent('sigap-set-wysiwyg', { detail: { name: 'kop_surat_html', html: templateHtml } }));
                        "
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-primary-light text-primary text-xs font-semibold hover:bg-primary hover:text-white transition cursor-pointer"
                    >
                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                        Isi Template Standar Desa RI
                    </button>
                </x-slot:actions>

                <div class="space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
                        <div class="md:col-span-4 space-y-2.5">
                            <label for="logo" class="block text-xs font-semibold text-ink">Lambang / Logo Pemerintah Desa</label>
                            @if ($hasLogo)
                                <div class="p-3 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] flex items-center gap-3">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($logoPath) }}" alt="Logo Desa" class="w-12 h-12 rounded-[14px] object-contain bg-white p-1 ring-1 ring-primary/10">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-ink truncate">Logo aktif tersimpan</p>
                                        <p class="text-[11px] font-mono text-ink-soft truncate">{{ $logoPath }}</p>
                                    </div>
                                </div>
                            @else
                                <div class="p-3 rounded-2xl bg-primary-softer/50 ring-1 ring-primary/[0.06] text-xs text-ink-soft">
                                    Unggah logo kabupaten/desa (.png/.jpg) untuk tampil di sebelah kiri teks kop surat.
                                </div>
                            @endif
                            <input id="logo" type="file" name="logo" accept="image/*" class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/70 file:text-primary hover:file:bg-primary-light">
                            @error('logo')
                                <p class="text-xs text-danger font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-8">
                            <x-wysiwyg-editor
                                name="kop_surat_html"
                                label="Teks Kop Surat Resmi (Dapat Diketuk &amp; Diedit Bebas)"
                                :value="$kopHtmlValue"
                                variant="kop"
                                minHeight="170px"
                                placeholder="PEMERINTAH KABUPATEN ...\nKECAMATAN ...\nKANTOR KEPALA DESA ...\nAlamat: ..."
                                helper="Teks kop surat ini langsung dicetak di setiap surat resmi PDF dengan garis ganda standar Tata Naskah Dinas Desa."
                            />
                        </div>
                    </div>
                </div>
            </x-card>

            <x-card title="Koordinat Default &amp; Penyedia Peta GIS (Gratis Tanpa API Key)" subtitle="Titik pusat awal peta Leaflet beserta pemilihan basemap cepat yang tidak memerlukan API key.">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                    <x-input label="Latitude" name="koordinat_lat" type="number" step="any" :value="$pengaturan['koordinat_lat'] ?? '-7.150975'" placeholder="-7.150975" />
                    <x-input label="Longitude" name="koordinat_lng" type="number" step="any" :value="$pengaturan['koordinat_lng'] ?? '110.140259'" placeholder="110.140259" />
                    <x-input label="Zoom Default (1–20)" name="zoom_default" type="number" min="1" max="20" :value="$pengaturan['zoom_default'] ?? '14'" placeholder="14" />
                    <x-select label="Basemap Peta Default" name="map_provider">
                        @php $curProvider = $pengaturan['map_provider'] ?? 'osm'; @endphp
                        <option value="osm" @selected($curProvider === 'osm')>OpenStreetMap (Cepat, Tanpa API Key)</option>
                        <option value="esri_street" @selected($curProvider === 'esri_street')>Esri Street Map (CDN Tanpa API Key)</option>
                        <option value="esri_topo" @selected($curProvider === 'esri_topo')>Esri Topografi (Tanpa API Key)</option>
                        <option value="esri_sat" @selected($curProvider === 'esri_sat')>Esri Citra Satelit (Tanpa API Key)</option>
                    </x-select>
                </div>
            </x-card>

            {{-- Konfigurasi Real AI API (Gemini / OpenAI / Groq / Custom OpenAI-Compatible) --}}
            <x-card
                title="Layanan Pintar SIGAP (API Nyata &amp; Batasan Peran)"
                subtitle="Hubungkan API LLM nyata (OpenRouter, Google Gemini, OpenAI, Groq, atau endpoint OpenAI-Compatible) agar SIGAP menjawab seluruh pertanyaan dengan guardrail privasi &amp; hak akses."
            >
                <x-slot:actions>
                    @if (($aiStatus['configured'] ?? false) && ($aiStatus['enabled'] ?? false))
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-success/15 text-success text-xs font-semibold">
                            <span class="w-2 h-2 rounded-full bg-success animate-pulse"></span>
                            Aktif: {{ $aiStatus['label'] }} ({{ $aiStatus['model'] }})
                        </span>
                    @elseif (! ($aiStatus['enabled'] ?? true))
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-warning/15 text-warning text-xs font-semibold">
                            Dinonaktifkan (Mode Panduan Lokal)
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary-softer text-ink-soft text-xs font-semibold">
                            API Key Belum Diisi
                        </span>
                    @endif
                </x-slot:actions>

                <div
                    class="space-y-4"
                    x-data="{
                        testing: false,
                        testResult: null,
                        provider: @js(old('ai_provider', $pengaturan['ai_provider'] ?? 'auto')),
                        async runAiTest() {
                            this.testing = true;
                            this.testResult = null;
                            try {
                                const form = this.$el.closest('form');
                                const res = await fetch(@js(route('admin.pengaturan.test-ai')), {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                                    },
                                    body: JSON.stringify({
                                        ai_provider: form.querySelector('[name=ai_provider]')?.value || 'auto',
                                        ai_model: form.querySelector('[name=ai_model]')?.value || '',
                                        ai_base_url: form.querySelector('[name=ai_base_url]')?.value || '',
                                        ai_api_key: form.querySelector('[name=ai_api_key]')?.value || '',
                                    }),
                                });
                                this.testResult = await res.json();
                            } catch (_) {
                                this.testResult = { ok: false, message: 'Gagal menghubungi server pengujian.' };
                            } finally {
                                this.testing = false;
                            }
                        }
                    }"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08]">
                        <div>
                            <p class="text-xs font-bold text-ink">Aktifkan API AI Nyata pada SIGAP</p>
                            <p class="text-[11px] text-ink-soft">API key di database dienkripsi AES-256 dan tetap dapat diisi via berkas <code>.env</code> (<code>GEMINI_API_KEY</code> / <code>OPENAI_API_KEY</code> / <code>GROQ_API_KEY</code>).</p>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-ink cursor-pointer">
                            <input type="hidden" name="ai_enabled" value="0">
                            <input
                                type="checkbox"
                                name="ai_enabled"
                                value="1"
                                @checked(old('ai_enabled', ($pengaturan['ai_enabled'] ?? '1') !== '0'))
                                class="w-4 h-4 rounded border-primary/30 text-primary focus:ring-primary"
                            >
                            <span>Aktifkan LLM API</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        <div>
                            <x-select label="Penyedia AI (Provider)" name="ai_provider" x-on:change="provider = $event.target.value">
                                @php $curAiProv = old('ai_provider', $pengaturan['ai_provider'] ?? 'auto'); @endphp
                                <option value="auto" @selected($curAiProv === 'auto')>Otomatis (Deteksi Key)</option>
                                <option value="openrouter" @selected($curAiProv === 'openrouter')>OpenRouter (Multi-Model / sk-or-...)</option>
                                <option value="gemini" @selected($curAiProv === 'gemini')>Google Gemini</option>
                                <option value="openai" @selected($curAiProv === 'openai')>OpenAI (GPT)</option>
                                <option value="groq" @selected($curAiProv === 'groq')>Groq (Llama Cepat &amp; Gratis)</option>
                                <option value="custom" @selected($curAiProv === 'custom')>Custom OpenAI-Compatible</option>
                            </x-select>
                        </div>

                        <x-input
                            label="Nama Model AI (Opsional)"
                            name="ai_model"
                            :value="old('ai_model', $pengaturan['ai_model'] ?? '')"
                            placeholder="Kosong = default (gemini-2.0-flash / gpt-4o-mini)"
                        />

                        <div>
                            <x-input
                                label="API Key ({{ $aiHasSavedKey ? 'Tersimpan Terenkripsi' : 'Isi untuk Menyetel' }})"
                                name="ai_api_key"
                                type="password"
                                autocomplete="new-password"
                                placeholder="{{ $aiHasSavedKey ? '•••••••••••• (kosongkan jika tidak ubah)' : 'AIza... / sk-... / gsk_...' }}"
                            />
                            @if ($aiHasSavedKey)
                                <label class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] text-danger cursor-pointer">
                                    <input type="checkbox" name="ai_clear_key" value="1" class="rounded border-danger/40 text-danger">
                                    <span>Hapus API key tersimpan dari database</span>
                                </label>
                            @endif
                        </div>
                    </div>

                    <div x-show="provider === 'custom'" x-cloak>
                        <x-input
                            label="Custom Base URL (Khusus OpenAI-Compatible)"
                            name="ai_base_url"
                            type="url"
                            :value="old('ai_base_url', $pengaturan['ai_base_url'] ?? '')"
                            placeholder="Contoh: https://openrouter.ai/api/v1 atau https://api.deepseek.com/v1"
                        />
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                        <button
                            type="button"
                            @click="runAiTest()"
                            :disabled="testing"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white ring-1 ring-primary/20 text-xs font-semibold text-primary hover:bg-primary-light/60 disabled:opacity-50 transition cursor-pointer"
                        >
                            <i data-lucide="plug-zap" class="w-3.5 h-3.5"></i>
                            <span x-text="testing ? 'Menguji koneksi AI...' : 'Uji Koneksi AI API'"></span>
                        </button>

                        <x-button type="submit" variant="primary" size="md" icon="save">
                            Simpan Pengaturan, AI &amp; Kop Surat
                        </x-button>
                    </div>

                    <template x-if="testResult">
                        <div
                            :class="testResult.ok ? 'bg-success/10 ring-success/25 text-success' : 'bg-danger/10 ring-danger/25 text-danger'"
                            class="p-3 rounded-xl ring-1 text-xs font-medium"
                            x-text="testResult.message"
                        ></div>
                    </template>
                </div>
            </x-card>

            {{-- Konfigurasi WhatsApp API (Notifikasi & Tautan Surat Setelah RT Approve & Kades Terbitkan) --}}
            <x-card
                title="WhatsApp Gateway API (Notifikasi & Tautan Surat)"
                subtitle="Kirim otomatis notifikasi berisi tautan langsung unduh PDF (atau lampiran file bila diaktifkan) ke WhatsApp pemohon saat Ketua RT menyetujui pengantar dan saat Kepala Desa menerbitkan surat resmi."
            >
                <x-slot:actions>
                    @if (($waStatus['configured'] ?? false) && ($waStatus['enabled'] ?? false))
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-success/15 text-success text-xs font-semibold">
                            <span class="w-2 h-2 rounded-full bg-success animate-pulse"></span>
                            Aktif: {{ $waStatus['label'] }}
                        </span>
                    @elseif (! ($waStatus['enabled'] ?? true))
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-warning/15 text-warning text-xs font-semibold">
                            Dinonaktifkan
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary-softer text-ink-soft text-xs font-semibold">
                            Token WA Belum Diisi
                        </span>
                    @endif
                </x-slot:actions>

                <div
                    class="space-y-4"
                    x-data="{
                        testingWa: false,
                        waTestResult: null,
                        waProvider: @js(old('wa_provider', $pengaturan['wa_provider'] ?? config('services.whatsapp.provider', 'auto'))),
                        waTestPhone: '',
                        async runWaTest() {
                            this.testingWa = true;
                            this.waTestResult = null;
                            try {
                                const form = this.$el.closest('form');
                                const res = await fetch(@js(route('admin.pengaturan.test-whatsapp')), {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                                    },
                                    body: JSON.stringify({
                                        wa_provider: form.querySelector('[name=wa_provider]')?.value || 'auto',
                                        wa_base_url: form.querySelector('[name=wa_base_url]')?.value || '',
                                        wa_phone_number_id: form.querySelector('[name=wa_phone_number_id]')?.value || '',
                                        wa_custom_url: form.querySelector('[name=wa_custom_url]')?.value || '',
                                        wa_token: form.querySelector('[name=wa_token]')?.value || '',
                                        wa_send_attachment: form.querySelector('input[type=checkbox][name=wa_send_attachment]')?.checked ? '1' : '0',
                                        wa_test_phone: this.waTestPhone,
                                    }),
                                });
                                this.waTestResult = await res.json();
                            } catch (_) {
                                this.waTestResult = { ok: false, message: 'Gagal menghubungi server pengujian WhatsApp.' };
                            } finally {
                                this.testingWa = false;
                            }
                        }
                    }"
                >
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08]">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-ink cursor-pointer">
                            <input type="hidden" name="wa_enabled" value="0">
                            <input type="checkbox" name="wa_enabled" value="1" @checked(old('wa_enabled', ($pengaturan['wa_enabled'] ?? '1') !== '0')) class="w-4 h-4 rounded border-primary/30 text-primary">
                            <span>Aktifkan WhatsApp API</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-ink cursor-pointer">
                            <input type="hidden" name="wa_send_on_rt_approve" value="0">
                            <input type="checkbox" name="wa_send_on_rt_approve" value="1" @checked(old('wa_send_on_rt_approve', ($pengaturan['wa_send_on_rt_approve'] ?? '1') !== '0')) class="w-4 h-4 rounded border-primary/30 text-primary">
                            <span>Kirim WA Saat RT Approve</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-ink cursor-pointer">
                            <input type="hidden" name="wa_send_on_kades_terbit" value="0">
                            <input type="checkbox" name="wa_send_on_kades_terbit" value="1" @checked(old('wa_send_on_kades_terbit', ($pengaturan['wa_send_on_kades_terbit'] ?? '1') !== '0')) class="w-4 h-4 rounded border-primary/30 text-primary">
                            <span>Kirim WA Saat Kades Terbitkan</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-ink cursor-pointer">
                            <input type="hidden" name="wa_send_attachment" value="0">
                            <input type="checkbox" name="wa_send_attachment" value="1" @checked(old('wa_send_attachment', ($pengaturan['wa_send_attachment'] ?? (config('services.whatsapp.send_attachment', false) ? '1' : '0')) !== '0')) class="w-4 h-4 rounded border-primary/30 text-primary">
                            <span>Lampirkan File PDF (Nonaktif = Link Saja)</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        <div>
                            <x-select label="Penyedia WA Gateway" name="wa_provider" x-on:change="waProvider = $event.target.value">
                                @php
                                    $curWaProv = old('wa_provider', $pengaturan['wa_provider'] ?? config('services.whatsapp.provider', 'auto'));
                                    $waHasEnv = ! empty($waHasEnvToken);
                                    $waTokenSet = ! empty($waHasSavedToken) || $waHasEnv;
                                    $waTokenLabelSuffix = ! empty($waHasSavedToken)
                                        ? 'Tersimpan Terenkripsi'
                                        : ($waHasEnv ? 'Tersimpan di .env' : 'Isi Token / Key');
                                @endphp
                                <option value="auto" @selected($curWaProv === 'auto')>Otomatis (Deteksi URL)</option>
                                <option value="fonnte" @selected($curWaProv === 'fonnte')>Fonnte (api.fonnte.com)</option>
                                <option value="meta" @selected($curWaProv === 'meta')>Meta WhatsApp Cloud API</option>
                                <option value="wablas" @selected($curWaProv === 'wablas')>Wablas Gateway</option>
                                <option value="custom" @selected($curWaProv === 'custom')>Custom Gateway URL</option>
                            </x-select>
                        </div>

                        <div>
                            <x-input
                                label="WA API Token ({{ $waTokenLabelSuffix }})"
                                name="wa_token"
                                type="password"
                                autocomplete="new-password"
                                placeholder="{{ $waTokenSet ? '•••••••••••• (kosongkan jika tidak ubah)' : 'Token Fonnte / EAAB... Meta Cloud API' }}"
                            />
                            @if (! empty($waHasSavedToken))
                                <label class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] text-danger cursor-pointer">
                                    <input type="checkbox" name="wa_clear_token" value="1" class="rounded border-danger/40 text-danger">
                                    <span>Hapus Token WA tersimpan dari database</span>
                                </label>
                            @elseif ($waHasEnv)
                                <p class="mt-1.5 text-[11px] text-success">Menggunakan <code class="font-mono">WA_TOKEN</code> dari file <code class="font-mono">.env</code> (atau isi form ini untuk override terenkripsi di database).</p>
                            @endif
                        </div>

                        <x-input
                            label="Phone Number ID (Wajib untuk Meta API)"
                            name="wa_phone_number_id"
                            :value="old('wa_phone_number_id', $pengaturan['wa_phone_number_id'] ?? config('services.whatsapp.phone_number_id', ''))"
                            placeholder="Kosongkan jika pakai Fonnte"
                        />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <x-input
                            label="Base URL API (Opsional)"
                            name="wa_base_url"
                            type="url"
                            :value="old('wa_base_url', $pengaturan['wa_base_url'] ?? config('services.whatsapp.base_url', ''))"
                            placeholder="Fonnte: https://api.fonnte.com/send · Meta: https://graph.facebook.com/v18.0"
                        />
                        <div x-show="waProvider === 'custom' || waProvider === 'wablas'" x-cloak>
                            <x-input
                                label="Endpoint Custom Gateway (Opsional)"
                                name="wa_custom_url"
                                type="url"
                                :value="old('wa_custom_url', $pengaturan['wa_custom_url'] ?? config('services.whatsapp.custom_url', ''))"
                                placeholder="https://gateway-anda.desa.id/api/send-document"
                            />
                        </div>
                    </div>

                    <div x-show="waProvider === 'fonnte'" class="rounded-2xl bg-surface-subtle/90 ring-1 ring-primary/10 p-4 text-xs text-ink-soft space-y-1.5">
                        <p class="font-semibold text-ink flex items-center gap-1.5">
                            <i data-lucide="info" class="w-4 h-4 text-primary"></i>
                            <span>Panduan Cepat Setup Fonnte (1 Token)</span>
                        </p>
                        <ol class="list-decimal list-inside space-y-1 leading-relaxed">
                            <li>Daftar / masuk di <a href="https://md.fonnte.com" target="_blank" rel="noopener" class="text-primary font-semibold underline">md.fonnte.com</a>, buka menu <strong>Device → Add Device</strong>.</li>
                            <li>Klik <strong>Connect</strong> lalu scan QR Code memakai menu <em>Perangkat Tertaut</em> di WhatsApp HP Anda sampai status perangkat <strong>Connected</strong>.</li>
                            <li>Salin kode pada tombol <strong>Token</strong> device, lalu tempel ke kolom <strong>WA API Token</strong> di atas (atau ke <code class="font-mono">WA_TOKEN=</code> di <code class="font-mono">.env</code>) dan simpan.</li>
                            <li>Masukkan nomor HP uji coba Anda di bawah lalu klik <strong>Uji Koneksi / Kirim WA</strong> untuk verifikasi pesan masuk.</li>
                        </ol>
                        <p class="text-[11px] text-ink-soft/80 pt-0.5">
                            Catatan: Mode default mengirim pesan teks rapi berisi tautan unduh PDF langsung (kompatibel penuh dengan paket Free Fonnte). Centang opsi <em>Lampirkan File PDF</em> di atas hanya jika device Fonnte memakai paket berbayar atau memakai Meta Cloud API.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-primary/[0.06]">
                        <div class="flex flex-wrap items-center gap-2">
                            <input
                                type="text"
                                x-model="waTestPhone"
                                placeholder="No. WA uji coba (mis. 08123456789)"
                                class="h-9 px-3.5 rounded-full bg-primary-softer/70 ring-1 ring-primary/15 text-xs text-ink focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/35"
                            >
                            <button
                                type="button"
                                @click="runWaTest()"
                                :disabled="testingWa"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white ring-1 ring-primary/20 text-xs font-semibold text-primary hover:bg-primary-light/60 disabled:opacity-50 transition cursor-pointer"
                            >
                                <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                <span x-text="testingWa ? 'Mengirim uji WA...' : 'Uji Koneksi / Kirim WA'"></span>
                            </button>
                        </div>

                        <x-button type="submit" variant="primary" size="md" icon="save">
                            Simpan Semua Pengaturan
                        </x-button>
                    </div>

                    <template x-if="waTestResult">
                        <div
                            :class="waTestResult.ok ? 'bg-success/10 ring-success/25 text-success' : 'bg-danger/10 ring-danger/25 text-danger'"
                            class="p-3 rounded-xl ring-1 text-xs font-medium"
                            x-text="waTestResult.message"
                        ></div>
                    </template>
                </div>
            </x-card>
        </form>
    </div>
@endsection
