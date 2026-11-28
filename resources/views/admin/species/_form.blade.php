@php
    $isEdit = isset($species);
    $taxonomy = old('taxonomy', $isEdit ? ($species->taxonomy ?? []) : []);
    $ideal = old('ideal_water_params', $isEdit ? ($species->ideal_water_params ?? []) : []);
@endphp

<div x-data="speciesFormAgent()" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    {{-- Kolom Kiri (8 col): Identitas, AI Auto-Fill, Taksonomi, Parameter Air, Deskripsi --}}
    <div class="lg:col-span-8 space-y-6">
        {{-- Identitas & AI Helper --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="font-heading font-bold text-base text-deep-sea">Identitas Spesies &amp; AI Taksonomi</h2>
                    <p class="text-xs text-slate-500">Ketik nama ilmiah atau nama lokal lalu klik Auto-Fill untuk mengisi taksonomi &amp; biosekuriti otomatis.</p>
                </div>
                <button type="button"
                        @click="runAiAutofill()"
                        :disabled="aiLoading"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-inst-gold hover:bg-amber-500 text-deep-sea font-heading font-bold text-xs sm:text-sm transition shadow-sm disabled:opacity-50 shrink-0">
                    <span x-show="!aiLoading">AI Auto-Fill Taksonomi</span>
                    <span x-show="aiLoading" x-cloak>Menganalisis...</span>
                </button>
            </div>

            <div x-show="aiMessage" x-cloak
                 :class="aiError ? 'bg-red-50 text-red-700 border-red-200' : 'bg-teal-50 text-aquatic-teal border-teal-200'"
                 class="rounded-xl border px-3.5 py-2.5 text-xs font-medium" x-text="aiMessage">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lokal *</label>
                    <input type="text" name="local_name" x-ref="localName"
                           value="{{ old('local_name', $isEdit ? $species->local_name : '') }}" required
                           placeholder="contoh: Arwana Super Red"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-aquatic-teal outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Ilmiah (Latin) *</label>
                    <input type="text" name="scientific_name" x-ref="scientificName"
                           value="{{ old('scientific_name', $isEdit ? $species->scientific_name : '') }}" required
                           placeholder="contoh: Scleropages formosus"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm italic focus:border-aquatic-teal outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Konservasi &amp; Regulasi *</label>
                    <select name="conservation_status" x-ref="conservationStatus" required
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-aquatic-teal outline-none">
                        <option value="tidak_dilindungi" @selected(old('conservation_status', $isEdit ? $species->conservation_status : '') === 'tidak_dilindungi')>Tidak Dilindungi</option>
                        <option value="dilindungi" @selected(old('conservation_status', $isEdit ? $species->conservation_status : '') === 'dilindungi')>Dilindungi (Permen LHK)</option>
                        <option value="cites_appendix_1" @selected(old('conservation_status', $isEdit ? $species->conservation_status : '') === 'cites_appendix_1')>CITES Appendix I</option>
                        <option value="cites_appendix_2" @selected(old('conservation_status', $isEdit ? $species->conservation_status : '') === 'cites_appendix_2')>CITES Appendix II</option>
                        <option value="invasif" @selected(old('conservation_status', $isEdit ? $species->conservation_status : '') === 'invasif')>Jenis Asing Invasif (JAI)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Karantina *</label>
                    <select name="quarantine_status" required
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-aquatic-teal outline-none">
                        <option value="sehat" @selected(old('quarantine_status', $isEdit ? $species->quarantine_status : 'sehat') === 'sehat')>Sehat / Koleksi Pamer</option>
                        <option value="observasi" @selected(old('quarantine_status', $isEdit ? $species->quarantine_status : '') === 'observasi')>Dalam Observasi</option>
                        <option value="karantina_ketat" @selected(old('quarantine_status', $isEdit ? $species->quarantine_status : '') === 'karantina_ketat')>Karantina Ketat</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Mulai Karantina</label>
                    <input type="date" name="quarantine_start_date"
                           value="{{ old('quarantine_start_date', $isEdit && $species->quarantine_start_date ? $species->quarantine_start_date->format('Y-m-d') : '') }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-aquatic-teal outline-none">
                </div>
            </div>
        </div>

        {{-- Klasifikasi Taksonomi --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm space-y-4">
            <h2 class="font-heading font-bold text-base text-deep-sea border-b border-slate-100 pb-3">Klasifikasi Taksonomi</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach (['kingdom' => 'Kingdom', 'phylum' => 'Phylum', 'class' => 'Class', 'order' => 'Order', 'family' => 'Family', 'genus' => 'Genus', 'species' => 'Species'] as $key => $label)
                    <div class="{{ $key === 'species' ? 'col-span-2' : '' }}">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">{{ $label }}</label>
                        <input type="text" name="taxonomy[{{ $key }}]" x-ref="tax_{{ $key }}"
                               value="{{ $taxonomy[$key] ?? '' }}"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-aquatic-teal outline-none">
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Parameter Air Ideal --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm space-y-4">
            <h2 class="font-heading font-bold text-base text-deep-sea border-b border-slate-100 pb-3">Parameter Air Ideal</h2>
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Suhu Min (°C)</label>
                    <input type="number" step="0.1" name="ideal_water_params[min_temp]" x-ref="minTemp"
                           value="{{ $ideal['min_temp'] ?? '' }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-aquatic-teal outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Suhu Maks (°C)</label>
                    <input type="number" step="0.1" name="ideal_water_params[max_temp]" x-ref="maxTemp"
                           value="{{ $ideal['max_temp'] ?? '' }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-aquatic-teal outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">pH Min</label>
                    <input type="number" step="0.1" name="ideal_water_params[min_ph]" x-ref="minPh"
                           value="{{ $ideal['min_ph'] ?? '' }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-aquatic-teal outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">pH Maks</label>
                    <input type="number" step="0.1" name="ideal_water_params[max_ph]" x-ref="maxPh"
                           value="{{ $ideal['max_ph'] ?? '' }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-aquatic-teal outline-none">
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Salinitas</label>
                    <select name="ideal_water_params[salinity]" x-ref="salinity"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-aquatic-teal outline-none">
                        <option value="freshwater" @selected(($ideal['salinity'] ?? '') === 'freshwater')>Air Tawar</option>
                        <option value="marine" @selected(($ideal['salinity'] ?? '') === 'marine')>Air Laut</option>
                        <option value="brackish" @selected(($ideal['salinity'] ?? '') === 'brackish')>Air Payau</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Deskripsi & Biosekuriti --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Morfologi &amp; Habitat Alami</label>
                <textarea name="description" rows="4" x-ref="description"
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-aquatic-teal outline-none">{{ old('description', $isEdit ? $species->description : '') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Biosekuriti, HPIK &amp; Regulasi</label>
                <textarea name="biosecurity_notes" rows="4" x-ref="biosecurityNotes"
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-aquatic-teal outline-none">{{ old('biosecurity_notes', $isEdit ? $species->biosecurity_notes : '') }}</textarea>
            </div>
        </div>
    </div>

    {{-- Kolom Kanan (4 col): Tangki, Multi-Foto, Pratinjau QR Code, Simpan --}}
    <div class="lg:col-span-4 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
            <h2 class="font-heading font-bold text-base text-deep-sea border-b border-slate-100 pb-3">Penempatan Tangki</h2>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Tangki Akuarium</label>
                <select name="tank_id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-aquatic-teal outline-none">
                    <option value="">-- Belum Ditetapkan --</option>
                    @foreach ($tanks as $tank)
                        <option value="{{ $tank->id }}" @selected(old('tank_id', $isEdit ? $species->tank_id : '') == $tank->id)>
                            #{{ $tank->tank_code }} ({{ $tank->water_type_label }}) — {{ $tank->location }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Individu Spesimen *</label>
                <input type="number" min="1" name="specimen_count" required
                       value="{{ old('specimen_count', $isEdit ? $species->specimen_count : 1) }}"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-aquatic-teal outline-none">
            </div>
        </div>

        {{-- Galeri Foto --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
            <h2 class="font-heading font-bold text-base text-deep-sea border-b border-slate-100 pb-3">Galeri Foto Spesies</h2>

            @if ($isEdit && $species->images->isNotEmpty())
                <div class="space-y-2.5">
                    <p class="text-xs text-slate-500">Pilih foto utama atau tandai untuk dihapus:</p>
                    @foreach ($species->images as $img)
                        @php $exists = \Illuminate\Support\Facades\Storage::disk('public')->exists($img->image_path); @endphp
                        <div class="flex items-center justify-between gap-2 p-2 rounded-xl border border-slate-200 bg-slate-50">
                            <div class="flex items-center gap-2.5 min-w-0">
                                @if ($exists)
                                    <img src="{{ $img->image_url }}" alt="Foto" class="w-12 h-9 rounded-lg object-cover shrink-0">
                                @else
                                    <div class="w-12 h-9 rounded-lg bg-slate-200 flex items-center justify-center text-[10px] text-slate-500 shrink-0">WebP</div>
                                @endif
                                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-deep-sea cursor-pointer">
                                    <input type="radio" name="primary_image_id" value="{{ $img->id }}" @checked($img->is_primary)>
                                    <span>Utama</span>
                                </label>
                            </div>
                            <label class="inline-flex items-center gap-1 text-xs text-red-600 cursor-pointer">
                                <input type="checkbox" name="delete_images[]" value="{{ $img->id }}">
                                <span>Hapus</span>
                            </label>
                        </div>
                    @endforeach
                </div>
            @endif

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Unggah Foto Baru (Maks. 5MB/foto)</label>
                <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp"
                       class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-aquatic-teal hover:file:bg-teal-100">
                <p class="text-[11px] text-slate-400 mt-1">Otomatis dikonversi ke format .webp ringan di latar belakang.</p>
            </div>
        </div>

        {{-- Pratinjau QR Code --}}
        @if ($isEdit)
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3 text-center">
                <h2 class="font-heading font-bold text-base text-deep-sea border-b border-slate-100 pb-3 text-left">QR Code Akuarium</h2>
                @if ($species->qr_code_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($species->qr_code_path))
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($species->qr_code_path) }}"
                         alt="QR {{ $species->local_name }}"
                         class="w-40 h-40 mx-auto border border-slate-200 rounded-xl p-2 bg-white">
                @endif
                <p class="text-[11px] text-slate-500 break-all">{{ $species->public_url }}</p>
                <a href="{{ route('admin.species.qr-download', $species) }}"
                   class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-teal-50 hover:bg-aquatic-teal text-aquatic-teal hover:text-white text-xs font-bold transition">
                    Unduh Stiker QR (SVG)
                </a>
            </div>

            <div class="bg-slate-50 rounded-2xl border border-slate-200 p-4 text-xs text-slate-500 space-y-1">
                <p><strong>Diperbarui oleh:</strong> {{ $species->updatedByUser?->name ?? '-' }}</p>
                <p><strong>Terakhir diubah:</strong> {{ $species->updated_at->format('d/m/Y H:i') }}</p>
            </div>
        @endif

        <button type="submit"
                class="w-full py-3.5 px-5 rounded-xl bg-deep-sea hover:bg-aquatic-teal text-white font-heading font-bold text-sm transition shadow-md">
            {{ $isEdit ? 'Simpan Perubahan Spesies' : 'Simpan & Buat QR Code' }}
        </button>
    </div>
</div>

@push('scripts')
<script>
function speciesFormAgent() {
    return {
        aiLoading: false,
        aiMessage: '',
        aiError: false,

        async runAiAutofill() {
            const query = this.$refs.scientificName.value.trim() || this.$refs.localName.value.trim();
            if (!query) {
                this.aiError = true;
                this.aiMessage = 'Masukkan Nama Ilmiah atau Nama Lokal terlebih dahulu.';
                return;
            }

            this.aiLoading = true;
            this.aiMessage = '';
            this.aiError = false;

            try {
                const res = await fetch(`{{ route('admin.species.ai-autofill') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ query }),
                });

                const json = await res.json();
                if (!res.ok) {
                    throw new Error(json.message || 'Gagal memanggil AI Agent.');
                }

                const d = json.data;
                if (d.taxonomy) {
                    for (const [k, v] of Object.entries(d.taxonomy)) {
                        if (this.$refs[`tax_${k}`]) this.$refs[`tax_${k}`].value = v ?? '';
                    }
                }
                if (d.conservation_status) this.$refs.conservationStatus.value = d.conservation_status;
                if (d.ideal_water_params) {
                    this.$refs.minTemp.value = d.ideal_water_params.min_temp ?? '';
                    this.$refs.maxTemp.value = d.ideal_water_params.max_temp ?? '';
                    this.$refs.minPh.value = d.ideal_water_params.min_ph ?? '';
                    this.$refs.maxPh.value = d.ideal_water_params.max_ph ?? '';
                    this.$refs.salinity.value = d.ideal_water_params.salinity ?? 'freshwater';
                }
                if (d.description) this.$refs.description.value = d.description;
                if (d.biosecurity_notes) this.$refs.biosecurityNotes.value = d.biosecurity_notes;

                this.aiMessage = `Data taksonomi & biosekuriti berhasil diisi (${d.source}). Mohon periksa kembali sebelum menyimpan.`;
            } catch (err) {
                this.aiError = true;
                this.aiMessage = err.message || 'Terjadi kesalahan saat menghubungi agen taksonomi.';
            } finally {
                this.aiLoading = false;
            }
        }
    };
}
</script>
@endpush
