<?php

namespace App\Http\Controllers;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class NetworkCsvTemplateController extends Controller
{
    public function lcps(): BinaryFileResponse
    {
        return $this->download('lcps-template.xlsx', ['olt_id', 'frame', 'slot', 'port', 'lcp_name', 'address', 'latitude', 'longitude', 'max_naps', 'status']);
    }

    public function naps(): BinaryFileResponse
    {
        return $this->download('naps-template.xlsx', ['lcp_name', 'olt_name', 'nap_number', 'nap_name', 'lcp_port', 'address', 'latitude', 'longitude', 'max_subscribers', 'status']);
    }

    public function modems(): BinaryFileResponse
    {
        return $this->download('modems-template.xlsx', ['serial_number', 'model', 'package_names', 'mac_address', 'ip_address', 'status', 'current_location', 'notes']);
    }

    public function subscribers(): BinaryFileResponse
    {
        return $this->download('subscribers-template.xlsx', ['first_name', 'last_name', 'subscriber_phone', 'nap_name', 'lcp_name', 'middle_name', 'name_suffix', 'account_no', 'subscriber_email', 'subscriber_address', 'nap_port', 'package_name', 'activation_date', 'status', 'green_tag', 'serial_no']);
    }

    /** @param array<int, string> $headers */
    private function download(string $filename, array $headers): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'network-template-');
        if ($path === false) {
            abort(500, 'Unable to prepare the Excel template.');
        }

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($headers));
        $writer->close();

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
