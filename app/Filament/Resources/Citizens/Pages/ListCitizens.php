<?php

namespace App\Filament\Resources\Citizens\Pages;

use App\Filament\Resources\Citizens\CitizenResource;
use App\Helpers\ImportMergeHelper;
use App\Models\Citizen;
use App\Models\Family;
use App\Models\Lingkungan;
use App\Models\StatisticCategory;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ListCitizens extends ListRecords
{
    protected static string $resource = CitizenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('importExcel')
                ->label('Import Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->form([
                    Placeholder::make('info')
                        ->label('Petunjuk Penggunaan')
                        ->content(new HtmlString('Unggah respon kuesioner Google Form (Individu) secara langsung dalam format Excel (.xlsx / .xls).<br><br><strong>⚠️ PENTING:</strong> Pastikan Anda sudah mengunggah/mengisi <strong>Data Keluarga (KK)</strong> terlebih dahulu sebelum mengunggah data Penduduk, agar anggota keluarga otomatis masuk ke dalam KK yang tepat.')),
                    Select::make('lingkungan_id')
                        ->label('Pilih Lingkungan')
                        ->options(Lingkungan::pluck('name', 'id'))
                        ->placeholder('Pilih Lingkungan...')
                        ->searchable()
                        ->preload()
                        ->required(),
                    FileUpload::make('excel_file')
                        ->label('File Excel')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                        ])
                        ->required()
                        ->directory('temp'),
                    Toggle::make('keep_existing_on_blank')
                        ->label('Pertahankan data lama jika kolom kosong')
                        ->helperText('Kolom kosong di Excel tidak menimpa data NIK yang sudah ada.')
                        ->default(true),
                ])
                ->action(function (array $data) {
                    // BUG-C6 Fix: Proteksi memory untuk file Excel besar
                    ini_set('memory_limit', '256M');
                    set_time_limit(120);

                    $disk = config('filament.default_filesystem_disk', 'public');
                    $filePath = Storage::disk($disk)->path($data['excel_file']);

                    if (! file_exists($filePath)) {
                        // Fallback check in storage_path('app/public/') or storage_path('app/private/') or public_path('storage/')
                        $possiblePaths = [
                            storage_path('app/public/'.$data['excel_file']),
                            storage_path('app/'.$data['excel_file']),
                            public_path('storage/'.$data['excel_file']),
                        ];
                        foreach ($possiblePaths as $path) {
                            if (file_exists($path)) {
                                $filePath = $path;
                                break;
                            }
                        }
                    }

                    $selectedLingkunganId = $data['lingkungan_id'] ?? null;
                    $keepExistingOnBlank = (bool) ($data['keep_existing_on_blank'] ?? true);

                    if (! file_exists($filePath)) {
                        Notification::make()->title('File tidak ditemukan. Path: '.$filePath)->danger()->send();

                        return;
                    }

                    try {
                        $spreadsheet = IOFactory::load($filePath);
                        $worksheet = $spreadsheet->getActiveSheet();
                        $rows = $worksheet->toArray(null, true, true, false);
                    } catch (\Exception $e) {
                        Notification::make()->title('Gagal membaca file: '.$e->getMessage())->danger()->send();

                        return;
                    }

                    if (empty($rows)) {
                        Notification::make()->title('File kosong atau tidak valid.')->danger()->send();

                        return;
                    }

                    $header = array_shift($rows);

                    // Normalize headers
                    $header = array_map(function ($h) {
                        return trim(strtolower($h));
                    }, $header);

                    // Validate if it is a family sheet uploaded to citizen form
                    $isFamilySheet = $this->findColumnIndex($header, ['101. nama kepala keluarga', '201. jenis bangunan']) !== false;
                    $isCitizenSheet = $this->findColumnIndex($header, ['302. nik anggota', '306. jenis kelamin']) !== false;

                    if ($isFamilySheet || ! $isCitizenSheet) {
                        Notification::make()
                            ->title('Berkas Import Tidak Sesuai')
                            ->body('Format berkas tidak sesuai. Unggah Excel data penduduk sesuai templat.')
                            ->danger()
                            ->persistent()
                            ->send();

                        return;
                    }

                    // Map columns dynamically
                    $colNik = $this->findColumnIndex($header, ['302. nik anggota', 'nik anggota keluarga', 'nik']);
                    $colKkNumber = $this->findColumnIndex($header, ['103. nomor kartu keluarga', 'nomor kartu keluarga', 'nomor kk']);
                    $colKkOrder = $this->findColumnIndex($header, ['103.a. nomor urut', 'nomor urut anggota']);
                    $colName = $this->findColumnIndex($header, ['301. nama anggota', 'nama anggota keluarga', 'nama']);
                    $colStatus = $this->findColumnIndex($header, ['303. keberadaan', 'keberadaan anggota keluarga']);
                    $colDomicileType = $this->findColumnIndex($header, ['304. alamat domisili', 'alamat domisili']);

                    $colGender = $this->findColumnIndex($header, ['306. jenis kelamin', 'jenis kelamin']);
                    $colDob = $this->findColumnIndex($header, ['307. tanggal lahir', 'tanggal lahir']);
                    $colMarital = $this->findColumnIndex($header, ['308. status perkawinan', 'status perkawinan']);
                    $colRelation = $this->findColumnIndex($header, ['309. hubungan dengan', 'hubungan dengan kepala keluarga']);
                    $colSchool = $this->findColumnIndex($header, ['310. partisipasi sekolah', 'partisipasi sekolah']);
                    $colEduLevel = $this->findColumnIndex($header, ['311. ijazah/sttb', 'ijazah tertinggi']);
                    $colBpjs = $this->findColumnIndex($header, ['kepesertaan jkn', 'bpjs']);
                    // Fix #1: tambah needle pendek 'pip' agar cocok dengan header "PIP" di beberapa file
                    $colPip = $this->findColumnIndex($header, ['program indonesia pintar', 'bantuan pip', 'pip']);

                    $colHasIncome = $this->findColumnIndex($header, ['312. apakah anggota', 'memiliki pendapatan']);
                    $colIncSalary = $this->findColumnIndex($header, ['312.a. gaji']);
                    $colIncAllow = $this->findColumnIndex($header, ['312.b. tunjangan']);
                    $colIncFood = $this->findColumnIndex($header, ['312.c. uang makan']);
                    $colIncHonor = $this->findColumnIndex($header, ['312.d. honor']);
                    $colIncOver = $this->findColumnIndex($header, ['312.e. lembur']);
                    $colIncOther = $this->findColumnIndex($header, ['312.f. lainnya']);
                    $colIncBus = $this->findColumnIndex($header, ['312.g. pendapatan dari usaha']);
                    $colIncPass = $this->findColumnIndex($header, ['312.h. penerimaan pendapatan lain']);

                    $colJob = $this->findColumnIndex($header, ['313. profesi pekerjaan', 'pekerjaan utama']);
                    $colJobStatus = $this->findColumnIndex($header, ['314. status kedudukan', 'kedudukan dalam pekerjaan']);

                    // Disability Columns
                    $colDisPhys = $this->findColumnIndex($header, ['[disabilitas fisik]']);
                    $colDisMent = $this->findColumnIndex($header, ['[disabilitas mental]']);
                    $colDisIntel = $this->findColumnIndex($header, ['[disabilitas intelektual]']);
                    $colDisBlind = $this->findColumnIndex($header, ['[disabilitas sensorik netra]']);
                    $colDisDeaf = $this->findColumnIndex($header, ['[disabilitas sensorik rungu]']);
                    $colDisSpeech = $this->findColumnIndex($header, ['[disabilitas sensorik wicara]']);

                    // Illness Columns
                    $colIllHyper = $this->findColumnIndex($header, ['[hipertensi']);
                    $colIllRheu = $this->findColumnIndex($header, ['[rematik]']);
                    $colIllAsthma = $this->findColumnIndex($header, ['[asma]']);
                    $colIllHeart = $this->findColumnIndex($header, ['[masalah jantung]']);
                    $colIllDiab = $this->findColumnIndex($header, ['[diabetes']);
                    $colIllTbc = $this->findColumnIndex($header, ['[tuberkulosis']);
                    $colIllStroke = $this->findColumnIndex($header, ['[stroke]']);
                    $colIllCancer = $this->findColumnIndex($header, ['[kanker']);
                    $colIllKidney = $this->findColumnIndex($header, ['[gagal ginjal]']);
                    $colIllHemo = $this->findColumnIndex($header, ['[hemofilia]']);
                    $colIllHiv = $this->findColumnIndex($header, ['[hiv/aids]']);
                    $colIllChol = $this->findColumnIndex($header, ['[kolestrol]', '[kolesterol]']);
                    $colIllLiver = $this->findColumnIndex($header, ['[sirosis']);
                    $colIllThal = $this->findColumnIndex($header, ['[talasemia]']);
                    $colIllLeuk = $this->findColumnIndex($header, ['[leukemia]']);
                    $colIllAlz = $this->findColumnIndex($header, ['[alzheimer]']);
                    $colIllOther = $this->findColumnIndex($header, ['[lainnya]']);

                    $colWallet = $this->findColumnIndex($header, ['317. apakah memiliki rekening']);

                    if ($colNik === false) {
                        Notification::make()->title('Format file salah.')->body('Kolom 302 (NIK Anggota Keluarga) tidak ditemukan.')->danger()->send();

                        return;
                    }

                    DB::beginTransaction();

                    try {
                        $rowCount = 0;
                        $touchedFamilyIds = [];
                        foreach ($rows as $index => $row) {
                            if (count($row) <= $colNik) {
                                continue;
                            }

                            $nik = trim($row[$colNik]);
                            if (empty($nik) || strlen($nik) < 10) {
                                continue;
                            }

                            $kkNumber = $colKkNumber !== false ? trim($row[$colKkNumber]) : null;

                            // Look up family and lingkungan
                            $familyId = null;
                            $lingkunganId = $selectedLingkunganId;
                            $rt = null;
                            $rw = null;

                            // Fix #2: Kolom 304 berisi enum status, bukan teks alamat.
                            // Simpan ke domicile_address_type, bukan ke address.
                            $domicileEnumValues = ['sesuai kk dan ktp', 'hanya sesuai kk', 'hanya sesuai ktp'];
                            $rawDomicileType = $colDomicileType !== false ? trim($row[$colDomicileType]) : '';
                            $domicileAddressType = $rawDomicileType !== '' ? $this->parseDomicileAddressType($rawDomicileType) : null;
                            // address akan diisi dari data keluarga (family->address)
                            $address = '';

                            if ($kkNumber) {
                                $family = Family::where('kk_number', $kkNumber)->first();
                                if ($family) {
                                    $familyId = $family->id;
                                    $touchedFamilyIds[] = $familyId;
                                    if (! $lingkunganId) {
                                        $lingkunganId = $family->lingkungan_id;
                                    }
                                    $rt = $family->rt ? substr($family->rt, 0, 10) : null;
                                    $rw = $family->rw ? substr($family->rw, 0, 10) : null;
                                    // Ambil alamat dari data keluarga (benar)
                                    $address = $family->address ?? '';
                                }
                            }

                            // Parse Date of Birth correctly
                            $dob = null;
                            if ($colDob !== false && ! empty($row[$colDob])) {
                                $dobStr = trim($row[$colDob]);
                                try {
                                    if (is_numeric($dobStr) && $dobStr > 10000 && $dobStr < 100000) {
                                        $dob = date('Y-m-d', Date::excelToTimestamp($dobStr));
                                    } else {
                                        $parsedTime = strtotime($dobStr);
                                        if ($parsedTime) {
                                            $dob = date('Y-m-d', $parsedTime);
                                        } else {
                                            $formats = ['d/m/Y', 'm/d/Y', 'Y-m-d', 'd-m-Y', 'j/n/Y', 'n/j/Y'];
                                            foreach ($formats as $fmt) {
                                                $d = \DateTime::createFromFormat($fmt, $dobStr);
                                                if ($d) {
                                                    $dob = $d->format('Y-m-d');
                                                    break;
                                                }
                                            }
                                        }
                                    }
                                } catch (\Exception $e) {
                                    $dob = null;
                                }
                            }

                            $dataToSave = [
                                'kk_order' => $colKkOrder !== false ? intval(trim($row[$colKkOrder])) : null,
                                'name' => $colName !== false ? $this->cleanName($row[$colName]) : '',
                                'family_id' => $familyId,
                                'lingkungan_id' => $lingkunganId,
                                'rt' => $rt,
                                'rw' => $rw,
                                'address' => $address,
                                'domicile_address_type' => $domicileAddressType,
                                'gender' => $colGender !== false ? $this->parseGender($row[$colGender]) : null,
                                'date_of_birth' => $dob,
                                'marital_status' => $colMarital !== false ? $this->parseMaritalStatus($row[$colMarital]) : null,
                                'family_relation' => $colRelation !== false ? $this->parseFamilyRelation($row[$colRelation]) : null,
                                'school_participation' => $colSchool !== false ? $this->parseSchoolParticipation($row[$colSchool]) : null,
                                'education_level' => $colEduLevel !== false ? $this->parseEducationLevel($row[$colEduLevel]) : null,
                                'education' => $colEduLevel !== false ? $this->parseEducationLevel($row[$colEduLevel]) : null, // legacy
                                'bpjs_status' => $colBpjs !== false ? $this->parseBpjsStatus($row[$colBpjs]) : null,
                                'pip_status' => $colPip !== false ? $this->parseYesNo($row[$colPip]) : 0,
                                'has_income' => $colHasIncome !== false ? $this->parseYesNo($row[$colHasIncome]) : 0,
                                'job' => $colJob !== false ? $this->parseJob($row[$colJob]) : null,
                                'job_status' => $colJobStatus !== false ? $this->parseJobStatus($row[$colJobStatus]) : null,

                                // Income
                                'income_salary' => $colIncSalary !== false ? $this->cleanNumeric(trim($row[$colIncSalary])) : 0,
                                'income_allowance' => $colIncAllow !== false ? $this->cleanNumeric(trim($row[$colIncAllow])) : 0,
                                'income_food' => $colIncFood !== false ? $this->cleanNumeric(trim($row[$colIncFood])) : 0,
                                'income_honor' => $colIncHonor !== false ? $this->cleanNumeric(trim($row[$colIncHonor])) : 0,
                                'income_overtime' => $colIncOver !== false ? $this->cleanNumeric(trim($row[$colIncOver])) : 0,
                                'income_other' => $colIncOther !== false ? $this->cleanNumeric(trim($row[$colIncOther])) : 0,
                                'income_business' => $colIncBus !== false ? $this->cleanNumeric(trim($row[$colIncBus])) : 0,
                                'income_passive' => $colIncPass !== false ? $this->cleanNumeric(trim($row[$colIncPass])) : 0,

                                // Disabilities
                                'disability_physical' => $colDisPhys !== false ? $this->parseYesNo($row[$colDisPhys]) : 0,
                                'disability_mental' => $colDisMent !== false ? $this->parseYesNo($row[$colDisMent]) : 0,
                                'disability_intellectual' => $colDisIntel !== false ? $this->parseYesNo($row[$colDisIntel]) : 0,
                                'disability_blind' => $colDisBlind !== false ? $this->parseYesNo($row[$colDisBlind]) : 0,
                                'disability_deaf' => $colDisDeaf !== false ? $this->parseYesNo($row[$colDisDeaf]) : 0,
                                'disability_speech' => $colDisSpeech !== false ? $this->parseYesNo($row[$colDisSpeech]) : 0,

                                // Illnesses
                                'illness_hypertension' => $colIllHyper !== false ? $this->parseYesNo($row[$colIllHyper]) : 0,
                                'illness_rheumatic' => $colIllRheu !== false ? $this->parseYesNo($row[$colIllRheu]) : 0,
                                'illness_asthma' => $colIllAsthma !== false ? $this->parseYesNo($row[$colIllAsthma]) : 0,
                                'illness_heart' => $colIllHeart !== false ? $this->parseYesNo($row[$colIllHeart]) : 0,
                                'illness_diabetes' => $colIllDiab !== false ? $this->parseYesNo($row[$colIllDiab]) : 0,
                                'illness_tbc' => $colIllTbc !== false ? $this->parseYesNo($row[$colIllTbc]) : 0,
                                'illness_stroke' => $colIllStroke !== false ? $this->parseYesNo($row[$colIllStroke]) : 0,
                                'illness_cancer' => $colIllCancer !== false ? $this->parseYesNo($row[$colIllCancer]) : 0,
                                'illness_kidney' => $colIllKidney !== false ? $this->parseYesNo($row[$colIllKidney]) : 0,
                                'illness_hemophilia' => $colIllHemo !== false ? $this->parseYesNo($row[$colIllHemo]) : 0,
                                'illness_hiv' => $colIllHiv !== false ? $this->parseYesNo($row[$colIllHiv]) : 0,
                                'illness_cholesterol' => $colIllChol !== false ? $this->parseYesNo($row[$colIllChol]) : 0,
                                'illness_liver' => $colIllLiver !== false ? $this->parseYesNo($row[$colIllLiver]) : 0,
                                'illness_thalassemia' => $colIllThal !== false ? $this->parseYesNo($row[$colIllThal]) : 0,
                                'illness_leukemia' => $colIllLeuk !== false ? $this->parseYesNo($row[$colIllLeuk]) : 0,
                                'illness_alzheimer' => $colIllAlz !== false ? $this->parseYesNo($row[$colIllAlz]) : 0,
                                'illness_other' => $colIllOther !== false ? $this->parseYesNo($row[$colIllOther]) : 0,

                                'has_digital_wallet' => $colWallet !== false ? $this->parseHasDigitalWallet($row[$colWallet]) : null,
                                'citizenship_status' => $colStatus !== false ? $this->parseCitizenshipStatus($row[$colStatus]) : null,
                                'status' => 'Aktif',
                            ];
                            $columnMap = [
                                'kk_order' => $colKkOrder,
                                'name' => $colName,
                                'domicile_address_type' => $colDomicileType,
                                'gender' => $colGender,
                                'date_of_birth' => $colDob,
                                'marital_status' => $colMarital,
                                'family_relation' => $colRelation,
                                'school_participation' => $colSchool,
                                'education_level' => $colEduLevel,
                                'education' => $colEduLevel,
                                'bpjs_status' => $colBpjs,
                                'pip_status' => $colPip,
                                'has_income' => $colHasIncome,
                                'job' => $colJob,
                                'job_status' => $colJobStatus,
                                'income_salary' => $colIncSalary,
                                'income_allowance' => $colIncAllow,
                                'income_food' => $colIncFood,
                                'income_honor' => $colIncHonor,
                                'income_overtime' => $colIncOver,
                                'income_other' => $colIncOther,
                                'income_business' => $colIncBus,
                                'income_passive' => $colIncPass,
                                'disability_physical' => $colDisPhys,
                                'disability_mental' => $colDisMent,
                                'disability_intellectual' => $colDisIntel,
                                'disability_blind' => $colDisBlind,
                                'disability_deaf' => $colDisDeaf,
                                'disability_speech' => $colDisSpeech,
                                'illness_hypertension' => $colIllHyper,
                                'illness_rheumatic' => $colIllRheu,
                                'illness_asthma' => $colIllAsthma,
                                'illness_heart' => $colIllHeart,
                                'illness_diabetes' => $colIllDiab,
                                'illness_tbc' => $colIllTbc,
                                'illness_stroke' => $colIllStroke,
                                'illness_cancer' => $colIllCancer,
                                'illness_kidney' => $colIllKidney,
                                'illness_hemophilia' => $colIllHemo,
                                'illness_hiv' => $colIllHiv,
                                'illness_cholesterol' => $colIllChol,
                                'illness_liver' => $colIllLiver,
                                'illness_thalassemia' => $colIllThal,
                                'illness_leukemia' => $colIllLeuk,
                                'illness_alzheimer' => $colIllAlz,
                                'illness_other' => $colIllOther,
                                'has_digital_wallet' => $colWallet,
                                'citizenship_status' => $colStatus,
                            ];

                            $citizen = Citizen::withTrashed()->where('nik', $nik)->first();
                            if ($citizen) {
                                $updateData = $keepExistingOnBlank
                                    ? ImportMergeHelper::filterUpdateAttributes($dataToSave, $columnMap, $row, ['status'])
                                    : $dataToSave;

                                $citizen->fill($updateData);
                                if ($citizen->trashed()) {
                                    $citizen->restore();
                                }
                                $citizen->save();
                            } else {
                                Citizen::create(array_merge(['nik' => $nik], $dataToSave));
                            }
                            $rowCount++;
                        }

                        // Hitung ulang jumlah anggota KK secara agregat agar tidak memicu N+1 query dan log audit per baris
                        $updatedFamilyIds = array_values(array_unique(array_filter($touchedFamilyIds ?? [])));
                        $countQuery = Citizen::query()
                            ->selectRaw('family_id, COUNT(*) as total')
                            ->whereNotNull('family_id')
                            ->groupBy('family_id');

                        if (! empty($updatedFamilyIds)) {
                            $countQuery->whereIn('family_id', $updatedFamilyIds);
                        }

                        $countsByFamily = $countQuery->toBase()->pluck('total', 'family_id');
                        $targetFamilyIds = ! empty($updatedFamilyIds)
                            ? $updatedFamilyIds
                            : $countsByFamily->keys()->all();

                        foreach (array_chunk($targetFamilyIds, 200) as $chunkIds) {
                            $caseParts = [];
                            $bindings = [];

                            foreach ($chunkIds as $familyId) {
                                $caseParts[] = 'WHEN ? THEN ?';
                                $bindings[] = (int) $familyId;
                                $bindings[] = (int) ($countsByFamily[$familyId] ?? 0);
                            }

                            $placeholders = implode(',', array_fill(0, count($chunkIds), '?'));
                            $bindings = array_merge($bindings, array_map('intval', $chunkIds));

                            DB::update(
                                'UPDATE families SET family_member_count = CASE id '.implode(' ', $caseParts)." END WHERE id IN ({$placeholders})",
                                $bindings
                            );
                        }

                        DB::commit();

                        foreach (StatisticCategory::where('mapping_table', 'citizens')->get() as $cat) {
                            $cat->save();
                        }
                    } catch (\Exception $e) {
                        DB::rollBack();

                        $rowNumber = isset($index) ? ($index + 2) : 'Tidak diketahui';
                        $errorMessage = $e->getMessage();

                        @unlink($filePath);

                        Notification::make()
                            ->title('Import Data Penduduk Gagal')
                            ->body("Gagal pada baris #{$rowNumber}: {$errorMessage}. Impor dibatalkan.")
                            ->danger()
                            ->persistent()
                            ->send();

                        return;
                    }

                    @unlink($filePath);

                    Notification::make()
                        ->title('Import Sukses!')
                        ->body("$rowCount data warga diimpor atau diperbarui.")
                        ->success()
                        ->send();
                }),
        ];
    }

    private function parseYesNo(?string $val): int
    {
        if ($val === null) {
            return 0;
        }
        $clean = strtolower(trim($val));
        if (empty($clean)) {
            return 0;
        }

        $isYes = in_array($clean, ['ya', 'yes', 'true', '1', 'ada'])
            || strpos($clean, 'ya') === 0
            || strpos($clean, 'ada') === 0;

        return $isYes ? 1 : 0;
    }

    private function parseGender(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $clean = strtolower(trim($val));
        if (empty($clean) || in_array($clean, ['-', '--', '---', 'null', 'tidak ada', 'kosong', 'none', '/'], true)) {
            return null;
        }
        if (str_contains($clean, 'perempuan') || $clean === 'p' || $clean === 'wanita' || $clean === 'w') {
            return 'Perempuan';
        }
        if (str_contains($clean, 'laki') || $clean === 'l' || $clean === 'pria') {
            return 'Laki-laki';
        }

        return null;
    }

    private function parseMaritalStatus(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $clean = strtolower(trim($val));
        if (empty($clean) || in_array($clean, ['-', '--', '---', 'null', 'tidak ada', 'kosong', 'none', '/'], true)) {
            return null;
        }

        if (strpos($clean, 'belum') !== false) {
            return 'Belum Kawin';
        } elseif (strpos($clean, 'cerai hidup') !== false || strpos($clean, 'hidup') !== false) {
            return 'Cerai Hidup';
        } elseif (strpos($clean, 'cerai mati') !== false || strpos($clean, 'mati') !== false || strpos($clean, 'janda') !== false || strpos($clean, 'duda') !== false) {
            return 'Cerai Mati';
        } elseif (strpos($clean, 'kawin') !== false || strpos($clean, 'menikah') !== false || strpos($clean, 'nikah') !== false) {
            return 'Kawin';
        }

        return null;
    }

    private function parseFamilyRelation(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $clean = strtolower(trim($val));
        if (empty($clean) || in_array($clean, ['-', '--', '---', 'null', 'tidak ada', 'kosong', 'none', '/'], true)) {
            return null;
        }

        if (strpos($clean, 'kepala') !== false || $clean === 'kk') {
            return 'Kepala Keluarga';
        } elseif (strpos($clean, 'istri') !== false || strpos($clean, 'suami') !== false) {
            return 'Istri';
        } elseif (strpos($clean, 'menantu') !== false) {
            return 'Menantu';
        } elseif (strpos($clean, 'pembantu') !== false || strpos($clean, 'asisten') !== false) {
            return 'Pembantu';
        } elseif (strpos($clean, 'anak') !== false) {
            return 'Anak';
        } elseif (strpos($clean, 'cucu') !== false) {
            return 'Cucu';
        } elseif (strpos($clean, 'mertua') !== false) {
            return 'Mertua';
        } elseif (
            // BUG-C3 Fix: 'ibu' saja terlalu lebar — bisa menangkap 'Ibu Rumah Tangga'.
            // Gunakan 'orang tua', atau kata tunggal yang tepat.
            strpos($clean, 'orang tua') !== false ||
            strpos($clean, 'ortu') !== false ||
            strpos($clean, 'bapak') !== false ||
            $clean === 'ibu' ||
            strpos($clean, 'ayah') !== false
        ) {
            return 'Orang Tua';
        } elseif (strpos($clean, 'famili') !== false || strpos($clean, 'saudara') !== false || strpos($clean, 'keponakan') !== false) {
            return 'Famili Lain';
        }

        return null;
    }

    private function parseEducationLevel(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $clean = strtolower(trim($val));
        if (empty($clean) || in_array($clean, ['-', '--', '---', 'null', 'tidak ada', 'kosong', 'none', '/'], true)) {
            return null;
        }

        if (strpos($clean, 's2') !== false || strpos($clean, 's3') !== false || strpos($clean, 'master') !== false || strpos($clean, 'doktor') !== false) {
            return 'S2 / S3';
        } elseif (strpos($clean, 's1') !== false || strpos($clean, 'd4') !== false || strpos($clean, 'profesi') !== false || strpos($clean, 'sarjana') !== false) {
            return 'D4 / S1 / Profesi';
        } elseif (strpos($clean, 'd1') !== false || strpos($clean, 'd2') !== false || strpos($clean, 'd3') !== false || strpos($clean, 'diploma') !== false || strpos($clean, 'akademik') !== false) {
            return 'D1 / D2 / D3';
        } elseif (strpos($clean, 'sma') !== false || strpos($clean, 'smk') !== false || strpos($clean, 'aliyah') !== false || strpos($clean, 'menengah atas') !== false) {
            return 'SMA / Sederajat';
        } elseif (strpos($clean, 'smp') !== false || strpos($clean, 'tsanawiyah') !== false || strpos($clean, 'menengah pertama') !== false) {
            return 'SMP / Sederajat';
        } elseif (strpos($clean, 'sd') !== false || strpos($clean, 'dasar') !== false || strpos($clean, 'primary') !== false) {
            if (strpos($clean, 'tidak') !== false || strpos($clean, 'belum') !== false || strpos($clean, 'tanpa') !== false) {
                return 'Tidak Punya Ijazah SD';
            }

            return 'SD / Sederajat';
        } elseif (strpos($clean, 'tidak') !== false || strpos($clean, 'belum') !== false || strpos($clean, 'tanpa') !== false) {
            return 'Tidak Punya Ijazah SD';
        }

        return trim($val);
    }

    private function parseJob(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $clean = strtolower(trim($val));
        if (empty($clean) || in_array($clean, ['-', '--', '---', 'null', 'tidak ada', 'kosong', 'none', '/'], true)) {
            return null;
        }

        // Cek IRT/tidak bekerja DULU sebelum cek 'tani' (karena 'ibu' bisa overlap)
        if (strpos($clean, 'tidak bekerja') !== false || strpos($clean, 'menganggur') !== false || $clean === 'belum bekerja') {
            return 'Belum / Tidak Bekerja';
        } elseif ($clean === 'irt' || $clean === 'iry' || strpos($clean, 'ibu rumah tangga') !== false || strpos($clean, 'rumah tangga') !== false) {
            return 'Ibu Rumah Tangga';
        } elseif (strpos($clean, 'tani') !== false || strpos($clean, 'kebun') !== false || strpos($clean, 'sawah') !== false || strpos($clean, 'peternak') !== false) {
            return 'Petani / Pekebun';
        } elseif (strpos($clean, 'pelajar') !== false || strpos($clean, 'mahasiswa') !== false || strpos($clean, 'mahasiswi') !== false) {
            return 'Pelajar / Mahasiswa';
        } elseif (strpos($clean, 'guru') !== false || strpos($clean, 'kepsek') !== false || strpos($clean, 'dosen') !== false || strpos($clean, 'operator sekolah') !== false || strpos($clean, 'operator tk') !== false) {
            return 'Tenaga Pendidikan';
        } elseif (strpos($clean, 'perawat') !== false || strpos($clean, 'bidan') !== false || strpos($clean, 'nakes') !== false || strpos($clean, 'kesehatan') !== false || strpos($clean, 'skm') !== false) {
            return 'Tenaga Kesehatan';
        } elseif (strpos($clean, 'pns') !== false || strpos($clean, 'asn') !== false || strpos($clean, 'pppk') !== false || strpos($clean, 'kades') !== false || strpos($clean, 'perangkat desa') !== false || strpos($clean, 'staf desa') !== false || strpos($clean, 'bpd') !== false || strpos($clean, 'satpol pp') !== false || strpos($clean, 'pejabat') !== false) {
            return 'PNS / Aparatur';
        } elseif (strpos($clean, 'wiraswasta') !== false || strpos($clean, 'wirausaha') !== false || strpos($clean, 'pengusaha') !== false || strpos($clean, 'bengkel') !== false || strpos($clean, 'warung') !== false || strpos($clean, 'kripik') !== false) {
            return 'Wiraswasta / Pengusaha';
        } elseif (strpos($clean, 'karyawan') !== false || strpos($clean, 'pelayaran') !== false || strpos($clean, 'batu bara') !== false || strpos($clean, 'bandara') !== false) {
            return 'Karyawan Swasta';
        } elseif (
            strpos($clean, 'buruh') !== false ||
            strpos($clean, 'konstruksi') !== false ||
            strpos($clean, 'bangunan') !== false ||
            strpos($clean, 'tukang') !== false ||
            strpos($clean, 'pengasuh') !== false ||
            strpos($clean, 'baby sitter') !== false ||
            // BUG-C2 Fix: 'art' terlalu pendek (menangkap 'pertanian', 'partai', dll).
            // Gunakan pencocokan kata utuh via regex, atau kata yang lebih spesifik.
            strpos($clean, 'asisten rumah tangga') !== false ||
            preg_match('/\bart\b/', $clean)
        ) {
            return 'Buruh / Pekerja Harian';
        } elseif (strpos($clean, 'sopir') !== false || strpos($clean, 'kurir') !== false || strpos($clean, 'mbg') !== false) {
            return 'Pekerja Jasa & Transportasi';
        } elseif (strpos($clean, 'pensiunan') !== false) {
            return 'Pensiunan';
        }

        return 'Lainnya';
    }

    private function parseSchoolParticipation(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }

        $clean = strtolower(trim($val));
        if (empty($clean) || in_array($clean, ['-', '--', '---', 'null', 'tidak ada', 'kosong', 'none', '/'], true)) {
            return null;
        }

        if (strpos($clean, 'masih') !== false) {
            return 'Masih Sekolah';
        } elseif (strpos($clean, 'lagi') !== false) {
            return 'Tidak Bersekolah Lagi';
        } elseif (strpos($clean, 'tidak') !== false || strpos($clean, 'belum') !== false) {
            return 'Tidak / Belum Pernah Sekolah';
        }

        return null;
    }

    private function parseDomicileAddressType(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $clean = strtolower(trim($val));
        if (empty($clean) || in_array($clean, ['-', '--', '---', 'null', 'tidak ada', 'kosong', 'none', '/'], true)) {
            return null;
        }

        if (str_contains($clean, 'kk dan ktp') || str_contains($clean, 'ktp dan kk') || str_contains($clean, 'keduanya')) {
            return 'Sesuai KK dan KTP';
        }
        if (str_contains($clean, 'hanya') && str_contains($clean, 'kk')) {
            return 'Hanya sesuai KK';
        }
        if (str_contains($clean, 'hanya') && str_contains($clean, 'ktp')) {
            return 'Hanya sesuai KTP';
        }
        if (str_contains($clean, 'tidak sesuai') || str_contains($clean, 'tidak cocok')) {
            return 'Tidak sesuai KK dan KTP';
        }
        if (str_contains($clean, 'kk')) {
            return 'Sesuai KK dan KTP';
        }

        return null;
    }

    private function parseHasDigitalWallet(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $clean = strtolower(trim($val));
        if (empty($clean) || in_array($clean, ['-', '--', '---', 'null', 'kosong', 'none', '/'], true)) {
            return null;
        }
        if (str_contains($clean, 'tidak') || in_array($clean, ['0', 'bukan', 'no'], true)) {
            return 'Tidak ada';
        }

        if (str_contains($clean, 'usaha dan pribadi') || str_contains($clean, 'pribadi dan usaha')) {
            return 'Ya untuk usaha dan pribadi';
        }
        if (str_contains($clean, 'usaha')) {
            return 'Ya untuk usaha';
        }
        if (str_contains($clean, 'pribadi')) {
            return 'Ya untuk pribadi';
        }
        if (str_contains($clean, 'ya')) {
            return 'Ya untuk pribadi';
        }

        return null;
    }

    private function parseCitizenshipStatus(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $clean = strtolower(trim($val));
        if (empty($clean) || in_array($clean, ['-', '--', '---', 'null', 'tidak ada', 'kosong', 'none', '/'], true)) {
            return null;
        }

        if (str_contains($clean, 'luar negeri')) {
            return 'Pindah ke Luar Negeri';
        }
        if (str_contains($clean, 'daerah lain') || str_contains($clean, 'indonesia')) {
            return 'Pindah ke Daerah Lain (Indonesia)';
        }
        if (str_contains($clean, 'pisah kk') || str_contains($clean, 'pisah')) {
            return 'Sudah Pisah KK';
        }
        if (str_contains($clean, 'meninggal')) {
            return 'Meninggal';
        }
        if (str_contains($clean, 'pindah')) {
            return 'Pindah';
        }
        if (str_contains($clean, 'tinggal') || str_contains($clean, 'rumah ini')) {
            return 'Tinggal di Rumah Ini';
        }

        return null;
    }

    private function parseBpjsStatus(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $clean = strtolower(trim($val));
        if (empty($clean) || in_array($clean, ['-', '--', '---', 'null', 'kosong', 'none', '/'], true)) {
            return null;
        }

        if (str_contains($clean, 'tidak') || str_contains($clean, 'non bpjs')) {
            return 'Tidak Terdaftar';
        }
        if (str_contains($clean, 'pbi') && (str_contains($clean, 'pusat') || str_contains($clean, 'tunjangan') || str_contains($clean, 'apbd') === false)) {
            // Prioritaskan PBI Pusat dulu, karena lebih spesifik
            if (str_contains($clean, 'pusat') || str_contains($clean, 'kemensos') || str_contains($clean, 'iuran pemerintah')) {
                return 'BPJS PBI Tunjangan Pemerintah Pusat';
            }

            return 'BPJS PBI Pemda';
        }
        if (str_contains($clean, 'pemda') || str_contains($clean, 'daerah') || str_contains($clean, 'apbd')) {
            return 'BPJS PBI Pemda';
        }
        if (str_contains($clean, 'mandiri') || str_contains($clean, 'bayar sendiri') || str_contains($clean, 'non pbi')) {
            return 'BPJS Mandiri';
        }
        if (str_contains($clean, 'pbi')) {
            return 'BPJS PBI Pemda';
        } // fallback PBI generic
        if (str_contains($clean, 'bpjs') || str_contains($clean, 'jkn') || str_contains($clean, 'kis')) {
            return 'BPJS Mandiri';
        } // fallback BPJS generic

        return null;
    }

    private function parseJobStatus(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $clean = strtolower(trim($val));
        if (empty($clean) || in_array($clean, ['-', '--', '---', 'null', 'tidak ada', 'kosong', 'none', '/', 'tidak tahu'], true)) {
            return null;
        }

        if (strpos($clean, 'dibantu buruh') !== false || strpos($clean, 'pemberi kerja') !== false) {
            return 'Berusaha Dibantu Buruh';
        } elseif (strpos($clean, 'berusaha sendiri') !== false || strpos($clean, 'berusah') !== false || strpos($clean, 'burusaha') !== false || strpos($clean, 'mandiri') !== false || strpos($clean, 'pedagang') !== false) {
            return 'Berusaha Sendiri';
        } elseif (strpos($clean, 'pekerja bebas') !== false || strpos($clean, 'babas') !== false) {
            return 'Pekerja Bebas';
        } elseif (strpos($clean, 'pekerja keluarga') !== false || strpos($clean, 'keluaga') !== false || strpos($clean, 'tidak dibayar') !== false || strpos($clean, 'tak dibayar') !== false) {
            return 'Pekerja Keluarga / Tidak Dibayar';
        } elseif (strpos($clean, 'buruh') !== false || strpos($clean, 'karyawan') !== false || strpos($clean, 'swasta') !== false || strpos($clean, 'pembantu') !== false) {
            return 'Buruh / Karyawan / Pegawai Swasta';
        } elseif (
            // BUG-C1 Fix: 'desa' terlalu umum — bisa menangkap nama desa di alamat.
            // Gunakan frasa spesifik yang benar-benar menunjuk jabatan pemerintah.
            strpos($clean, 'asn') !== false ||
            strpos($clean, 'tni') !== false ||
            strpos($clean, 'polri') !== false ||
            strpos($clean, 'bumn') !== false ||
            strpos($clean, 'bumd') !== false ||
            strpos($clean, 'pejabat') !== false ||
            strpos($clean, 'kades') !== false ||
            strpos($clean, 'kepala lingkungan') !== false ||
            strpos($clean, 'perangkat desa') !== false ||
            strpos($clean, 'sekretaris desa') !== false ||
            strpos($clean, 'staf desa') !== false ||
            strpos($clean, 'bpd') !== false
        ) {
            return 'ASN / TNI / Polri / BUMN / BUMD / Pejabat Negara';
        }

        return 'Lainnya';
    }

    private function findColumnIndex(array $header, array $needles): int|bool
    {
        foreach ($header as $idx => $colName) {
            foreach ($needles as $needle) {
                if (strpos($colName, $needle) !== false) {
                    return $idx;
                }
            }
        }

        return false;
    }

    private function cleanName(?string $name): string
    {
        if ($name === null) {
            return '';
        }
        $name = trim($name);
        if (empty($name)) {
            return '';
        }

        // Fix spacing around dots (e.g., "A.ismail" -> "A. Ismail")
        $name = preg_replace('/([a-zA-Z])\.(?=[a-zA-Z])/', '$1. ', $name);

        // Convert to UPPERCASE
        return mb_strtoupper($name);
    }

    private function cleanNumeric(?string $val): int
    {
        // BUG-C4 Fix: handle null agar tidak crash saat kolom kosong di Excel
        if ($val === null) {
            return 0;
        }
        $val = strtolower(trim($val));
        if (empty($val) || in_array($val, ['tidak ada', 'none', '-', '?', 'n/a'])) {
            return 0;
        }

        // Support shortcuts like "4,8jt" or "4.8 jt"
        if (strpos($val, 'jt') !== false) {
            $numPart = preg_replace('/[^0-9\.,]/', '', str_replace('jt', '', $val));
            $numPart = str_replace(',', '.', $numPart);

            return intval(floatval($numPart) * 1000000);
        }

        // Clean normal formatted currency like 3,000,000.00 or 3.000.000
        $clean = preg_replace('/[^0-9]/', '', explode('.', $val)[0]);

        return empty($clean) ? 0 : intval($clean);
    }
}
