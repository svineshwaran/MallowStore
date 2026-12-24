<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BusinessProfileController extends Controller
{
    public function show()
    {
        $profile = BusinessProfile::first();

        return response()->json([
            'success' => true,
            'message' => 'Business profile retrieved successfully',
            'data' => $this->transform($profile),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'state' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:12'],
            'invoice_prefix' => ['nullable', 'string', 'max:20'],
            'invoice_footer_text' => ['nullable', 'string', 'max:1000'],
            'currency_code' => ['nullable', 'string', 'max:10'],
            'currency_symbol' => ['nullable', 'string', 'max:10'],
            'default_low_stock_threshold' => ['nullable', 'integer', 'min:0'],
        ]);

        if (! empty($validated['invoice_prefix'])) {
            $validated['invoice_prefix'] = strtoupper(trim($validated['invoice_prefix']));
        } else {
            $validated['invoice_prefix'] = 'INV';
        }

        if (empty($validated['currency_code'])) {
            $validated['currency_code'] = 'INR';
        }
        if (empty($validated['currency_symbol'])) {
            $validated['currency_symbol'] = '₹';
        }

        $profile = BusinessProfile::first();

        if ($profile) {
            $profile->update($validated);
        } else {
            $profile = BusinessProfile::create($validated);
        }

        return response()->json([
            'success' => true,
            'message' => 'Business profile saved successfully',
            'data' => $this->transform($profile->fresh()),
        ]);
    }

    public function uploadLogo(Request $request)
    {
        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        $profile = BusinessProfile::first();
        if (! $profile) {
            $profile = BusinessProfile::create([
                'business_name' => 'MallowStore',
                'invoice_prefix' => 'INV',
                'currency_code' => 'INR',
                'currency_symbol' => '₹',
            ]);
        }

        if ($profile->logo_path && Storage::disk('public')->exists($profile->logo_path)) {
            Storage::disk('public')->delete($profile->logo_path);
        }

        $path = $request->file('logo')->store('business-logos', 'public');
        $profile->logo_path = $path;
        $profile->save();

        return response()->json([
            'success' => true,
            'message' => 'Business logo uploaded successfully',
            'data' => $this->transform($profile->fresh()),
        ]);
    }

    public function deleteLogo()
    {
        $profile = BusinessProfile::first();
        if (! $profile) {
            return response()->json([
                'success' => false,
                'message' => 'Business profile not found.',
            ], 404);
        }

        if ($profile->logo_path && Storage::disk('public')->exists($profile->logo_path)) {
            Storage::disk('public')->delete($profile->logo_path);
        }

        $profile->logo_path = null;
        $profile->save();

        return response()->json([
            'success' => true,
            'message' => 'Business logo removed successfully',
            'data' => $this->transform($profile->fresh()),
        ]);
    }

    public function logo()
    {
        $profile = BusinessProfile::first();

        if (! $profile || ! $profile->logo_path || ! Storage::disk('public')->exists($profile->logo_path)) {
            abort(404);
        }

        $disk = Storage::disk('public');
        $fullPath = $disk->path($profile->logo_path);
        $mime = mime_content_type($fullPath) ?: 'image/jpeg';

        return response()->file($fullPath, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function transform(?BusinessProfile $profile): ?array
    {
        if (! $profile) {
            return null;
        }

        $data = $profile->toArray();
        $version = $profile->updated_at ? $profile->updated_at->timestamp : time();
        $data['logo_url'] = $profile->logo_path
            ? url('/api/business-profile/logo') . '?v=' . $version
            : null;

        return $data;
    }
}
