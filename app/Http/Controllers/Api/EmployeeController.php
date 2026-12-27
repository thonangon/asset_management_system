<?php

namespace App\Http\Controllers\Api;

use App\Enums\Roles;
use App\Http\Controllers\Controller;
use App\Http\Resources\EmployeesResource;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Occupation;
use App\Models\User;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = Employee::with(['department', 'occupation', 'user.roles']);

            if ($search = trim((string) $request->query('search', ''))) {
                $query->where(function ($employeeQuery) use ($search) {
                    $employeeQuery
                        ->where('FirstName', 'like', "%{$search}%")
                        ->orWhere('LastName', 'like', "%{$search}%")
                        ->orWhereRaw("TRIM(CONCAT(FirstName, ' ', LastName)) like ?", ["%{$search}%"])
                        ->orWhere('Email', 'like', "%{$search}%")
                        ->orWhere('Phone', 'like', "%{$search}%");
                });
            }

            if ($status = $request->query('status')) {
                $validStatuses = ['active', 'inactive', 'terminated'];
                if (! in_array($status, $validStatuses, true)) {
                    return $this->sendError('Invalid employee status filter.', [], 422);
                }

                $query->where('Status', $status);
            }

            if ($roleName = $request->query('role')) {
                $roleEnum = Roles::tryFrom($roleName);
                if (! $roleEnum) {
                    return $this->sendError('Invalid employee role filter.', [], 422);
                }

                $query->whereHas('user', function ($userQuery) use ($roleEnum) {
                    $userQuery->role($roleEnum->value);
                });
            }

            $perPage = (int) $request->query('per_page', 15);
            $perPage = max(1, min($perPage, 100));
            $employees = $query->orderBy('id', 'desc')
                ->paginate($perPage)
                ->appends($request->query());

            $result = [
                'items' => EmployeesResource::collection($employees->items()),
                'meta'  => [
                    'current_page' => $employees->currentPage(),
                    'per_page'     => $employees->perPage(),
                    'total'        => $employees->total(),
                    'last_page'    => $employees->lastPage(),
                ],
                'links' => [
                    'first_page_url' => $employees->url(1),
                    'last_page_url'  => $employees->url($employees->lastPage()),
                    'next_page_url'  => $employees->nextPageUrl(),
                    'prev_page_url'  => $employees->previousPageUrl(),
                ],
            ];

            return $this->sendResponse($result, 'Employees retrieved successfully.');
        } catch (Exception $e) {
            return $this->sendError('Could not retrieve employees.', [], $e->getCode() ?: 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'firstname' => $request->input('firstname', $request->input('firstName')),
            'lastname' => $request->input('lastname', $request->input('lastName')),
            'departmentId' => $request->input('departmentId', $request->input('departmentID')),
        ]);

        $validate = Validator::make($request->all(), [
            'firstname'    => 'required|string|max:100',
            'lastname'     => 'required|string|max:100',
            'email'        => ['required', 'email', 'max:255', 'unique:employees,email'],
            'phone'        => ['nullable', 'regex:/^0\d{8,9}$/', 'unique:employees,phone'],
            'departmentId' => 'required|integer|exists:departments,id',
            'occupation_id' => 'nullable|integer|exists:occupations,id',
            'gender'       => 'required|in:male,female',
            'birthdate'    => 'nullable|date',
            'photo'        => ['nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:5120'],
            'photo_path'   => ['nullable', 'string'],
            'username'     => ['nullable', 'string', 'max:255', 'unique:users,username'],
            'password'     => 'required|string|min:8',
            'role'         => ['required', Rule::enum(Roles::class)],
            'joined_date'  => 'nullable|date',
            'position'     => 'nullable|string|max:100',
        ]);

        if ($validate->fails()) {
            return $this->sendError('Validation errors.', $validate->errors(), 422);
        }

        try {
            $department = Department::find($request->departmentId);
            if (!$department) throw_msg('Department not found', 404);

            $occupation = null;
            if ($request->occupation_id) {
                $occupation = Occupation::find($request->occupation_id);
                if (!$occupation) throw_msg('Occupation not found', 404);
            }
            $employee = null;
            $user = null;
            $roleEnum = Roles::tryFrom($request->role);
            $role = $roleEnum
                ? Role::where('name', $roleEnum->value)
                ->where('guard_name', 'sanctum')
                ->first()
                : null;

            if (!$role) {
                throw_msg('Role not found', 404);
            }

            DB::beginTransaction();

            try {
                $photoPath = $request->hasFile('photo')
                    ? $request->file('photo')->store('employees', 'public')
                    : $request->photo_path;

                $employee = Employee::create([
                    'EmployeeCode' => generateUniqueCode(6, 'EMP-'),
                    'DepartmentID' => $request->departmentId,
                    'FirstName'    => $request->firstname,
                    'LastName'     => $request->lastname,
                    'Email'        => $request->email,
                    'Phone'        => $request->phone,
                    'Status'       => 'active',
                    'birthdate'    => $request->birthdate,
                    'gender'       => $request->gender,
                    'photo_path'   => $photoPath,
                    'occupation_id' => $request->occupation_id,
                    'joined_date'  => $request->joined_date,
                    'position'     => $request->position,
                ]);

                $user = User::create([
                    'name'           => $request->firstname . ' ' . $request->lastname,
                    'email'          => $request->email,
                    'username'       => $request->username,
                    'password'       => Hash::make($request->password),
                    'EmployeeID'     => $employee->id,
                    'must_reset_password' => true,
                    'status'         => 'active',
                    'email_verified_at' => now(),
                    'role_id'        => $role->id,
                ]);

                $user->assignRole($role);

                DB::commit();
            } catch (Exception $e) {
                DB::rollBack();
                throw $e;
            }

            $result = [
                'item'  => new EmployeesResource($employee->load(['department', 'occupation'])),
                'meta'  => [],
                'links' => [],
            ];

            return $this->sendResponse($result, 'Employee created successfully.', 201);
        } catch (QueryException $e) {
            return $this->sendError('Database error: Could not save employee.', [], 422);
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], $e->getCode() ?: 500);
        }
    }

    public function show($id): JsonResponse
    {
        $employee = Employee::with(['department', 'occupation'])->find($id);
        if (!$employee) {
            return $this->sendError('Employee not found.', [], 404);
        }

        $result = [
            'item'  => new EmployeesResource($employee),
            'meta'  => [],
            'links' => [],
        ];

        return $this->sendResponse($result, 'Employee retrieved successfully.');
    }

    public function update(Request $request, $id): JsonResponse
    {
        $employee = Employee::find($id);
        if (!$employee) {
            return $this->sendError('Employee not found.', [], 404);
        }

        $request->merge([
            'firstName' => $request->input('firstName', $request->input('FirstName', $request->input('firstname'))),
            'lastName' => $request->input('lastName', $request->input('LastName', $request->input('lastname'))),
            'departmentID' => $request->input('departmentID', $request->input('DepartmentID', $request->input('departmentId'))),
            'status' => $request->input('status', $request->input('Status')),
        ]);

        $userId = $employee->user?->id;
        $validate = Validator::make($request->all(), [
            'firstName'    => 'required|string|max:100',
            'lastName'     => 'required|string|max:100',
            'username' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
                Rule::unique('users', 'username')->ignore($userId)
            ],
            'email' => [
                'sometimes',
                'nullable',
                'email',
                'max:255',
                Rule::unique('employees', 'Email')
                    ->ignore($employee->id, 'id'),

                Rule::unique('users', 'email')
                    ->ignore($userId, 'id'),
            ],

            'phone'    => [
                'sometimes',
                'nullable',
                'regex:/^0\d{8,9}$/',
                Rule::unique('employees', 'Phone')->ignore($employee->id)
            ],
            'departmentID' => 'nullable|integer|exists:departments,id',
            'occupation_id' => 'nullable|integer|exists:occupations,id',
            'status'       => 'nullable|in:active,inactive,terminated',
            'gender'       => 'nullable|in:male,female',
            'birthdate'    => 'nullable|date',
            'photo'        => ['nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:5120'],
            'photo_path'   => ['nullable', 'string'],
            'role'         => ['sometimes', 'required', Rule::enum(Roles::class)],
            'joined_date'  => 'nullable|date',
            'position'     => 'nullable|string|max:100',
        ]);

        if ($validate->fails()) {
            return $this->sendError('Validation errors.', $validate->errors(), 422);
        }

        try {
            $department = Department::find($request->departmentID);
            if (!$department) throw_msg('Department not found', 404);

            $photoPath = $employee->photo_path;
            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')->store('employees', 'public');

                if ($employee->photo_path && Storage::disk('public')->exists($employee->photo_path)) {
                    Storage::disk('public')->delete($employee->photo_path);
                }
            } elseif ($request->exists('photo_path')) {
                $photoPath = $request->photo_path;
            }

            $employee->update([
                'DepartmentID' => $request->departmentID,
                'FirstName'    => $request->firstName,
                'LastName'     => $request->lastName,
                'Email'        => $request->email,
                'Phone'        => $request->phone,
                'Status'       => $request->status ?? $employee->Status,
                'birthdate'    => $request->birthdate,
                'gender'       => $request->gender,
                'photo_path'   => $photoPath,
                'occupation_id' => $request->occupation_id,
                'joined_date'  => $request->joined_date,
                'position'     => $request->position,
            ]);

            if ($user = $employee->user) {
                $user->update([
                    'name'   => $request->firstName . ' ' . $request->lastName,
                    'email'  => $request->email,
                    'status' => $request->status ?? $user->status,
                ]);

                if ($request->filled('role')) {
                    $roleEnum = Roles::tryFrom($request->role);
                    $role = $roleEnum
                        ? Role::where('name', $roleEnum->value)
                        ->where('guard_name', 'sanctum')
                        ->first()
                        : null;

                    if (!$role) {
                        throw_msg('Role not found', 404);
                    }

                    $user->syncRoles([$role->name]);
                    $user->update(['role_id' => $role->id]);
                }
            }

            $result = [
                'item'  => new EmployeesResource($employee->load(['department', 'occupation'])),
                'meta'  => [],
                'links' => [],
            ];

            return $this->sendResponse($result, 'Employee updated successfully.');
        } catch (Exception $e) {
            $userId = $employee->user?->id;

            Log::info('Employee update validation', [
                'employee_id' => $employee->id,
                'user_id' => $userId,
                'current_employee_email' => $employee->Email,
                'current_user_email' => $employee->user?->email,
                'request_email' => $request->email,
            ]);
            // \Log::error($e->getMessage());
            return $this->sendError('Update failed.', [], 500);
        }
    }

    public function destroy($id): JsonResponse
    {
        $employee = Employee::find($id);
        if (!$employee) {
            return $this->sendError('Employee not found.', [], 404);
        }

        try {
            // Delete the linked user account if one exists
            if ($user = $employee->user) {
                $user->tokens()->delete();
                $user->delete();
            }

            $employee->delete();

            return $this->sendResponse([], 'Employee deleted successfully.');
        } catch (Exception $e) {
            return $this->sendError('Delete operation failed.', [], 500);
        }
    }
}
