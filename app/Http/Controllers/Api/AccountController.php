<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Players\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function __construct(private Profile $profile)
    {
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'email' => 'required|email|max:255|unique:users',
            'password' => 'required|string|min:8|max:72',
            'country' => 'nullable|regex:/^[A-Z]{2}$/',
        ]);
        $data['password'] = Hash::make($data['password']);

        return response()->json($this->token(User::create($data)), 201)->header('Cache-Control', 'no-store');
    }

    public function login(Request $request)
    {
        $request->validate(['email' => 'required|email', 'password' => 'required|string|max:72']);
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        return response()->json($this->token($user))->header('Cache-Control', 'no-store');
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
