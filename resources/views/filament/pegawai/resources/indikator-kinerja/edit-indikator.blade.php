<x-filament-panels::page>
    @php
        $total = $this->totalRealisasi;
        $capaian = $this->capaianPersen;
        $progressColor = $capaian >= 100 ? '#22c55e' : ($capaian >= 50 ? '#eab308' : '#ef4444');
        $grid = 'display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;';
        $label = 'display:block;font-size:0.8rem;font-weight:500;margin-bottom:4px;';
        $error = 'font-size:0.75rem;color:#ef4444;';
        $tombol = 'display:flex;justify-content:flex-end;gap:8px;margin-top:12px;';
    @endphp

    {{-- ====== DATA INDIKATOR ====== --}}
    <x-filament::section>
        <x-slot name="heading">Data Indikator</x-slot>
        <x-slot name="description">Periode: {{ $record->periode?->nama_periode ?? '-' }}</x-slot>

        @if($showEditIndikator)
            <form wire:submit="simpanEditIndikator">
                <div style="{{ $grid }}">
                    <div>
                        <label style="{{ $label }}">Nama Indikator *</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model="editNama" />
                        </x-filament::input.wrapper>
                        @error('editNama') <span style="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label style="{{ $label }}">Satuan *</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model="editSatuan" />
                        </x-filament::input.wrapper>
                        @error('editSatuan') <span style="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label style="{{ $label }}">Target Bulanan *</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="number" min="1" wire:model="editTarget" />
                        </x-filament::input.wrapper>
                        @error('editTarget') <span style="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div style="{{ $tombol }}">
                    <x-filament::button type="button" color="gray" wire:click="$set('showEditIndikator', false)">Batal</x-filament::button>
                    <x-filament::button type="submit">Simpan</x-filament::button>
                </div>
            </form>
        @else
            <div style="{{ $grid }}">
                <div><span style="{{ $label }}">Nama Indikator</span><strong>{{ $namaIndikator }}</strong></div>
                <div><span style="{{ $label }}">Satuan</span><strong>{{ $satuan }}</strong></div>
                <div><span style="{{ $label }}">Target Bulanan</span><strong>{{ $targetBulanan }}</strong></div>
                <div>
                    <span style="{{ $label }}">Capaian</span>
                    <strong style="color:{{ $progressColor }};">{{ $total }}/{{ $targetBulanan }} ({{ $capaian }}%)</strong>
                    <div style="background:#e5e7eb;border-radius:9999px;height:8px;overflow:hidden;margin-top:4px;">
                        <div style="height:8px;background:{{ $progressColor }};width:{{ min($capaian, 100) }}%;"></div>
                    </div>
                </div>
            </div>

            @if(! $sudahDinilai)
                <div style="{{ $tombol }}">
                    <x-filament::button color="gray" icon="heroicon-o-pencil-square" wire:click="openEditIndikator">
                        Edit Indikator
                    </x-filament::button>
                </div>
            @endif
        @endif
    </x-filament::section>

    {{-- ====== PENILAIAN ATASAN ====== --}}
    @if($sudahDinilai)
        <x-filament::section>
            <x-slot name="heading">Penilaian Atasan: {{ $penilaianInfo['emoji'] }} {{ $penilaianInfo['label'] }}</x-slot>
            <x-slot name="description">Indikator sudah dinilai, sehingga data indikator dan realisasi tidak dapat diubah.</x-slot>

            <p><strong>Ekspektasi Pimpinan:</strong> {{ $penilaianInfo['ekspektasi_pimpinan'] ?: '-' }}</p>
            <p><strong>Feedback:</strong> {{ $penilaianInfo['feedback'] ?: '-' }}</p>
        </x-filament::section>
    @endif

    {{-- ====== REALISASI ====== --}}
    <x-filament::section>
        <x-slot name="heading">Riwayat Realisasi</x-slot>

        @if(! $sudahDinilai && ! $showTambahForm)
            <div style="display:flex;justify-content:flex-end;margin-bottom:12px;">
                <x-filament::button icon="heroicon-o-plus" wire:click="openTambahRealisasi">Tambah Realisasi</x-filament::button>
            </div>
        @endif

        @if($showTambahForm)
            <form wire:submit="simpanRealisasi" style="margin-bottom:16px;">
                <div style="{{ $grid }}">
                    <div>
                        <label style="{{ $label }}">Jumlah *</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="number" min="1" wire:model="jumlah" />
                        </x-filament::input.wrapper>
                        @error('jumlah') <span style="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label style="{{ $label }}">Tanggal *</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="date" :min="$minTanggal" :max="$maxTanggal" wire:model="tanggal" />
                        </x-filament::input.wrapper>
                        @error('tanggal') <span style="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label style="{{ $label }}">Keterangan (opsional)</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model="keterangan" />
                        </x-filament::input.wrapper>
                    </div>
                    <div>
                        <label style="{{ $label }}">Judul Bukti (opsional)</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model="judulBukti" />
                        </x-filament::input.wrapper>
                        @error('judulBukti') <span style="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label style="{{ $label }}">Link Bukti (opsional)</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="url" placeholder="https://..." wire:model="linkBukti" />
                        </x-filament::input.wrapper>
                        @error('linkBukti') <span style="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div style="{{ $tombol }}">
                    <x-filament::button type="button" color="gray" wire:click="$set('showTambahForm', false)">Batal</x-filament::button>
                    <x-filament::button type="submit">Simpan</x-filament::button>
                </div>
            </form>
        @endif

        @forelse($realisasiList as $realisasi)
            <div wire:key="realisasi-{{ $realisasi['id'] }}" style="border-top:1px solid rgba(148,163,184,0.3);padding:10px 0;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                    <div>
                        <strong>{{ $realisasi['jumlah_realisasi'] }} {{ $satuan }}</strong>
                        &bull; {{ \Carbon\Carbon::parse($realisasi['tanggal_realisasi'])->timezone(config('app.timezone'))->format('d M Y') }}
                        <div style="font-size:0.85rem;opacity:0.7;">{{ $realisasi['keterangan'] ?: 'Tanpa keterangan' }}</div>
                    </div>
                    <div style="display:flex;gap:8px;">
                        @if(! $sudahDinilai)
                            <x-filament::button size="sm" color="gray" wire:click="openEditRealisasi({{ $realisasi['id'] }})">Edit</x-filament::button>
                        @endif
                        <x-filament::button size="sm" color="danger" wire:click="hapusRealisasi({{ $realisasi['id'] }})" wire:confirm="Yakin hapus realisasi ini?">Hapus</x-filament::button>
                    </div>
                </div>

                @if($editingRealisasiId === $realisasi['id'])
                    <form wire:submit="simpanEditRealisasi" style="margin-top:12px;">
                        <div style="{{ $grid }}">
                            <div>
                                <label style="{{ $label }}">Jumlah *</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input type="number" min="1" wire:model="editJumlah" />
                                </x-filament::input.wrapper>
                                @error('editJumlah') <span style="{{ $error }}">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="{{ $label }}">Tanggal *</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input type="date" :min="$minTanggal" :max="$maxTanggal" wire:model="editTanggal" />
                                </x-filament::input.wrapper>
                                @error('editTanggal') <span style="{{ $error }}">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="{{ $label }}">Keterangan</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input type="text" wire:model="editKeterangan" />
                                </x-filament::input.wrapper>
                            </div>
                        </div>
                        <div style="{{ $tombol }}">
                            <x-filament::button type="button" color="gray" wire:click="$set('editingRealisasiId', null)">Batal</x-filament::button>
                            <x-filament::button type="submit">Simpan</x-filament::button>
                        </div>
                    </form>
                @endif
            </div>
        @empty
            <p style="opacity:0.6;text-align:center;">Belum ada realisasi yang dicatat.</p>
        @endforelse
    </x-filament::section>

    {{-- ====== BUKTI DUKUNG ====== --}}
    @if(count($buktiList) > 0)
        <x-filament::section>
            <x-slot name="heading">Bukti Dukung</x-slot>

            @foreach($buktiList as $bukti)
                <div wire:key="bukti-{{ $bukti['id'] }}" style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:6px 0;">
                    <a href="{{ $bukti['link_bukti'] }}" target="_blank" rel="noopener" style="color:#2563eb;">📎 {{ $bukti['judul_bukti'] }}</a>
                    <x-filament::button size="sm" color="danger" wire:click="hapusBukti({{ $bukti['id'] }})" wire:confirm="Yakin hapus bukti ini?">Hapus</x-filament::button>
                </div>
            @endforeach
        </x-filament::section>
    @endif
</x-filament-panels::page>
