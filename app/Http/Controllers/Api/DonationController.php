<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDonationRequest;
use App\Http\Resources\DonationResource;
use App\Models\Donation;
use Illuminate\Http\JsonResponse;

class DonationController extends Controller
{
    public function store(StoreDonationRequest $request): JsonResponse
    {
        $donation = Donation::create($request->validated() + ['status' => 'pending']);
        return (new DonationResource($donation))->additional(['success' => true, 'message' => 'Donation submitted successfully'])->response()->setStatusCode(201);
    }
}
