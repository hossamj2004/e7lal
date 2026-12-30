<?php

namespace App\Console\Commands;

use App\Support\LeadLocationExtractor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillSwapLeadLocations extends Command
{
    protected $signature = 'swap-crm:backfill-locations
        {--apply : Write locations to empty fields (default is a dry run)}
        {--csv= : Write a UTF-8 CSV preview to this path}';

    protected $description = 'Preview or fill Swap CRM client locations from existing lead text without overwriting saved values';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $csvPath = $this->option('csv');
        $handle = null;

        if ($csvPath !== null) {
            $handle = @fopen($csvPath, 'w');
            if (!$handle) {
                $this->error('Cannot write CSV: '.$csvPath);

                return self::FAILURE;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['id', 'name', 'current text snippet', 'proposed city', 'proposed location details', 'source field', 'parse status'], ',', '"', '');
        }

        $total = 0;
        $found = 0;
        $written = 0;

        try {
            DB::transaction(function () use ($apply, $handle, &$total, &$found, &$written) {
                DB::table('swap_leads')->orderBy('id')->chunkById(100, function ($leads) use ($apply, $handle, &$total, &$found, &$written) {
                    foreach ($leads as $lead) {
                        $fields = [];
                        if ($lead->exchange_request_id) {
                            $location = DB::table('exchange_requests')->where('id', $lead->exchange_request_id)->value('location');
                            if (filled($location)) {
                                $fields['exchange_location'] = (string) $location;
                            }
                        }
                        foreach (['car_specs', 'car_title', 'notes', 'closed_reason', 'source_url'] as $field) {
                            $value = (string) ($lead->{$field} ?? '');
                            if ($field === 'source_url') {
                                $value = urldecode($value);
                            }
                            $fields[$field] = $value;
                        }

                        $result = LeadLocationExtractor::extract($fields);
                        $total++;
                        if ($result['city'] !== null) {
                            $found++;
                        }

                        $snippet = $result['snippet'];
                        if ($snippet === null || $snippet === '') {
                            $snippet = mb_substr(trim((string) ($lead->car_specs ?: ($lead->notes ?: $lead->car_title))), 0, 240);
                        }
                        $snippet = trim(preg_replace('/\s+/u', ' ', $snippet) ?? $snippet);

                        if ($handle) {
                            $row = [
                                $lead->id,
                                $lead->client_name,
                                $snippet,
                                $result['city'] ?? '',
                                $result['location_details'] ?? '',
                                $result['field'] ?? '',
                                $result['status'].(($result['status'] !== 'found' && $result['candidates']) ? ': '.implode(' / ', $result['candidates']) : ''),
                            ];
                            foreach ($row as $i => $value) {
                                if (is_string($value) && preg_match('/^[=+\-@\t\r]/', $value)) {
                                    $row[$i] = "'".$value;
                                }
                            }
                            fputcsv($handle, $row, ',', '"', '');
                        } else {
                            $this->line($lead->id.': '.($result['city'] ?? '—').' ['.$result['status'].']');
                        }

                        if ($apply) {
                            $changed = false;
                            foreach (['city' => $result['city'], 'location_details' => $result['location_details']] as $column => $value) {
                                if ($value === null || filled($lead->{$column})) {
                                    continue;
                                }
                                // Do not attach inferred details to a different, manually saved city.
                                if ($column === 'location_details' && filled($lead->city) && $lead->city !== $result['city']) {
                                    continue;
                                }
                                $changed = DB::table('swap_leads')
                                    ->where('id', $lead->id)
                                    ->where(function ($q) use ($column) {
                                        $q->whereNull($column)->orWhere($column, '');
                                    })
                                    ->update([$column => $value]) > 0 || $changed;
                            }
                            if ($changed) {
                                $written++;
                            }
                        }
                    }
                });
            });
        } finally {
            if ($handle) {
                fclose($handle);
            }
        }

        $this->info(sprintf(
            '%s: %d leads, %d with a detected city, %d unknown; %d leads updated.',
            $apply ? 'Applied' : 'Dry run',
            $total,
            $found,
            $total - $found,
            $written
        ));

        return self::SUCCESS;
    }
}
