<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Services\PasswordResetService;
use Illuminate\Http\JsonResponse;

final class PasswordResetController extends Controller
{
    public function __construct(private readonly PasswordResetService $passwordReset)
    {
    }

    /**
     * Always the same response, whether or not the email has an account.
     */
    public function sendLink(ForgotPasswordRequest $request): JsonResponse
    {
        $this->passwordReset->sendResetLink($request->string('email')->toString());

        return new JsonResponse([
            'message' => 'If an account exists for that email address, we have sent a link to reset its password.',
        ]);
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $this->passwordReset->resetPassword(
            $request->string('email')->toString(),
            $request->string('token')->toString(),
            $request->string('password')->toString(),
        );

        return new JsonResponse(['message' => 'Your password has been reset. You can now sign in.']);
    }
}
