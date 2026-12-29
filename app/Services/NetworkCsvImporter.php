<?php

namespace App\Services;

use DateInterval;
use DateTimeInterface;
use App\Filament\Resources\Modems\ModemInventoryWriter;
use App\Models\Lcp;
use App\Models\Nap;
use App\Models\Package;
use App\Models\Subscriber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use OpenSpout\Reader\XLSX\Reader as XLSXReader;

class NetworkCsvImporter
{
    /** @return array{imported: int, errors: array<int, string>} */
    public function importSubscribers(TemporaryUploadedFile $file, string $userId): array
    {
        $rows = $this->readRows($file, ['first_name', 'last_name', 'subscriber_phone'], ['nap_id', 'nap_name', 'lcp_name', 'middle_name', 'name_suffix', 'account_no', 'subscriber_email', 'subscriber_address', 'nap_port', 'package_id', 'package_name', 'activation_date', 'status', 'green_tag', 'serial_no']);
        $records = [];
        $errors = [];
        $seenAccounts = [];
        $seenEmails = [];

        foreach ($rows as $rowNumber => $row) {
            if (filled($row['status'] ?? null)) {
                $row['status'] = strtoupper(trim((string) $row['status']));
            }
            foreach (['account_no', 'nap_port', 'green_tag'] as $integerField) {
                if (filled($row[$integerField] ?? null)) {
                    $row[$integerField] = preg_replace('/\.0+$/', '', trim((string) $row[$integerField]));
                }
            }

            [$row['nap_id'], $napReferenceError] = $this->resolveSubscriberNap(
                filled($row['nap_id'] ?? null) ? $row['nap_id'] : ($row['nap_name'] ?? null),
                $row['lcp_name'] ?? null,
            );
            [$row['package_id'], $packageReferenceError] = $this->resolveSubscriberPackage(
                filled($row['package_id'] ?? null) ? $row['package_id'] : ($row['package_name'] ?? null),
            );

            $validator = Validator::make($row, [
                'first_name' => ['required', 'string', 'max:80'],
                'middle_name' => ['nullable', 'string', 'max:80'],
                'last_name' => ['required', 'string', 'max:80'],
                'name_suffix' => ['nullable', 'string', 'max:10'],
                'subscriber_phone' => ['required', 'string', 'regex:/^[0-9]{1,11}$/'],
                'subscriber_email' => ['nullable', 'email', 'max:255', Rule::unique('subscribers', 'subscriber_email')],
                'subscriber_address' => ['nullable', 'string', 'max:255'],
                'account_no' => ['nullable', 'digits:6', Rule::unique('subscribers', 'account_no')],
                'nap_id' => ['nullable', 'string', Rule::exists('naps', 'nap_id')->where('status', 'ACTIVE')->whereNull('deleted_at')],
                'nap_port' => ['nullable', 'integer', 'between:1,16'],
                'package_id' => ['nullable', 'string', Rule::exists('packages', 'package_id')->where('status', true)],
                'activation_date' => ['nullable', 'date'],
                'status' => ['nullable', Rule::in(['ACTIVE', 'INACTIVE', 'SUSPENDED', 'DETACHED'])],
                'green_tag' => ['nullable', 'integer', 'min:0'],
                'serial_no' => ['nullable', 'string', 'max:50'],
            ]);

            if ($napReferenceError !== null) {
                $validator->errors()->add('nap_id', $napReferenceError);
            }
            if ($packageReferenceError !== null) {
                $validator->errors()->add('package_id', $packageReferenceError);
            }

            foreach (['account_no' => $seenAccounts, 'subscriber_email' => $seenEmails] as $field => $seen) {
                $value = mb_strtolower(trim((string) ($row[$field] ?? '')));
                if ($value !== '' && isset($seen[$value])) {
                    $validator->errors()->add($field, 'This value is repeated in the import file.');
                }
                if ($value !== '') {
                    ${$field === 'account_no' ? 'seenAccounts' : 'seenEmails'}[$value] = true;
                }
            }

            if ($validator->fails()) {
                $errors[] = "Row {$rowNumber}: ".$validator->errors()->first();

                continue;
            }

            unset($row['nap_name'], $row['lcp_name'], $row['package_name']);
            $records[] = [
                ...$row,
                'subscriber_name' => Subscriber::formatStructuredName($row),
                'status' => $row['status'] ?: 'ACTIVE',
                'activation_date' => $row['activation_date'] ?: now()->toDateString(),
                'user_id' => $userId,
            ];
        }

        if ($records === []) {
            throw ValidationException::withMessages(['file' => implode(' ', array_slice($errors, 0, 10)) ?: 'The file has no valid subscriber rows to import.']);
        }

        DB::transaction(function () use ($records): void {
            foreach ($records as $record) {
                Subscriber::query()->create($record);
            }
        });

        return ['imported' => count($records), 'errors' => array_slice($errors, 0, 10)];
    }

