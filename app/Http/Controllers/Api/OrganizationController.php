<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrganizationResource;
use App\Models\Organization;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class OrganizationController extends Controller
{
    public function index()
    {
        try {
            $organizations = Organization::withCount('departments')->paginate(15);

            $result = [
                'items' => OrganizationResource::collection($organizations->items()),
                'meta'  => [
                    'current_page' => $organizations->currentPage(),
                    'per_page'     => $organizations->perPage(),
                    'total'        => $organizations->total(),
                    'last_page'    => $organizations->lastPage(),
                ],
                'links' => [
                    'first_page_url' => $organizations->url(1),
                    'last_page_url'  => $organizations->url($organizations->lastPage()),
                    'next_page_url'  => $organizations->nextPageUrl(),
                    'prev_page_url'  => $organizations->previousPageUrl(),
                ],
            ];

            return $this->sendResponse($result, 'Organizations retrieved successfully.');
        } catch (Exception $e) {
            return $this->sendError('Could not retrieve organizations.', [], $e->getCode() ?: 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        $validate = Validator::make($request->all(), [
            'indentifier' => 'required|string|max:255|unique:organizations,indentifier',
            'name'        => 'required|string|max:255',
            'address'     => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'logo'        => ['nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:5120'],
            'contact_email' => 'nullable|email|max:255|unique:organizations,contact_email',
            'contact_phone' => ['nullable', 'regex:/^0\d{8,9}$/', 'max:15', Rule::unique('organizations', 'contact_phone')],
            'website'     => 'nullable|url|max:255',
            'time_zone'   => 'nullable|string|max:255',
            'is_active'   => 'nullable|boolean',
        ]);

        if ($validate->fails()) {
            return $this->sendError('Validation errors.', $validate->errors(), 422);
        }

        $logoPath = null;

        try {
            if ($request->hasFile('logo')) {
                $logoPath = $request->file('logo')->store('organizations', 'public');
                if ($logoPath === false) {
                    throw new \RuntimeException('Could not store the organization logo.');
                }
            }

            $organization = Organization::create([
                'indentifier' => $request->indentifier,
                'name'        => $request->name,
                'slug'        => Str::slug($request->name),
                'address'     => $request->address,
                'description' => $request->description,
                'logo'        => $logoPath,
                'contact_email' => $request->contact_email,
                'contact_phone' => $request->contact_phone,
                'website'     => $request->website,
                'time_zone'   => $request->time_zone,
                'is_active'   => $request->is_active,
            ]);

            $result = [
                'item'  => new OrganizationResource($organization),
                'meta'  => [],
                'links' => [],
            ];

            return $this->sendResponse($result, 'Organization created successfully.', 201);
        } catch (QueryException $e) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }

            return $this->sendError('Database error: Could not save organization.', [], 422);
        } catch (Exception $e) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }

            return $this->sendError($e->getMessage(), [], $e->getCode() ?: 500);
        }
    }

    public function show($id): JsonResponse
    {
        $organization = Organization::withCount('departments')->find($id);
        if (!$organization) {
            return $this->sendError('Organization not found.', [], 404);
        }

        $result = [
            'item'  => new OrganizationResource($organization),
            'meta'  => [],
            'links' => [],
        ];

        return $this->sendResponse($result, 'Organization retrieved successfully.');
    }

    public function update(Request $request, $id): JsonResponse
    {
        $organization = Organization::find($id);
        if (!$organization) {
            return $this->sendError('Organization not found.', [], 404);
        }

        $validate = Validator::make($request->all(), [
            'indentifier' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('organizations', 'indentifier')->ignore($organization->id)],
            'name'        => 'sometimes|required|string|max:255',
            'address'     => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'logo'        => ['nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:5120'],
            'contact_email' => 'nullable|email|max:255|unique:organizations,contact_email,' . $organization->id,
            'contact_phone' => ['nullable', 'regex:/^0\d{8,9}$/', 'max:15', Rule::unique('organizations', 'contact_phone')->ignore($organization->id)],
            'website'     => 'nullable|url|max:255',
            'time_zone'   => 'nullable|string|max:255',
            'is_active'   => 'nullable|boolean',
        ]);

        if ($validate->fails()) {
            return $this->sendError('Validation errors.', $validate->errors(), 422);
        }

        $newLogoPath = null;
        $oldLogoPath = $organization->logo;

        try {
            if ($request->hasFile('logo')) {
                $newLogoPath = $request->file('logo')->store('organizations', 'public');
                if ($newLogoPath === false) {
                    throw new \RuntimeException('Could not store the organization logo.');
                }
            }

            $updates = $validate->validated();
            unset($updates['logo']);

            if ($newLogoPath !== null) {
                $updates['logo'] = $newLogoPath;
            }

            $organization->update($updates);

            if (
                $newLogoPath !== null && $oldLogoPath && $oldLogoPath !== $newLogoPath
                && Storage::disk('public')->exists($oldLogoPath)
            ) {
                Storage::disk('public')->delete($oldLogoPath);
            }

            $result = [
                'item'  => new OrganizationResource($organization->loadCount('departments')),
                'meta'  => [],
                'links' => [],
            ];

            return $this->sendResponse($result, 'Organization updated successfully.');
        } catch (Exception $e) {
            if ($newLogoPath) {
                Storage::disk('public')->delete($newLogoPath);
            }
            \Log::error('Failed to update organization: ' . $e->getMessage(), ['exception' => $e]);

            return $this->sendError('Update failed.', [], 500);
        }
    }

    public function destroy($id): JsonResponse
    {
        $organization = Organization::find($id);
        if (!$organization) {
            return $this->sendError('Organization not found.', [], 404);
        }

        try {
            $organization->delete();

            return $this->sendResponse([], 'Organization deleted successfully.');
        } catch (Exception $e) {
            return $this->sendError('Delete operation failed.', [], 500);
        }
    }
}
