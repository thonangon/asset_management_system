<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MaintenanceResource;
use App\Models\Maintenence;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MaintenenceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = Validator::make($request->all(), [
            'assetId' => 'nullable|integer|exists:assets,id',
            'type'    => 'nullable|string|max:255',
        ]);

        if ($filters->fails()) {
            return $this->sendError('Validation errors.', $filters->errors(), 422);
        }

        try {
            $query = Maintenence::with('asset', 'createdByUser');

            if ($search = $request->query('search')) {
                $query->where(function ($q) use ($search) {
                    $q->where('type', 'like', "%{$search}%")
                        ->orWhere('performedBy', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('asset', function ($assetQuery) use ($search) {
                            $assetQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('asset_tag', 'like', "%{$search}%");
                        });
                });
            }

            if ($request->filled('assetId')) {
                $query->where('assetId', $request->input('assetId'));
            }

            if ($request->filled('type')) {
                $query->where('type', $request->input('type'));
            }

            $maintenences = $query->orderByDesc('id')->paginate(15);

            $result = [
                'items' => MaintenanceResource::collection($maintenences->items()),
                'meta'  => [
                    'current_page' => $maintenences->currentPage(),
                    'per_page'     => $maintenences->perPage(),
                    'total'        => $maintenences->total(),
                    'last_page'    => $maintenences->lastPage(),
                ],
                'links' => [
                    'first_page_url' => $maintenences->url(1),
                    'last_page_url'  => $maintenences->url($maintenences->lastPage()),
                    'next_page_url'  => $maintenences->nextPageUrl(),
                    'prev_page_url'  => $maintenences->previousPageUrl(),
                ],
            ];

            return $this->sendResponse($result, 'Maintenences retrieved successfully.');
        } catch (Exception $e) {
            return $this->sendError('Could not retrieve maintenences.', [], $e->getCode() ?: 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        $validate = Validator::make($request->all(), [
            'assetId'         => 'required|integer|exists:assets,id',
            'maintenanceDate' => 'required|date',
            'type'            => 'nullable|string|max:255',
            'performedBy'     => 'nullable|string|max:255',
            'description'     => 'nullable|string',
            'cost'            => 'nullable|numeric|min:0',
            'result'          => 'nullable|string|max:255',
            'nextDueDate'     => 'nullable|date',
        ]);

        if ($validate->fails()) {
            return $this->sendError('Validation errors.', $validate->errors(), 422);
        }

        try {
            $maintenence = Maintenence::create([
                ...$validate->validated(),
                'createbyUserId' => $request->user()->id,
            ]);

            return $this->sendResponse([
                'item'  => new MaintenanceResource($maintenence->load('asset', 'createdByUser')),
                'meta'  => [],
                'links' => [],
            ], 'Maintenence created successfully.', 201);
        } catch (QueryException $e) {
            return $this->sendError('Database error: Could not save maintenence.', [], 422);
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], $e->getCode() ?: 500);
        }
    }

    public function show(Maintenence $maintenence): JsonResponse
    {
        $maintenence->load('asset', 'createdByUser');

        return $this->sendResponse([
            'item'  => new MaintenanceResource($maintenence),
            'meta'  => [],
            'links' => [],
        ], 'Maintenence retrieved successfully.');
    }

    public function update(Request $request, Maintenence $maintenence): JsonResponse
    {
        $validate = Validator::make($request->all(), [
            'assetId'         => 'sometimes|required|integer|exists:assets,id',
            'maintenanceDate' => 'sometimes|required|date',
            'type'            => 'nullable|string|max:255',
            'performedBy'     => 'nullable|string|max:255',
            'description'     => 'nullable|string',
            'cost'            => 'nullable|numeric|min:0',
            'result'          => 'nullable|string|max:255',
            'nextDueDate'     => 'nullable|date',
        ]);

        if ($validate->fails()) {
            return $this->sendError('Validation errors.', $validate->errors(), 422);
        }

        try {
            $maintenence->update($validate->validated());
            $maintenence->load('asset', 'createdByUser');

            return $this->sendResponse([
                'item'  => new MaintenanceResource($maintenence),
                'meta'  => [],
                'links' => [],
            ], 'Maintenence updated successfully.');
        } catch (QueryException $e) {
            return $this->sendError('Database error: Could not update maintenence.', [], 422);
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], $e->getCode() ?: 500);
        }
    }

    public function destroy(Maintenence $maintenence): JsonResponse
    {
        try {
            $maintenence->delete();

            return $this->sendResponse([], 'Maintenence deleted successfully.');
        } catch (Exception $e) {
            return $this->sendError('Delete operation failed.', [], 500);
        }
    }
}
