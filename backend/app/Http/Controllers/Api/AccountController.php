<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:128', $this->passwordByteLimitRule(), 'confirmed'],
        ]);

        return DB::transaction(function () use ($data): JsonResponse {
            $user = User::create([
                'name' => trim($data['name']),
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            return $this->createTokenResponse($user, 201);
        });
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:128', $this->passwordByteLimitRule()],
        ]);
        $user = User::query()
            ->where('email', Str::lower(trim($data['email'])))
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'The email or password is incorrect.',
            ]);
        }

        return $this->createTokenResponse($user);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->publicUser($request->user()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->attributes->get('api_token')->delete();

        return response()->json(['message' => 'You have been signed out.']);
    }

    private function createTokenResponse(User $user, int $status = 200): JsonResponse
    {
        $plainTextToken = bin2hex(random_bytes(32));
        $expiresAt = now()->addDays(30);

        ApiToken::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plainTextToken),
            'expires_at' => $expiresAt,
        ]);

        return response()->json([
            'token' => $plainTextToken,
            'expires_at' => $expiresAt->toISOString(),
            'user' => $this->publicUser($user),
        ], $status);
    }

    private function passwordByteLimitRule(): \Closure
    {
        return static function (string $attribute, mixed $value, \Closure $fail): void {
            if (strlen($value) > 72) {
                $fail('The password may not exceed 72 bytes.');
            }
        };
    }

    /**
     * @return array{id: int, name: string, email: string}
     */
    private function publicUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ];
    }
}
