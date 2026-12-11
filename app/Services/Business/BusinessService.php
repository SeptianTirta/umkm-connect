<?php

namespace App\Services\Business;

use App\Models\Business;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class BusinessService
{
    /**
     * Resolve the business type allowed for the given user role.
     */
    public function resolveBusinessType(User $user): string
    {
        return match ($user->role) {
            'umkm_owner' => 'product',
            'creative_partner' => 'creative',
            default => throw new InvalidArgumentException('Peran pengguna tidak dapat memiliki profil usaha.'),
        };
    }

    /**
     * Create or update the authenticated user's business profile.
     *
     * @param  array<string, mixed>  $data
     */
    public function upsertForUser(User $user, array $data, ?UploadedFile $logo = null): Business
    {
        $businessType = $this->resolveBusinessType($user);
        $category = Category::findOrFail($data['category_id']);

        if ($category->type !== $businessType) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori yang dipilih tidak sesuai dengan jenis usaha Anda.',
            ]);
        }

        $existingBusiness = $user->currentBusiness();
        $oldLogoPath = $existingBusiness?->logo_path;
        $newLogoPath = $logo?->store('businesses/logos', 'public');

        try {
            $business = DB::transaction(function () use ($user, $existingBusiness, $businessType, $data, $newLogoPath) {
                $slug = $existingBusiness && $existingBusiness->name === $data['name']
                    ? $existingBusiness->slug
                    : $this->generateUniqueSlug($data['name'], $existingBusiness?->id);

                $verificationStatus = 'pending';
                if ($existingBusiness) {
                    $verificationStatus = $existingBusiness->verification_status === 'revision_required'
                        ? 'pending'
                        : $existingBusiness->verification_status;
                }

                $attributes = [
                    'user_id' => $user->id,
                    'category_id' => $data['category_id'],
                    'name' => $data['name'],
                    'slug' => $slug,
                    'business_type' => $businessType,
                    'description' => $data['description'] ?? null,
                    'address' => $data['address'],
                    'district' => $data['district'],
                    'city' => $data['city'],
                    'bank_name' => $data['bank_name'] ?? null,
                    'bank_account_number' => $data['bank_account_number'] ?? null,
                    'bank_account_holder' => $data['bank_account_holder'] ?? null,
                    'verification_status' => $verificationStatus,
                ];

                if ($newLogoPath !== null) {
                    $attributes['logo_path'] = $newLogoPath;
                }

                if ($existingBusiness) {
                    $existingBusiness->update($attributes);

                    return $existingBusiness->fresh();
                }

                return Business::create($attributes);
            });
        } catch (\Throwable $exception) {
            if ($newLogoPath !== null) {
                Storage::disk('public')->delete($newLogoPath);
            }

            throw $exception;
        }

        if ($newLogoPath !== null && $oldLogoPath && $oldLogoPath !== $newLogoPath) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        return $business;
    }

    /**
     * Update a business verification status and note by an administrator.
     */
    public function verifyBusiness(Business $business, string $status, ?string $note = null): Business
    {
        if (! in_array($status, ['approved', 'revision_required', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'verification_status' => 'Status verifikasi tidak valid.',
            ]);
        }

        if (in_array($status, ['revision_required', 'rejected'], true) && blank($note)) {
            throw ValidationException::withMessages([
                'verification_note' => 'Catatan verifikasi wajib diisi untuk status revisi atau penolakan.',
            ]);
        }

        return DB::transaction(function () use ($business, $status, $note) {
            $business->update([
                'verification_status' => $status,
                'verification_note' => filled($note) ? trim($note) : null,
            ]);

            return $business->fresh();
        });
    }

    /**
     * Generate a unique URL-safe slug for a business name.
     */
    private function generateUniqueSlug(string $name, ?int $ignoreBusinessId = null): string
    {
        $baseSlug = Str::slug($name) ?: 'usaha';
        $slug = $baseSlug;
        $counter = 2;

        while (
            Business::query()
                ->when($ignoreBusinessId, fn ($query) => $query->where('id', '!=', $ignoreBusinessId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
