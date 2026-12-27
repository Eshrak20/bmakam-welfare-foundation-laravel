<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AddressService;
use App\Services\SocialMediaService;
use App\Services\FooterContentService;
use Illuminate\Http\JsonResponse;

class FooterController extends Controller
{
    public function __construct(
        protected AddressService $addressService,
        protected SocialMediaService $socialMediaService,
        protected FooterContentService $footerContentService,
    ) {}

    public function index(): JsonResponse
    {
        try {
            $data = [
                'content' => $this->footerContentService
                    ->getFooterContent(),

                'addresses' => $this->addressService
                    ->getActiveAddresses(),

                'social_media' => $this->socialMediaService
                    ->getActiveSocialMedia(),
            ];

            return response()->json([
                'success' => true,
                'message' => 'Footer data retrieved successfully.',
                'data' => $data,
            ]);

        } catch (\Throwable $exception) {

            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Unable to retrieve footer data.',
                'data' => null,
            ], 500);
        }
    }
}