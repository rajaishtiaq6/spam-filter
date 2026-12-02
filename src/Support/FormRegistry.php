<?php

namespace Shaqi\SpamFilter\Support;

use Botble\Support\Http\Requests\Request as BaseRequest;
use Botble\Theme\FormFrontManager;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use ReflectionMethod;
use ReflectionNamedType;
use Throwable;

class FormRegistry
{
    protected static ?array $resolvedForms = null;

    /**
     * Follows the Turnstile/Honeypot pattern: every form registered through
     * FormFrontManager appears automatically, with its own title and request.
     * Member auth forms are intentionally skipped to avoid locking users out.
     *
     * @return array<string, string> form class => title
     */
    public static function forms(): array
    {
        if (static::$resolvedForms !== null) {
            return static::$resolvedForms;
        }

        $forms = [];

        foreach (FormFrontManager::forms() as $form) {
            if (str_starts_with($form, 'Botble\\Member\\')) {
                continue;
            }

            if (! method_exists($form, 'formTitle')) {
                continue;
            }

            $forms[$form] = $form::formTitle();
        }

        return static::$resolvedForms = $forms;
    }

    public static function settingKey(string $form): string
    {
        return 'spam_filter_'.str_replace('\\', '', Str::snake($form)).'_enabled';
    }

    public static function enabledForForm(string $form, bool $default): bool
    {
        $value = setting(static::settingKey($form));

        if ($value === null || $value === '') {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public static function enabledForRequest(Request $request, bool $default): bool
    {
        $form = static::formForRequest($request);

        if ($form === null || ! array_key_exists($form, static::forms())) {
            return $default;
        }

        return static::enabledForForm($form, $default);
    }

    public static function formForRequest(Request $request): ?string
    {
        $route = $request->route();

        if (! $route) {
            return null;
        }

        $controller = $route->getController();
        $method = $route->getActionMethod();

        if (! is_object($controller) || $method === '' || ! method_exists($controller, $method)) {
            return null;
        }

        try {
            $reflection = new ReflectionMethod($controller, $method);

            foreach ($reflection->getParameters() as $parameter) {
                $type = $parameter->getType();

                if (! $type instanceof ReflectionNamedType || $type->isBuiltin()) {
                    continue;
                }

                $class = $type->getName();

                if (is_subclass_of($class, BaseRequest::class)) {
                    return FormFrontManager::formByRequest($class) ?: null;
                }
            }
        } catch (Throwable) {
            // Routes without a reflectable controller method use the catch-all.
        }

        return null;
    }
}
