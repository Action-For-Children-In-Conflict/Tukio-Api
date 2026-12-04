<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    /**
     * Register a new user, start a session, and generate an API token.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $role = $request->filled('role')
            ? (UserRole::tryFromFlexible($request->string('role')) ?? UserRole::User)
            : UserRole::User;

        $user = User::create([
            'name' => $request->string('name'),
            'email' => $request->string('email'),
            'password' => $request->string('password'),
            'role' => $role,
        ]);

        // Establish authenticated session
        Auth::login($user);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $deviceName = $request->input('device_name', 'vue-spa');
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'message' => 'User registered and authenticated successfully.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], Response::HTTP_CREATED);
    }

    /**
     * Authenticate user credentials and establish a session.
     *
     * @throws ValidationException
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        /** @var User $user */
        $user = Auth::user();

        $deviceName = $request->input('device_name', 'vue-spa');
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Return the currently authenticated user's profile.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()),
        ]);
    }

    /**
     * Invalidate session and revoke access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'message' => 'Successfully logged out.',
        ]);
    }

    /**
     * List all system roles and their descriptive labels.
     */
    public function roles(): JsonResponse
    {
        $roles = array_map(
            fn (UserRole $role) => [
                'value' => $role->value,
                'label' => $role->label(),
            ],
            UserRole::cases()
        );

        return response()->json([
            'roles' => $roles,
        ]);
    }

    /**
     * List community champions for champion-assignment dropdowns.
     */
    public function champions(): JsonResponse
    {
        $champions = User::query()
            ->where('role', UserRole::CommunityChampion)
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        return response()->json([
            'champions' => $champions->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'role' => $u->role?->value,
            ]),
        ]);
    }
}
