<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Auth\AuthSession;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Requests\UploadAvatarRequest;
use App\Http\Resources\ProfileResource;
use App\Services\AuthService;
use App\Services\ProfileService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Response;

/**
 * The signed-in user's own profile (/api/profile). There is no user id in
 * any of these URLs: every action is on the signed-in user, so one user can
 * never read or change another's details or picture.
 */
final class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profiles,
        private readonly AuthService $auth,
    ) {
    }

    public function update(UpdateProfileRequest $request): ProfileResource
    {
        $this->profiles->updateDetails($this->session()->user, $request->details());

        return new ProfileResource($this->session());
    }

    public function uploadAvatar(UploadAvatarRequest $request): ProfileResource
    {
        $this->profiles->replaceAvatar($this->session()->user, (string) $request->avatar()->get());

        return new ProfileResource($this->session());
    }

    public function removeAvatar(): ProfileResource
    {
        $this->profiles->removeAvatar($this->session()->user);

        return new ProfileResource($this->session());
    }

    /**
     * The picture itself, private to its owner.
     */
    public function avatar(): Response
    {
        $file = $this->profiles->avatar($this->session()->user);

        if ($file === null) {
            abort(Response::HTTP_NOT_FOUND);
        }

        return new Response($file->contents, Response::HTTP_OK, [
            'Content-Type' => $file->mimeType,
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function session(): AuthSession
    {
        return $this->auth->currentSession() ?? throw new AuthenticationException();
    }
}