    /** @return array{imported: int, errors: array<int, string>} */
    public function importModems(TemporaryUploadedFile $file): array
    {
        $rows = $this->readRows($file, ['serial_number', 'model', 'package_names'], ['mac_address', 'ip_address', 'status', 'current_location', 'notes']);
        $records = [];
        $errors = [];
        $seenSerials = [];
        $seenMacAddresses = [];

        foreach ($rows as $rowNumber => $row) {
            $status = filled($row['status'] ?? null)
                ? $this->normalizeModemStatus((string) $row['status'])
                : 'Available';
            $row['status'] = $status;

            $validator = Validator::make($row, [
                'serial_number' => ['required', 'string', 'max:50', Rule::unique('modems', 'serial_number')],
                'model' => ['required', 'string', 'max:100'],
                'mac_address' => ['nullable', 'string', 'max:17', 'regex:/\A(?:[0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}\z/', Rule::unique('modems', 'mac_address')],
                'ip_address' => ['nullable', 'ip', 'max:45'],
                'status' => ['nullable', Rule::in(['Available', 'Damage', 'Repair', 'POD'])],
                'current_location' => ['nullable', 'string', 'max:255'],
                'notes' => ['nullable', 'string', 'max:5000'],
                'package_names' => ['nullable', 'string', 'max:2000'],
            ], [
                'status.in' => 'Status must be Available, Damage, Repair, or POD. Leave it blank to use Available.',
            ]);

            $serialKey = mb_strtolower(trim((string) ($row['serial_number'] ?? '')));
            if ($serialKey !== '' && isset($seenSerials[$serialKey])) {
                $validator->errors()->add('serial_number', 'This serial number appears more than once in the file.');
            }
            if ($serialKey !== '') {
                $seenSerials[$serialKey] = true;
            }

            $macKey = mb_strtolower(trim((string) ($row['mac_address'] ?? '')));
            if ($macKey !== '' && isset($seenMacAddresses[$macKey])) {
                $validator->errors()->add('mac_address', 'This MAC address appears more than once in the file.');
            }
            if ($macKey !== '') {
                $seenMacAddresses[$macKey] = true;
            }

            $packageNames = collect(explode('|', (string) ($row['package_names'] ?? '')))
                ->map(fn (string $name): string => trim($name))
                ->filter()
                ->values();
            $packageIds = [];
            foreach ($packageNames as $packageName) {
                $matches = Package::query()
                    ->where('status', true)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($packageName)])
                    ->get(['package_id']);
                if ($matches->count() !== 1) {
                    $validator->errors()->add('package_names', "Package '{$packageName}' is missing, inactive, or ambiguous.");

                    continue;
                }
                $packageIds[] = (string) $matches->first()->package_id;
            }
            if ($packageNames->count() !== collect($packageIds)->unique()->count()) {
                $validator->errors()->add('package_names', 'Package names must be unique within each modem row.');
            }
            if ($status === 'Available' && $packageIds === []) {
                $validator->errors()->add('package_names', 'Available modems must include at least one active compatible package name, separated with |.');
            }

            if ($validator->fails()) {
                $errors[] = "Row {$rowNumber}: ".$validator->errors()->all()[0];

                continue;
            }

