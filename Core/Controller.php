<?php
declare(strict_types=1);

namespace Core;

use Core\Auth\{Auth, Csrf};
use Core\Exceptions\HttpResponseException;
use Core\Validation\Validator;

abstract class Controller
{
    public function __construct(protected Application $app) {}

    // ─── View ───
    protected function view(): \Core\View\View
    {
        return $this->app->view();
    }

    protected function render(string $template, array $data = [], int $status = 200): Response
    {
        $data = array_merge($this->globalViewData(), $data);
        $html = $this->view()->render($template, $data);

        return Response::html($html, $status);
    }

    protected function globalViewData(): array
    {
        $session = $this->app->make(Session::class);
        $request = $this->app->make(Request::class);

        $authUser = $this->safeAuthUser();

        // ─── Workspace Context ───
        $currentWorkspace = null;
        $userWorkspaces   = [];

        try {
            $ctx = $this->app->make(\App\Services\WorkspaceContext::class);
            $currentWorkspace = $ctx->current();

            if ($authUser !== null) {
                $userWorkspaces = $this->app->make(\App\Services\WorkspaceService::class)
                    ->forUser((int) $authUser->id);
            }
        } catch (\Throwable) {
            // در CLI یا بدون جدول workspace — skip
        }

        return [
            'auth_user'         => $authUser,
            'auth_avatar_url'   => $this->avatarUrl($authUser),
            'csrf_token'        => $this->safeCsrfToken(),
            'request_path'      => $request->getPath(),
            'flash'             => [
                'success' => $session->getFlash('success'),
                'error'   => $session->getFlash('error'),
                'errors'  => $session->getFlash('errors'),
            ],
            'old'               => $session->getFlash('_old_input', []),
            'app_name'          => $this->app->config()->get('app.name', 'Anvil'),
            'app_debug'         => (bool) $this->app->config()->get('app.debug', false),
            'current_workspace' => $currentWorkspace,
            'user_workspaces'   => $userWorkspaces,
        ];
    }

    protected function safeAuthUser(): mixed
    {
        try {
            return $this->app->make(Auth::class)->user();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function safeCsrfToken(): string
    {
        try {
            return $this->app->make(Csrf::class)->token();
        } catch (\Throwable) {
            return '';
        }
    }

    // ─── Avatar ───
    protected function avatarUrl(mixed $user): ?string
    {
        if ($user === null) return null;

        $path = $user->avatar_thumb ?? $user->avatar_path ?? null;
        if ($path === null || $path === '') return null;

        try {
            return $this->app->storage()->url($path);
        } catch (\Throwable) {
            return null;
        }
    }

    // ─── Session helpers ───
    protected function session(): Session
    {
        return $this->app->make(Session::class);
    }

    protected function flash(string $key, mixed $value): void
    {
        $this->session()->flash($key, $value);
    }

    // ─── Validation ───
    protected function validate(Request $request, array $rules, array $messages = [], array $attributes = []): array
    {
        $data = array_merge($request->query(), $request->body(), $request->json());

        $validator = new Validator($data, $rules, $messages, $attributes);

        if ($validator->fails()) {
            $this->handleValidationFailure($request, $validator);
        }

        return $validator->validated();
    }

    protected function handleValidationFailure(Request $request, Validator $validator): never
    {
        if ($request->wantsJson()) {
            throw new HttpResponseException(
                Response::json([
                    'ok'      => false,
                    'message' => 'خطا در اعتبارسنجی',
                    'errors'  => $validator->errors(),
                ], 422)
            );
        }

        $this->flash('errors', $validator->errors());
        $this->flash('_old_input', $request->body());

        $referer = $request->header('Referer') ?: '/';

        throw new HttpResponseException(Response::redirect($referer));
    }

    // ─── Response helpers ───
    protected function redirect(string $url, int $status = 302): Response
    {
        return Response::redirect($url, $status);
    }

    protected function json(mixed $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function success(mixed $data = null, string $message = 'موفق'): Response
    {
        return Response::json([
            'ok'      => true,
            'message' => $message,
            'data'    => $data,
        ]);
    }

    protected function error(string $message, int $status = 400, array $errors = []): Response
    {
        return Response::json([
            'ok'      => false,
            'message' => $message,
            'errors'  => $errors,
        ], $status);
    }
}