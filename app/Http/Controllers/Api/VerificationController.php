<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Players\EmailVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class VerificationController extends Controller
{
    public function __construct(private EmailVerification $verification)
    {
    }

    private function input(Request $request): array
    {
        $data = $request->validate([
            'email' => 'required|string|email|max:255',
            'purpose' => 'required|in:register,reset',
        ]);

        return [Str::lower($data['email']), $data['purpose']];
    }

    public function send(Request $request)
    {
        return response()->json($this->verification->issue(...$this->input($request)), 202);
    }

    public function verify(Request $request): array
    {
        [$email, $purpose] = $this->input($request);
        $data = $request->validate(['code' => ['required', 'string', 'regex:/^(?:[0-9]{4}|[0-9]{6})$/D']]);

        return $this->verification->verify($email, $purpose, $data['code']);
    }
}