            $records[] = [
                'serial_number' => trim((string) $row['serial_number']),
                'model' => trim((string) $row['model']),
                'mac_address' => filled($row['mac_address'] ?? null) ? strtoupper(trim((string) $row['mac_address'])) : null,
                'ip_address' => filled($row['ip_address'] ?? null) ? trim((string) $row['ip_address']) : null,
                'status' => $status,
                'current_location' => filled($row['current_location'] ?? null) ? trim((string) $row['current_location']) : null,
                'notes' => filled($row['notes'] ?? null) ? trim((string) $row['notes']) : null,
                'packages' => array_values(array_unique($packageIds)),
            ];
        }

        if ($records === []) {
            throw ValidationException::withMessages(['file' => implode(' ', array_slice($errors, 0, 10)) ?: 'The file has no valid modem rows to import.']);
        }

        DB::transaction(function () use ($records): void {
            $writer = app(ModemInventoryWriter::class);
            foreach ($records as $record) {
                $writer->create($record);
            }
        });

        return ['imported' => count($records), 'errors' => array_slice($errors, 0, 10)];
    }

    private function normalizeModemStatus(string $status): string
    {
        return match (mb_strtolower(trim(preg_replace('/\s+/', ' ', $status)))) {
            'available' => 'Available',
            'damage', 'damaged' => 'Damage',
            'repair', 'under repair' => 'Repair',
            'pod' => 'POD',
            default => trim($status),
        };
    }

    /** @return array{imported: int, errors: array<int, string>} */
    public function importLcps(TemporaryUploadedFile $file, string $userId): array
    {
        $rows = $this->readRows($file, ['olt_id', 'frame', 'slot', 'port', 'lcp_name', 'max_naps'], ['address', 'latitude', 'longitude', 'status']);
        $records = [];
        $errors = [];
        $seen = [];

        foreach ($rows as $rowNumber => $row) {
            if (filled($row['status'] ?? null)) {
                $row['status'] = strtoupper(trim((string) $row['status']));
            }
            foreach (['frame', 'slot', 'port', 'max_naps'] as $integerField) {
                if (filled($row[$integerField] ?? null)) {
                    $row[$integerField] = preg_replace('/\.0+$/', '', trim((string) $row[$integerField]));
                }
            }

            $olt = DB::table('olts')
                ->where('olt_id', $row['olt_id'] ?? null)
                ->where('status', 'ACTIVE')
                ->whereNull('deleted_at')
                ->first(['total_frames', 'slots_per_frame', 'ports_per_slot']);
            $validator = Validator::make($row, [
                'olt_id' => ['required', 'string', Rule::exists('olts', 'olt_id')->where(fn ($query) => $query->where('status', 'ACTIVE')->whereNull('deleted_at'))],
                'frame' => ['required', 'integer', 'min:0'],
                'slot' => ['required', 'integer', 'min:1'],
                'port' => ['required', 'integer', 'min:0', Rule::unique('lcps', 'port')->where(fn ($query) => $query->where('olt_id', $row['olt_id'] ?? null)->where('frame', $row['frame'] ?? null)->where('slot', $row['slot'] ?? null))],
                'lcp_name' => ['required', 'string', 'max:100'],
                'address' => ['nullable', 'string', 'max:255'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180'],
                'max_naps' => ['required', 'integer', Rule::in([4, 8])],
                'status' => ['nullable', Rule::in(['ACTIVE', 'INACTIVE'])],
            ]);
            foreach ([
                'frame' => 'total_frames',
                'slot' => 'slots_per_frame',
                'port' => 'ports_per_slot',
            ] as $field => $capacity) {
                $outsideCapacity = $field === 'slot'
                    ? (int) ($row[$field] ?? 0) > (int) ($olt->{$capacity} ?? 0)
                    : (int) ($row[$field] ?? -1) >= (int) ($olt->{$capacity} ?? 0);
                if ($olt && is_numeric($row[$field] ?? null) && $outsideCapacity) {
                    $validator->errors()->add($field, 'The '.$field.' is outside the selected OLT capacity.');
                }
            }
            $naturalKey = implode('|', [$row['olt_id'] ?? '', $row['frame'] ?? '', $row['slot'] ?? '', $row['port'] ?? '']);
            if (isset($seen[$naturalKey])) {
                $validator->errors()->add('port', 'This OLT frame, slot, and port combination appears more than once in the CSV.');
            }
            $seen[$naturalKey] = true;

            if ($validator->fails()) {
                $errors[] = "Row {$rowNumber}: ".$validator->errors()->all()[0];

                continue;
            }

            $records[] = [...$row, 'status' => ($row['status'] ?? null) ?: 'ACTIVE', 'user_id' => $userId, 'updated_by' => $userId];
        }

        if ($records === []) {
            throw ValidationException::withMessages(['file' => implode(' ', array_slice($errors, 0, 10)) ?: 'The file has no valid LCP rows to import.']);
        }

        DB::transaction(function () use ($records): void {
            foreach ($records as $record) {
                Lcp::query()->create($record);
            }
        });

        return ['imported' => count($records), 'errors' => array_slice($errors, 0, 10)];
    }

    /** @return array{imported: int, errors: array<int, string>} */
    public function importNaps(TemporaryUploadedFile $file, string $userId): array
    {
        $rows = $this->readRows($file, ['nap_number', 'nap_name', 'lcp_port'], ['lcp_id', 'lcp_name', 'olt_name', 'address', 'latitude', 'longitude', 'max_subscribers', 'status']);
        $records = [];
        $errors = [];
        $seen = [];

        foreach ($rows as $rowNumber => $row) {
            if (filled($row['status'] ?? null)) {
                $row['status'] = strtoupper(trim((string) $row['status']));
            }
            foreach (['nap_number', 'lcp_port', 'max_subscribers'] as $integerField) {
                if (filled($row[$integerField] ?? null)) {
                    $row[$integerField] = preg_replace('/\.0+$/', '', trim((string) $row[$integerField]));
                }
            }

            [$row['lcp_id'], $lcpReferenceError] = $this->resolveNapLcp(
                $row['lcp_id'] ?? null,
                $row['lcp_name'] ?? null,
                $row['olt_name'] ?? null,
            );

            $lcp = DB::table('lcps')
                ->where('lcp_id', $row['lcp_id'])
                ->where('status', 'ACTIVE')
                ->whereNull('deleted_at')
                ->first(['lcp_id', 'max_naps']);
            $validator = Validator::make($row, [
                'lcp_id' => ['required', 'string', Rule::exists('lcps', 'lcp_id')->where(fn ($query) => $query->where('status', 'ACTIVE')->whereNull('deleted_at'))],
                'nap_number' => ['required', 'integer', 'between:1,8', Rule::unique('naps', 'nap_number')->where(fn ($query) => $query->where('lcp_id', $row['lcp_id'] ?? null))],
                'nap_name' => ['required', 'string', 'max:100'],
                'lcp_port' => ['required', 'integer', 'min:0', Rule::unique('naps', 'lcp_port')->where(fn ($query) => $query->where('lcp_id', $row['lcp_id'] ?? null))],
                'address' => ['nullable', 'string', 'max:255'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180'],
                'max_subscribers' => ['nullable', 'integer', 'min:1'],
                'status' => ['nullable', Rule::in(['ACTIVE', 'INACTIVE'])],
            ]);

            if ($lcp && is_numeric($row['lcp_port'] ?? null) && (int) $row['lcp_port'] >= (int) $lcp->max_naps) {
                $validator->errors()->add('lcp_port', 'The LCP port must be within the selected LCP capacity.');
            }
            if ($lcp && is_numeric($row['nap_number'] ?? null) && (int) $row['nap_number'] > (int) $lcp->max_naps) {
                $validator->errors()->add('nap_number', 'The NAP number must be within the selected LCP capacity.');
            }
            if ($lcpReferenceError !== null) {
                $validator->errors()->add('lcp_id', $lcpReferenceError);
            }

            foreach (['number|'.($row['lcp_id'] ?? '').'|'.($row['nap_number'] ?? ''), 'port|'.($row['lcp_id'] ?? '').'|'.($row['lcp_port'] ?? '')] as $naturalKey) {
                if (isset($seen[$naturalKey])) {
                    $validator->errors()->add('lcp_id', 'This LCP port or NAP number appears more than once in the CSV.');
                }
                $seen[$naturalKey] = true;
            }

            if ($validator->fails()) {
                $errors[] = "Row {$rowNumber}: ".$validator->errors()->all()[0];

                continue;
            }

            unset($row['lcp_name'], $row['olt_name']);
            $records[] = [...$row, 'max_subscribers' => filled($row['max_subscribers'] ?? null) ? (int) $row['max_subscribers'] : 16, 'status' => ($row['status'] ?? null) ?: 'ACTIVE', 'user_id' => $userId, 'updated_by' => $userId];
        }

        if ($records === []) {
            throw ValidationException::withMessages(['file' => implode(' ', array_slice($errors, 0, 10)) ?: 'The file has no valid NAP rows to import.']);
        }

        DB::transaction(function () use ($records): void {
            foreach ($records as $record) {
                Nap::query()->create($record);
            }
        });

        return ['imported' => count($records), 'errors' => array_slice($errors, 0, 10)];
    }

    /** @return array{0: ?string, 1: ?string} */
    private function resolveNapLcp(?string $id, ?string $lcpName, ?string $oltName): array
    {
        $id = trim((string) $id);
        $lcpName = trim((string) $lcpName);
        $oltName = trim((string) $oltName);

        $query = Lcp::query()
            ->where('status', 'ACTIVE')
            ->whereNull('deleted_at')
            ->when($id !== '', fn ($query) => $query->where('lcp_id', $id))
            ->when($id === '' && $lcpName !== '', fn ($query) => $query->whereRaw('LOWER(lcp_name) = ?', [mb_strtolower($lcpName)]))
            ->when($oltName !== '', fn ($query) => $query->whereHas('olt', fn ($oltQuery) => $oltQuery->whereRaw('LOWER(olt_name) = ?', [mb_strtolower($oltName)])));

        if ($id === '' && $lcpName === '') {
            return [null, 'Enter an LCP name (or internal lcp_id) to identify the parent LCP.'];
        }

        $matches = $query->limit(2)->pluck('lcp_id');
        if ($matches->count() === 1) {
            return [(string) $matches->first(), null];
        }

        return [null, $matches->isEmpty()
            ? 'No active LCP matches the supplied LCP name or ID. Check the exact LCP name and OLT name.'
            : 'More than one active LCP has this name. Include its exact OLT name or internal lcp_id.'];
    }

    /** @return array{0: ?string, 1: ?string} */
    private function resolveSubscriberNap(?string $reference, ?string $lcpName): array
    {
        $reference = trim((string) $reference);
        if ($reference === '') {
            return [null, 'Enter either nap_name or nap_id for an active NAP.'];
        }

        $nap = Nap::query()
            ->where('status', 'ACTIVE')
            ->whereNull('deleted_at')
            ->whereKey($reference)
            ->first(['nap_id']);

        if ($nap) {
            return [(string) $nap->getKey(), null];
        }

        $matches = Nap::query()
            ->where('status', 'ACTIVE')
            ->whereNull('deleted_at')
            ->where(function ($query) use ($reference): void {
                $query->whereRaw('LOWER(nap_name) = ?', [mb_strtolower($reference)])
                    ->orWhere('nap_number', $reference);
            })
            ->when(filled($lcpName), fn ($query) => $query->whereHas('lcp', fn ($lcpQuery) => $lcpQuery->whereRaw('LOWER(lcp_name) = ?', [mb_strtolower(trim((string) $lcpName))])))
            ->limit(2)
            ->pluck('nap_id');

        if ($matches->count() === 1) {
            return [(string) $matches->first(), null];
        }

        return [null, $matches->isEmpty()
            ? "No active NAP matches '{$reference}'. Use its exact NAP name or internal ID."
            : "More than one active NAP matches '{$reference}'. Add its LCP name or internal NAP ID."];
    }

    /** @return array{0: ?string, 1: ?string} */
    private function resolveSubscriberPackage(?string $reference): array
    {
        $reference = trim((string) $reference);
        if ($reference === '') {
            return [null, null];
        }

        $package = Package::query()->where('status', true)->whereKey($reference)->first(['package_id']);
        if ($package) {
            return [(string) $package->getKey(), null];
        }

        $matches = Package::query()
            ->where('status', true)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($reference)])
            ->limit(2)
            ->pluck('package_id');

        if ($matches->count() === 1) {
            return [(string) $matches->first(), null];
        }

        return [null, $matches->isEmpty()
            ? "No active package matches '{$reference}'. Use its exact package name or internal ID."
            : "More than one active package matches '{$reference}'. Use its internal package ID."];
    }

    /** @param array<int, string> $requiredHeaders
     * @param  array<int, string>  $optionalHeaders
     * @return array<int, array<string, string|null>>
     */
    private function readRows(TemporaryUploadedFile $file, array $requiredHeaders, array $optionalHeaders): array
    {
        if (strtolower(pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION)) === 'xlsx') {
            return $this->readExcelRows($file, $requiredHeaders, $optionalHeaders);
        }

        $handle = $file->readStream();
        if (! is_resource($handle)) {
            throw ValidationException::withMessages(['file' => 'The uploaded CSV file could not be opened.']);
        }

        try {
            $headers = fgetcsv($handle, null, ',', '"', '');
            if (! is_array($headers)) {
                throw ValidationException::withMessages(['file' => 'The CSV file is empty.']);
            }
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
            $headers = array_map(static fn ($header): string => strtolower(trim((string) $header)), $headers);
            if (count($headers) !== count(array_unique($headers)) || array_diff($requiredHeaders, $headers) !== [] || array_diff($headers, [...$requiredHeaders, ...$optionalHeaders]) !== []) {
                throw ValidationException::withMessages(['file' => 'Missing required CSV columns or duplicate headers. Required: '.implode(', ', $requiredHeaders).'.']);
            }

            $rows = [];
            $line = 1;
            while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
                $line++;
                if ($values === [null] || count(array_filter($values, static fn ($value): bool => trim((string) $value) !== '')) === 0) {
                    continue;
                }
                if (count($values) !== count($headers)) {
                    throw ValidationException::withMessages(['file' => "Row {$line}: values do not match the header columns."]);
                }

                $values = array_pad($values, count($headers), null);
                $rows[$line] = array_combine($headers, array_map(static fn ($value): ?string => trim((string) $value) === '' ? null : trim((string) $value), $values));
            }

            if ($rows === []) {
                throw ValidationException::withMessages(['file' => 'The CSV file has no data rows.']);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  array<int, string>  $requiredHeaders
     * @param  array<int, string>  $optionalHeaders
     * @return array<int, array<string, string|null>>
     */
    private function readExcelRows(TemporaryUploadedFile $file, array $requiredHeaders, array $optionalHeaders): array
    {
        $reader = new XLSXReader;
        try {
            $reader->open($file->getRealPath());
            $sheets = $reader->getSheetIterator();
            if (! $sheets->valid()) {
                throw ValidationException::withMessages(['file' => 'The Excel workbook has no worksheets.']);
            }

            $sheet = $sheets->current();
            $rows = [];
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = array_map(static function ($cell): ?string {
                    $value = $cell->getValue();

                    return match (true) {
                        $value === null => null,
                        $value instanceof DateTimeInterface => $value->format('Y-m-d'),
                        $value instanceof DateInterval => $value->format('%r%h:%i:%s'),
                        is_bool($value) => $value ? '1' : '0',
                        default => (string) $value,
                    };
                }, $row->getCells());
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            throw ValidationException::withMessages(['file' => 'The uploaded Excel workbook could not be read. Save it as .xlsx and try again.']);
        } finally {
            $reader->close();
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'The Excel worksheet is empty.']);
        }

        $headers = array_map(static fn ($header): string => strtolower(trim((string) $header)), array_shift($rows));
        if (count($headers) !== count(array_unique($headers)) || array_diff($requiredHeaders, $headers) !== [] || array_diff($headers, [...$requiredHeaders, ...$optionalHeaders]) !== []) {
            throw ValidationException::withMessages(['file' => 'Missing required Excel columns or duplicate headers. Required: '.implode(', ', $requiredHeaders).'.']);
        }

        $dataRows = [];
        foreach ($rows as $index => $values) {
            if (count(array_filter($values, static fn ($value): bool => trim((string) $value) !== '')) === 0) {
                continue;
            }
            if (count($values) > count($headers)) {
                throw ValidationException::withMessages(['file' => 'Row '.($index + 2).': values do not match the header columns.']);
            }

            $values = array_pad($values, count($headers), null);
            $dataRows[$index + 2] = array_combine($headers, array_map(static fn ($value): ?string => trim((string) $value) === '' ? null : trim((string) $value), $values));
        }

        if ($dataRows === []) {
            throw ValidationException::withMessages(['file' => 'The Excel worksheet has no data rows.']);
        }

        return $dataRows;
    }
}
