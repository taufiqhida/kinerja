<?php

namespace App\Filament\Pegawai\Resources\IndikatorKinerjaResource\Pages;

use App\Filament\Pegawai\Resources\IndikatorKinerjaResource;
use App\Models\BuktiDukungLink;
use App\Models\IndikatorKinerja;
use App\Models\Pegawai;
use App\Models\PenilaianHasil;
use App\Models\PeriodePenilaian;
use App\Models\RealisasiKinerja as RealisasiKinerjaModel;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;

class EditIndikatorKinerja extends Page
{
    protected static string $resource = IndikatorKinerjaResource::class;
    protected string $view = 'filament.pegawai.resources.indikator-kinerja.edit-indikator';

    // ── Record ──────────────────────────────────────────────────────────────────
    public IndikatorKinerja $record;
    public ?Pegawai $pegawai = null;

    // ── Indikator data ───────────────────────────────────────────────────────────
    public string $namaIndikator = '';
    public string $satuan        = '';
    public int|string $targetBulanan = 1;

    // ── Penilaian info ───────────────────────────────────────────────────────────
    public bool $sudahDinilai   = false;
    public ?array $penilaianInfo = null;

    // ── Realisasi list ───────────────────────────────────────────────────────────
    public array $realisasiList = [];

    // ── Date bounds ──────────────────────────────────────────────────────────────
    public string $minTanggal = '';
    public string $maxTanggal = '';

    // ── Form: Tambah Realisasi ───────────────────────────────────────────────────
    public bool $showTambahForm     = false;
    public int|string $jumlah      = 1;
    public string $keterangan      = '';
    public string $tanggal         = '';
    public string $judulBukti      = '';
    public string $linkBukti       = '';

    // ── Form: Edit Realisasi ─────────────────────────────────────────────────────
    public ?int $editingRealisasiId       = null;
    public int|string $editJumlah        = 1;
    public string $editTanggal           = '';
    public string $editKeterangan        = '';

    // ── Form: Edit Indikator ─────────────────────────────────────────────────────
    public bool $showEditIndikator   = false;
    public string $editNama          = '';
    public string $editSatuan        = '';
    public int|string $editTarget    = 1;

    // ── Bukti dukung list ────────────────────────────────────────────────────────
    public array $buktiList = [];

    public function mount(IndikatorKinerja $record): void
    {
        $this->pegawai = Pegawai::where('user_id', auth()->id())->first();

        // Pastikan record milik pegawai yang login
        if (! $this->pegawai || $record->pegawai_id !== $this->pegawai->id) {
            abort(403);
        }

        $this->record = $record;
        $this->loadAll();
    }

    protected function loadAll(): void
    {
        $this->record->refresh();
        $this->record->load([
            'realisasiKinerja' => fn ($q) => $q->orderByDesc('tanggal_realisasi')->orderByDesc('id'),
            'buktiDukung',
            'penilaianHasil',
            'periode',
        ]);

        $this->namaIndikator  = $this->record->nama_indikator;
        $this->satuan         = $this->record->satuan;
        $this->targetBulanan  = $this->record->target_bulanan;

        $this->realisasiList = $this->record->realisasiKinerja->toArray();
        $this->buktiList     = $this->record->buktiDukung->toArray();

        // Penilaian info
        $ph = $this->record->penilaianHasil;
        if ($ph) {
            $this->sudahDinilai = true;
            $this->penilaianInfo = [
                'nilai'               => $ph->nilai,
                'label'               => PenilaianHasil::NILAI_LABEL[$ph->nilai] ?? '-',
                'emoji'               => PenilaianHasil::NILAI_EMOJI[$ph->nilai] ?? '',
                'ekspektasi_pimpinan' => $ph->ekspektasi_pimpinan ?? '',
                'feedback'            => $ph->feedback ?? '',
            ];
        } else {
            $this->sudahDinilai  = false;
            $this->penilaianInfo = null;
        }

        // Date bounds dari periode
        $periode = $this->record->periode;
        if ($periode) {
            $start = \Carbon\Carbon::parse($periode->tanggal_mulai);
            $end   = \Carbon\Carbon::parse($periode->tanggal_selesai);

            $this->minTanggal = $start->toDateString();
            $this->maxTanggal = $end->lessThan(now()) ? $end->toDateString() : now()->toDateString();

            if (empty($this->tanggal)) {
                $today = now();
                $this->tanggal = $today->between($start, $end)
                    ? $today->toDateString()
                    : $this->maxTanggal;
            }
        }
    }

    // ── Computed: capaian ────────────────────────────────────────────────────────

    public function getTotalRealisasiProperty(): int
    {
        return collect($this->realisasiList)->sum('jumlah_realisasi');
    }

    public function getCapaianPersenProperty(): float
    {
        if ((int) $this->targetBulanan === 0) return 0;
        return round(($this->getTotalRealisasiProperty() / (int) $this->targetBulanan) * 100, 1);
    }

    // ── Tambah Realisasi ─────────────────────────────────────────────────────────

    public function openTambahRealisasi(): void
    {
        if ($this->sudahDinilai) {
            Notification::make()
                ->title('Tidak Dapat Ditambahkan')
                ->body('Realisasi tidak dapat ditambah karena indikator ini sudah dinilai oleh atasan.')
                ->warning()->send();
            return;
        }
        $this->showTambahForm   = true;
        $this->editingRealisasiId = null;
        $this->showEditIndikator  = false;
        $this->jumlah     = 1;
        $this->keterangan = '';
        $this->judulBukti = '';
        $this->linkBukti  = '';
    }

