<?php

namespace App\Http\Controllers;

use App\Http\Requests\InquiryStoreRequest;
use App\Http\Resources\InquiryResource;
use App\Services\InquiryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class InquiryController extends Controller
{
    public function __construct(private readonly InquiryService $inquiryService) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $inquiries = $this->inquiryService->listInquiries($perPage);

        return InquiryResource::collection($inquiries)
            ->response();
    }

    public function store(InquiryStoreRequest $request): JsonResponse
    {
        try {
            $inquiry = $this->inquiryService->createInquiry($request->validated());
        } catch (Throwable) {
            return response()->json([
                'message' => 'Failed to submit inquiry. Please try again later.',
            ], 500);
        }

        return (new InquiryResource($inquiry))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): JsonResponse
    {
        $inquiry = $this->inquiryService->findInquiry($id);

        return (new InquiryResource($inquiry))
            ->response();
    }
}
