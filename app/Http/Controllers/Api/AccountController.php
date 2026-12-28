<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Players\EmailVerification;
use App\Services\Players\PhoneNumber;
use App\Services\Players\Profile;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function __construct(private Profile $profile)
    {
    }

    private function verifiedInput(Request $request, bool $register): array
    {
        $required = $register ? 'required' : 'nullable';
        $data = $request->validate([
            'name' => $required.'|string|max:60',
            'email' => 'required|email|string|max:255',
            'phone' => $required.'|string|max:40',
            'phone_region' => 'nullable|string|regex:/^[A-Z]{2}$/',
            'country' => 'nullable|string|regex:/^[A-Z]{2}$/',
            'password' => 'required|string|min:8|max:72',
            'ticket' => 'required|string|size:64',
        ]);
        $data['email'] = Str::lower($data['email']);

        return $data;
    }

    private function availablePhone(array $data): string
    {
        $phone = PhoneNumber::canonical($data['phone'] ?? '', $data['phone_region'] ?? null);
        abort_if(User::where('phone', $phone)->exists(), 409, __('access.taken'));

        return $phone;
    }

    private function saveAccount(User $user): User
    {
        try {
            $user->save();
        } catch (QueryException $e) {
            // Two verified addresses can submit the same phone number concurrently.
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)
                && preg_match('/users[_.](?:phone|email)/i', $e->errorInfo[2] ?? '')) {
                abort(409, __('access.taken'));
            }
            throw $e;
        }

        return $user;
    }

    public function register(Request $request, EmailVerification $verification)
    {
        $data = $this->verifiedInput($request, true);
        $user = $verification->consume($data['email'], 'register', $data['ticket'], function () use ($data) {
            abort_if(User::where('email', $data['email'])->exists(), 409, __('access.taken'));

            return $this->saveAccount(new User([
                'name' => $data['name'], 'email' => $data['email'],
                'phone' => $this->availablePhone($data), 'email_verified_at' => now(),
                'password' => Hash::make($data['password']),
                'country' => $data['country'] ?? $data['phone_region'] ?? null,
            ]));
        });

        return response()->json($this->token($user), 201)->header('Cache-Control', 'no-store');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'phone' => 'required|string|max:40', 'phone_region' => 'nullable|string|regex:/^[A-Z]{2}$/',
            'password' => 'required|string|max:72',
        ]);
        $phone = PhoneNumber::canonical($data['phone'], $data['phone_region'] ?? null);
        $result = DB::transaction(function () use ($phone, $data) {
            $user = User::where('phone', $phone)->lockForUpdate()->first();
            if (! $user || ! $user->email_verified_at || ! Hash::check($data['password'], $user->password)) {
                throw ValidationException::withMessages(['credentials' => __('auth.failed')]);
            }

            return $this->token($user);
        });

        return response()->json($result)->header('Cache-Control', 'no-store');
    }

    public function resetPassword(Request $request, EmailVerification $verification)
    {
        $data = $this->verifiedInput($request, false);
        $verification->consume($data['email'], 'reset', $data['ticket'], function () use ($data) {
            $user = User::where('email', $data['email'])->lockForUpdate()->firstOrFail();
            if (! $user->phone) {
                $user->phone = $this->availablePhone($data);
                $user->country ??= $data['phone_region'] ?? null;
            }
            $user->password = Hash::make($data['password']);
            $user->email_verified_at ??= now();
            $user->remember_token = null;
            $this->saveAccount($user);
            $user->tokens()->delete();
        });

        return response()->noContent();
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function show(Request $request): array
    {
        return ['data' => $this->profile->describe($this->profile->visit($request->user()))];
    }

    public function update(Request $request): array
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:60',
            'country' => 'sometimes|nullable|regex:/^[A-Z]{2}$/',
            'preferred_categories' => 'sometimes|array|max:30',
            'preferred_categories.*' => 'integer|distinct|exists:categories,id',
            'title' => ['sometimes', 'nullable', 'string', Rule::exists('rewards')->where('user_id', $user->id)],
        ]);
        if (isset($data['preferred_categories'])) {
            $user->categories()->sync($data['preferred_categories']);
        }
        if (array_key_exists('title', $data)) {
            $user->title = $data['title'];
        }
        $user->fill($request->only('name', 'country'))->save();

        return $this->show($request);
    }

    private function token(User $user): array
    {
        $user = $this->profile->visit($user);

        return [
            'token' => $user->createToken('playzo', ['*'], now()->addDays(30))->plainTextToken,
            'data' => $this->profile->describe($user),
        ];
    }
}