    public function simpanRealisasi(): void
    {
        if ($this->sudahDinilai) {
            Notification::make()->title('Ditolak')->body('Indikator sudah dinilai.')->warning()->send();
            return;
        }

        $rules = [
            'jumlah'  => 'required|integer|min:1|max:99999',
            'tanggal' => "required|date|after_or_equal:{$this->minTanggal}|before_or_equal:{$this->maxTanggal}",
        ];

        if (! empty($this->judulBukti) || ! empty($this->linkBukti)) {
            $rules['judulBukti'] = 'required|string|max:255';
            $rules['linkBukti']  = 'required|url|max:500';
        }

        $this->validate($rules);

        RealisasiKinerjaModel::create([
            'indikator_kinerja_id' => $this->record->id,
            'jumlah_realisasi'     => max(1, (int) $this->jumlah),
            'keterangan'           => $this->keterangan,
            'tanggal_realisasi'    => $this->tanggal,
        ]);

        if (! empty($this->judulBukti) && ! empty($this->linkBukti)) {
            BuktiDukungLink::create([
                'indikator_kinerja_id' => $this->record->id,
                'judul_bukti'          => $this->judulBukti,
                'link_bukti'           => $this->linkBukti,
            ]);
        }

        $this->showTambahForm = false;
        $this->loadAll();

        Notification::make()->title('Berhasil')->body('Realisasi berhasil ditambahkan.')->success()->send();
    }

    // ── Edit Realisasi ───────────────────────────────────────────────────────────

    public function openEditRealisasi(int $id): void
    {
        if ($this->sudahDinilai) {
            Notification::make()->title('Tidak Dapat Diedit')->body('Realisasi sudah dinilai oleh atasan.')->warning()->send();
            return;
        }

        $realisasi = RealisasiKinerjaModel::find($id);
        if (! $realisasi || $realisasi->indikator_kinerja_id !== $this->record->id) return;

        $this->showTambahForm    = false;
        $this->showEditIndikator = false;
        $this->editingRealisasiId   = $id;
        $this->editJumlah           = $realisasi->jumlah_realisasi;
        $this->editTanggal          = \Carbon\Carbon::parse($realisasi->tanggal_realisasi)->toDateString();
        $this->editKeterangan       = $realisasi->keterangan ?? '';
    }

    public function simpanEditRealisasi(): void
    {
        if ($this->sudahDinilai) {
            Notification::make()->title('Ditolak')->body('Realisasi sudah dinilai.')->warning()->send();
            return;
        }

        $this->validate([
            'editJumlah'  => 'required|integer|min:1|max:99999',
            'editTanggal' => "required|date|after_or_equal:{$this->minTanggal}|before_or_equal:{$this->maxTanggal}",
        ]);

        $realisasi = RealisasiKinerjaModel::find($this->editingRealisasiId);
        if (! $realisasi || $realisasi->indikator_kinerja_id !== $this->record->id) return;

        $realisasi->update([
            'jumlah_realisasi'  => max(1, (int) $this->editJumlah),
            'tanggal_realisasi' => $this->editTanggal,
            'keterangan'        => $this->editKeterangan,
        ]);

        $this->editingRealisasiId = null;
        $this->loadAll();

        Notification::make()->title('Tersimpan')->body('Realisasi berhasil diperbarui.')->success()->send();
    }

    public function hapusRealisasi(int $id): void
    {
        $realisasi = RealisasiKinerjaModel::find($id);
        if (! $realisasi || $realisasi->indikator_kinerja_id !== $this->record->id) return;

        $realisasi->delete();
        $this->loadAll();

        Notification::make()->title('Dihapus')->body('Realisasi berhasil dihapus.')->success()->send();
    }

    // ── Edit Indikator ───────────────────────────────────────────────────────────

    public function openEditIndikator(): void
    {
        if ($this->sudahDinilai) {
            Notification::make()->title('Tidak Dapat Diedit')->body('Indikator sudah dinilai oleh atasan.')->warning()->send();
            return;
        }
        $this->showEditIndikator = true;
        $this->showTambahForm    = false;
        $this->editingRealisasiId  = null;
        $this->editNama   = $this->namaIndikator;
        $this->editSatuan = $this->satuan;
        $this->editTarget = $this->targetBulanan;
    }

    public function simpanEditIndikator(): void
    {
        if ($this->sudahDinilai) {
            Notification::make()->title('Ditolak')->body('Indikator sudah dinilai.')->warning()->send();
            return;
        }

        $this->validate([
            'editNama'   => 'required|string|max:255',
            'editSatuan' => 'required|string|max:100',
            'editTarget' => 'required|integer|min:1',
        ]);

        $this->record->update([
            'nama_indikator' => $this->editNama,
            'satuan'         => $this->editSatuan,
            'target_bulanan' => (int) $this->editTarget,
        ]);

        $this->showEditIndikator = false;
        $this->loadAll();

        Notification::make()->title('Tersimpan')->body('Indikator kinerja berhasil diperbarui.')->success()->send();
    }

    // ── Bukti dukung ─────────────────────────────────────────────────────────────

    public function hapusBukti(int $id): void
    {
        BuktiDukungLink::where('id', $id)
            ->where('indikator_kinerja_id', $this->record->id)
            ->delete();
        $this->loadAll();

        Notification::make()->title('Dihapus')->body('Bukti dukung berhasil dihapus.')->success()->send();
    }

    // ── Navigation ───────────────────────────────────────────────────────────────

    public function getTitle(): string
    {
        return $this->namaIndikator ?: 'Edit Indikator Kinerja';
    }

    public function getBreadcrumbs(): array
    {
        return [
            IndikatorKinerjaResource::getUrl() => 'Indikator Kinerja',
            '#' => 'Detail',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
