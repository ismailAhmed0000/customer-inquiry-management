<?php

namespace App\Services;

use App\Models\Inquiry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class InquiryService
{
    public function listInquiries(int $perPage = 15): LengthAwarePaginator
    {
        return Inquiry::query()
            ->latest()
            ->paginate($perPage);
    }

    public function findInquiry(int $id): Inquiry
    {
        return Inquiry::findOrFail($id);
    }

    public function createInquiry(array $data): Inquiry
    {
        try {
            return DB::transaction(function () use ($data) {
                $data['reference_number'] = (string) Str::uuid();

                $inquiry = Inquiry::create($data);

                Log::channel('daily')->info('Inquiry submitted', [
                    'inquiry_id' => $inquiry->id,
                    'reference_number' => $inquiry->reference_number,
                    'name' => $inquiry->name,
                    'email' => $inquiry->email,
                    'category' => $inquiry->category,
                    'status' => $inquiry->status,
                    'submitted_at' => now()->toIso8601String(),
                ]);

                return $inquiry;
            });
        } catch (Throwable $e) {
            Log::channel('daily')->error('Inquiry submission failed; transaction rolled back.', [
                'error' => $e->getMessage(),
                'email' => $data['email'] ?? null,
                'category' => $data['category'] ?? null,
            ]);

            throw $e;
        }
    }
}
